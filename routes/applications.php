
<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Http\Request;
use App\Services\RegistrationCancellationService;

function getmsApplicationActor(Request $request)
{
    $user = getmsActor($request);

    abort_unless(
        $user->role === 'ptr_officer',
        403
    );

    return $user;
}

/*
|--------------------------------------------------------------------------
| Candidate Applications List
|--------------------------------------------------------------------------
*/

Route::get('/candidate-applications', function (Request $request) {

    $user = getmsApplicationActor($request);

    $statuses = [
        'pending_enrollment' => 'Pending Enrollment',
        'enrolled' => 'Enrolled',
        'pool' => 'Pool',
        'absent' => 'Absent',
        'completed' => 'Completed',
        'cancelled' => 'Cancelled',
        'expired' => 'Expired',
    ];

    $filters = $request->validate([
        'search' => 'nullable|string|max:255',
        'year' => 'nullable|integer|exists:training_years,id',
        'office' => 'nullable|integer|exists:offices,id',
        'status' => 'nullable|in:' . implode(',', array_keys($statuses)),
    ]);

    $years = DB::table('training_years')
        ->orderByDesc('year')
        ->get();

    $offices = DB::table('offices')
        ->orderBy('name')
        ->get();

    $query = DB::table('candidate_registrations as cr')
        ->join('candidates as c', 'c.id', '=', 'cr.candidate_id')
        ->join('offices as o', 'o.id', '=', 'cr.office_id')
        ->join('training_years as ty', 'ty.id', '=', 'cr.training_year_id')
        ->select(
            'cr.id',
            'cr.name',
            'cr.designation',
            'cr.status',
            'cr.created_at',
            'o.name as office_name',
            'ty.year'
        );

    if (!empty($filters['search'])) {

        $search = trim($filters['search']);

        if (preg_match('/^([0-9]{9}[VX]|[0-9]{12})$/i', $search)) {

            $nic = getmsNormalizeNic($search);

            $lookup = hash_hmac(
                'sha256',
                $nic,
                config('app.key')
            );

            $query->where('c.nic_lookup', $lookup);

        } else {

            $query->where(
                'cr.name',
                'like',
                '%' . $search . '%'
            );
        }
    }

    if (!empty($filters['year'])) {

        $query->where(
            'cr.training_year_id',
            $filters['year']
        );
    }

    if (!empty($filters['office'])) {

        $query->where(
            'cr.office_id',
            $filters['office']
        );
    }

    if (!empty($filters['status'])) {

        $query->whereExists(function ($q) use ($filters) {

            $q->selectRaw('1')
                ->from('candidate_course_requests as ccr')
                ->whereColumn('ccr.registration_id', 'cr.id')
                ->where('ccr.status', $filters['status']);
        });
    }

    /*
    |--------------------------------------------------------------------------
    | Summary Statistics
    |--------------------------------------------------------------------------
    */

    $totalApplications = (clone $query)->count();

    $pendingApplications = (clone $query)
        ->where('cr.status', 'registered')
        ->whereExists(function ($q) {

            $q->selectRaw('1')
                ->from('candidate_course_requests as ccr')
                ->whereColumn('ccr.registration_id', 'cr.id')
                ->whereIn('ccr.status', [
                    'pending_enrollment',
                    'pool'
                ]);
        })
        ->count();

    $processedApplications = (clone $query)
        ->where('cr.status', 'registered')
        ->whereNotExists(function ($q) {

            $q->selectRaw('1')
                ->from('candidate_course_requests as ccr')
                ->whereColumn('ccr.registration_id', 'cr.id')
                ->whereIn('ccr.status', [
                    'pending_enrollment',
                    'pool'
                ]);
        })
        ->count();

    /*
    |--------------------------------------------------------------------------
    | Course Request Counts
    |--------------------------------------------------------------------------
    */

    $query->selectSub(function ($q) {

        $q->from('candidate_course_requests as ccr')
            ->selectRaw('COUNT(*)')
            ->whereColumn('ccr.registration_id', 'cr.id');

    }, 'requested_count');

    $query->selectSub(function ($q) {

        $q->from('candidate_course_requests as ccr')
            ->selectRaw('COUNT(*)')
            ->whereColumn('ccr.registration_id', 'cr.id')
            ->where('ccr.status', 'pending_enrollment');

    }, 'pending_count');

    $query->selectSub(function ($q) {

        $q->from('candidate_course_requests as ccr')
            ->selectRaw('COUNT(*)')
            ->whereColumn('ccr.registration_id', 'cr.id')
            ->where('ccr.status', 'enrolled');

    }, 'enrolled_count');

    $query->selectSub(function ($q) {

        $q->from('candidate_course_requests as ccr')
            ->selectRaw('COUNT(*)')
            ->whereColumn('ccr.registration_id', 'cr.id')
            ->where('ccr.status', 'pool');

    }, 'pool_count');

    $applications = $query
        ->orderByDesc('cr.id')
        ->paginate(20)
        ->withQueryString();

    return response()->view('applications.index', compact(
        'user',
        'applications',
        'years',
        'offices',
        'statuses',
        'totalApplications',
        'pendingApplications',
        'processedApplications'
    ))->header('Cache-Control', 'no-store')
      ->header('Referrer-Policy', 'no-referrer');

})->name('applications.index');


/*
|--------------------------------------------------------------------------
| Individual Candidate Application
|--------------------------------------------------------------------------
*/

Route::get('/candidate-applications/{id}', function (
    Request $request,
    $id
) {

    $user = getmsApplicationActor($request);

    $candidate = DB::table('candidate_registrations as cr')
        ->join('candidates as c', 'c.id', '=', 'cr.candidate_id')
        ->join('offices as o', 'o.id', '=', 'cr.office_id')
        ->join('training_years as ty', 'ty.id', '=', 'cr.training_year_id')
        ->join('users as u', 'u.id', '=', 'cr.registered_by')
        ->where('cr.id', $id)
        ->select(
            'cr.*',
            'c.nic_encrypted',
            'o.name as office_name',
            'o.code as office_code',
            'ty.year',
            'u.name as registered_by_name'
        )
        ->first();

    abort_unless($candidate, 404);

    $candidate->nic = Crypt::decryptString(
        $candidate->nic_encrypted
    );

    unset($candidate->nic_encrypted);

    /*
    |--------------------------------------------------------------------------
    | Requested Courses
    |--------------------------------------------------------------------------
    */

    $courses = DB::table('candidate_course_requests as ccr')
        ->join('course_offerings as co', 'co.id', '=', 'ccr.course_offering_id')
        ->join('courses as c', 'c.id', '=', 'co.course_id')
        ->where('ccr.registration_id', $id)
        ->select(
            'ccr.id',
            'ccr.status',
            'c.code as course_code',
            'c.name as course_name'
        )
        ->orderBy('c.name')
        ->get();

    /*
    |--------------------------------------------------------------------------
    | Enrollment History Across Training Years
    |--------------------------------------------------------------------------
    */

    $history = DB::table('course_enrollments as ce')
        ->join(
            'candidate_course_requests as ccr',
            'ccr.id',
            '=',
            'ce.candidate_course_request_id'
        )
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
        ->join('courses as c', 'c.id', '=', 'co.course_id')
        ->join(
            'course_schedules as cs',
            'cs.id',
            '=',
            'ce.course_schedule_id'
        )
        ->join(
            'training_years as ty',
            'ty.id',
            '=',
            'cr.training_year_id'
        )
        ->where('cr.candidate_id', $candidate->candidate_id)
        ->select(
            'ce.id',
            'ce.status',
            'ce.enrolled_at',
            'c.name as course_name',
            'cs.schedule_code',
            'cs.start_date',
            'cs.end_date',
            'ty.year'
        )
        ->orderByDesc('ce.enrolled_at')
        ->get();


        /*
        |--------------------------------------------------------------------------
        | Registration Cancellation Eligibility
        |--------------------------------------------------------------------------
        */

        $cancellationService = app(
            RegistrationCancellationService::class
        );

        $cancellationEligibility =
            $cancellationService->getEligibility(
                (int) $candidate->id
            );

        $cancellationAvailable =
            $cancellationService->isAvailable();

        return response()->view('applications.show', compact(
            'user',
            'candidate',
            'courses',
            'history',
            'cancellationEligibility',
            'cancellationAvailable'
        ))->header('Cache-Control', 'no-store')
        ->header('Referrer-Policy', 'no-referrer');


})->whereNumber('id')->name('applications.show');
