<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\Database\QueryException;

function getmsCandidateActor(Request $request)
{
    $user = getmsActor($request);

    abort_unless(
        $user->role === 'office_coordinator',
        403
    );

    return $user;
}

function getmsNormalizeNic(string $nic): string
{
    $nic = strtoupper(trim($nic));

    if (preg_match('/^[0-9]{9}[VX]$/', $nic)) {
        return '19'
            . substr($nic, 0, 5)
            . '0'
            . substr($nic, 5, 4);
    }

    if (preg_match('/^[0-9]{12}$/', $nic)) {
        return $nic;
    }

    throw ValidationException::withMessages([
        'nic' => 'Please enter a valid NIC number.'
    ]);
}

/*
|--------------------------------------------------------------------------
| Candidate Registration Form
|--------------------------------------------------------------------------
*/

Route::get('/candidates/register', function (Request $request) {

    $user = getmsCandidateActor($request);

    $office = DB::table('offices')
        ->where('id', $user->office_id)
        ->where('active', true)
        ->first();

    abort_unless($office, 403);

    $years = DB::table('training_years')
        ->where('registration_open', true)
        ->where('year', '>=', now('Asia/Colombo')->year)
        ->orderBy('year')
        ->get();

    $courses = DB::table('course_offerings as co')
        ->join('courses as c', 'c.id', '=', 'co.course_id')
        ->join('training_years as ty', 'ty.id', '=', 'co.training_year_id')
        ->where('c.active', true)
        ->where('ty.registration_open', true)
        ->where('ty.year', '>=', now('Asia/Colombo')->year)
        ->select(
            'c.id',
            'c.code',
            'c.name',
            'co.training_year_id'
        )
        ->orderBy('c.name')
        ->get();

    return response()
        ->view('candidates.register', compact(
            'user',
            'office',
            'years',
            'courses'
        ))
        ->header(
            'Cache-Control',
            'private, no-store, max-age=0'
        )
        ->header(
            'Referrer-Policy',
            'no-referrer'
        );

})->name('candidates.register');


/*
|--------------------------------------------------------------------------
| Save Candidate Registration
|--------------------------------------------------------------------------
*/

Route::post('/candidates/register', function (Request $request) {

    $user = getmsCandidateActor($request);


    /*
    |--------------------------------------------------------------------------
    | Preserve Only Non-Personal Form Selections
    |--------------------------------------------------------------------------
    */

    $safeInput = [];

    $submittedYear = $request->input('training_year_id');

    if (
        is_string($submittedYear) ||
        is_int($submittedYear)
    ) {

        $validYear = filter_var(
            $submittedYear,
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]]
        );

        if ($validYear !== false) {

            $safeInput['training_year_id'] = $validYear;

        }
    }


    $safeCourses = [];

    $submittedCourses = $request->input('courses', []);

    if (is_array($submittedCourses)) {

        foreach ($submittedCourses as $courseId) {

            if (
                !is_string($courseId) &&
                !is_int($courseId)
            ) {
                continue;
            }

            $validCourse = filter_var(
                $courseId,
                FILTER_VALIDATE_INT,
                ['options' => ['min_range' => 1]]
            );

            if ($validCourse !== false) {

                $safeCourses[] = $validCourse;

            }
        }
    }

    $safeInput['courses'] = array_values(
        array_unique($safeCourses)
    );


    try {

        /*
        |--------------------------------------------------------------------------
        | Server-side Validation
        |--------------------------------------------------------------------------
        */

        $data = $request->validate([

            'name' => 'required|string|max:255',

            'nic' => 'required|string|max:12',

            'designation' => 'required|string|max:255',

            'department' => 'nullable|string|max:255',

            'contact_number' => 'nullable|string|max:20',

            'email' => 'nullable|email|max:255',

            'training_year_id' => 'required|integer|min:1',

            'courses' => 'required|array|list|min:1',

            'courses.*' => 'required|integer|min:1|distinct',

            'offline_approval_confirmed' => 'accepted',

            'office_id' => 'prohibited',

            'registered_by' => 'prohibited',

            'status' => 'prohibited',

        ]);


        /*
        |--------------------------------------------------------------------------
        | Normalize and Protect NIC
        |--------------------------------------------------------------------------
        */

        $nic = getmsNormalizeNic($data['nic']);

        $nicLookup = hash_hmac(
            'sha256',
            $nic,
            config('app.key')
        );


        /*
        |--------------------------------------------------------------------------
        | Registration Transaction
        |--------------------------------------------------------------------------
        */

        DB::transaction(function () use (
            $data,
            $nic,
            $nicLookup,
            $user
        ) {

            $office = DB::table('offices')
                ->where('id', $user->office_id)
                ->where('active', true)
                ->lockForUpdate()
                ->first();

            abort_unless($office, 403);


            $actor = DB::table('users')
                ->where('id', $user->id)
                ->where('active', true)
                ->where('role', 'office_coordinator')
                ->where('office_id', $office->id)
                ->lockForUpdate()
                ->first();

            abort_unless($actor, 403);


            /*
            |--------------------------------------------------------------------------
            | Validate Training Year
            |--------------------------------------------------------------------------
            */

            $year = DB::table('training_years')
                ->where(
                    'id',
                    $data['training_year_id']
                )
                ->where('registration_open', true)
                ->where(
                    'year',
                    '>=',
                    now('Asia/Colombo')->year
                )
                ->lockForUpdate()
                ->first();

            if (!$year) {

                throw ValidationException::withMessages([

                    'training_year_id' =>
                        'Registration is not open for the selected training year.'

                ]);

            }


            /*
            |--------------------------------------------------------------------------
            | Validate Selected Courses
            |--------------------------------------------------------------------------
            */

            $selectedCourses = DB::table('courses')
                ->whereIn('id', $data['courses'])
                ->where('active', true)
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            if (
                $selectedCourses->count() !==
                count($data['courses'])
            ) {

                throw ValidationException::withMessages([

                    'courses' =>
                        'One or more selected courses are unavailable.'

                ]);

            }


            /*
            |--------------------------------------------------------------------------
            | Validate Annual Course Offerings
            |--------------------------------------------------------------------------
            */

            $offerings = DB::table('course_offerings')
                ->where(
                    'training_year_id',
                    $year->id
                )
                ->whereIn(
                    'course_id',
                    $selectedCourses->pluck('id')->all()
                )
                ->orderBy('course_id')
                ->lockForUpdate()
                ->get();

            if (
                $offerings->count() !==
                $selectedCourses->count()
            ) {

                throw ValidationException::withMessages([

                    'courses' =>
                        'One or more selected courses are not offered for this training year.'

                ]);

            }


            /*
            |--------------------------------------------------------------------------
            | Find Existing Candidate Identity
            |--------------------------------------------------------------------------
            */

            $candidate = DB::table('candidates')
                ->where('nic_lookup', $nicLookup)
                ->lockForUpdate()
                ->first();


            if (!$candidate) {

                $candidateId = DB::table('candidates')
                    ->insertGetId([

                        'nic_encrypted' =>
                            Crypt::encryptString($nic),

                        'nic_lookup' => $nicLookup,

                        'created_at' => now(),

                        'updated_at' => now(),

                    ]);

            } else {

                $candidateId = $candidate->id;

            }


            /*
            |--------------------------------------------------------------------------
            | Prevent Duplicate Annual Registration
            |--------------------------------------------------------------------------
            */

            $existingRegistration =
                DB::table('candidate_registrations')
                    ->where(
                        'candidate_id',
                        $candidateId
                    )
                    ->where(
                        'training_year_id',
                        $year->id
                    )
                    ->where('status', 'registered')
                    ->exists();

            if ($existingRegistration) {

                throw ValidationException::withMessages([

                    'nic' =>
                        'This candidate already has a valid registration for the selected training year.'

                ]);

            }


            /*
            |--------------------------------------------------------------------------
            | Create Candidate Registration
            |--------------------------------------------------------------------------
            */

            $registrationId =
                DB::table('candidate_registrations')
                    ->insertGetId([

                        'candidate_id' => $candidateId,

                        'office_id' => $office->id,

                        'training_year_id' => $year->id,

                        'registered_by' => $actor->id,

                        'name' => $data['name'],

                        'designation' =>
                            $data['designation'],

                        'department' =>
                            $data['department'] ?? null,

                        'contact_number' =>
                            $data['contact_number'] ?? null,

                        'email' =>
                            $data['email'] ?? null,

                        'offline_approval_confirmed' => true,

                        'status' => 'registered',

                        'created_at' => now(),

                        'updated_at' => now(),

                    ]);


            /*
            |--------------------------------------------------------------------------
            | Create Candidate Course Requests
            |--------------------------------------------------------------------------
            */

            foreach ($offerings as $offering) {

                DB::table('candidate_course_requests')
                    ->insert([

                        'registration_id' =>
                            $registrationId,

                        'course_offering_id' =>
                            $offering->id,

                        'status' => 'pending_enrollment',

                        'created_at' => now(),

                        'updated_at' => now(),

                    ]);

            }


            /*
            |--------------------------------------------------------------------------
            | Audit Registration
            |--------------------------------------------------------------------------
            */

            DB::table('management_audits')->insert([

                'actor_id' => $actor->id,

                'action' => 'create',

                'entity' => 'candidate_registration',

                'entity_id' => $registrationId,

                'created_at' => now(),

                'updated_at' => now(),

            ]);

        }, 3);


    } catch (ValidationException $exception) {

        return redirect()
            ->route('candidates.register')
            ->withErrors($exception->errors())
            ->withInput($safeInput);


    } catch (QueryException $exception) {

        if (
            (int) ($exception->errorInfo[1] ?? 0)
            === 1062
        ) {

            return redirect()
                ->route('candidates.register')
                ->withErrors([

                    'nic' =>
                        'A duplicate candidate registration was detected.'

                ])
                ->withInput($safeInput);

        }

        throw $exception;

    }


    return redirect()
        ->route('candidates.register')
        ->with(
            'message',
            'Candidate registered successfully.'
        );

})->name('candidates.store');


/*
|--------------------------------------------------------------------------
| Office Candidate List
|--------------------------------------------------------------------------
*/

Route::get('/candidates/list', function (Request $request) {

    $user = getmsCandidateActor($request);

    $validator = \Illuminate\Support\Facades\Validator::make(
        $request->query(),
        [
            'search' => 'nullable|string|max:100',
            'year' => 'nullable|integer|min:2000|max:2100',
            'course_id' => 'nullable|integer|min:1',
            'page' => 'nullable|integer|min:1',
        ]
    );

    if ($validator->fails()) {

        return redirect()
            ->route('candidates.list')
            ->withErrors($validator);
    }

    $filters = $validator->validated();

    unset($filters['page']);

    $office = DB::table('offices')
        ->where('id', $user->office_id)
        ->where('active', true)
        ->select('id', 'code', 'name')
        ->first();

    abort_unless($office, 403);

    $query = DB::table('candidate_registrations as cr')

        ->join('candidates as c', 'c.id', '=', 'cr.candidate_id')

        ->join('training_years as ty', 'ty.id', '=', 'cr.training_year_id')

        ->where('cr.office_id', $office->id)

        ->where('cr.status', 'registered')

        ->select(
            'cr.id',
            'cr.name',
            'cr.designation',
            'cr.department',
            'c.nic_encrypted',
            'ty.year',
            'cr.created_at'
        )

        ->selectSub(
            DB::table('candidate_course_requests as ccr')
                ->selectRaw('COUNT(*)')
                ->whereColumn('ccr.registration_id', 'cr.id'),
            'requested_courses'
        );

    /*
    |--------------------------------------------------------------------------
    | Search by Candidate Name
    |--------------------------------------------------------------------------
    */

    if (!empty($filters['search'])) {

        $query->where(
            'cr.name',
            'like',
            '%' . trim($filters['search']) . '%'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Filter by Training Year
    |--------------------------------------------------------------------------
    */

    if (!empty($filters['year'])) {

        $query->where('ty.year', $filters['year']);
    }

    /*
    |--------------------------------------------------------------------------
    | Filter by Requested Course
    |--------------------------------------------------------------------------
    */

    if (!empty($filters['course_id'])) {

        $query->whereExists(function ($subQuery) use ($filters) {

            $subQuery->selectRaw('1')

                ->from('candidate_course_requests as ccr')

                ->join(
                    'course_offerings as co',
                    'co.id',
                    '=',
                    'ccr.course_offering_id'
                )

                ->whereColumn(
                    'ccr.registration_id',
                    'cr.id'
                )

                ->where(
                    'co.course_id',
                    $filters['course_id']
                );
        });
    }

    /*
    |--------------------------------------------------------------------------
    | Pagination
    |--------------------------------------------------------------------------
    */

    $candidates = $query

        ->orderByDesc('ty.year')

        ->orderByDesc('cr.id')

        ->paginate(20)

        ->appends($filters);

    /*
    |--------------------------------------------------------------------------
    | Mask Candidate NIC
    |--------------------------------------------------------------------------
    */

    $candidates->getCollection()->transform(function ($candidate) {

        $nic = Crypt::decryptString(
            $candidate->nic_encrypted
        );

        $candidate->masked_nic =

            str_repeat('*', max(0, strlen($nic) - 4))

            . substr($nic, -4);

        unset($candidate->nic_encrypted);

        return $candidate;
    });

    /*
    |--------------------------------------------------------------------------
    | Available Year Filters
    |--------------------------------------------------------------------------
    */

    $years = DB::table('training_years')

        ->orderByDesc('year')

        ->select('id', 'year')

        ->get();

    /*
    |--------------------------------------------------------------------------
    | Available Course Filters
    |--------------------------------------------------------------------------
    */

    $courses = DB::table('candidate_course_requests as ccr')

        ->join(
            'candidate_registrations as cr',
            'cr.id',
            '=',
            'ccr.registration_id'
        )

        ->join(
            'course_offerings as co',
            'co.id',
            '=',
            'ccr.course_offering_id'
        )

        ->join(
            'courses as c',
            'c.id',
            '=',
            'co.course_id'
        )

        ->where('cr.office_id', $office->id)

        ->where('cr.status', 'registered')

        ->select(
            'c.id',
            'c.code',
            'c.name'
        )

        ->distinct()

        ->orderBy('c.name')

        ->get();

    return response()

        ->view('candidates.list', compact(
            'user',
            'office',
            'candidates',
            'years',
            'courses',
            'filters'
        ))

        ->header(
            'Cache-Control',
            'private, no-store, max-age=0'
        )

        ->header(
            'Referrer-Policy',
            'no-referrer'
        );

})->name('candidates.list');


/*
|--------------------------------------------------------------------------
| Office Candidate Registration Details
|--------------------------------------------------------------------------
*/

Route::get('/candidates/{registration}', function (
    Request $request,
    $registration
) {

    $user = getmsCandidateActor($request);

    /*
    |--------------------------------------------------------------------------
    | Retrieve Authorized Registration
    |--------------------------------------------------------------------------
    */

    $candidate = DB::table('candidate_registrations as cr')

        ->join(
            'candidates as c',
            'c.id',
            '=',
            'cr.candidate_id'
        )

        ->join(
            'training_years as ty',
            'ty.id',
            '=',
            'cr.training_year_id'
        )

        ->join(
            'offices as o',
            'o.id',
            '=',
            'cr.office_id'
        )

        ->where('cr.id', $registration)

        ->where('cr.office_id', $user->office_id)

        ->where('cr.status', 'registered')

        ->where('o.active', true)

        ->select(
            'cr.id',
            'cr.name',
            'cr.designation',
            'cr.department',
            'cr.contact_number',
            'cr.email',
            'cr.offline_approval_confirmed',
            'cr.created_at',
            'cr.training_year_id',
            'c.nic_encrypted',
            'ty.year',
            'o.code as office_code',
            'o.name as office_name'
        )

        ->first();

    abort_unless($candidate, 404);

    /*
    |--------------------------------------------------------------------------
    | Decrypt Candidate NIC
    |--------------------------------------------------------------------------
    */

    $candidate->nic = Crypt::decryptString(
        $candidate->nic_encrypted
    );

    unset($candidate->nic_encrypted);

    /*
    |--------------------------------------------------------------------------
    | Retrieve Requested Courses
    |--------------------------------------------------------------------------
    */

    $requestedCourses = DB::table('candidate_course_requests as ccr')

        ->join(
            'candidate_registrations as cr',
            'cr.id',
            '=',
            'ccr.registration_id'
        )

        ->join(
            'course_offerings as co',
            'co.id',
            '=',
            'ccr.course_offering_id'
        )

        ->join(
            'courses as c',
            'c.id',
            '=',
            'co.course_id'
        )

        ->where('ccr.registration_id', $candidate->id)

        ->where('cr.office_id', $user->office_id)

        ->where('cr.status', 'registered')

        ->where(
            'co.training_year_id',
            $candidate->training_year_id
        )

        ->select(
            'c.code',
            'c.name'
        )

        ->orderBy('c.name')

        ->get();

    /*
    |--------------------------------------------------------------------------
    | Display Read-Only Details
    |--------------------------------------------------------------------------
    */

    return response()

        ->view('candidates.show', compact(
            'user',
            'candidate',
            'requestedCourses'
        ))

        ->header(
            'Cache-Control',
            'private, no-store, max-age=0'
        )

        ->header(
            'Referrer-Policy',
            'no-referrer'
        );

})->whereNumber('registration')
  ->name('candidates.show');