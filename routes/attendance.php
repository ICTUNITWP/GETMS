
<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use App\Support\ScheduleTiming;

/*
|--------------------------------------------------------------------------
| Attendance Authorization
|--------------------------------------------------------------------------
*/

function getmsAttendanceActor(Request $request)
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
| Attendance Management Dashboard
|--------------------------------------------------------------------------
*/

Route::get('/attendance-management', function (
    Request $request
) {

    $user = getmsAttendanceActor($request);

    $filters = $request->validate([
        'year' =>
            'nullable|integer|exists:training_years,id',

        'course' =>
            'nullable|integer|exists:courses,id',

        'search' =>
            'nullable|string|max:255',

        'status' =>
            'nullable|in:pending,finalized,upcoming',
    ]);

    $today = now('Asia/Colombo')->toDateString();

    $years = DB::table('training_years')
        ->orderByDesc('year')
        ->get();

    $courses = DB::table('courses')
        ->orderBy('name')
        ->get();

    /*
     * Base schedule query.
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
        ->where('cs.status', '<>', 'cancelled');

    /*
     * Apply filters.
     */

    if (!empty($filters['year'])) {

        $query->where(
            'ty.id',
            $filters['year']
        );
    }

    if (!empty($filters['course'])) {

        $query->where(
            'c.id',
            $filters['course']
        );
    }

    if (!empty($filters['search'])) {

        $search = $filters['search'];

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
     * Attendance status filter.
     */

    if (!empty($filters['status'])) {

        $status = $filters['status'];

        if ($status === 'pending') {

            $query->whereExists(function ($q) use ($today) {

                $q->selectRaw('1')
                    ->from('course_schedule_days as d')
                    ->whereColumn(
                        'd.course_schedule_id',
                        'cs.id'
                    )
                    ->whereRaw(
                        'TIMESTAMP(d.training_date, d.start_time) <= ?',
                        [now('Asia/Colombo')->toDateTimeString()]
                    )   
                    ->whereNotExists(function ($a) {

                        $a->selectRaw('1')
                            ->from('attendance_sessions as ats')
                            ->whereColumn(
                                'ats.course_schedule_day_id',
                                'd.id'
                            );
                    });
            });

        } elseif ($status === 'finalized') {

            $query->whereExists(function ($q) {

                $q->selectRaw('1')
                    ->from('course_schedule_days as d')
                    ->whereColumn(
                        'd.course_schedule_id',
                        'cs.id'
                    );
            });

            $query->whereNotExists(function ($q) {

                $q->selectRaw('1')
                    ->from('course_schedule_days as d')
                    ->whereColumn(
                        'd.course_schedule_id',
                        'cs.id'
                    )
                    ->whereNotExists(function ($a) {

                        $a->selectRaw('1')
                            ->from('attendance_sessions as ats')
                            ->whereColumn(
                                'ats.course_schedule_day_id',
                                'd.id'
                            );
                    });
            });

        } elseif ($status === 'upcoming') {

            $query->whereExists(function ($q) {
                ScheduleTiming::upcomingQuery($q);
            });
        }
    }

    /*
     * Dashboard summary.
     * Summary values follow the selected filters.
     */

    $scheduleIds = (clone $query)
        ->select('cs.id');

    $dayQuery = DB::table('course_schedule_days as d')
        ->leftJoin(
            'attendance_sessions as ats',
            'ats.course_schedule_day_id',
            '=',
            'd.id'
        )
        ->whereIn(
            'd.course_schedule_id',
            $scheduleIds
        );

    $summary = [

        'total_schedules' =>
            (clone $query)->count('cs.id'),

        'pending_days' =>
            (clone $dayQuery)
                ->whereNull('ats.id')
                ->whereRaw(
                    'TIMESTAMP(d.training_date, d.start_time) <= ?',
                    [now('Asia/Colombo')->toDateTimeString()]
                )
                ->count(),

        'finalized_days' =>
            (clone $dayQuery)
                ->whereNotNull('ats.id')
                ->count(),

        'upcoming_days' =>
            (clone $dayQuery)
                ->whereNull('ats.id')
                ->whereRaw(
                    'TIMESTAMP(d.training_date, d.start_time) > ?',
                    [now('Asia/Colombo')->toDateTimeString()]
                )
                ->count(),
    ];

    /*
     * Schedule list.
     */

    $schedules = $query
        ->select(
            'cs.*',
            'c.name as course_name',
            'c.code as course_code',
            'ty.year'
        )
        ->selectSub(function ($q) {

            $q->from('course_enrollments as ce')
                ->selectRaw('COUNT(*)')
                ->whereColumn(
                    'ce.course_schedule_id',
                    'cs.id'
                )
                ->where('ce.status', 'enrolled');

        }, 'enrolled_count')
        ->selectSub(function ($q) {

            $q->from('course_schedule_days as d')
                ->selectRaw('COUNT(*)')
                ->whereColumn(
                    'd.course_schedule_id',
                    'cs.id'
                );

        }, 'total_days')
        ->selectSub(function ($q) {

            $q->from('attendance_sessions as ats')
                ->join(
                    'course_schedule_days as d',
                    'd.id',
                    '=',
                    'ats.course_schedule_day_id'
                )
                ->selectRaw('COUNT(*)')
                ->whereColumn(
                    'd.course_schedule_id',
                    'cs.id'
                );

        }, 'finalized_days')
        ->selectSub(function ($q) use ($today) {

            $q->from('course_schedule_days as d')
                ->leftJoin(
                    'attendance_sessions as ats',
                    'ats.course_schedule_day_id',
                    '=',
                    'd.id'
                )
                ->selectRaw('COUNT(*)')
                ->whereColumn(
                    'd.course_schedule_id',
                    'cs.id'
                )
                ->whereRaw(
                    'TIMESTAMP(d.training_date, d.start_time) <= ?',
                    [now('Asia/Colombo')->toDateTimeString()]
                )
                ->whereNull('ats.id');

        }, 'pending_days')
        ->orderByDesc('cs.start_date')
        ->paginate(20)
        ->withQueryString();

    return response()
        ->view('attendance.index', compact(
            'user',
            'years',
            'courses',
            'schedules',
            'summary',
            'today'
        ))
        ->header('Cache-Control', 'no-store');

})->name('attendance.index');


/*
|--------------------------------------------------------------------------
| Individual Schedule Attendance Details
|--------------------------------------------------------------------------
*/

Route::get('/attendance-management/{id}', function (
    Request $request,
    $id
) {

    $user = getmsAttendanceActor($request);

    $today = now('Asia/Colombo')->toDateString();

    $schedule = DB::table('course_schedules as cs')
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
        ->where('cs.id', $id)
        ->select(
            'cs.*',
            'c.name as course_name',
            'c.code as course_code',
            'ty.year'
        )
        ->first();

    abort_unless($schedule, 404);

    /*
     * Load all training days and finalized sessions.
     */

    $days = DB::table('course_schedule_days as d')
        ->leftJoin(
            'attendance_sessions as ats',
            'ats.course_schedule_day_id',
            '=',
            'd.id'
        )
        ->leftJoin(
            'users as u',
            'u.id',
            '=',
            'ats.finalized_by'
        )
        ->where('d.course_schedule_id', $id)
        ->select(
            'd.*',
            'ats.id as attendance_session_id',
            'ats.total_candidates',
            'ats.present_count',
            'ats.absent_count',
            'ats.finalized_at',
            'u.name as finalized_by_name'
        )
        ->orderBy('d.day_number')
        ->get();

    /*
     * Current active enrollments.
     */

    $enrolledCount = DB::table('course_enrollments')
        ->where('course_schedule_id', $id)
        ->where('status', 'enrolled')
        ->count();

    /*
     * Load historical attendance records.
     *
     * Do not filter by current enrollment status,
     * because candidates may later move to Pool,
     * Absent or Completed.
     */

    $attendanceRecords = DB::table('attendance_records as ar')
        ->join(
            'attendance_sessions as ats',
            'ats.id',
            '=',
            'ar.attendance_session_id'
        )
        ->join(
            'course_schedule_days as d',
            'd.id',
            '=',
            'ats.course_schedule_day_id'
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
            'offices as o',
            'o.id',
            '=',
            'cr.office_id'
        )
        ->where('d.course_schedule_id', $id)
        ->where('ce.course_schedule_id', $id)
        ->select(
            'ar.attendance_session_id',
            'ar.status',
            'ce.id as enrollment_id',
            'cr.name as candidate_name',
            'cr.designation',
            'o.name as office_name'
        )
        ->orderBy('cr.name')
        ->get()
        ->groupBy('attendance_session_id');


    /*
    * Course completion readiness.
    */

    $completionReadiness =
        getmsCourseCompletionReadiness($schedule->id);

    /*
    * Enrollment status summary.
    */

    $enrollmentSummary = DB::table('course_enrollments')
        ->where('course_schedule_id', $schedule->id)
        ->selectRaw('status, COUNT(*) as total')
        ->groupBy('status')
        ->pluck('total', 'status');

    return response()
        ->view('attendance.show', compact(
            'user',
            'schedule',
            'days',
            'enrolledCount',
            'attendanceRecords',
            'today',
            'completionReadiness',
            'enrollmentSummary'
        ))
        ->header('Cache-Control', 'no-store');


})->whereNumber('id')->name('attendance.show');


/*
|--------------------------------------------------------------------------
| Attendance Day Validation
|--------------------------------------------------------------------------
*/

function getmsValidateAttendanceDay(
    $scheduleId,
    $dayId,
    bool $lock = false
) {

    $scheduleQuery = DB::table('course_schedules')
        ->where('id', $scheduleId);

    if ($lock) {
        $scheduleQuery->lockForUpdate();
    }

    $schedule = $scheduleQuery->first();

    abort_unless($schedule, 404);

    abort_unless(
        $schedule->status === 'scheduled',
        422,
        'Attendance is unavailable for this schedule.'
    );

    $dayQuery = DB::table('course_schedule_days')
        ->where('id', $dayId)
        ->where('course_schedule_id', $scheduleId);

    if ($lock) {
        $dayQuery->lockForUpdate();
    }

    $day = $dayQuery->first();

    abort_unless($day, 404);

    $today = now('Asia/Colombo')->toDateString();

    abort_unless(
        ScheduleTiming::dayStart($day)->lte(
            now('Asia/Colombo')
        ),
        422,
        'Attendance cannot be recorded before the training start time.'
    );

    /*
     * Prevent duplicate or edited attendance.
     */

    $sessionQuery = DB::table('attendance_sessions')
        ->where('course_schedule_day_id', $dayId);

    if ($lock) {

        $sessionQuery->lockForUpdate();
    }

    $alreadyFinalized =
        $sessionQuery->first() !== null;

    abort_if(
        $alreadyFinalized,
        422,
        'Attendance has already been finalized.'
    );

    /*
     * Previous training days must be finalized.
     */

    $previousDayPending = DB::table('course_schedule_days as d')
        ->where('d.course_schedule_id', $scheduleId)
        ->where('d.day_number', '<', $day->day_number)
        ->whereNotExists(function ($q) {

            $q->selectRaw('1')
                ->from('attendance_sessions as ats')
                ->whereColumn(
                    'ats.course_schedule_day_id',
                    'd.id'
                );
        })
        ->exists();

    abort_if(
        $previousDayPending,
        422,
        'Previous training day attendance must be finalized first.'
    );

    return [$schedule, $day];
}


/*
|--------------------------------------------------------------------------
| Eligible Attendance Candidates
|--------------------------------------------------------------------------
*/


function getmsAttendanceCandidates(
    $scheduleId,
    $dayNumber = 1,
    bool $lock = false
) {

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
            'offices as o',
            'o.id',
            '=',
            'cr.office_id'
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
            'cs.course_offering_id'
        )
        ->where('ce.course_schedule_id', $scheduleId)
        ->where('cs.status', 'scheduled')
        ->where('ce.status', 'enrolled')
        ->where('ccr.status', 'enrolled')
        ->where('cr.status', 'registered')
        ->whereColumn(
            'ccr.course_offering_id',
            'cs.course_offering_id'
        )
        ->whereColumn(
            'cr.training_year_id',
            'co.training_year_id'
        );


    /*
     * From Day 02 onwards, candidates must have
     * been present on the first training day.
     */

    if ((int) $dayNumber > 1) {

        $query->whereExists(function ($q) {

            $q->selectRaw('1')
                ->from('attendance_records as ar')
                ->join(
                    'attendance_sessions as ats',
                    'ats.id',
                    '=',
                    'ar.attendance_session_id'
                )
                ->join(
                    'course_schedule_days as d',
                    'd.id',
                    '=',
                    'ats.course_schedule_day_id'
                )
                ->whereColumn(
                    'ar.course_enrollment_id',
                    'ce.id'
                )
                ->whereColumn(
                    'd.course_schedule_id',
                    'ce.course_schedule_id'
                )
                ->where('d.day_number', 1)
                ->where('ar.status', 'present');
        });
    }

    $query->select(
        'ce.id as enrollment_id',
        'ccr.id as request_id',
        'cr.id as registration_id',
        'cr.name as candidate_name',
        'cr.designation',
        'o.name as office_name'
    )
    ->orderBy('cr.name')
    ->orderBy('ce.id');

    if ($lock) {
        $query->lockForUpdate();
    }

    return $query->get();
}


/*
|--------------------------------------------------------------------------
| Mark Daily Attendance Page
|--------------------------------------------------------------------------
*/

Route::get(
    '/attendance-management/{id}/days/{dayId}/mark',

    function (Request $request, $id, $dayId) {

        $user = getmsAttendanceActor($request);

        [$schedule, $day] =
            getmsValidateAttendanceDay($id, $dayId);

        $course = DB::table('course_offerings as co')
            ->join(
                'courses as c',
                'c.id',
                '=',
                'co.course_id'
            )
            ->where('co.id', $schedule->course_offering_id)
            ->select(
                'c.name',
                'c.code'
            )
            ->first();

        abort_unless($course, 404);

        $candidates = getmsAttendanceCandidates(
            $id,
            $day->day_number
        );

        return response()
            ->view('attendance.mark', compact(
                'user',
                'schedule',
                'day',
                'course',
                'candidates'
            ))
            ->header('Cache-Control', 'no-store');
    }

)->whereNumber('id')
 ->whereNumber('dayId')
 ->name('attendance.mark');

 
/*
|--------------------------------------------------------------------------
| Finalize Daily Attendance
|--------------------------------------------------------------------------
*/

Route::post(
    '/attendance-management/{id}/days/{dayId}/save',

    function (Request $request, $id, $dayId) {

        $user = getmsAttendanceActor($request);

        $data = $request->validate([

            'attendance' =>
                'sometimes|array',

            'attendance.*' =>
                'required|in:present,absent',

            'confirm_finalization' =>
                'required|accepted',
        ]);

        $submitted = $data['attendance'] ?? [];

        DB::transaction(function () use (
            $id,
            $dayId,
            $submitted,
            $user
        ) {

            /*
             * Lock schedule and training day.
             */

            [$schedule, $day] =
                getmsValidateAttendanceDay(
                    $id,
                    $dayId,
                    true
                );

            /*
             * Load current eligible candidates.
             */

            $initialCandidates =
                getmsAttendanceCandidates(
                    $id,
                    $day->day_number
                );

            /*
            * Do not silently exclude inconsistent active
            * enrollments from a finalized attendance roster.
            */

            $activeEnrollmentCount =
                DB::table('course_enrollments')
                    ->where(
                        'course_schedule_id',
                        $schedule->id
                    )
                    ->where('status', 'enrolled')
                    ->count();

            if (
                (int) $activeEnrollmentCount !==
                $initialCandidates->count()
            ) {

                throw ValidationException::withMessages([

                    'attendance' =>
                        'Inconsistent active enrollment records were detected. Attendance cannot be finalized until the enrollment records are reviewed.',

                ]);
            }

            /*
             * Lock annual registrations.
             *
             * Registration cancellation must use
             * compatible locking during integration.
             */

            DB::table('candidate_registrations')
                ->whereIn(
                    'id',
                    $initialCandidates
                        ->pluck('registration_id')
                        ->unique()
                        ->values()
                )
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            /*
             * Lock course requests.
             */

            DB::table('candidate_course_requests')
                ->whereIn(
                    'id',
                    $initialCandidates
                        ->pluck('request_id')
                        ->unique()
                        ->values()
                )
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            /*
             * Lock active enrollment records.
             */

            $enrollments = DB::table('course_enrollments')
                ->where(
                    'course_schedule_id',
                    $schedule->id
                )
                ->whereIn(
                    'id',
                    $initialCandidates
                        ->pluck('enrollment_id')
                )
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            /*
             * Re-read eligible candidates using
             * locking reads after acquiring locks.
             */

            $candidates = getmsAttendanceCandidates(
                $schedule->id,
                $day->day_number,
                true
            );

            foreach ($candidates as $candidate) {

                $lockedEnrollment = $enrollments->get(
                    $candidate->enrollment_id
                );

                abort_unless(
                    $lockedEnrollment &&
                    $lockedEnrollment->status === 'enrolled',
                    422,
                    'Candidate eligibility has changed. Reload the attendance page.'
                );
            }

            /*
             * Validate the submitted candidate list.
             */

            $expectedIds = $candidates
                ->pluck('enrollment_id')
                ->map(fn ($id) => (string) $id)
                ->sort(SORT_STRING)
                ->values()
                ->all();

            $submittedIds = collect(
                array_keys($submitted)
            )
                ->map(fn ($id) => (string) $id)
                ->sort(SORT_STRING)
                ->values()
                ->all();

            if ($expectedIds !== $submittedIds) {

                throw ValidationException::withMessages([

                    'attendance' =>
                        'The candidate list has changed or attendance is incomplete. Reload the page and mark all eligible candidates.'
                ]);
            }

            /*
             * Calculate attendance totals.
             */

            $totalCandidates = count($expectedIds);

            $presentCount = collect($submitted)
                ->filter(
                    fn ($status) =>
                        $status === 'present'
                )
                ->count();

            $absentCount = collect($submitted)
                ->filter(
                    fn ($status) =>
                        $status === 'absent'
                )
                ->count();

            abort_unless(
                $presentCount + $absentCount
                    === $totalCandidates,
                422,
                'All eligible candidates must be marked.'
            );

            $now = now();

            /*
             * Create finalized attendance session.
             */

            $sessionId = DB::table('attendance_sessions')
                ->insertGetId([

                    'course_schedule_day_id' =>
                        $day->id,

                    'finalized_by' =>
                        $user->id,

                    'finalized_at' =>
                        $now,

                    'total_candidates' =>
                        $totalCandidates,

                    'present_count' =>
                        $presentCount,

                    'absent_count' =>
                        $absentCount,

                    'created_at' =>
                        $now,

                    'updated_at' =>
                        $now,
                ]);

            /*
             * Save individual attendance records.
             */

            foreach ($candidates as $candidate) {

                $enrollmentId =
                    $candidate->enrollment_id;

                $status =
                    $submitted[$enrollmentId];

                DB::table('attendance_records')
                    ->insert([

                        'attendance_session_id' =>
                            $sessionId,

                        'course_enrollment_id' =>
                            $enrollmentId,

                        'status' =>
                            $status,

                        'created_at' =>
                            $now,

                        'updated_at' =>
                            $now,
                    ]);

                /*
                 * First-day absence rule.
                 */

                if (
                    (int) $day->day_number === 1 &&
                    $status === 'absent'
                ) {

                    $enrollment =
                        $enrollments->get(
                            $enrollmentId
                        );

                    abort_unless(
                        $enrollment &&
                        $enrollment->status === 'enrolled',
                        422,
                        'Enrollment status has changed.'
                    );

                    getmsChangeEnrollmentStatus(

                        $enrollment,

                        'absent',

                        'Absent on the first training day: '
                            . $day->training_date,

                        $user
                    );
                }
            }

            /*
             * Attendance audit record.
             */

            DB::table('management_audits')
                ->insert([

                    'actor_id' =>
                        $user->id,

                    'action' =>
                        'attendance_finalized',

                    'entity' =>
                        'attendance_sessions',

                    'entity_id' =>
                        $sessionId,

                    'created_at' =>
                        $now,

                    'updated_at' =>
                        $now,
                ]);

        }, 3);

        return redirect()
            ->route('attendance.show', $id)
            ->with(
                'message',
                'Daily attendance finalized successfully.'
            );
    }

)->whereNumber('id')
 ->whereNumber('dayId')
 ->name('attendance.save');


/*
|--------------------------------------------------------------------------
| Course Completion Readiness
|--------------------------------------------------------------------------
*/

function getmsCourseCompletionReadiness(
    $scheduleId
): array {

    $schedule = DB::table('course_schedules')
        ->where('id', $scheduleId)
        ->first();

    if (!$schedule) {

        return [
            'ready' => false,
            'message' => 'Schedule not found.',
        ];
    }

    if ($schedule->status === 'completed') {

        return [
            'ready' => false,
            'message' =>
                'This course has already been completed.',
        ];
    }

    if ($schedule->status !== 'scheduled') {

        return [
            'ready' => false,
            'message' =>
                'Only active schedules can be completed.',
        ];
    }

    /*
     * Load training days.
     */

    $days = DB::table('course_schedule_days')
        ->where('course_schedule_id', $scheduleId)
        ->orderBy('day_number')
        ->get();

    if ($days->isEmpty()) {

        return [
            'ready' => false,
            'message' =>
                'No training days are available.',
        ];
    }

    /*
     * Verify the training programme has ended.
     */

    $lastDay = $days->last();

    $courseEnd = \Carbon\Carbon::parse(
        $lastDay->training_date . ' ' .
        $lastDay->end_time,
        'Asia/Colombo'
    );

    if (now('Asia/Colombo')->lt($courseEnd)) {

        return [
            'ready' => false,
            'message' =>
                'The training programme has not ended yet.',
        ];
    }

    /*
     * Every training day must be finalized.
     */

    $finalizedDays = DB::table('attendance_sessions')
        ->whereIn(
            'course_schedule_day_id',
            $days->pluck('id')
        )
        ->count();

    if ($finalizedDays !== $days->count()) {

        return [
            'ready' => false,
            'message' =>
                'Finalize attendance for all training days before completing this course.',
        ];
    }

    return [
        'ready' => true,
        'message' =>
            'All training days are finalized. Course completion is available.',
    ];
}


/*
|--------------------------------------------------------------------------
| Candidate Completion Validation
|--------------------------------------------------------------------------
*/

function getmsValidateCompletionAttendance(
    $enrollmentId,
    $scheduleId
): void {

    $days = DB::table('course_schedule_days')
        ->where('course_schedule_id', $scheduleId)
        ->orderBy('day_number')
        ->get();

    $records = DB::table('attendance_records as ar')
        ->join(
            'attendance_sessions as ats',
            'ats.id',
            '=',
            'ar.attendance_session_id'
        )
        ->join(
            'course_schedule_days as d',
            'd.id',
            '=',
            'ats.course_schedule_day_id'
        )
        ->where(
            'ar.course_enrollment_id',
            $enrollmentId
        )
        ->where(
            'd.course_schedule_id',
            $scheduleId
        )
        ->select(
            'd.id as day_id',
            'd.day_number',
            'ar.status'
        )
        ->get();

    /*
     * Verify first-day attendance.
     */

    $firstDay = $records->first(
        fn ($record) =>
            (int) $record->day_number === 1
    );

    abort_unless(
        $firstDay &&
        $firstDay->status === 'present',
        422,
        'An active enrollment does not have valid first-day attendance.'
    );

    /*
     * Verify attendance exists for every day.
     */

    $expectedDays = $days
        ->pluck('id')
        ->map(fn ($id) => (string) $id)
        ->sort(SORT_STRING)
        ->values()
        ->all();

    $recordedDays = $records
        ->pluck('day_id')
        ->map(fn ($id) => (string) $id)
        ->sort(SORT_STRING)
        ->values()
        ->all();

    abort_unless(
        $expectedDays === $recordedDays,
        422,
        'An active enrollment has incomplete attendance records.'
    );

    /*
     * Validate stored attendance values.
     */

    foreach ($records as $record) {

        abort_unless(
            in_array(
                $record->status,
                ['present', 'absent'],
                true
            ),
            422,
            'Invalid attendance record detected.'
        );
    }
}


/*
|--------------------------------------------------------------------------
| Complete Training Course
|--------------------------------------------------------------------------
*/

Route::post(
    '/attendance-management/{id}/complete',

    function (Request $request, $id) {

        $user = getmsAttendanceActor($request);

        $request->validate([

            'confirm_completion' =>
                'required|accepted',

        ]);

        $completedCount = DB::transaction(
            function () use ($id, $user) {

                /*
                 * Lock the schedule first.
                 */

                $schedule = DB::table('course_schedules')
                    ->where('id', $id)
                    ->lockForUpdate()
                    ->first();

                abort_unless($schedule, 404);

                abort_unless(
                    $schedule->status === 'scheduled',
                    422,
                    'This schedule cannot be completed.'
                );

                /*
                 * Validate completion readiness.
                 */

                $readiness =
                    getmsCourseCompletionReadiness(
                        $schedule->id
                    );

                if (!$readiness['ready']) {

                    throw ValidationException::withMessages([

                        'completion' =>
                            $readiness['message'],

                    ]);
                }

                /*
                 * Load active enrollment references.
                 */

                $activeReferences =
                    DB::table('course_enrollments as ce')
                        ->join(
                            'candidate_course_requests as ccr',
                            'ccr.id',
                            '=',
                            'ce.candidate_course_request_id'
                        )
                        ->where(
                            'ce.course_schedule_id',
                            $schedule->id
                        )
                        ->where('ce.status', 'enrolled')
                        ->select(
                            'ce.id as enrollment_id',
                            'ccr.id as request_id',
                            'ccr.registration_id'
                        )
                        ->orderBy('ce.id')
                        ->get();

                /*
                 * Lock annual registrations.
                 */

                $registrations =
                    DB::table('candidate_registrations')
                        ->whereIn(
                            'id',
                            $activeReferences
                                ->pluck('registration_id')
                                ->unique()
                                ->values()
                        )
                        ->orderBy('id')
                        ->lockForUpdate()
                        ->get()
                        ->keyBy('id');

                /*
                 * Lock course requests.
                 */

                $courseRequests =
                    DB::table('candidate_course_requests')
                        ->whereIn(
                            'id',
                            $activeReferences
                                ->pluck('request_id')
                                ->unique()
                                ->values()
                        )
                        ->orderBy('id')
                        ->lockForUpdate()
                        ->get()
                        ->keyBy('id');

                /*
                 * Lock active enrollments.
                 */

                $enrollments =
                    DB::table('course_enrollments')
                        ->where(
                            'course_schedule_id',
                            $schedule->id
                        )
                        ->where('status', 'enrolled')
                        ->orderBy('id')
                        ->lockForUpdate()
                        ->get();

                /*
                 * Detect changes to the active roster.
                 */

                $expectedIds = $activeReferences
                    ->pluck('enrollment_id')
                    ->map(fn ($id) => (string) $id)
                    ->sort(SORT_STRING)
                    ->values()
                    ->all();

                $actualIds = $enrollments
                    ->pluck('id')
                    ->map(fn ($id) => (string) $id)
                    ->sort(SORT_STRING)
                    ->values()
                    ->all();

                abort_unless(
                    $expectedIds === $actualIds,
                    422,
                    'The enrollment list has changed. Reload the page.'
                );

                /*
                 * Validate every active enrollment
                 * before applying any changes.
                 */

                foreach ($enrollments as $enrollment) {

                    $courseRequest = $courseRequests->get(
                        $enrollment
                            ->candidate_course_request_id
                    );

                    abort_unless(
                        $courseRequest &&
                        $courseRequest->status === 'enrolled',
                        422,
                        'Inconsistent course request status.'
                    );

                    abort_unless(
                        (int) $courseRequest->course_offering_id
                        ===
                        (int) $schedule->course_offering_id,
                        422,
                        'Course offering mismatch.'
                    );

                    $registration = $registrations->get(
                        $courseRequest->registration_id
                    );

                    abort_unless(
                        $registration &&
                        $registration->status === 'registered',
                        422,
                        'An enrollment belongs to an inactive registration.'
                    );

                    getmsValidateCompletionAttendance(
                        $enrollment->id,
                        $schedule->id
                    );
                }

                /*
                 * Complete all eligible enrollments.
                 */

                $completedCount = 0;

                foreach ($enrollments as $enrollment) {

                    getmsChangeEnrollmentStatus(

                        $enrollment,

                        'completed',

                        'Training course completed: ' .
                            $schedule->schedule_code,

                        $user
                    );

                    $completedCount++;
                }

                /*
                 * Complete the course schedule.
                 */

                DB::table('course_schedules')
                    ->where('id', $schedule->id)
                    ->update([

                        'status' => 'completed',

                        'updated_at' => now(),

                    ]);

                /*
                 * Schedule completion audit.
                 */

                getmsScheduleAudit(

                    $user,

                    'complete',

                    'course_schedule',

                    $schedule->id
                );

                return $completedCount;

            },

            3
        );

        return redirect()
            ->to(
                route('attendance.show', [
                    'id' => $id,
                    'section' => 'completion'
                ]) . '#course-completion'
            )
            ->with(
                'message',
                'Course completed successfully. ' .
                $completedCount .
                ' enrollment(s) marked as Completed.'
            );
    }

)->whereNumber('id')
 ->name('attendance.complete');
