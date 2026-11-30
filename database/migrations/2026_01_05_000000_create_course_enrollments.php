
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('course_enrollments', function (Blueprint $t) {

            $t->id();

            $t->foreignId('candidate_course_request_id')
                ->constrained('candidate_course_requests');

            $t->foreignId('course_schedule_id')
                ->constrained('course_schedules');

            $t->string('status', 30)
                ->default('enrolled');

            $t->foreignId('enrolled_by')
                ->constrained('users');

            $t->timestamp('enrolled_at')
                ->useCurrent();

            $t->text('remarks')->nullable();

            $t->text('status_reason')->nullable();

            $t->foreignId('status_changed_by')
                ->nullable()
                ->constrained('users');

            $t->timestamp('status_changed_at')
                ->nullable();

            $t->unsignedTinyInteger('active_key')
                ->nullable()
                ->storedAs(
                    "CASE WHEN status = 'enrolled'
                    THEN 1 ELSE NULL END"
                );

            $t->unique(
                ['candidate_course_request_id', 'active_key'],
                'uq_request_active_enrollment'
            );

            $t->index(
                ['course_schedule_id', 'status'],
                'idx_schedule_enrollment_status'
            );

            $t->index(
                ['candidate_course_request_id', 'status'],
                'idx_request_enrollment_status'
            );

            $t->timestamps();
        });

        Schema::create('enrollment_status_histories', function (Blueprint $t) {

            $t->id();

            $t->foreignId('course_enrollment_id')
                ->constrained('course_enrollments');

            $t->string('previous_status', 30)
                ->nullable();

            $t->string('new_status', 30);

            $t->text('reason')->nullable();

            $t->foreignId('changed_by')
                ->constrained('users');

            $t->timestamp('changed_at')
                ->useCurrent();

            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('enrollment_status_histories');

        Schema::dropIfExists('course_enrollments');
    }
};
