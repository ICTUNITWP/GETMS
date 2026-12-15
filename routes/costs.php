<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use App\Support\ScheduleTiming;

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
| Schedule Financial Comparison
|--------------------------------------------------------------------------
*/

function getmsCostComparison($scheduleId): object
{
    /*
     * Match estimated categories with their
     * corresponding actual cost records.
     */

    $estimatedItems = DB::table('estimated_costs as ec')

        ->leftJoin(
            'actual_costs as ac',
            function ($join) {

                $join->on(
                    'ac.course_schedule_id',
                    '=',
                    'ec.course_schedule_id'
                )

                ->on(
                    'ac.cost_category_id',
                    '=',
                    'ec.cost_category_id'
                );
            }
        )

        ->where(
            'ec.course_schedule_id',
            $scheduleId
        )

        ->selectRaw('

            COUNT(ec.id)
                as estimated_categories,

            COUNT(ac.id)
                as recorded_categories,

            COUNT(ec.id) - COUNT(ac.id)
                as missing_categories,

            COALESCE(
                SUM(
                    CASE
                        WHEN ac.id IS NULL
                        THEN ec.amount
                        ELSE 0
                    END
                ),
                0
            ) as pending_estimated_total

        ')

        ->first();


    /*
     * Actual expenditure without an
     * estimated cost record.
     */

    $unplannedItems = DB::table('actual_costs as ac')

        ->leftJoin(
            'estimated_costs as ec',
            function ($join) {

                $join->on(
                    'ec.course_schedule_id',
                    '=',
                    'ac.course_schedule_id'
                )

                ->on(
                    'ec.cost_category_id',
                    '=',
                    'ac.cost_category_id'
                );
            }
        )

        ->where(
            'ac.course_schedule_id',
            $scheduleId
        )

        ->whereNull('ec.id')

        ->selectRaw('

            COUNT(ac.id)
                as unplanned_categories,

            COALESCE(
                SUM(ac.amount),
                0
            ) as unplanned_total

        ')

        ->first();


    /*
     * Calculate overall financial performance.
     */

    $financial = getmsCostScheduleQuery()

        ->where('cs.id', $scheduleId)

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
                cf.variance,
                COALESCE(ac.actual_total, 0)
                    - COALESCE(ec.estimated_total, 0)
            ) as variance,

            CASE

                WHEN COALESCE(
                    cf.estimated_total,
                    ec.estimated_total,
                    0
                ) > 0

                AND (
                    cf.id IS NOT NULL
                    OR COALESCE(ac.actual_count, 0) > 0
                )

                THEN ROUND(

                    COALESCE(
                        cf.actual_total,
                        ac.actual_total,
                        0
                    )

                    /

                    COALESCE(
                        cf.estimated_total,
                        ec.estimated_total,
                        0
                    )

                    * 100,

                    2
                )

                ELSE NULL

            END as utilization_percentage,

            COALESCE(
                ac.actual_count,
                0
            ) as actual_count,

            CASE

                WHEN cf.id IS NOT NULL
                THEN 1

                ELSE 0

            END as is_finalized

        ')

        ->first();

    abort_unless($financial, 404);


    /*
     * Estimated category entry progress.
     *
     * A saved zero amount is considered
     * a recorded actual cost.
     */

    $estimatedCount =
        (int) $estimatedItems->estimated_categories;

    $recordedCount =
        (int) $estimatedItems->recorded_categories;

    $entryProgress = $estimatedCount > 0

        ? round(
            ($recordedCount / $estimatedCount) * 100,
            2
        )

        : null;


    return (object) [

        'estimated_total' =>
            $financial->estimated_total,

        'actual_total' =>
            $financial->actual_total,

        'variance' =>
            $financial->variance,

        'utilization_percentage' =>
            $financial->utilization_percentage,

        'actual_count' =>
            (int) $financial->actual_count,

        'is_finalized' =>
            (bool) $financial->is_finalized,

        'estimated_categories' =>
            $estimatedCount,

        'recorded_categories' =>
            $recordedCount,

        'missing_categories' =>
            (int) $estimatedItems->missing_categories,

        'pending_estimated_total' =>
            $estimatedItems->pending_estimated_total,

        'unplanned_categories' =>
            (int) $unplannedItems->unplanned_categories,

        'unplanned_total' =>
            $unplannedItems->unplanned_total,

        'entry_progress' =>
            $entryProgress,

    ];
}


/*
|--------------------------------------------------------------------------
| Financial Finalization Eligibility
|--------------------------------------------------------------------------
*/

function getmsCostFinalizationReadiness(
    $schedule,
    $comparison
): array {

    if ($comparison->is_finalized) {

        return [
            'ready' => false,
            'message' =>
                'Financial records have already been finalized.',
        ];
    }

    if ($schedule->status === 'cancelled') {

        return [
            'ready' => false,
            'message' =>
                'Cancelled schedules cannot be financially finalized.',
        ];
    }

    if (!in_array(
        $schedule->status,
        ['scheduled', 'completed'],
        true
    )) {

        return [
            'ready' => false,
            'message' =>
                'This schedule is not eligible for financial finalization.',
        ];
    }

    if (!ScheduleTiming::hasStarted($schedule->id)) {

        return [
            'ready' => false,
            'message' =>
                'Financial finalization is available from the training start time.',
        ];
    }

    if ($comparison->actual_count === 0) {

        return [
            'ready' => false,
            'message' =>
                'Record actual expenditure before finalizing costs.',
        ];
    }

    if ($comparison->missing_categories > 0) {

        return [
            'ready' => false,
            'message' =>
                $comparison->missing_categories .
                ' estimated cost category(s) still require actual cost entries. Enter zero where no expenditure was incurred.',
        ];
    }

    return [
        'ready' => true,
        'message' =>
            'All required actual cost entries are available. Financial finalization is permitted.',
    ];
}


/*
|--------------------------------------------------------------------------
| Financial Data Fingerprint
|--------------------------------------------------------------------------
*/

function getmsCostFingerprint(
    $scheduleId
): string {

    $estimatedCosts = DB::table('estimated_costs')

        ->where(
            'course_schedule_id',
            $scheduleId
        )

        ->orderBy('cost_category_id')

        ->get([
            'cost_category_id',
            'amount',
        ])

        ->map(function ($item) {

            return [
                'category_id' =>
                    (string) $item->cost_category_id,

                'amount' =>
                    (string) $item->amount,
            ];

        })

        ->values()

        ->all();


    $actualCosts = DB::table('actual_costs')

        ->where(
            'course_schedule_id',
            $scheduleId
        )

        ->orderBy('cost_category_id')

        ->get([
            'cost_category_id',
            'amount',
        ])

        ->map(function ($item) {

            return [
                'category_id' =>
                    (string) $item->cost_category_id,

                'amount' =>
                    (string) $item->amount,
            ];

        })

        ->values()

        ->all();


    return hash_hmac(

        'sha256',

        json_encode([

            'schedule_id' =>
                (string) $scheduleId,

            'estimated' =>
                $estimatedCosts,

            'actual' =>
                $actualCosts,

        ], JSON_THROW_ON_ERROR),

        config('app.key')
    );
}


/*
|--------------------------------------------------------------------------
| Financial Snapshot Integrity
|--------------------------------------------------------------------------
*/

function getmsCostSnapshotIntegrity($scheduleId): array
{
    $result = getmsCostScheduleQuery()

        ->where('cs.id', $scheduleId)

        ->selectRaw('

            cf.id as finalization_id,

            CASE

                WHEN cf.id IS NULL
                THEN NULL

                WHEN
                    cf.estimated_total =
                        COALESCE(ec.estimated_total, 0)

                    AND

                    cf.actual_total =
                        COALESCE(ac.actual_total, 0)

                THEN 1

                ELSE 0

            END as totals_match

        ')

        ->first();

    abort_unless($result, 404);

    if (!$result->finalization_id) {

        return [
            'applicable' => false,
            'valid' => null,
            'message' =>
                'Financial records are not finalized.',
        ];
    }

    if (!(bool) $result->totals_match) {

        return [
            'applicable' => true,
            'valid' => false,
            'message' =>
                'Financial totals do not match the finalized snapshot. Contact the System Administrator.',
        ];
    }

    return [
        'applicable' => true,
        'valid' => true,
        'message' =>
            'Current financial totals match the finalized snapshot.',
    ];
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
            ) as not_entered_count,

            COALESCE(
                SUM(
                    CASE
                        WHEN $actualExpression >
                            $estimatedExpression
                        THEN 1
                        ELSE 0
                    END
                ),
                0
            ) as over_budget_count,

            COALESCE(
                SUM(
                    CASE
                        WHEN cf.id IS NOT NULL
                        AND cf.actual_total <
                            cf.estimated_total
                        THEN 1
                        ELSE 0
                    END
                ),
                0
            ) as finalized_under_budget_count,

            COALESCE(
                SUM(
                    CASE
                        WHEN cf.id IS NOT NULL
                        THEN cf.estimated_total
                        ELSE 0
                    END
                ),
                0
            ) as finalized_estimated_total,

            COALESCE(
                SUM(
                    CASE
                        WHEN cf.id IS NOT NULL
                        THEN cf.actual_total
                        ELSE 0
                    END
                ),
                0
            ) as finalized_actual_total,

            COALESCE(
                SUM(
                    CASE
                        WHEN cf.id IS NOT NULL
                        THEN cf.variance
                        ELSE 0
                    END
                ),
                0
            ) as finalized_variance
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

    return DB::transaction(function () use ($user, $id) {

    $lockedSchedule = DB::table('course_schedules')
        ->where('id', $id)
        ->lockForUpdate()
        ->first();

    abort_unless($lockedSchedule, 404);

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
        ScheduleTiming::hasStarted($schedule->id);


    /*
    |--------------------------------------------------------------------------
    | Financial Comparison Data
    |--------------------------------------------------------------------------
    */

    $comparison = getmsCostComparison(
        $schedule->id
    );

    $snapshotIntegrity = getmsCostSnapshotIntegrity(
        $schedule->id
    );

    $finalizationReadiness =
        getmsCostFinalizationReadiness(
            $schedule,
            $comparison
        );

    $costFingerprint =
        $finalizationReadiness['ready']

            ? getmsCostFingerprint($schedule->id)

            : null;


    return response()

        ->view('costs.show', compact(

            'user',

            'schedule',

            'costItems',

            'finalization',

            'canEnterActualCosts',

            'today',

            'comparison',

            'finalizationReadiness',

            'costFingerprint',

            'snapshotIntegrity'

        ))

        ->header(
            'Cache-Control',
            'no-store'
        );

    }, 3);
})->whereNumber('id')
  ->name('costs.show');

/* Actual cost entry: all financial writers lock the schedule first. */
function getmsValidateActualCostEntry($scheduleId, bool $lock = false)
{
    $query = DB::table('course_schedules')->where('id', $scheduleId);
    if ($lock) $query->lockForUpdate();
    $schedule = $query->first();
    abort_unless($schedule, 404);
    abort_unless(in_array($schedule->status, ['scheduled', 'completed'], true), 422, 'Schedule is not eligible for actual cost entry.');
    abort_if(
        !ScheduleTiming::hasStarted($schedule->id),
        422,
        'Actual cost entry is available from the training start time.'
    );
    abort_if(getmsScheduleHasFinalizedCosts($scheduleId, $lock), 422, 'Actual costs have already been finalized.');
    return $schedule;
}

function getmsActualCostCategories($id)
{
    return DB::table('cost_categories as cc')
        ->leftJoin('estimated_costs as ec', function ($join) use ($id) {
            $join->on('ec.cost_category_id', '=', 'cc.id')->where('ec.course_schedule_id', $id);
        })
        ->leftJoin('actual_costs as ac', function ($join) use ($id) {
            $join->on('ac.cost_category_id', '=', 'cc.id')->where('ac.course_schedule_id', $id);
        })
        ->where(function ($q) {
            $q->where('cc.active', true)->orWhereNotNull('ec.id')->orWhereNotNull('ac.id');
        })
        ->select('cc.id', 'cc.name', 'ec.amount as estimated_amount', 'ac.amount as actual_amount')
        ->orderBy('cc.name')->get();
}

Route::get('/cost-management/{id}/edit', function (Request $request, $id) {
    $user = getmsCostActor($request);
    return DB::transaction(function () use ($user, $id) {
        $schedule = getmsValidateActualCostEntry($id, true);
        $categories = getmsActualCostCategories($id);
        $costFingerprint = getmsCostFingerprint($id);
        return response()->view('costs.edit', compact('user', 'schedule', 'categories', 'costFingerprint'))->header('Cache-Control', 'no-store');
    }, 3);
})->whereNumber('id')->name('costs.edit');


Route::post('/cost-management/{id}/save', function (Request $request, $id) {

    $user = getmsCostActor($request);

    $data = $request->validate([

        'actual_costs' => 'required|array',

        'actual_costs.*' => [
            'nullable',
            'regex:/\A[0-9]{1,13}(?:\.[0-9]{1,2})?\z/'
        ],

        'cost_fingerprint' => [
            'required',
            'string',
            'regex:/\A[a-f0-9]{64}\z/'
        ],

    ]);

    DB::transaction(function () use ($id, $user, $data) {

        getmsValidateActualCostEntry($id, true);

        if (!hash_equals(
            getmsCostFingerprint($id),
            $data['cost_fingerprint']
        )) {

            throw ValidationException::withMessages([
                'actual_costs' =>
                    'Costs have changed. Reload and review the latest amounts.'
            ]);
        }

        $allowed = getmsActualCostCategories($id)
            ->keyBy('id');

        $now = now();

        $changedCount = 0;

        foreach ($data['actual_costs'] as $categoryId => $amount) {

            if (!$allowed->has($categoryId)) {

                throw ValidationException::withMessages([
                    'actual_costs' =>
                        'Invalid cost category.'
                ]);
            }

            if ($amount === null || $amount === '') {

                continue;
            }

            $existing = DB::table('actual_costs')

                ->where('course_schedule_id', $id)

                ->where('cost_category_id', $categoryId)

                ->lockForUpdate()

                ->first();

            if ($existing) {

                $comparison = DB::selectOne(

                    'SELECT (
                        CAST(? AS DECIMAL(15,2)) =
                        CAST(? AS DECIMAL(15,2))
                    ) AS same_amount',

                    [
                        $existing->amount,
                        $amount
                    ]
                );

                if ((bool) $comparison->same_amount) {

                    continue;
                }

                DB::table('actual_costs')

                    ->where('id', $existing->id)

                    ->update([

                        'amount' => $amount,

                        'updated_by' => $user->id,

                        'updated_at' => $now,

                    ]);

                DB::table('actual_cost_histories')

                    ->insert([

                        'actual_cost_id' =>
                            $existing->id,

                        'previous_amount' =>
                            $existing->amount,

                        'new_amount' =>
                            $amount,

                        'action' =>
                            'updated',

                        'changed_by' =>
                            $user->id,

                        'changed_at' =>
                            $now,

                    ]);

            } else {

                $actualCostId = DB::table('actual_costs')

                    ->insertGetId([

                        'course_schedule_id' =>
                            $id,

                        'cost_category_id' =>
                            $categoryId,

                        'amount' =>
                            $amount,

                        'created_by' =>
                            $user->id,

                        'updated_by' =>
                            $user->id,

                        'created_at' =>
                            $now,

                        'updated_at' =>
                            $now,

                    ]);

                DB::table('actual_cost_histories')

                    ->insert([

                        'actual_cost_id' =>
                            $actualCostId,

                        'previous_amount' =>
                            null,

                        'new_amount' =>
                            $amount,

                        'action' =>
                            'created',

                        'changed_by' =>
                            $user->id,

                        'changed_at' =>
                            $now,

                    ]);
            }

            $changedCount++;
        }

        if ($changedCount > 0) {

            getmsScheduleAudit(
                $user,
                'save_actual_costs',
                'course_schedule',
                $id
            );
        }

    }, 3);

    return redirect()

        ->route('costs.show', $id)

        ->with(
            'message',
            'Actual costs saved successfully.'
        );

})->whereNumber('id')->name('costs.save');


Route::post('/cost-management/{id}/finalize', function (Request $request, $id) {
    $user = getmsCostActor($request);
    $data = $request->validate([
        'confirm_finalization' => 'required|accepted',
        'confirm_over_budget' => 'sometimes|accepted',
        'cost_fingerprint' => ['required', 'string', 'regex:/\A[a-f0-9]{64}\z/'],
    ]);
    DB::transaction(function () use ($id, $user, $data) {
        $schedule = getmsValidateActualCostEntry($id, true);
        foreach (['estimated_costs', 'actual_costs'] as $table) {
            DB::table($table)->where('course_schedule_id', $id)->orderBy('id')->lockForUpdate()->get();
        }
        $comparison = getmsCostComparison($id);
        $readiness = getmsCostFinalizationReadiness($schedule, $comparison);
        if (!$readiness['ready']) throw ValidationException::withMessages(['finalization' => $readiness['message']]);
        if (!hash_equals(getmsCostFingerprint($id), $data['cost_fingerprint'])) {
            throw ValidationException::withMessages(['finalization' => 'Financial records have changed. Reload and review the latest amounts.']);
        }
        if ($comparison->variance > 0 && !isset($data['confirm_over_budget'])) {
            throw ValidationException::withMessages(['confirm_over_budget' => 'Acknowledge the over-budget expenditure.']);
        }
        $valid = DB::selectOne('SELECT (CAST(? AS DECIMAL(65,2)) BETWEEN 0 AND 9999999999999999.99 AND CAST(? AS DECIMAL(65,2)) BETWEEN 0 AND 9999999999999999.99) AS valid_totals', [$comparison->estimated_total, $comparison->actual_total]);
        if (!$valid->valid_totals) throw ValidationException::withMessages(['finalization' => 'Financial totals exceed the supported amount range.']);
        $now = now();
        $finalizationId = DB::table('cost_finalizations')->insertGetId([
            'course_schedule_id' => $id,
            'estimated_total' => $comparison->estimated_total,
            'actual_total' => $comparison->actual_total,
            'finalized_by' => $user->id,
            'finalized_at' => $now,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        getmsScheduleAudit($user, 'finalize', 'cost_finalization', $finalizationId);
    }, 3);
    return redirect()->route('costs.show', $id)->with('message', 'Financial records finalized successfully. Estimated and actual costs are now locked.');
})->whereNumber('id')->name('costs.finalize');


/*
|--------------------------------------------------------------------------
| Actual Cost Change History
|--------------------------------------------------------------------------
*/

Route::get('/cost-management/{id}/history', function (
    Request $request,
    $id
) {

    $user = getmsCostActor($request);

    $schedule = getmsCostScheduleQuery()

        ->where('cs.id', $id)

        ->select(
            'cs.*',
            'c.name as course_name',
            'ty.year'
        )

        ->first();

    abort_unless($schedule, 404);


    $histories = DB::table(
        'actual_cost_histories as ach'
    )

        ->join(
            'actual_costs as ac',
            'ac.id',
            '=',
            'ach.actual_cost_id'
        )

        ->join(
            'cost_categories as cc',
            'cc.id',
            '=',
            'ac.cost_category_id'
        )

        ->join(
            'users as u',
            'u.id',
            '=',
            'ach.changed_by'
        )

        ->where(
            'ac.course_schedule_id',
            $id
        )

        ->select(
            'ach.*',
            'cc.name as category_name',
            'u.name as officer_name'
        )

        ->orderByDesc('ach.changed_at')

        ->orderByDesc('ach.id')

        ->paginate(20);


    return response()

        ->view('costs.history', compact(

            'user',

            'schedule',

            'histories'

        ))

        ->header(
            'Cache-Control',
            'no-store'
        );

})->whereNumber('id')
  ->name('costs.history');


/*
|--------------------------------------------------------------------------
| PTR Dashboard Financial Summary
|--------------------------------------------------------------------------
*/

function getmsDashboardCostSummary($year): object
{
    return getmsCostScheduleQuery()

        ->where('ty.year', $year)

        ->where('cs.status', '!=', 'cancelled')

        ->selectRaw('

            COUNT(*) as total_schedules,

            COUNT(cf.id) as finalized_count,

            COUNT(*) - COUNT(cf.id)
                as pending_count,

            COALESCE(
                SUM(
                    COALESCE(
                        cf.estimated_total,
                        ec.estimated_total,
                        0
                    )
                ),
                0
            ) as estimated_total,

            COALESCE(
                SUM(
                    COALESCE(
                        cf.actual_total,
                        ac.actual_total,
                        0
                    )
                ),
                0
            ) as actual_total,

            COALESCE(
                SUM(cf.actual_total),
                0
            ) as finalized_actual_total,

            COALESCE(
                SUM(
                    CASE

                        WHEN COALESCE(
                            cf.actual_total,
                            ac.actual_total,
                            0
                        ) > COALESCE(
                            cf.estimated_total,
                            ec.estimated_total,
                            0
                        )

                        THEN 1

                        ELSE 0

                    END
                ),
                0
            ) as over_budget_count

        ')

        ->first();
}
