
<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/*
|--------------------------------------------------------------------------
| Reports Authorization
|--------------------------------------------------------------------------
*/

function getmsReportActor(Request $request)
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
| Report Type Configuration
|--------------------------------------------------------------------------
*/

function getmsReportTypes(): array
{
    return [

        'candidate-registration' => [

            'title' => 'Candidate Registration Report',

            'description' =>
                'Registered candidates, offices and annual registration information.',

            'filters' => [
                'year', 'course', 'office',
                'date_from', 'date_to', 'status'
            ],

            'statuses' => [
                'registered' => 'Registered',
                'cancelled' => 'Cancelled',
            ],

            'date_basis' => 'Registration date',

            'available' => true,

            'phase' => '07.2',

        ],

        'candidate-history' => [

            'title' => 'Candidate Training History',

            'description' =>
                'Historical training requests, enrollments and outcomes.',

            'filters' => [
                'year', 'course', 'office',
                'date_from', 'date_to', 'status'
            ],

            'statuses' => [
                'pending_enrollment' => 'Pending Enrollment',
                'enrolled' => 'Enrolled',
                'pool' => 'Pool',
                'absent' => 'Absent',
                'completed' => 'Completed',
                'cancelled' => 'Cancelled',
                'expired' => 'Expired',
            ],

            'date_basis' => 'Course request creation date',

            'available' => true,

            'phase' => '07.2',

        ],

        'course-enrollment' => [

            'title' => 'Course Enrollment Report',

            'description' =>
                'Course enrollments and enrollment outcomes by schedule and office.',

            'filters' => [
                'year', 'course', 'office',
                'date_from', 'date_to', 'status'
            ],

            'statuses' => [
                'enrolled' => 'Enrolled',
                'pool' => 'Pool',
                'absent' => 'Absent',
                'completed' => 'Completed',
                'cancelled' => 'Cancelled',
            ],

            'date_basis' => 'Enrollment date',

            'available' => false,

            'phase' => '07.3',

        ],

        'candidate-pool' => [

            'title' => 'Candidate Pool Report',

            'description' =>
                'Pending and pooled course requests awaiting enrollment.',

            'filters' => [
                'year', 'course', 'office',
                'date_from', 'date_to', 'status'
            ],

            'statuses' => [
                'pending_enrollment' => 'Pending Enrollment',
                'pool' => 'Pool',
            ],

            'date_basis' => 'Course request creation date',

            'available' => false,

            'phase' => '07.3',

        ],

        'attendance' => [

            'title' => 'Attendance Report',

            'description' =>
                'Daily training attendance and candidate participation.',

            'filters' => [
                'year', 'course', 'office',
                'date_from', 'date_to', 'status'
            ],

            'statuses' => [
                'present' => 'Present',
                'absent' => 'Absent',
            ],

            'date_basis' => 'Training day date',

            'available' => false,

            'phase' => '07.4',

        ],

        'course-completion' => [

            'title' => 'Course Completion Report',

            'description' =>
                'Scheduled, completed and cancelled training programmes.',

            'filters' => [
                'year', 'course',
                'date_from', 'date_to', 'status'
            ],

            'statuses' => [
                'scheduled' => 'Scheduled',
                'completed' => 'Completed',
                'cancelled' => 'Cancelled',
            ],

            'date_basis' => 'Schedule start date',

            'available' => false,

            'phase' => '07.4',

        ],

        'financial-cost' => [

            'title' => 'Financial & Cost Report',

            'description' =>
                'Estimated expenditure, actual expenditure, variance and financial finalization.',

            'filters' => [
                'year', 'course',
                'date_from', 'date_to', 'status'
            ],

            'statuses' => [
                'not_finalized' => 'Not Finalized',
                'finalized' => 'Finalized',
            ],

            'date_basis' => 'Schedule start date',

            'available' => false,

            'phase' => '07.5',

        ],

        'office-wise' => [

            'title' => 'Office-wise Training Report',

            'description' =>
                'Candidate registrations, training participation and outcomes by office.',

            'filters' => [
                'year', 'course', 'office'
            ],

            'statuses' => [],

            'date_basis' => 'Not applicable',

            'available' => false,

            'phase' => '07.6',

        ],

        'annual-summary' => [

            'title' => 'Annual Training Summary',

            'description' =>
                'Annual registrations, enrollments, attendance, courses and expenditure.',

            'filters' => [
                'year'
            ],

            'statuses' => [],

            'date_basis' => 'Training year',

            'available' => false,

            'phase' => '07.6',

        ],

    ];
}


/*
|--------------------------------------------------------------------------
| Shared Report Filter Options
|--------------------------------------------------------------------------
*/

function getmsReportFilterOptions(): array
{
    return [

        'years' => DB::table('training_years')

            ->select(
                'id',
                'year',
                'registration_open'
            )

            ->orderByDesc('year')

            ->get(),

        'courses' => DB::table('courses')

            ->select(
                'id',
                'code',
                'name',
                'active'
            )

            ->orderBy('name')

            ->get(),

        'offices' => DB::table('offices')

            ->select(
                'id',
                'code',
                'name',
                'active'
            )

            ->orderBy('name')

            ->get(),

    ];
}


/*
|--------------------------------------------------------------------------
| Shared Report Filter Validation
|--------------------------------------------------------------------------
*/

function getmsValidateReportFilters(
    Request $request,
    array $report
): array {

    $allowed = $report['filters'];

    $rules = [

        'year' => in_array('year', $allowed, true)

            ? [
                'nullable',
                'integer',
                'exists:training_years,id'
            ]

            : ['prohibited'],


        'course' => in_array('course', $allowed, true)

            ? [
                'nullable',
                'integer',
                'exists:courses,id'
            ]

            : ['prohibited'],


        'office' => in_array('office', $allowed, true)

            ? [
                'nullable',
                'integer',
                'exists:offices,id'
            ]

            : ['prohibited'],


        'date_from' => in_array('date_from', $allowed, true)

            ? [
                'nullable',
                'date_format:Y-m-d'
            ]

            : ['prohibited'],


        'date_to' => in_array('date_to', $allowed, true)

            ? [
                'nullable',
                'date_format:Y-m-d'
            ]

            : ['prohibited'],


        'status' => in_array('status', $allowed, true)

            ? [
                'nullable',
                'string',
                Rule::in(
                    array_keys($report['statuses'])
                )
            ]

            : ['prohibited'],

    ];


    $validated = $request->validate($rules);


    /*
     * Validate chronological date order.
     */

    if (
        !empty($validated['date_from']) &&
        !empty($validated['date_to']) &&
        $validated['date_from'] > $validated['date_to']
    ) {

        throw ValidationException::withMessages([

            'date_to' =>
                'The end date must be on or after the start date.',

        ]);
    }


    /*
     * A selected course must have an offering
     * in the selected training year.
     */

    if (
        !empty($validated['year']) &&
        !empty($validated['course'])
    ) {

        $offeringExists = DB::table('course_offerings')

            ->where(
                'training_year_id',
                $validated['year']
            )

            ->where(
                'course_id',
                $validated['course']
            )

            ->exists();

        if (!$offeringExists) {

            throw ValidationException::withMessages([

                'course' =>
                    'The selected course is not offered in the selected training year.',

            ]);
        }
    }


    /*
     * Return a consistent filter structure
     * for all report types.
     */

    return [

        'year' => !empty($validated['year'])

            ? (int) $validated['year']

            : null,


        'course' => !empty($validated['course'])

            ? (int) $validated['course']

            : null,


        'office' => !empty($validated['office'])

            ? (int) $validated['office']

            : null,


        'date_from' =>
            $validated['date_from'] ?? null,


        'date_to' =>
            $validated['date_to'] ?? null,


        'status' =>
            $validated['status'] ?? null,

    ];
}


/*
|--------------------------------------------------------------------------
| Shared Report Query Filtering
|--------------------------------------------------------------------------
*/

function getmsApplyReportFilters(
    $query,
    array $filters,
    array $columns
) {

    /*
     * Column names must be supplied by trusted
     * server-side report definitions.
     *
     * Never use request input as a column name.
     */

    foreach (['year', 'course', 'office', 'status'] as $key) {

        if (
            isset($columns[$key]) &&
            isset($filters[$key])
        ) {

            $query->where(
                $columns[$key],
                $filters[$key]
            );
        }
    }


    if (isset($columns['date'])) {

        if (!empty($filters['date_from'])) {

            $query->whereDate(

                $columns['date'],

                '>=',

                $filters['date_from']
            );
        }

        if (!empty($filters['date_to'])) {

            $query->whereDate(

                $columns['date'],

                '<=',

                $filters['date_to']
            );
        }
    }

    return $query;
}



/*
|--------------------------------------------------------------------------
| Candidate Registration Report
|--------------------------------------------------------------------------
*/

function getmsCandidateRegistrationReport(
    array $filters
): array {

    $query = DB::table('candidate_registrations as cr')

        ->join(
            'offices as o',
            'o.id',
            '=',
            'cr.office_id'
        )

        ->join(
            'training_years as ty',
            'ty.id',
            '=',
            'cr.training_year_id'
        )

        ->join(
            'users as u',
            'u.id',
            '=',
            'cr.registered_by'
        );


    /*
     * Apply common report filters.
     */

    $query = getmsApplyReportFilters(

        $query,

        $filters,

        [

            'year' => 'cr.training_year_id',

            'office' => 'cr.office_id',

            'status' => 'cr.status',

            'date' => 'cr.created_at',

        ]
    );


    /*
     * Filter candidates by requested course.
     *
     * Use WHERE EXISTS to avoid duplicate
     * candidate registration records.
     */

    if (!empty($filters['course'])) {

        $query->whereExists(function ($q) use ($filters) {

            $q->selectRaw('1')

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

                ->whereColumn(
                    'co.training_year_id',
                    'cr.training_year_id'
                )

                ->where(
                    'co.course_id',
                    $filters['course']
                );

        });
    }


    /*
     * Summary statistics.
     */

    $summary = (clone $query)

        ->selectRaw('

            COUNT(*) as total_registrations,

            COUNT(DISTINCT cr.candidate_id)
                as unique_candidates,

            COALESCE(
                SUM(
                    CASE WHEN cr.status = "registered"
                    THEN 1 ELSE 0 END
                ),
                0
            ) as registered_count,

            COALESCE(
                SUM(
                    CASE WHEN cr.status = "cancelled"
                    THEN 1 ELSE 0 END
                ),
                0
            ) as cancelled_count

        ')

        ->first();


    /*
     * Select registration details.
     */

    $query->select(

        'cr.id',

        'cr.name',

        'cr.designation',

        'cr.department',

        'cr.status',

        'cr.created_at',

        'o.name as office_name',

        'o.code as office_code',

        'ty.year',

        'u.name as registered_by_name'

    );


    /*
     * Count all requested courses belonging
     * to each annual registration.
     */

    $query->selectSub(function ($q) {

        $q->from('candidate_course_requests as ccr')

            ->selectRaw('COUNT(*)')

            ->whereColumn(
                'ccr.registration_id',
                'cr.id'
            );

    }, 'requested_count');


    /*
     * Count completed course requests.
     */

    $query->selectSub(function ($q) {

        $q->from('candidate_course_requests as ccr')

            ->selectRaw('COUNT(*)')

            ->whereColumn(
                'ccr.registration_id',
                'cr.id'
            )

            ->where(
                'ccr.status',
                'completed'
            );

    }, 'completed_count');


    /*
     * Paginate report records.
     */

    $rows = $query

        ->orderByDesc('ty.year')

        ->orderBy('cr.name')

        ->orderBy('cr.id')

        ->paginate(20)

        ->withQueryString();


    return [

        'summary' => $summary,

        'rows' => $rows,

    ];
}



/*
|--------------------------------------------------------------------------
| Candidate Training History Report
|--------------------------------------------------------------------------
*/

function getmsCandidateHistoryReport(
    array $filters
): array {

    $query = DB::table('candidate_course_requests as ccr')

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

        ->join(
            'offices as o',
            'o.id',
            '=',
            'cr.office_id'
        )

        ->join(
            'training_years as ty',
            'ty.id',
            '=',
            'cr.training_year_id'
        )

        ->whereColumn(
            'co.training_year_id',
            'cr.training_year_id'
        );


    /*
     * Apply report filters.
     */

    $query = getmsApplyReportFilters(

        $query,

        $filters,

        [

            'year' => 'cr.training_year_id',

            'course' => 'co.course_id',

            'office' => 'cr.office_id',

            'status' => 'ccr.status',

            'date' => 'ccr.created_at',

        ]
    );


    /*
     * Overall summary.
     */

    $summary = (clone $query)

        ->selectRaw('

            COUNT(*) as total_requests,

            COUNT(DISTINCT cr.candidate_id)
                as unique_candidates

        ')

        ->first();


    /*
     * Status-wise summary.
     */

    $statusCounts = (clone $query)

        ->select('ccr.status')

        ->selectRaw('COUNT(*) as total')

        ->groupBy('ccr.status')

        ->pluck('total', 'status');


    /*
     * Course request details.
     */

    $query->select(

        'ccr.id as request_id',

        'ccr.status as request_status',

        'ccr.created_at as requested_at',

        'cr.id as registration_id',

        'cr.name as candidate_name',

        'cr.designation',

        'cr.status as registration_status',

        'o.name as office_name',

        'ty.year',

        'c.code as course_code',

        'c.name as course_name'

    );


    /*
     * Count historical enrollment attempts.
     */

    $query->selectSub(function ($q) {

        $q->from('course_enrollments as ce')

            ->selectRaw('COUNT(*)')

            ->whereColumn(
                'ce.candidate_course_request_id',
                'ccr.id'
            );

    }, 'enrollment_count');


    /*
     * Paginate course request records.
     */

    $rows = $query

        ->orderByDesc('ty.year')

        ->orderBy('cr.name')

        ->orderBy('c.name')

        ->orderBy('ccr.id')

        ->paginate(20)

        ->withQueryString();


    /*
     * Load enrollment history for the
     * requests displayed on the current page.
     */

    $requestIds = $rows

        ->getCollection()

        ->pluck('request_id')

        ->all();


    $enrollmentHistory = DB::table('course_enrollments as ce')

        ->join(
            'course_schedules as cs',
            'cs.id',
            '=',
            'ce.course_schedule_id'
        )

        ->whereIn(
            'ce.candidate_course_request_id',
            $requestIds
        )

        ->select(

            'ce.id',

            'ce.candidate_course_request_id',

            'ce.status',

            'ce.enrolled_at',

            'cs.schedule_code',

            'cs.start_date',

            'cs.end_date',

            'cs.status as schedule_status'

        )

        ->orderByDesc('ce.enrolled_at')

        ->orderByDesc('ce.id')

        ->get()

        ->groupBy('candidate_course_request_id');


    return [

        'summary' => $summary,

        'statusCounts' => $statusCounts,

        'rows' => $rows,

        'enrollmentHistory' => $enrollmentHistory,

    ];
}


/*
|--------------------------------------------------------------------------
| Reports Dashboard
|--------------------------------------------------------------------------
*/

Route::get('/reports', function (Request $request) {

    $user = getmsReportActor($request);

    $reportTypes = getmsReportTypes();


    $selection = $request->validate([

        'report' => [

            'nullable',

            'string',

            Rule::in(
                array_keys($reportTypes)
            ),

        ],

    ]);


    $selectedReport =

        $selection['report']

        ?? 'candidate-registration';


    $report = $reportTypes[$selectedReport];


    $filters = getmsValidateReportFilters(
        $request,
        $report
    );


    $options = getmsReportFilterOptions();


    $years = $options['years'];

    $courses = $options['courses'];

    $offices = $options['offices'];


    $activeFilterCount = count(

        array_filter(

            $filters,

            fn ($value) =>
                $value !== null &&
                $value !== ''

        )
    );


    /*
    |--------------------------------------------------------------------------
    | Generate Selected Report
    |--------------------------------------------------------------------------
    */

    $reportData = null;

    if ($report['available']) {

        $reportData = match ($selectedReport) {

            'candidate-registration' =>
                getmsCandidateRegistrationReport(
                    $filters
                ),

            'candidate-history' =>
                getmsCandidateHistoryReport(
                    $filters
                ),

            default => null,

        };
    }


    return response()

        ->view('reports.index', compact(

            'user',

            'reportTypes',

            'selectedReport',

            'report',

            'filters',

            'years',

            'courses',

            'offices',

            'activeFilterCount',

            'reportData'

        ))

        ->header(
            'Cache-Control',
            'no-store'
        )

        ->header(
            'Referrer-Policy',
            'no-referrer'
        );


})->name('reports.index');
