
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        /*
        |--------------------------------------------------------------------------
        | Daily Attendance Sessions
        |--------------------------------------------------------------------------
        */

        Schema::create(
            'attendance_sessions',
            function (Blueprint $t) {

                $t->id();

                $t->foreignId('course_schedule_day_id')
                    ->constrained('course_schedule_days');

                $t->foreignId('finalized_by')
                    ->constrained('users');

                $t->timestamp('finalized_at')
                    ->useCurrent();

                $t->unsignedInteger('total_candidates');

                $t->unsignedInteger('present_count');

                $t->unsignedInteger('absent_count');

                $t->timestamps();

                /*
                 * Only one finalized attendance session
                 * is permitted per training day.
                 */

                $t->unique(
                    'course_schedule_day_id',
                    'uq_attendance_schedule_day'
                );
            }
        );

        /*
        |--------------------------------------------------------------------------
        | Individual Attendance Records
        |--------------------------------------------------------------------------
        */

        Schema::create(
            'attendance_records',
            function (Blueprint $t) {

                $t->id();

                $t->foreignId('attendance_session_id')
                    ->constrained('attendance_sessions');

                $t->foreignId('course_enrollment_id')
                    ->constrained('course_enrollments');

                /*
                 * Explicit attendance selection.
                 * No default value.
                 */

                $t->enum('status', [
                    'present',
                    'absent'
                ]);

                $t->timestamps();

                /*
                 * A candidate enrollment can have
                 * only one attendance record per session.
                 */

                $t->unique(
                    [
                        'attendance_session_id',
                        'course_enrollment_id'
                    ],
                    'uq_session_enrollment_attendance'
                );

                /*
                 * Indexes for attendance history
                 * and reporting.
                 */

                $t->index(
                    [
                        'course_enrollment_id',
                        'status'
                    ],
                    'idx_enrollment_attendance_status'
                );

                $t->index(
                    [
                        'attendance_session_id',
                        'status'
                    ],
                    'idx_session_attendance_status'
                );
            }
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('attendance_records');

        Schema::dropIfExists('attendance_sessions');
    }
};
