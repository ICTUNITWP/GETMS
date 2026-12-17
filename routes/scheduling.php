<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Carbon\Carbon;
use App\Support\ScheduleTiming;
use App\Support\TrainingOverview;

function getmsSchedulingActor(Request $request)
{
    $user = getmsActor($request);

    abort_unless($user->role === 'ptr_officer', 403);

    return $user;
}

function getmsScheduleAudit($user, $action, $entity, $id)
{
    DB::table('management_audits')->insert([
        'actor_id' => $user->id,
        'action' => $action,
        'entity' => $entity,
        'entity_id' => $id,
        'created_at' => now(),
        'updated_at' => now(),
    ]);
}

/*
|--------------------------------------------------------------------------
| Annual Course Offerings
|--------------------------------------------------------------------------
*/

Route::get('/course-offerings', function (Request $request) {

    $user = getmsSchedulingActor($request);

    $filters = $request->validate([
        'year' => 'nullable|integer|exists:training_years,id',
    ]);

    $courses = DB::table('courses')
        ->where('active', true)
        ->orderBy('name')
        ->get();

    $years = DB::table('training_years')
        ->where('year', '>=', now('Asia/Colombo')->year)
        ->orderBy('year')
        ->get();

    $filterYears = DB::table('training_years')
        ->orderByDesc('year')
        ->get();

    $offerings = DB::table('course_offerings as co')
        ->join('courses as c', 'c.id', '=', 'co.course_id')
        ->join(
            'training_years as ty',
            'ty.id',
            '=',
            'co.training_year_id'
        )
        ->select(
            'co.id',
            'c.code',
            'c.name',
            'c.active as course_active',
            'ty.year'
        )
        ->selectSub(function ($query) {

            $query->from('course_schedules as cs')
                ->selectRaw('COUNT(*)')
                ->whereColumn(
                    'cs.course_offering_id',
                    'co.id'
                );

        }, 'schedule_count')
        ->when($filters['year'] ?? null, function ($query, $year) {

            $query->where('co.training_year_id', $year);

        })
        ->orderByDesc('ty.year')
        ->orderBy('c.name')
        ->get();

    return response()->view('scheduling.offerings', compact(
        'user',
        'courses',
        'years',
        'filterYears',
        'offerings'
    ))->header('Cache-Control', 'no-store');

})->name('offerings.index');


Route::post('/course-offerings', function (Request $request) {

    $user = getmsSchedulingActor($request);

    $data = $request->validate([
        'course_id' => 'required|integer|exists:courses,id',
        'training_year_id' =>
            'required|integer|exists:training_years,id',
    ]);

    DB::transaction(function () use ($data, $user) {

        $course = DB::table('courses')
            ->where('id', $data['course_id'])
            ->where('active', true)
            ->lockForUpdate()
            ->first();

        abort_unless($course, 422);

        $year = DB::table('training_years')
            ->where('id', $data['training_year_id'])
            ->where('year', '>=', now('Asia/Colombo')->year)
            ->lockForUpdate()
            ->first();

        abort_unless($year, 422);

        $exists = DB::table('course_offerings')
            ->where('course_id', $course->id)
            ->where('training_year_id', $year->id)
            ->exists();

        if ($exists) {

            throw ValidationException::withMessages([
                'course_id' =>
                    'This course is already offered for the selected year.'
            ]);
        }

        $id = DB::table('course_offerings')->insertGetId([
            'course_id' => $course->id,
            'training_year_id' => $year->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        getmsScheduleAudit(
            $user,
            'create',
            'course_offering',
            $id
        );

    }, 3);

    return redirect()
        ->route('offerings.index', [
            'year' => $data['training_year_id']
        ])
        ->with(
            'message',
            'Annual course offering created successfully.'
        );

})->name('offerings.store');


/*
|--------------------------------------------------------------------------
| Course Schedule List
|--------------------------------------------------------------------------
*/

Route::get('/course-schedules', function (Request $request) {

    $user = getmsSchedulingActor($request);

    $filters = $request->validate([
        'offering' => 'nullable|integer|exists:course_offerings,id',

        'year' => 'nullable|integer|exists:training_years,id',

        'status' => 'nullable|in:upcoming,ongoing,awaiting_completion,completed,cancelled,other',
    ]);

    $selectedYear = !empty($filters['year'])
        ? DB::table('training_years')
            ->where('id', $filters['year'])
            ->first()
        : null;

    $selectedOffering = null;

    if (!empty($filters['offering'])) {

        $selectedOffering = DB::table('course_offerings as co')
            ->join('courses as c', 'c.id', '=', 'co.course_id')
            ->join(
                'training_years as ty',
                'ty.id',
                '=',
                'co.training_year_id'
            )
            ->where('co.id', $filters['offering'])
            ->select(
                'co.id',
                'c.name',
                'c.code',
                'c.active as course_active',
                'ty.year'
            )
            ->first();

        abort_unless($selectedOffering, 404);
    }

    $schedules = getmsCostScheduleQuery()

        ->select(
            'cs.*',
            'c.name as course_name',
            'ty.year',
            'cf.id as finalization_id'
        )

        ->selectRaw('

            COALESCE(
                cf.estimated_total,
                ec.estimated_total,
                0
            ) as estimated_total,

            COALESCE(
                cf.actual_total,
                ac.actual_total,
                0
            ) as actual_total,

            COALESCE(
                ac.actual_count,
                0
            ) as actual_count

        ')

        ->when($selectedOffering, function ($query, $offering) {

            $query->where('cs.course_offering_id', $offering->id);

        })

        ->when($filters['year'] ?? null, function ($query, $year) {

            $query->where('co.training_year_id', $year);

        });

        TrainingOverview::withStatus(
            $schedules,
            $filters['status'] ?? null
        );

        $schedules = $schedules
            ->orderByDesc('cs.start_date')
            ->get();


        return response()->view('scheduling.index', compact(
            'user',
            'schedules',
            'selectedOffering',
            'selectedYear',
            'filters'
        ))->header('Cache-Control', 'no-store');

})->name('schedules.index');


/*
|--------------------------------------------------------------------------
| Shared Schedule Form Data
|--------------------------------------------------------------------------
*/

function getmsScheduleFormData()
{
    $offerings = DB::table('course_offerings as co')
        ->join('courses as c', 'c.id', '=', 'co.course_id')
        ->join('training_years as ty', 'ty.id', '=', 'co.training_year_id')
        ->where('c.active', true)
        ->where('ty.year', '>=', now('Asia/Colombo')->year)
        ->select('co.id', 'c.name', 'ty.year')
        ->orderBy('ty.year')
        ->orderBy('c.name')
        ->get();

    $resources = DB::table('resource_persons')
        ->where('active', true)
        ->orderBy('name')
        ->get();

    $categories = DB::table('cost_categories')
        ->where('active', true)
        ->orderBy('name')
        ->get();

    return compact(
        'offerings',
        'resources',
        'categories'
    );
}


/*
|--------------------------------------------------------------------------
| Create Schedule Form
|--------------------------------------------------------------------------
*/

Route::get('/course-schedules/create', function (Request $request) {

    $user = getmsSchedulingActor($request);

    $request->validate([
        'offering' => 'nullable|integer|exists:course_offerings,id',
    ]);

    $schedule = null;
    $selectedResources = [];
    $costs = [];
    $days = [];

    return view('scheduling.form', array_merge(
        getmsScheduleFormData(),
        compact(
            'user',
            'schedule',
            'selectedResources',
            'costs',
            'days'
        )
    ));

})->name('schedules.create');


/*
|--------------------------------------------------------------------------
| Schedule Validation
|--------------------------------------------------------------------------
*/

function getmsValidateSchedule(Request $request, $id = null)
{
    $unique = \Illuminate\Validation\Rule::unique(
        'course_schedules',
        'schedule_code'
    );

    if ($id !== null) {
        $unique->ignore($id);
    }

    $data = $request->validate([
        'course_offering_id' =>
            'required|integer|exists:course_offerings,id',

        'schedule_code' => [
            'required',
            'string',
            'max:100',
            $unique
        ],

        'venue' => 'required|string|max:255',

        'start_date' => 'required|date_format:Y-m-d',

        'end_date' =>
            'required|date_format:Y-m-d|after_or_equal:start_date',

        'start_time' => 'required|date_format:H:i',

        'end_time' =>
            'required|date_format:H:i|after:start_time',

        'resource_persons' => 'required|array|min:1',

        'resource_persons.*' =>
            'required|integer|distinct|exists:resource_persons,id',

        'estimated_costs' => 'required|array',

        'estimated_costs.*' =>
            'nullable|numeric|min:0|max:9999999999999.99|decimal:0,2',

        'remarks' => 'nullable|string|max:2000',
    ]);

    $trainingStart = Carbon::parse(
        $data['start_date'] . ' ' . $data['start_time'],
        'Asia/Colombo'
    );

    if ($trainingStart->lte(now('Asia/Colombo'))) {

        throw ValidationException::withMessages([
            'start_date' =>
                'The training start date and time must be in the future.'
        ]);
    }

    $offering = DB::table('course_offerings as co')
        ->join('training_years as ty', 'ty.id', '=', 'co.training_year_id')
        ->join('courses as c', 'c.id', '=', 'co.course_id')
        ->where('co.id', $data['course_offering_id'])
        ->where('c.active', true)
        ->select('co.id', 'ty.year')
        ->first();

    abort_unless($offering, 422);

    $start = Carbon::parse($data['start_date']);
    $end = Carbon::parse($data['end_date']);

    if (
        $start->year !== (int) $offering->year ||
        $end->year !== (int) $offering->year
    ) {

        throw ValidationException::withMessages([
            'start_date' =>
                'All training dates must belong to the selected training year.'
        ]);
    }

    $validResources = DB::table('resource_persons')
        ->whereIn('id', $data['resource_persons'])
        ->where('active', true)
        ->count();

    if ($validResources !== count($data['resource_persons'])) {

        throw ValidationException::withMessages([
            'resource_persons' =>
                'One or more resource persons are inactive.'
        ]);
    }

    $costs = array_filter(
        $data['estimated_costs'],
        fn ($amount) => $amount !== null && $amount !== ''
    );

    if (count($costs) === 0) {

        throw ValidationException::withMessages([
            'estimated_costs' =>
                'Enter at least one estimated cost amount.'
        ]);
    }

    $validCategories = DB::table('cost_categories')
        ->whereIn('id', array_keys($costs))
        ->where('active', true)
        ->count();

    if ($validCategories !== count($costs)) {

        throw ValidationException::withMessages([
            'estimated_costs' =>
                'Invalid or inactive cost category.'
        ]);
    }

    $data['estimated_costs'] = $costs;

    return $data;
}


/*
|--------------------------------------------------------------------------
| Save Schedule Details
|--------------------------------------------------------------------------
*/

function getmsSaveScheduleDetails($id, $data)
{
    $date = Carbon::parse($data['start_date']);

    $end = Carbon::parse($data['end_date']);

    $dayNumber = 1;

    while ($date->lte($end)) {

        DB::table('course_schedule_days')->insert([
            'course_schedule_id' => $id,
            'day_number' => $dayNumber,
            'training_date' => $date->toDateString(),
            'start_time' => $data['start_time'],
            'end_time' => $data['end_time'],
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $date->addDay();

        $dayNumber++;
    }

    foreach ($data['resource_persons'] as $resourceId) {

        DB::table('schedule_resource_persons')->insert([
            'course_schedule_id' => $id,
            'resource_person_id' => $resourceId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    foreach ($data['estimated_costs'] as $categoryId => $amount) {

        DB::table('estimated_costs')->insert([
            'course_schedule_id' => $id,
            'cost_category_id' => $categoryId,
            'amount' => $amount,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}


/*
|--------------------------------------------------------------------------
| Store Course Schedule
|--------------------------------------------------------------------------
*/

Route::post('/course-schedules', function (Request $request) {

    $user = getmsSchedulingActor($request);

    DB::transaction(function () use ($request, $user) {

        $data = getmsValidateSchedule($request);

        $id = DB::table('course_schedules')->insertGetId([
            'course_offering_id' => $data['course_offering_id'],
            'schedule_code' => $data['schedule_code'],
            'venue' => $data['venue'],
            'start_date' => $data['start_date'],
            'end_date' => $data['end_date'],
            'remarks' => $data['remarks'] ?? null,
            'status' => 'scheduled',
            'created_by' => $user->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        getmsSaveScheduleDetails($id, $data);

        getmsScheduleAudit(
            $user,
            'create',
            'course_schedule',
            $id
        );

    }, 3);

    return redirect()
        ->route('schedules.index', [
            'offering' => $request->input('course_offering_id')
        ])
        ->with('message', 'Course schedule created successfully.');

})->name('schedules.store');


/*
|--------------------------------------------------------------------------
| Schedule Attendance Protection
|--------------------------------------------------------------------------
*/

function getmsScheduleHasAttendance(
    $scheduleId
): bool {

    return DB::table('attendance_sessions as ats')
        ->join(
            'course_schedule_days as d',
            'd.id',
            '=',
            'ats.course_schedule_day_id'
        )
        ->where(
            'd.course_schedule_id',
            $scheduleId
        )
        ->exists();
}


/*
|--------------------------------------------------------------------------
| Schedule Financial Lock
|--------------------------------------------------------------------------
*/

function getmsScheduleHasFinalizedCosts(
    $scheduleId,
    bool $lock = false
): bool {

    $query = DB::table('cost_finalizations')

        ->where(
            'course_schedule_id',
            $scheduleId
        );

    if ($lock) {

        $query->lockForUpdate();
    }

    return $query->first() !== null;
}


/*
|--------------------------------------------------------------------------
| Edit Course Schedule
|--------------------------------------------------------------------------
*/

Route::get('/course-schedules/{id}/edit', function (Request $request, $id) {

    $user = getmsSchedulingActor($request);

    $schedule = DB::table('course_schedules')->find($id);

    abort_unless($schedule, 404);

    abort_unless(
        $schedule->status === 'scheduled' &&
        ScheduleTiming::beforeStart($schedule->id),
        403
    );

    abort_if(
        getmsScheduleHasAttendance($schedule->id),
        422,
        'This schedule cannot be edited because attendance has been finalized.'
    );

    abort_if(

        getmsScheduleHasFinalizedCosts(
            $schedule->id
        ),

        422,

        'This schedule cannot be edited because its financial records have been finalized.'

    );

    $selectedResources = DB::table('schedule_resource_persons')
        ->where('course_schedule_id', $id)
        ->pluck('resource_person_id')
        ->toArray();

    $costs = DB::table('estimated_costs')
        ->where('course_schedule_id', $id)
        ->pluck('amount', 'cost_category_id')
        ->toArray();

    $days = DB::table('course_schedule_days')
        ->where('course_schedule_id', $id)
        ->orderBy('day_number')
        ->get();

    return view('scheduling.form', array_merge(
        getmsScheduleFormData(),
        compact(
            'user',
            'schedule',
            'selectedResources',
            'costs',
            'days'
        )
    ));

})->name('schedules.edit');


/*
|--------------------------------------------------------------------------
| Update Course Schedule
|--------------------------------------------------------------------------
*/

Route::put('/course-schedules/{id}', function (Request $request, $id) {

    $user = getmsSchedulingActor($request);

    DB::transaction(function () use ($request, $id, $user) {

        $schedule = DB::table('course_schedules')
            ->where('id', $id)
            ->lockForUpdate()
            ->first();

        abort_unless($schedule, 404);

        abort_unless(
            $schedule->status === 'scheduled' &&
            ScheduleTiming::beforeStart($schedule->id),
            403
        );

        abort_if(
            getmsScheduleHasAttendance($schedule->id),
            422,
            'This schedule cannot be modified because attendance has been finalized.'
        );

        abort_if(

            getmsScheduleHasFinalizedCosts(
                $schedule->id,
                true
            ),

            422,

            'This schedule cannot be modified because its financial records have been finalized.'

        );

        $data = getmsValidateSchedule($request, $id);

        abort_unless(
            (int) $data['course_offering_id'] ===
            (int) $schedule->course_offering_id,
            422
        );

        DB::table('course_schedules')
            ->where('id', $id)
            ->update([
                'schedule_code' => $data['schedule_code'],
                'venue' => $data['venue'],
                'start_date' => $data['start_date'],
                'end_date' => $data['end_date'],
                'remarks' => $data['remarks'] ?? null,
                'updated_at' => now(),
            ]);

        DB::table('course_schedule_days')
            ->where('course_schedule_id', $id)
            ->delete();

        DB::table('schedule_resource_persons')
            ->where('course_schedule_id', $id)
            ->delete();

        DB::table('estimated_costs')
            ->where('course_schedule_id', $id)
            ->delete();

        getmsSaveScheduleDetails($id, $data);

        getmsScheduleAudit(
            $user,
            'update',
            'course_schedule',
            $id
        );

    }, 3);

    return redirect()
        ->route('schedules.index', [
            'offering' => $request->input('course_offering_id')
        ])
        ->with('message', 'Course schedule updated successfully.');

})->name('schedules.update');


/*
|--------------------------------------------------------------------------
| Cancel Course Schedule
|--------------------------------------------------------------------------
*/


Route::post('/course-schedules/{id}/cancel', function (
    Request $request,
    $id
) {

    $user = getmsSchedulingActor($request);

    $data = $request->validate([
        'reason' => 'required|string|max:2000',
    ]);

    $affectedCount = DB::transaction(
        function () use ($id, $data, $user) {

            $schedule = DB::table('course_schedules')
                ->where('id', $id)
                ->lockForUpdate()
                ->first();

            abort_unless($schedule, 404);

            abort_unless(
                $schedule->status === 'scheduled' &&
                ScheduleTiming::beforeStart($schedule->id),
                403
            );

            abort_if(
                getmsScheduleHasAttendance($schedule->id),
                422,
                'This schedule cannot be cancelled because attendance has been finalized.'
            );

            abort_if(

                getmsScheduleHasFinalizedCosts(
                    $schedule->id,
                    true
                ),

                422,

                'This schedule cannot be cancelled because its financial records have been finalized.'

            );


            /*
             * Find all active enrollments belonging
             * to this schedule.
             */

            $enrollments = DB::table('course_enrollments')
                ->where('course_schedule_id', $id)
                ->where('status', 'enrolled')
                ->orderBy('id')
                ->get();

            $affectedCount = 0;

            foreach ($enrollments as $record) {

                $requestRecord = DB::table(
                    'candidate_course_requests'
                )->find(
                    $record->candidate_course_request_id
                );

                abort_unless($requestRecord, 422);

                $registration = DB::table(
                    'candidate_registrations'
                )
                    ->where('id', $requestRecord->registration_id)
                    ->lockForUpdate()
                    ->first();

                abort_unless(
                    $registration &&
                    $registration->status === 'registered',
                    422,
                    'Invalid candidate registration.'
                );

                $courseRequest = DB::table(
                    'candidate_course_requests'
                )
                    ->where('id', $requestRecord->id)
                    ->lockForUpdate()
                    ->first();

                $enrollment = DB::table('course_enrollments')
                    ->where('id', $record->id)
                    ->lockForUpdate()
                    ->first();

                abort_unless(
                    $courseRequest &&
                    $courseRequest->status === 'enrolled' &&
                    $enrollment &&
                    $enrollment->status === 'enrolled',
                    422,
                    'Inconsistent enrollment status.'
                );

                getmsChangeEnrollmentStatus(
                    $enrollment,
                    'pool',
                    'Schedule cancelled: ' . $data['reason'],
                    $user
                );

                $affectedCount++;
            }

            /*
             * Cancel the schedule after moving all
             * active enrollments to Pool.
             */

            DB::table('course_schedules')
                ->where('id', $id)
                ->update([
                    'status' => 'cancelled',
                    'cancellation_reason' => $data['reason'],
                    'cancelled_by' => $user->id,
                    'cancelled_at' => now(),
                    'updated_at' => now(),
                ]);

            getmsScheduleAudit(
                $user,
                'cancel',
                'course_schedule',
                $id
            );

            return $affectedCount;

        },
        3
    );

    return back()->with(
        'message',
        'Course schedule cancelled successfully. ' .
        $affectedCount .
        ' candidate enrollment(s) moved to Pool.'
    );

})->name('schedules.cancel');


/*
|--------------------------------------------------------------------------
| Custom Cost Categories
|--------------------------------------------------------------------------
*/

Route::post('/cost-categories', function (Request $request) {

    $user = getmsSchedulingActor($request);

    $data = $request->validate([
        'name' => 'required|string|max:255|unique:cost_categories,name',
    ]);

    DB::transaction(function () use ($data, $user) {

        $id = DB::table('cost_categories')->insertGetId([
            'name' => $data['name'],
            'is_custom' => true,
            'active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        getmsScheduleAudit(
            $user,
            'create',
            'cost_category',
            $id
        );

    });

    return back()->with(
        'message',
        'Custom cost category created.'
    );

})->name('cost-categories.store');