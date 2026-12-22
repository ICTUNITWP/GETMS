<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Pagination\LengthAwarePaginator;
use App\Services\ReportExcelExporter;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Cache;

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

            'available' => true,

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

            'available' => true,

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

            'available' => true,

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

            'available' => true,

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

            'available' => true,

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

            'available' => true,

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

            'available' => true,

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
| Shared Report Pagination
|--------------------------------------------------------------------------
*/

function getmsReportPaginate(
    $query,
    int $perPage = 20,
    bool $exportAll = false
): LengthAwarePaginator {

    /*
     * Normal web report preview.
     */

    if (!$exportAll) {

        return $query

            ->paginate($perPage)

            ->withQueryString();

    }


    /*
     * Shared PDF and Excel export safety limit.
     *
     * Do not silently truncate report records.
     */

    $maximumExportRows = 5000;

    $total = (clone $query)
        ->getCountForPagination();


    abort_if(

        $total > $maximumExportRows,

        422,

        'This report contains too many records for '
        . 'a single export. Please narrow the '
        . 'selected filters and try again.'

    );


    /*
     * Retrieve all matching report rows.
     */

    $items = $query

        ->limit($maximumExportRows + 1)

        ->get();


    abort_if(

        $items->count() > $maximumExportRows,

        422,

        'The report exceeds the export limit. '
        . 'Please narrow the selected filters.'

    );


    /*
     * Preserve the paginator interface used
     * by the existing report Blade templates.
     */

    return new LengthAwarePaginator(

        $items,

        $items->count(),

        max(1, $items->count()),

        1,

        [
            'path' => request()->url(),
            'pageName' => 'page',
        ]

    );
}



/*
|--------------------------------------------------------------------------
| Candidate Registration Report
|--------------------------------------------------------------------------
*/

function getmsCandidateRegistrationReport(
    array $filters,
    bool $exportAll = false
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

        ->orderBy('cr.id');

    $rows = getmsReportPaginate($rows, 20, $exportAll);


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
    array $filters,
    bool $exportAll = false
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

        ->orderBy('ccr.id');

    $rows = getmsReportPaginate($rows, 20, $exportAll);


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
        ->when($exportAll, fn ($q) => $q->limit(20001))
        ->get();

    abort_if(
        $exportAll && $enrollmentHistory->count() > 20000,
        422,
        'Too much enrollment history for one export. Please narrow the filters.'
    );

    $enrollmentHistory = $enrollmentHistory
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
| Course Enrollment Report
|--------------------------------------------------------------------------
*/

function getmsCourseEnrollmentReport(
    array $filters,
    bool $exportAll = false
): array {

    $query = DB::table('course_enrollments as ce')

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
            'course_schedules as cs',
            'cs.id',
            '=',
            'ce.course_schedule_id'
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

        ->join(
            'users as u',
            'u.id',
            '=',
            'ce.enrolled_by'
        )

        ->whereColumn(
            'cs.course_offering_id',
            'ccr.course_offering_id'
        )

        ->whereColumn(
            'co.training_year_id',
            'cr.training_year_id'
        );


    /*
     * Apply shared report filters.
     */

    $query = getmsApplyReportFilters(

        $query,

        $filters,

        [

            'year' => 'cr.training_year_id',

            'course' => 'co.course_id',

            'office' => 'cr.office_id',

            'status' => 'ce.status',

            'date' => 'ce.enrolled_at',

        ]
    );


    /*
     * Overall enrollment statistics.
     */

    $summary = (clone $query)

        ->selectRaw('

            COUNT(*) as total_enrollments,

            COUNT(DISTINCT cr.candidate_id)
                as unique_candidates,

            COUNT(DISTINCT ccr.id)
                as unique_requests,

            COUNT(DISTINCT cs.id)
                as total_schedules

        ')

        ->first();


    /*
     * Status-wise enrollment statistics.
     */

    $statusCounts = (clone $query)

        ->select('ce.status')

        ->selectRaw('COUNT(*) as total')

        ->groupBy('ce.status')

        ->pluck('total', 'status');


    /*
     * Enrollment details.
     */

    $rows = $query

        ->select(

            'ce.id as enrollment_id',

            'ce.status as enrollment_status',

            'ce.enrolled_at',

            'ce.status_reason',

            'ce.status_changed_at',

            'ccr.id as request_id',

            'ccr.status as request_status',

            'cr.id as registration_id',

            'cr.name as candidate_name',

            'cr.designation',

            'cr.status as registration_status',

            'o.name as office_name',

            'ty.year',

            'c.name as course_name',

            'c.code as course_code',

            'cs.id as schedule_id',

            'cs.schedule_code',

            'cs.start_date',

            'cs.end_date',

            'cs.status as schedule_status',

            'u.name as enrolled_by_name'

        )

        ->orderByDesc('ce.enrolled_at')

        ->orderByDesc('ce.id');

    $rows = getmsReportPaginate($rows, 20, $exportAll);


    return [

        'summary' => $summary,

        'statusCounts' => $statusCounts,

        'rows' => $rows,

    ];
}



/*
|--------------------------------------------------------------------------
| Candidate Pool Report
|--------------------------------------------------------------------------
*/

function getmsCandidatePoolReport(
    array $filters,
    bool $exportAll = false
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
        )

        ->where(
            'cr.status',
            'registered'
        )

        ->where(
            'ty.year',
            '>=',
            now('Asia/Colombo')->year
        )

        ->whereIn('ccr.status', [
            'pending_enrollment',
            'pool'
        ]);


    /*
     * Apply shared report filters.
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
     * Overall pool statistics.
     */

    $summary = (clone $query)

        ->selectRaw('

            COUNT(*) as total_requests,

            COUNT(DISTINCT cr.candidate_id)
                as unique_candidates,

            COUNT(DISTINCT cr.id)
                as total_registrations,

            COUNT(DISTINCT co.id)
                as total_offerings

        ')

        ->first();


    /*
     * Status-wise statistics.
     */

    $statusCounts = (clone $query)

        ->select('ccr.status')

        ->selectRaw('COUNT(*) as total')

        ->groupBy('ccr.status')

        ->pluck('total', 'status');


    /*
     * Pool request details.
     */

    $query->select(

        'ccr.id as request_id',

        'ccr.status as request_status',

        'ccr.created_at as requested_at',

        'cr.id as registration_id',

        'cr.name as candidate_name',

        'cr.designation',

        'o.name as office_name',

        'o.code as office_code',

        'ty.year',

        'c.name as course_name',

        'c.code as course_code'

    );


    /*
     * Count previous enrollment attempts.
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
     * Paginate eligible course requests.
     */

    $rows = $query

        ->orderByDesc('ty.year')

        ->orderBy('ccr.created_at')

        ->orderBy('ccr.id');

    $rows = getmsReportPaginate($rows, 20, $exportAll);


    /*
     * Load previous enrollment attempts
     * for the current report page.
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

            'ce.status_reason',

            'ce.enrolled_at',

            'cs.schedule_code',

            'cs.start_date',

            'cs.end_date',

            'cs.status as schedule_status'

        )

        ->orderByDesc('ce.enrolled_at')

        ->orderByDesc('ce.id')
        ->when($exportAll, fn ($q) => $q->limit(20001))
        ->get();

    abort_if(
        $exportAll && $enrollmentHistory->count() > 20000,
        422,
        'Too much enrollment history for one export. Please narrow the filters.'
    );

    $enrollmentHistory = $enrollmentHistory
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
| Daily Attendance Report
|--------------------------------------------------------------------------
*/

function getmsAttendanceReport(
    array $filters,
    bool $exportAll = false
): array {
    $query = DB::table('attendance_records as ar')

        ->join(
            'attendance_sessions as ats',
            'ats.id',
            '=',
            'ar.attendance_session_id'
        )

        ->join(
            'course_schedule_days as csd',
            'csd.id',
            '=',
            'ats.course_schedule_day_id'
        )

        ->join(
            'course_schedules as cs',
            'cs.id',
            '=',
            'csd.course_schedule_id'
        )

        ->join(
            'course_enrollments as ce',
            'ce.id',
            '=',
            'ar.course_enrollment_id'
        )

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
            'cs.course_offering_id'
        )

        ->join(
            'courses as c',
            'c.id',
            '=',
            'co.course_id'
        )

        ->join(
            'training_years as ty',
            'ty.id',
            '=',
            'co.training_year_id'
        )

        ->join(
            'offices as o',
            'o.id',
            '=',
            'cr.office_id'
        )

        ->join(
            'users as u',
            'u.id',
            '=',
            'ats.finalized_by'
        )

        ->whereColumn(
            'ce.course_schedule_id',
            'cs.id'
        )

        ->whereColumn(
            'ccr.course_offering_id',
            'co.id'
        )

        ->whereColumn(
            'cr.training_year_id',
            'co.training_year_id'
        );


    /*
     * Apply year, course, office and date filters.
     *
     * Status is applied separately so that
     * attendance percentages remain meaningful.
     */

    $query = getmsApplyReportFilters(

        $query,

        $filters,

        [
            'year' => 'co.training_year_id',
            'course' => 'co.course_id',
            'office' => 'cr.office_id',
            'date' => 'csd.training_date',
        ]
    );


    /*
     * Calculate attendance statistics before
     * applying the Present/Absent status filter.
     */

    $summary = (clone $query)

        ->selectRaw("

            COUNT(*) as total_records,

            COUNT(DISTINCT cr.candidate_id)
                as unique_candidates,

            COUNT(DISTINCT ats.id)
                as total_sessions,

            COUNT(DISTINCT cs.id)
                as total_schedules,

            COALESCE(
                SUM(
                    CASE WHEN ar.status = 'present'
                    THEN 1 ELSE 0 END
                ),
                0
            ) as present_count,

            COALESCE(
                SUM(
                    CASE WHEN ar.status = 'absent'
                    THEN 1 ELSE 0 END
                ),
                0
            ) as absent_count

        ")

        ->first();


    $attendanceRate = $summary->total_records > 0

        ? round(
            (
                $summary->present_count
                / $summary->total_records
            ) * 100,
            2
        )

        : null;


    /*
     * Apply status filter to report rows.
     */

    if (!empty($filters['status'])) {

        $query->where(
            'ar.status',
            $filters['status']
        );
    }


    /*
     * Retrieve individual daily attendance records.
     */

    $rows = $query

        ->select(

            'ar.id as attendance_id',

            'ar.status as attendance_status',

            'ats.finalized_at',

            'u.name as finalized_by_name',

            'csd.day_number',

            'csd.training_date',

            'cs.id as schedule_id',

            'cs.schedule_code',

            'cs.status as schedule_status',

            'ce.status as enrollment_status',

            'cr.id as registration_id',

            'cr.name as candidate_name',

            'cr.designation',

            'cr.status as registration_status',

            'o.name as office_name',

            'o.code as office_code',

            'c.name as course_name',

            'c.code as course_code',

            'ty.year'

        )

        ->orderByDesc('csd.training_date')

        ->orderBy('cs.schedule_code')

        ->orderBy('cr.name')

        ->orderBy('ar.id');

    $rows = getmsReportPaginate($rows, 20, $exportAll);


    return [

        'summary' => $summary,

        'attendanceRate' => $attendanceRate,

        'rows' => $rows,

    ];
}



/*
|--------------------------------------------------------------------------
| Course Completion Report
|--------------------------------------------------------------------------
*/

function getmsCourseCompletionReport(
    array $filters,
    bool $exportAll = false
): array {

    /*
     * Enrollment statistics per schedule.
     */

    $enrollmentStats = DB::table(
        'course_enrollments as ce'
    )

        ->groupBy('ce.course_schedule_id')

        ->select('ce.course_schedule_id')

        ->selectRaw("

            COUNT(*) as total_enrollments,

            SUM(
                CASE WHEN ce.status = 'enrolled'
                THEN 1 ELSE 0 END
            ) as enrolled_count,

            SUM(
                CASE WHEN ce.status = 'completed'
                THEN 1 ELSE 0 END
            ) as completed_count,

            SUM(
                CASE WHEN ce.status = 'absent'
                THEN 1 ELSE 0 END
            ) as absent_count,

            SUM(
                CASE WHEN ce.status = 'pool'
                THEN 1 ELSE 0 END
            ) as pool_count,

            SUM(
                CASE WHEN ce.status = 'cancelled'
                THEN 1 ELSE 0 END
            ) as cancelled_count

        ");


    /*
     * Training day and finalized session counts.
     */

    $dayStats = DB::table(
        'course_schedule_days as csd'
    )

        ->leftJoin(
            'attendance_sessions as ats',
            'ats.course_schedule_day_id',
            '=',
            'csd.id'
        )

        ->groupBy('csd.course_schedule_id')

        ->select('csd.course_schedule_id')

        ->selectRaw('

            COUNT(csd.id) as total_days,

            COUNT(ats.id) as finalized_days

        ');


    /*
     * Main schedule report query.
     */

    $query = DB::table('course_schedules as cs')

        ->join(
            'course_offerings as co',
            'co.id',
            '=',
            'cs.course_offering_id'
        )

        ->join(
            'courses as c',
            'c.id',
            '=',
            'co.course_id'
        )

        ->join(
            'training_years as ty',
            'ty.id',
            '=',
            'co.training_year_id'
        )

        ->leftJoinSub(
            $enrollmentStats,
            'es',
            function ($join) {

                $join->on(
                    'es.course_schedule_id',
                    '=',
                    'cs.id'
                );
            }
        )

        ->leftJoinSub(
            $dayStats,
            'ds',
            function ($join) {

                $join->on(
                    'ds.course_schedule_id',
                    '=',
                    'cs.id'
                );
            }
        );


    /*
     * Apply report filters.
     */

    $query = getmsApplyReportFilters(

        $query,

        $filters,

        [

            'year' => 'co.training_year_id',

            'course' => 'co.course_id',

            'status' => 'cs.status',

            'date' => 'cs.start_date',

        ]
    );


    /*
     * Schedule and completion summary.
     */

    $summary = (clone $query)

        ->selectRaw("

            COUNT(*) as total_schedules,

            COUNT(DISTINCT co.course_id)
                as unique_courses,

            COALESCE(
                SUM(
                    CASE WHEN cs.status = 'scheduled'
                    THEN 1 ELSE 0 END
                ),
                0
            ) as scheduled_count,

            COALESCE(
                SUM(
                    CASE WHEN cs.status = 'completed'
                    THEN 1 ELSE 0 END
                ),
                0
            ) as completed_count,

            COALESCE(
                SUM(
                    CASE WHEN cs.status = 'cancelled'
                    THEN 1 ELSE 0 END
                ),
                0
            ) as cancelled_count,

            COALESCE(
                SUM(es.total_enrollments),
                0
            ) as total_enrollments,

            COALESCE(
                SUM(es.completed_count),
                0
            ) as completed_enrollments,

            COALESCE(
                SUM(es.absent_count),
                0
            ) as absent_enrollments,

            COALESCE(
                SUM(ds.total_days),
                0
            ) as total_training_days,

            COALESCE(
                SUM(ds.finalized_days),
                0
            ) as finalized_training_days

        ")

        ->first();


    /*
     * Schedule-level report records.
     */

    $rows = $query

        ->select(

            'cs.id as schedule_id',

            'cs.schedule_code',

            'cs.venue',

            'cs.start_date',

            'cs.end_date',

            'cs.status as schedule_status',

            'cs.cancellation_reason',

            'cs.cancelled_at',

            'c.name as course_name',

            'c.code as course_code',

            'ty.year'

        )

        ->selectRaw('

            COALESCE(es.total_enrollments, 0)
                as total_enrollments,

            COALESCE(es.enrolled_count, 0)
                as enrolled_count,

            COALESCE(es.completed_count, 0)
                as completed_count,

            COALESCE(es.absent_count, 0)
                as absent_count,

            COALESCE(es.pool_count, 0)
                as pool_count,

            COALESCE(es.cancelled_count, 0)
                as cancelled_count,

            COALESCE(ds.total_days, 0)
                as total_days,

            COALESCE(ds.finalized_days, 0)
                as finalized_days

        ')

        ->orderByDesc('cs.start_date')

        ->orderByDesc('cs.id');

    $rows = getmsReportPaginate($rows, 20, $exportAll);


    return [

        'summary' => $summary,

        'rows' => $rows,

    ];
}



/*
|--------------------------------------------------------------------------
| Financial & Cost Report
|--------------------------------------------------------------------------
*/

function getmsFinancialCostReport(
    array $filters,
    bool $exportAll = false
): array {

    /*
     * Reuse the existing Cost Management query.
     */

    $query = getmsCostScheduleQuery();


    /*
     * Apply shared report filters.
     */

    $query = getmsApplyReportFilters(
        $query,
        $filters,
        [
            'year' => 'co.training_year_id',
            'course' => 'co.course_id',
            'date' => 'cs.start_date',
        ]
    );


    /*
     * Financial finalization filter.
     */

    if (($filters['status'] ?? null) === 'finalized') {

        $query->whereNotNull('cf.id');

    } elseif (
        ($filters['status'] ?? null)
        === 'not_finalized'
    ) {

        $query->whereNull('cf.id');

    }


    /*
     * Use finalized snapshots when available.
     */

    $estimatedExpression =
        'COALESCE(
            cf.estimated_total,
            ec.estimated_total,
            0
        )';

    $actualExpression =
        'COALESCE(
            cf.actual_total,
            ac.actual_total,
            0
        )';

    $varianceExpression =
        "($actualExpression - $estimatedExpression)";


    /*
     * Financial summary for all matching schedules.
     *
     * Cancelled schedules remain visible,
     * but are excluded from operational totals.
     */

    $summary = (clone $query)

        ->selectRaw("

            COUNT(*) as total_schedules,

            COALESCE(SUM(
                CASE WHEN cs.status = 'cancelled'
                THEN 1 ELSE 0 END
            ), 0) as cancelled_count,

            COALESCE(SUM(
                CASE WHEN cs.status <> 'cancelled'
                THEN 1 ELSE 0 END
            ), 0) as operational_count,

            COALESCE(SUM(
                CASE WHEN cs.status <> 'cancelled'
                THEN $estimatedExpression
                ELSE 0 END
            ), 0) as estimated_total,

            COALESCE(SUM(
                CASE WHEN cs.status <> 'cancelled'
                THEN $actualExpression
                ELSE 0 END
            ), 0) as actual_total,

            COALESCE(SUM(
                CASE WHEN cs.status <> 'cancelled'
                    AND cf.id IS NOT NULL
                THEN 1 ELSE 0 END
            ), 0) as finalized_count,

            COALESCE(SUM(
                CASE WHEN cs.status <> 'cancelled'
                    AND cf.id IS NULL
                THEN 1 ELSE 0 END
            ), 0) as not_finalized_count,

            COALESCE(SUM(
                CASE WHEN cs.status <> 'cancelled'
                    AND cf.id IS NULL
                    AND COALESCE(ac.actual_count, 0) = 0
                THEN 1 ELSE 0 END
            ), 0) as not_entered_count,

            COALESCE(SUM(
                CASE WHEN cs.status <> 'cancelled'
                    AND cf.id IS NULL
                    AND COALESCE(ac.actual_count, 0) > 0
                THEN 1 ELSE 0 END
            ), 0) as provisional_count,

            COALESCE(SUM(
                CASE WHEN cs.status <> 'cancelled'
                    AND $actualExpression
                        > $estimatedExpression
                THEN 1 ELSE 0 END
            ), 0) as over_budget_count,

            COALESCE(SUM(
                CASE WHEN cs.status <> 'cancelled'
                    AND cf.id IS NOT NULL
                    AND cf.variance < 0
                THEN 1 ELSE 0 END
            ), 0) as finalized_under_budget_count,

            COALESCE(SUM(
                CASE WHEN cs.status <> 'cancelled'
                    AND cf.id IS NOT NULL
                    AND cf.variance > 0
                THEN 1 ELSE 0 END
            ), 0) as finalized_over_budget_count,

            COALESCE(SUM(
                CASE WHEN cs.status <> 'cancelled'
                    AND cf.id IS NOT NULL
                    AND cf.variance = 0
                THEN 1 ELSE 0 END
            ), 0) as finalized_on_budget_count,

            COALESCE(SUM(
                CASE WHEN cs.status <> 'cancelled'
                    AND cf.id IS NOT NULL
                THEN cf.estimated_total
                ELSE 0 END
            ), 0) as finalized_estimated_total,

            COALESCE(SUM(
                CASE WHEN cs.status <> 'cancelled'
                    AND cf.id IS NOT NULL
                THEN cf.actual_total
                ELSE 0 END
            ), 0) as finalized_actual_total,

            COALESCE(SUM(
                CASE WHEN cs.status <> 'cancelled'
                    AND cf.id IS NOT NULL
                THEN cf.variance
                ELSE 0 END
            ), 0) as finalized_variance

        ")

        ->first();


    /*
     * Identify schedules included in the
     * category-wise expenditure breakdown.
     */

    $categorySchedules = (clone $query)

        ->where('cs.status', '<>', 'cancelled')

        ->select('cs.id');


    /*
     * Aggregate estimated costs by category.
     */

    $estimatedCategories = DB::table(
        'estimated_costs as e'
    )

        ->whereIn(
            'e.course_schedule_id',
            clone $categorySchedules
        )

        ->groupBy('e.cost_category_id')

        ->select('e.cost_category_id')

        ->selectRaw('

            SUM(e.amount) as estimated_total,

            COUNT(*) as estimated_count

        ');


    /*
     * Aggregate actual costs by category.
     */

    $actualCategories = DB::table(
        'actual_costs as a'
    )

        ->whereIn(
            'a.course_schedule_id',
            clone $categorySchedules
        )

        ->groupBy('a.cost_category_id')

        ->select('a.cost_category_id')

        ->selectRaw('

            SUM(a.amount) as actual_total,

            COUNT(*) as actual_count

        ');


    /*
     * Category-wise financial breakdown.
     *
     * Include historical and custom categories.
     */

    $categories = DB::table(
        'cost_categories as cc'
    )

        ->leftJoinSub(
            $estimatedCategories,
            'ect',
            function ($join) {

                $join->on(
                    'ect.cost_category_id',
                    '=',
                    'cc.id'
                );
            }
        )

        ->leftJoinSub(
            $actualCategories,
            'act',
            function ($join) {

                $join->on(
                    'act.cost_category_id',
                    '=',
                    'cc.id'
                );
            }
        )

        ->where(function ($q) {

            $q->whereNotNull(
                'ect.cost_category_id'
            )

            ->orWhereNotNull(
                'act.cost_category_id'
            );

        })

        ->select(

            'cc.id',

            'cc.name',

            'cc.is_custom',

            'cc.active'

        )

        ->selectRaw('

            COALESCE(
                ect.estimated_total, 0
            ) as estimated_total,

            COALESCE(
                act.actual_total, 0
            ) as actual_total,

            COALESCE(
                ect.estimated_count, 0
            ) as estimated_count,

            COALESCE(
                act.actual_count, 0
            ) as actual_count,

            CASE
                WHEN act.actual_count IS NULL
                THEN NULL
                ELSE COALESCE(act.actual_total, 0)
                    - COALESCE(ect.estimated_total, 0)
            END as variance

        ')

        ->orderByDesc('actual_total')

        ->orderBy('cc.name')

        ->get();


    /*
     * Check finalized snapshot consistency.
     */

    $snapshotMismatchCount = (clone $query)

        ->whereNotNull('cf.id')

        ->where(function ($q) {

            $q->whereRaw('

                cf.estimated_total
                <> COALESCE(ec.estimated_total, 0)

            ')

            ->orWhereRaw('

                cf.actual_total
                <> COALESCE(ac.actual_total, 0)

            ');

        })

        ->count();


    /*
     * Schedule-wise financial report.
     */

    $rows = $query

        ->leftJoin(
            'users as fu',
            'fu.id',
            '=',
            'cf.finalized_by'
        )

        ->select(

            'cs.id as schedule_id',

            'cs.schedule_code',

            'cs.venue',

            'cs.start_date',

            'cs.end_date',

            'cs.status as schedule_status',

            'c.name as course_name',

            'c.code as course_code',

            'ty.year',

            'cf.id as finalization_id',

            'cf.finalized_at',

            'fu.name as finalized_by_name'

        )

        ->selectRaw("

            $estimatedExpression
                as estimated_total,

            $actualExpression
                as actual_total,

            CASE
                WHEN cf.id IS NULL
                    AND COALESCE(ac.actual_count, 0) = 0
                THEN NULL
                ELSE $varianceExpression
            END as variance,

            COALESCE(
                ec.estimated_count, 0
            ) as estimated_count,

            COALESCE(
                ac.actual_count, 0
            ) as actual_count,

            CASE
                WHEN cf.id IS NOT NULL
                THEN 'finalized'

                WHEN COALESCE(ac.actual_count, 0) = 0
                THEN 'not_entered'

                ELSE 'provisional'
            END as financial_status,

            CASE
                WHEN cf.id IS NULL
                    AND COALESCE(ac.actual_count, 0) = 0
                THEN 'not_entered'

                WHEN $varianceExpression > 0
                THEN 'over_budget'

                WHEN $varianceExpression < 0
                THEN 'below_budget'

                ELSE 'on_budget'
            END as budget_status

        ")

        ->orderByDesc('cs.start_date')

        ->orderByDesc('cs.id');

    $rows = getmsReportPaginate($rows, 20, $exportAll);


    return [

        'summary' => $summary,

        'categories' => $categories,

        'snapshotMismatchCount' =>
            $snapshotMismatchCount,

        'rows' => $rows,

    ];
}



/*
|--------------------------------------------------------------------------
| Shared Training Statistics Queries
|--------------------------------------------------------------------------
*/

function getmsStatisticsRegistrationQuery(
    array $filters
) {
    $query = DB::table('candidate_registrations as cr');

    $query = getmsApplyReportFilters(
        $query,
        $filters,
        [
            'year' => 'cr.training_year_id',
            'office' => 'cr.office_id',
        ]
    );

    /*
     * When a course is selected, count registrations
     * that contain a request for that course.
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

    return $query;
}


/*
|--------------------------------------------------------------------------
| Course Request Statistics Query
|--------------------------------------------------------------------------
*/

function getmsStatisticsRequestQuery(
    array $filters
) {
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

        ->whereColumn(
            'co.training_year_id',
            'cr.training_year_id'
        );

    return getmsApplyReportFilters(
        $query,
        $filters,
        [
            'year' => 'cr.training_year_id',
            'course' => 'co.course_id',
            'office' => 'cr.office_id',
        ]
    );
}


/*
|--------------------------------------------------------------------------
| Enrollment Statistics Query
|--------------------------------------------------------------------------
*/

function getmsStatisticsEnrollmentQuery(
    array $filters
) {
    return getmsStatisticsRequestQuery($filters)

        ->join(
            'course_enrollments as ce',
            'ce.candidate_course_request_id',
            '=',
            'ccr.id'
        )

        ->join(
            'course_schedules as cs',
            'cs.id',
            '=',
            'ce.course_schedule_id'
        )

        ->whereColumn(
            'cs.course_offering_id',
            'co.id'
        );
}


/*
|--------------------------------------------------------------------------
| Attendance Statistics Query
|--------------------------------------------------------------------------
*/

function getmsStatisticsAttendanceQuery(
    array $filters
) {
    return getmsStatisticsEnrollmentQuery($filters)

        ->join(
            'attendance_records as ar',
            'ar.course_enrollment_id',
            '=',
            'ce.id'
        )

        ->join(
            'attendance_sessions as ats',
            'ats.id',
            '=',
            'ar.attendance_session_id'
        )

        ->join(
            'course_schedule_days as csd',
            'csd.id',
            '=',
            'ats.course_schedule_day_id'
        )

        ->whereColumn(
            'csd.course_schedule_id',
            'cs.id'
        );
}


/*
|--------------------------------------------------------------------------
| Shared Attendance Rate
|--------------------------------------------------------------------------
*/

function getmsStatisticsAttendanceRate(
    $present,
    $total
): ?float {

    if ($total <= 0) {

        return null;

    }

    return round(
        ($present / $total) * 100,
        2
    );
}



/*
|--------------------------------------------------------------------------
| Office-wise Training Report
|--------------------------------------------------------------------------
*/

function getmsOfficeWiseReport(
    array $filters,
    bool $exportAll = false
): array {

    /*
     * Registration statistics per office.
     */

    $registrationStats =
        getmsStatisticsRegistrationQuery($filters)

        ->groupBy('cr.office_id')

        ->select('cr.office_id')

        ->selectRaw("

            COUNT(*) as total_registrations,

            SUM(
                CASE WHEN cr.status = 'registered'
                THEN 1 ELSE 0 END
            ) as registered_count,

            SUM(
                CASE WHEN cr.status = 'cancelled'
                THEN 1 ELSE 0 END
            ) as cancelled_registrations,

            COUNT(DISTINCT CASE
                WHEN cr.status = 'registered'
                THEN cr.candidate_id
            END) as unique_candidates

        ");


    /*
     * Requested course statistics per office.
     */

    $requestStats =
        getmsStatisticsRequestQuery($filters)

        ->groupBy('cr.office_id')

        ->select('cr.office_id')

        ->selectRaw("

            COUNT(*) as total_requests,

            SUM(
                CASE WHEN ccr.status = 'pending_enrollment'
                THEN 1 ELSE 0 END
            ) as pending_requests,

            SUM(
                CASE WHEN ccr.status = 'pool'
                THEN 1 ELSE 0 END
            ) as pool_requests,

            SUM(
                CASE WHEN ccr.status = 'completed'
                THEN 1 ELSE 0 END
            ) as completed_requests,

            SUM(
                CASE WHEN ccr.status = 'expired'
                THEN 1 ELSE 0 END
            ) as expired_requests

        ");


    /*
     * Enrollment statistics per office.
     */

    $enrollmentStats =
        getmsStatisticsEnrollmentQuery($filters)

        ->groupBy('cr.office_id')

        ->select('cr.office_id')

        ->selectRaw("

            COUNT(*) as total_enrollments,

            COUNT(DISTINCT cr.candidate_id)
                as enrolled_candidates,

            COUNT(DISTINCT CASE
                WHEN ce.status = 'completed'
                THEN cr.candidate_id
            END) as completed_candidates,

            SUM(
                CASE WHEN ce.status = 'enrolled'
                THEN 1 ELSE 0 END
            ) as enrolled_count,

            SUM(
                CASE WHEN ce.status = 'completed'
                THEN 1 ELSE 0 END
            ) as completed_count,

            SUM(
                CASE WHEN ce.status = 'absent'
                THEN 1 ELSE 0 END
            ) as absent_count,

            SUM(
                CASE WHEN ce.status = 'pool'
                THEN 1 ELSE 0 END
            ) as pool_count,

            SUM(
                CASE WHEN ce.status = 'cancelled'
                THEN 1 ELSE 0 END
            ) as cancelled_count

        ");


    /*
     * Attendance statistics per office.
     */

    $attendanceStats =
        getmsStatisticsAttendanceQuery($filters)

        ->groupBy('cr.office_id')

        ->select('cr.office_id')

        ->selectRaw("

            COUNT(*) as attendance_records,

            SUM(
                CASE WHEN ar.status = 'present'
                THEN 1 ELSE 0 END
            ) as present_count,

            SUM(
                CASE WHEN ar.status = 'absent'
                THEN 1 ELSE 0 END
            ) as absent_count

        ");


    /*
     * Combine independently aggregated results.
     */

    $query = DB::table('offices as o')

        ->leftJoinSub(
            $registrationStats,
            'rs',
            function ($join) {
                $join->on(
                    'rs.office_id',
                    '=',
                    'o.id'
                );
            }
        )

        ->leftJoinSub(
            $requestStats,
            'qs',
            function ($join) {
                $join->on(
                    'qs.office_id',
                    '=',
                    'o.id'
                );
            }
        )

        ->leftJoinSub(
            $enrollmentStats,
            'es',
            function ($join) {
                $join->on(
                    'es.office_id',
                    '=',
                    'o.id'
                );
            }
        )

        ->leftJoinSub(
            $attendanceStats,
            'ats',
            function ($join) {
                $join->on(
                    'ats.office_id',
                    '=',
                    'o.id'
                );
            }
        );


    /*
     * Apply office selection.
     */

    if (!empty($filters['office'])) {

        $query->where(
            'o.id',
            $filters['office']
        );

    }


    /*
     * Without a specific office selection,
     * show offices with matching registration records.
     *
     * A specifically selected office may display
     * zero activity.
     */

    if (empty($filters['office'])) {

        $query->whereNotNull('rs.office_id');

    }


    /*
     * Overall office statistics.
     */

    $summary = (clone $query)

        ->selectRaw('

            COUNT(*) as represented_offices,

            COALESCE(SUM(
                CASE WHEN COALESCE(rs.registered_count, 0) > 0
                THEN 1 ELSE 0 END
            ), 0) as registered_offices,

            COALESCE(SUM(
                CASE WHEN COALESCE(es.total_enrollments, 0) > 0
                THEN 1 ELSE 0 END
            ), 0) as participating_offices,

            COALESCE(SUM(rs.registered_count), 0)
                as registered_count,

            COALESCE(SUM(rs.cancelled_registrations), 0)
                as cancelled_registrations,

            COALESCE(SUM(qs.total_requests), 0)
                as total_requests,

            COALESCE(SUM(es.total_enrollments), 0)
                as total_enrollments,

            COALESCE(SUM(es.completed_count), 0)
                as completed_enrollments,

            COALESCE(SUM(ats.attendance_records), 0)
                as attendance_records,

            COALESCE(SUM(ats.present_count), 0)
                as present_count,

            COALESCE(SUM(ats.absent_count), 0)
                as absent_count

        ')

        ->first();


    /*
     * Count unique candidates globally.
     *
     * Do not sum office-level distinct counts,
     * because a candidate may belong to different
     * offices in different training years.
     */

    $uniqueCandidates =
        getmsStatisticsRegistrationQuery($filters)

        ->where('cr.status', 'registered')

        ->distinct()

        ->count('cr.candidate_id');


    $attendanceRate =
        getmsStatisticsAttendanceRate(

            $summary->present_count,

            $summary->attendance_records

        );


    /*
     * Office-level records.
     */

    $rows = $query

        ->select(

            'o.id as office_id',

            'o.name as office_name',

            'o.code as office_code',

            'o.active as office_active'

        )

        ->selectRaw('

            COALESCE(rs.total_registrations, 0)
                as total_registrations,

            COALESCE(rs.registered_count, 0)
                as registered_count,

            COALESCE(rs.cancelled_registrations, 0)
                as cancelled_registrations,

            COALESCE(rs.unique_candidates, 0)
                as unique_candidates,

            COALESCE(qs.total_requests, 0)
                as total_requests,

            COALESCE(qs.pending_requests, 0)
                as pending_requests,

            COALESCE(qs.pool_requests, 0)
                as pool_requests,

            COALESCE(qs.completed_requests, 0)
                as completed_requests,

            COALESCE(qs.expired_requests, 0)
                as expired_requests,

            COALESCE(es.total_enrollments, 0)
                as total_enrollments,

            COALESCE(es.enrolled_candidates, 0)
                as enrolled_candidates,

            COALESCE(es.completed_candidates, 0)
                as completed_candidates,

            COALESCE(es.enrolled_count, 0)
                as enrolled_count,

            COALESCE(es.completed_count, 0)
                as completed_count,

            COALESCE(es.absent_count, 0)
                as absent_enrollment_count,

            COALESCE(es.pool_count, 0)
                as pool_count,

            COALESCE(es.cancelled_count, 0)
                as cancelled_count,

            COALESCE(ats.attendance_records, 0)
                as attendance_records,

            COALESCE(ats.present_count, 0)
                as present_count,

            COALESCE(ats.absent_count, 0)
                as absent_attendance_count

        ')

        ->orderByDesc('completed_count')

        ->orderBy('o.name')

        ->orderBy('o.id');

    $rows = getmsReportPaginate($rows, 20, $exportAll);


    return [

        'summary' => $summary,

        'uniqueCandidates' => $uniqueCandidates,

        'attendanceRate' => $attendanceRate,

        'rows' => $rows,

    ];
}



/*
|--------------------------------------------------------------------------
| Annual Training Summary
|--------------------------------------------------------------------------
*/

function getmsAnnualSummaryReport(
    array $filters,
    bool $exportAll = false
): array {

    /*
     * Registration statistics by training year.
     */

    $registrationStats =
        getmsStatisticsRegistrationQuery($filters)

        ->groupBy('cr.training_year_id')

        ->select('cr.training_year_id')

        ->selectRaw("

            COUNT(*) as total_registrations,

            SUM(
                CASE WHEN cr.status = 'registered'
                THEN 1 ELSE 0 END
            ) as registered_count,

            SUM(
                CASE WHEN cr.status = 'cancelled'
                THEN 1 ELSE 0 END
            ) as cancelled_registrations,

            COUNT(DISTINCT CASE
                WHEN cr.status = 'registered'
                THEN cr.candidate_id
            END) as unique_candidates,

            COUNT(DISTINCT CASE
                WHEN cr.status = 'registered'
                THEN cr.office_id
            END) as registered_offices

        ");


    /*
     * Course request statistics by year.
     */

    $requestStats =
        getmsStatisticsRequestQuery($filters)

        ->groupBy('cr.training_year_id')

        ->select('cr.training_year_id')

        ->selectRaw("

            COUNT(*) as total_requests,

            SUM(
                CASE WHEN ccr.status = 'pending_enrollment'
                THEN 1 ELSE 0 END
            ) as pending_requests,

            SUM(
                CASE WHEN ccr.status = 'enrolled'
                THEN 1 ELSE 0 END
            ) as enrolled_requests,

            SUM(
                CASE WHEN ccr.status = 'pool'
                THEN 1 ELSE 0 END
            ) as pool_requests,

            SUM(
                CASE WHEN ccr.status = 'completed'
                THEN 1 ELSE 0 END
            ) as completed_requests,

            SUM(
                CASE WHEN ccr.status = 'absent'
                THEN 1 ELSE 0 END
            ) as absent_requests,

            SUM(
                CASE WHEN ccr.status = 'cancelled'
                THEN 1 ELSE 0 END
            ) as cancelled_requests,

            SUM(
                CASE WHEN ccr.status = 'expired'
                THEN 1 ELSE 0 END
            ) as expired_requests

        ");


    /*
     * Course offerings by training year.
     */

    $offeringStats = DB::table('course_offerings as co')

        ->groupBy('co.training_year_id')

        ->select('co.training_year_id')

        ->selectRaw('COUNT(*) as total_offerings');


    /*
     * Course schedules by training year.
     */

    $scheduleStats = DB::table('course_schedules as cs')

        ->join(
            'course_offerings as co',
            'co.id',
            '=',
            'cs.course_offering_id'
        )

        ->groupBy('co.training_year_id')

        ->select('co.training_year_id')

        ->selectRaw("

            COUNT(*) as total_schedules,

            SUM(
                CASE WHEN cs.status = 'scheduled'
                THEN 1 ELSE 0 END
            ) as scheduled_count,

            SUM(
                CASE WHEN cs.status = 'completed'
                THEN 1 ELSE 0 END
            ) as completed_schedules,

            SUM(
                CASE WHEN cs.status = 'cancelled'
                THEN 1 ELSE 0 END
            ) as cancelled_schedules

        ");


    /*
     * Enrollment statistics by training year.
     */

    $enrollmentStats =
        getmsStatisticsEnrollmentQuery($filters)

        ->groupBy('cr.training_year_id')

        ->select('cr.training_year_id')

        ->selectRaw("

            COUNT(*) as total_enrollments,

            COUNT(DISTINCT cr.candidate_id)
                as enrolled_candidates,

            COUNT(DISTINCT cr.office_id)
                as participating_offices,

            COUNT(DISTINCT CASE
                WHEN ce.status = 'completed'
                THEN cr.candidate_id
            END) as completed_candidates,

            SUM(
                CASE WHEN ce.status = 'enrolled'
                THEN 1 ELSE 0 END
            ) as enrolled_count,

            SUM(
                CASE WHEN ce.status = 'completed'
                THEN 1 ELSE 0 END
            ) as completed_enrollments,

            SUM(
                CASE WHEN ce.status = 'absent'
                THEN 1 ELSE 0 END
            ) as absent_enrollments,

            SUM(
                CASE WHEN ce.status = 'pool'
                THEN 1 ELSE 0 END
            ) as pool_enrollments,

            SUM(
                CASE WHEN ce.status = 'cancelled'
                THEN 1 ELSE 0 END
            ) as cancelled_enrollments

        ");


    /*
     * Attendance statistics by training year.
     */

    $attendanceStats =
        getmsStatisticsAttendanceQuery($filters)

        ->groupBy('cr.training_year_id')

        ->select('cr.training_year_id')

        ->selectRaw("

            COUNT(*) as attendance_records,

            SUM(
                CASE WHEN ar.status = 'present'
                THEN 1 ELSE 0 END
            ) as present_count,

            SUM(
                CASE WHEN ar.status = 'absent'
                THEN 1 ELSE 0 END
            ) as absent_count

        ");


    /*
     * Financial statistics by training year.
     *
     * Reuse the existing Cost Management query.
     * Cancelled schedules are excluded from
     * operational financial totals.
     */

    $financialStats = getmsCostScheduleQuery()

        ->where('cs.status', '<>', 'cancelled')

        ->groupBy('co.training_year_id')

        ->select('co.training_year_id')

        ->selectRaw('

            COALESCE(SUM(
                COALESCE(
                    cf.estimated_total,
                    ec.estimated_total,
                    0
                )
            ), 0) as estimated_total,

            COALESCE(SUM(
                COALESCE(
                    cf.actual_total,
                    ac.actual_total,
                    0
                )
            ), 0) as actual_total,

            COUNT(cf.id)
                as finalized_count,

            COUNT(*) - COUNT(cf.id)
                as not_finalized_count,

            COALESCE(SUM(
                cf.estimated_total
            ), 0) as finalized_estimated_total,

            COALESCE(SUM(
                cf.actual_total
            ), 0) as finalized_actual_total,

            COALESCE(SUM(
                cf.variance
            ), 0) as finalized_variance,

            COALESCE(SUM(
                CASE WHEN cf.id IS NULL
                    AND COALESCE(ac.actual_count, 0) = 0
                THEN 1 ELSE 0 END
            ), 0) as not_entered_count,

            COALESCE(SUM(
                CASE WHEN cf.id IS NOT NULL
                    AND (
                        cf.estimated_total
                            <> COALESCE(ec.estimated_total, 0)

                        OR cf.actual_total
                            <> COALESCE(ac.actual_total, 0)
                    )
                THEN 1 ELSE 0 END
            ), 0) as snapshot_mismatch_count

        ');


    /*
     * Main training year query.
     */

    $query = DB::table('training_years as ty');


    /*
     * Join one aggregate row per year
     * from each statistics query.
     */

    $statistics = [

        'rs' => $registrationStats,

        'qs' => $requestStats,

        'os' => $offeringStats,

        'ss' => $scheduleStats,

        'es' => $enrollmentStats,

        'ats' => $attendanceStats,

        'fs' => $financialStats,

    ];


    foreach ($statistics as $alias => $subquery) {

        $query->leftJoinSub(

            $subquery,

            $alias,

            function ($join) use ($alias) {

                $join->on(

                    $alias . '.training_year_id',

                    '=',

                    'ty.id'

                );

            }
        );
    }


    /*
     * Apply the selected training year.
     */

    if (!empty($filters['year'])) {

        $query->where(
            'ty.id',
            $filters['year']
        );

    }


    /*
     * Annual summary fields.
     */

    $query->select(

        'ty.id as training_year_id',

        'ty.year',

        'ty.registration_open'

    );


    $columns = [

        'rs' => [
            'total_registrations',
            'registered_count',
            'cancelled_registrations',
            'unique_candidates',
            'registered_offices',
        ],

        'qs' => [
            'total_requests',
            'pending_requests',
            'enrolled_requests',
            'pool_requests',
            'completed_requests',
            'absent_requests',
            'cancelled_requests',
            'expired_requests',
        ],

        'os' => [
            'total_offerings',
        ],

        'ss' => [
            'total_schedules',
            'scheduled_count',
            'completed_schedules',
            'cancelled_schedules',
        ],

        'es' => [
            'total_enrollments',
            'enrolled_candidates',
            'participating_offices',
            'completed_candidates',
            'enrolled_count',
            'completed_enrollments',
            'absent_enrollments',
            'pool_enrollments',
            'cancelled_enrollments',
        ],

        'ats' => [
            'attendance_records',
            'present_count',
            'absent_count',
        ],

        'fs' => [
            'estimated_total',
            'actual_total',
            'finalized_count',
            'not_finalized_count',
            'finalized_estimated_total',
            'finalized_actual_total',
            'finalized_variance',
            'not_entered_count',
            'snapshot_mismatch_count',
        ],

    ];


    foreach ($columns as $alias => $fields) {

        foreach ($fields as $field) {

            $query->selectRaw(

                "COALESCE(
                    {$alias}.{$field},
                    0
                ) as {$field}"

            );

        }
    }


    /*
     * Retrieve annual report rows.
     */

    $rows = $query

        ->orderByDesc('ty.year');

    $rows = getmsReportPaginate(
        $rows,
        5,
        $exportAll
    );


    return [

        'rows' => $rows,

    ];
}



/*
|--------------------------------------------------------------------------
| Shared Report Generator
|--------------------------------------------------------------------------
*/

function getmsGenerateReport(
    string $selectedReport,
    array $filters,
    bool $exportAll = false
): array {

    return match ($selectedReport) {

        'candidate-registration' =>

            getmsCandidateRegistrationReport(
                $filters,
                $exportAll
            ),

        'candidate-history' =>

            getmsCandidateHistoryReport(
                $filters,
                $exportAll
            ),

        'course-enrollment' =>

            getmsCourseEnrollmentReport(
                $filters,
                $exportAll
            ),

        'candidate-pool' =>

            getmsCandidatePoolReport(
                $filters,
                $exportAll
            ),

        'attendance' =>

            getmsAttendanceReport(
                $filters,
                $exportAll
            ),

        'course-completion' =>

            getmsCourseCompletionReport(
                $filters,
                $exportAll
            ),

        'financial-cost' =>

            getmsFinancialCostReport(
                $filters,
                $exportAll
            ),

        'office-wise' =>

            getmsOfficeWiseReport(
                $filters,
                $exportAll
            ),

        'annual-summary' =>

            getmsAnnualSummaryReport(
                $filters,
                $exportAll
            ),

        default => abort(
            404,
            'Report type not found.'
        ),

    };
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


    $selectedReport = $selection['report'] ?? null;


    /*
    |--------------------------------------------------------------------------
    | Reports Selection Dashboard
    |--------------------------------------------------------------------------
    */

    if ($selectedReport === null) {

        return response()
            ->view('reports.index', compact(
                'user',
                'reportTypes',
                'selectedReport'
            ))
            ->header('Cache-Control', 'no-store')
            ->header('Referrer-Policy', 'no-referrer');

    }


    /*
    |--------------------------------------------------------------------------
    | Individual Report Workspace
    |--------------------------------------------------------------------------
    */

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
        $reportData = getmsGenerateReport($selectedReport, $filters);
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


/*
|--------------------------------------------------------------------------
| Shared Report Export Helpers
|--------------------------------------------------------------------------
*/

function getmsReportFilterLabels(
    array $report,
    array $filters,
    array $options
): array {
    $labels = [];

    if ($filters['year'] !== null) {
        $labels['Training Year'] = (string) (
            $options['years']->firstWhere('id', $filters['year'])?->year
            ?? $filters['year']
        );
    }

    if ($filters['course'] !== null) {
        $course = $options['courses']->firstWhere('id', $filters['course']);
        $labels['Course'] = $course
            ? $course->code . ' - ' . $course->name
            : 'Course #' . $filters['course'];
    }

    if ($filters['office'] !== null) {
        $office = $options['offices']->firstWhere('id', $filters['office']);
        $labels['Office'] = $office
            ? $office->code . ' - ' . $office->name
            : 'Office #' . $filters['office'];
    }

    if ($filters['date_from'] !== null) {
        $labels['Date From'] = $filters['date_from'];
    }

    if ($filters['date_to'] !== null) {
        $labels['Date To'] = $filters['date_to'];
    }

    if ($filters['status'] !== null) {
        $labels['Status'] = $report['statuses'][$filters['status']];
    }

    return $labels;
}


function getmsCheckReportExportLimit($user): void
{
    $key = 'getms:report-export:user:' . $user->id;

    $maximumAttempts = 5;
    $decaySeconds = 60;

    $lock = Cache::lock($key . ':lock', 10);

    $acquired = $lock->get(function () use (
        $key,
        $maximumAttempts,
        $decaySeconds
    ) {

        if (RateLimiter::tooManyAttempts(
            $key,
            $maximumAttempts
        )) {

            $retryAfter = max(
                1,
                RateLimiter::availableIn($key)
            );

            abort(
                429,
                'Export limit reached. Please try again in '
                    . $retryAfter . ' seconds.',
                [
                    'Retry-After' => (string) $retryAfter,
                ]
            );
        }

        RateLimiter::increment(
            $key,
            $decaySeconds
        );

        return true;
    });

    abort_unless(
        $acquired,
        429,
        'Another export request is being processed. Please try again.',
        ['Retry-After' => '1']
    );
}


function getmsReportExportContext(Request $request): array
{
    $user = getmsReportActor($request);

    getmsCheckReportExportLimit($user);

    $reportTypes = getmsReportTypes();

    $validated = $request->validate([
        'report' => ['required', 'string', Rule::in(array_keys($reportTypes))],
    ]);

    $selectedReport = $validated['report'];
    $report = $reportTypes[$selectedReport];

    abort_unless($report['available'], 404);

    $filters = getmsValidateReportFilters($request, $report);

    $options = getmsReportFilterOptions();
    $filterLabels = getmsReportFilterLabels($report, $filters, $options);

    return compact('user', 'selectedReport', 'report', 'filters', 'filterLabels');
}

function getmsAuditReportExport(
    $user,
    string $format,
    string $report,
    array $filters
): void {
    DB::table('management_audits')->insert([
        'actor_id' => $user->id,
        'action' => 'export_' . $format,
        'entity' => 'report:' . $report,
        'entity_id' => $filters['year'] ?? 0,
        'created_at' => now(),
        'updated_at' => now(),
    ]);
}



/*
|--------------------------------------------------------------------------
| PDF Export
|--------------------------------------------------------------------------
*/

Route::post('/reports/export/pdf', function (Request $request) {
    $context = getmsReportExportContext($request);

    $reportData = getmsGenerateReport(
        $context['selectedReport'],
        $context['filters'],
        true
    );

    $generatedAt = now('Asia/Colombo');
    $reportTemplate = 'reports.partials.' . $context['selectedReport'];

    $pdf = Pdf::loadView('reports.pdf', array_merge($context, [
        'reportData' => $reportData,
        'generatedAt' => $generatedAt,
        'reportTemplate' => $reportTemplate,
        'isPdf' => true,
    ]))
        ->setPaper('a4', 'landscape')
        ->setOption([
            'isRemoteEnabled' => false,
            'isPhpEnabled' => false,
            'isJavascriptEnabled' => false,
        ]);

    $fileName = 'GETMS-' . $context['selectedReport']
        . '-' . $generatedAt->format('Ymd-His') . '.pdf';

    $response = $pdf->download($fileName);

    getmsAuditReportExport(
        $context['user'], 'pdf', $context['selectedReport'], $context['filters']
    );

    $response->headers->set('Cache-Control', 'private, no-store, max-age=0');
    $response->headers->set('Pragma', 'no-cache');
    $response->headers->set('X-Content-Type-Options', 'nosniff');
    $response->headers->set('Referrer-Policy', 'no-referrer');

    return $response;
})->middleware('throttle:30,1')->name('reports.export.pdf');

/*
|--------------------------------------------------------------------------
| Excel Export
|--------------------------------------------------------------------------
*/

Route::post('/reports/export/excel', function (Request $request) {
    $context = getmsReportExportContext($request);

    // Excel is enabled only when the companion service and dependency exist.
    abort_unless(
        class_exists(ReportExcelExporter::class) && class_exists(Xlsx::class),
        503,
        'Excel export is not installed.'
    );

    $reportData = getmsGenerateReport(
        $context['selectedReport'],
        $context['filters'],
        true
    );

    $generatedAt = now('Asia/Colombo');
    $spreadsheet = (new ReportExcelExporter())->build(
        $context['selectedReport'],
        $context['report']['title'],
        $reportData,
        $context['filterLabels'],
        $context['user']->name
    );

    $path = null;

    try {
        // This directory is outside public/ and covered by the existing gitignore.
        $directory = storage_path('app/private/report-exports');

        if (!is_dir($directory) && !mkdir($directory, 0700, true) && !is_dir($directory)) {
            throw new \RuntimeException('Unable to create private export directory.');
        }

        if (is_link($directory)) {
            throw new \RuntimeException(
                'Invalid private export directory.'
            );
        }

        $temporaryPath = $directory
            . DIRECTORY_SEPARATOR
            . 'getms_excel_'
            . bin2hex(random_bytes(16))
            . '.tmp';

        $handle = fopen($temporaryPath, 'xb');

        if ($handle === false) {
            throw new \RuntimeException(
                'Unable to create private export file.'
            );
        }

        $path = $temporaryPath;

        fclose($handle);

        $writer = new Xlsx($spreadsheet);
        $writer->setPreCalculateFormulas(false);
        $writer->save($path);

        getmsAuditReportExport(
            $context['user'], 'excel', $context['selectedReport'], $context['filters']
        );

        $fileName = 'GETMS-' . $context['selectedReport']
            . '-' . $generatedAt->format('Ymd-His') . '.xlsx';

        clearstatcache(true, $path);

        return response()->download($path, $fileName, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Cache-Control' => 'private, no-store, max-age=0',
            'Pragma' => 'no-cache',
            'X-Content-Type-Options' => 'nosniff',
            'Referrer-Policy' => 'no-referrer',
        ])->deleteFileAfterSend(true);
    } catch (\Throwable $exception) {
        if (is_string($path) && is_file($path)) {
            unlink($path);
        }

        throw $exception;
    } finally {
        $spreadsheet->disconnectWorksheets();
    }
})->middleware('throttle:30,1')->name('reports.export.excel');
