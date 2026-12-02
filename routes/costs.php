
<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;

/*
|--------------------------------------------------------------------------
| Cost Management Authorization
|--------------------------------------------------------------------------
*/

function getmsCostActor(Request $request)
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
| Base Schedule Cost Query
|--------------------------------------------------------------------------
*/

function getmsCostScheduleQuery()
{
    /*
     * Aggregate estimated and actual costs separately
     * to prevent duplicated totals caused by joins.
     */

    $estimated = DB::table('estimated_costs')
        ->selectRaw('
            course_schedule_id,
            SUM(amount) as estimated_total,
            COUNT(*) as estimated_count
        ')
        ->groupBy('course_schedule_id');

    $actual = DB::table('actual_costs')
        ->selectRaw('
            course_schedule_id,
            SUM(amount) as actual_total,
            COUNT(*) as actual_count
        ')
        ->groupBy('course_schedule_id');

    return DB::table('course_schedules as cs')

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
            $estimated,
            'ec',
            function ($join) {

                $join->on(
                    'ec.course_schedule_id',
                    '=',
                    'cs.id'
                );
            }
        )

        ->leftJoinSub(
            $actual,
            'ac',
            function ($join) {

                $join->on(
                    'ac.course_schedule_id',
                    '=',
                    'cs.id'
                );
            }
        )

        ->leftJoin(
            'cost_finalizations as cf',
            'cf.course_schedule_id',
            '=',
            'cs.id'
        );
}


/*
|--------------------------------------------------------------------------
| Cost Management Dashboard
|--------------------------------------------------------------------------
*/

Route::get('/cost-management', function (
    Request $request
) {

    $user = getmsCostActor($request);

    $filters = $request->validate([

        'year' =>
            'nullable|integer|exists:training_years,id',

        'course' =>
            'nullable|integer|exists:courses,id',

        'search' =>
            'nullable|string|max:255',

        'status' =>
            'nullable|in:pending,finalized',

        'schedule_status' =>
            'nullable|in:scheduled,completed,cancelled',

    ]);

    $years = DB::table('training_years')
        ->orderByDesc('year')
        ->get();

    $courses = DB::table('courses')
        ->orderBy('name')
        ->get();

    $query = getmsCostScheduleQuery();

    /*
     * Training year filter.
     */

    if (!empty($filters['year'])) {

        $query->where(
            'ty.id',
            $filters['year']
        );
    }

    /*
     * Course filter.
     */

    if (!empty($filters['course'])) {

        $query->where(
            'c.id',
            $filters['course']
        );
    }

    /*
     * Search by schedule code, course or venue.
     */

    if (!empty($filters['search'])) {

        $search = trim($filters['search']);

        $query->where(function ($q) use ($search) {

            $q->where(
                'cs.schedule_code',
                'like',
                '%' . $search . '%'
            )

            ->orWhere(
                'c.name',
                'like',
                '%' . $search . '%'
            )

            ->orWhere(
                'cs.venue',
                'like',
                '%' . $search . '%'
            );
        });
    }

    /*
     * Financial finalization status.
     */

    if (($filters['status'] ?? '') === 'pending') {

        $query->whereNull('cf.id');

    } elseif (
        ($filters['status'] ?? '') === 'finalized'
    ) {

        $query->whereNotNull('cf.id');
    }

    /*
     * Course schedule status.
     */

    if (!empty($filters['schedule_status'])) {

        $query->where(
            'cs.status',
            $filters['schedule_status']
        );
    }

    /*
     * Finalized schedules use saved financial totals.
     * Other schedules use currently recorded totals.
     */

    $estimatedExpression = '
        COALESCE(
            cf.estimated_total,
            ec.estimated_total,
            0
        )
    ';

    $actualExpression = '
        COALESCE(
            cf.actual_total,
            ac.actual_total,
            0
        )
    ';

    /*
     * Dashboard summary.
     */

    $summary = (clone $query)

        ->selectRaw("
            COUNT(*) as total_schedules,

            COALESCE(
                SUM($estimatedExpression),
                0
            ) as estimated_total,

            COALESCE(
                SUM($actualExpression),
                0
            ) as actual_total,

            COALESCE(
                SUM(
                    $actualExpression -
                    $estimatedExpression
                ),
                0
            ) as variance,

            COUNT(cf.id) as finalized_count,

            COUNT(*) - COUNT(cf.id)
                as pending_count,

            COALESCE(
                SUM(
                    CASE
                        WHEN cf.id IS NULL
                        AND COALESCE(ac.actual_count, 0) = 0
                        THEN 1
                        ELSE 0
                    END
                ),
                0
            ) as not_entered_count
        ")

        ->first();

    /*
     * Paginated schedule list.
     */

    $schedules = $query

        ->select(
            'cs.*',
            'c.name as course_name',
            'c.code as course_code',
            'ty.year',
            'cf.id as finalization_id',
            'cf.finalized_at'
        )

        ->selectRaw("
            $estimatedExpression as estimated_total,

            $actualExpression as actual_total,

            (
                $actualExpression -
                $estimatedExpression
            ) as variance,

            COALESCE(
                ec.estimated_count,
                0
            ) as estimated_count,

            COALESCE(
                ac.actual_count,
                0
            ) as actual_count
        ")

        ->orderByDesc('cs.start_date')
        ->orderByDesc('cs.id')
        ->paginate(20)
        ->withQueryString();

    return response()

        ->view('costs.index', compact(
            'user',
            'years',
            'courses',
            'schedules',
            'summary'
        ))

        ->header(
            'Cache-Control',
            'no-store'
        );

})->name('costs.index');


/*
|--------------------------------------------------------------------------
| Individual Schedule Cost Details
|--------------------------------------------------------------------------
*/

Route::get('/cost-management/{id}', function (
    Request $request,
    $id
) {

    $user = getmsCostActor($request);

    $schedule = getmsCostScheduleQuery()

        ->where('cs.id', $id)

        ->select(
            'cs.*',
            'c.name as course_name',
            'c.code as course_code',
            'ty.year'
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

            (
                COALESCE(
                    cf.actual_total,
                    ac.actual_total,
                    0
                )
                -
                COALESCE(
                    cf.estimated_total,
                    ec.estimated_total,
                    0
                )
            ) as variance,

            COALESCE(
                ac.actual_count,
                0
            ) as actual_count
        ')

        ->first();

    abort_unless($schedule, 404);

    /*
     * Retrieve categories that contain either
     * estimated or actual expenditure.
     *
     * Historical inactive categories remain visible.
     */

    $costItems = DB::table('cost_categories as cc')

        ->leftJoin(
            'estimated_costs as ec',
            function ($join) use ($id) {

                $join->on(
                    'ec.cost_category_id',
                    '=',
                    'cc.id'
                )

                ->where(
                    'ec.course_schedule_id',
                    '=',
                    $id
                );
            }
        )

        ->leftJoin(
            'actual_costs as ac',
            function ($join) use ($id) {

                $join->on(
                    'ac.cost_category_id',
                    '=',
                    'cc.id'
                )

                ->where(
                    'ac.course_schedule_id',
                    '=',
                    $id
                );
            }
        )

        ->where(function ($q) {

            $q->whereNotNull('ec.id')
                ->orWhereNotNull('ac.id');
        })

        ->select(
            'cc.id',
            'cc.name',
            'cc.is_custom',
            'cc.active',
            'ec.id as estimated_id',
            'ac.id as actual_id',
            'ac.amount as actual_amount',
            'ac.updated_at as actual_updated_at'
        )

        ->selectRaw('
            COALESCE(
                ec.amount,
                0
            ) as estimated_amount,

            CASE
                WHEN ac.id IS NULL THEN NULL
                ELSE ac.amount - COALESCE(ec.amount, 0)
            END as variance
        ')

        ->orderBy('cc.name')
        ->get();

    /*
     * Retrieve financial finalization metadata.
     */

    $finalization = DB::table(
        'cost_finalizations as cf'
    )

        ->join(
            'users as u',
            'u.id',
            '=',
            'cf.finalized_by'
        )

        ->where(
            'cf.course_schedule_id',
            $id
        )

        ->select(
            'cf.*',
            'u.name as finalized_by_name'
        )

        ->first();

    $today = now('Asia/Colombo')->toDateString();

    /*
     * Actual cost entry eligibility.
     * Saving functionality will be added in Phase 06.3.
     */

    $canEnterActualCosts =
        !$finalization &&
        in_array(
            $schedule->status,
            ['scheduled', 'completed'],
            true
        ) &&
        $schedule->start_date <= $today;

    return response()

        ->view('costs.show', compact(
            'user',
            'schedule',
            'costItems',
            'finalization',
            'canEnterActualCosts',
            'today'
        ))

        ->header(
            'Cache-Control',
            'no-store'
        );

})->whereNumber('id')
  ->name('costs.show');
