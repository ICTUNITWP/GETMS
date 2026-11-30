<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('course_schedules', function (Blueprint $t) {

            $t->id();

            $t->foreignId('course_offering_id')
                ->constrained();

            $t->string('schedule_code')->unique();

            $t->string('venue');

            $t->date('start_date');
            $t->date('end_date');

            $t->string('status')->default('scheduled');

            $t->text('remarks')->nullable();

            $t->text('cancellation_reason')->nullable();

            $t->foreignId('cancelled_by')
                ->nullable()
                ->constrained('users');

            $t->timestamp('cancelled_at')->nullable();

            $t->foreignId('created_by')
                ->constrained('users');

            $t->timestamps();
        });

        Schema::create('course_schedule_days', function (Blueprint $t) {

            $t->id();

            $t->foreignId('course_schedule_id')
                ->constrained();

            $t->unsignedInteger('day_number');

            $t->date('training_date');

            $t->time('start_time');
            $t->time('end_time');

            $t->unique(
                ['course_schedule_id', 'training_date'],
                'uq_schedule_date'
            );

            $t->unique(
                ['course_schedule_id', 'day_number'],
                'uq_schedule_day'
            );

            $t->timestamps();
        });

        Schema::create('schedule_resource_persons', function (Blueprint $t) {

            $t->id();

            $t->foreignId('course_schedule_id')
                ->constrained();

            $t->foreignId('resource_person_id')
                ->constrained('resource_persons');

            $t->unique(
                ['course_schedule_id', 'resource_person_id'],
                'uq_schedule_resource'
            );

            $t->timestamps();
        });

        Schema::create('cost_categories', function (Blueprint $t) {

            $t->id();

            $t->string('name')->unique();

            $t->boolean('is_custom')->default(false);

            $t->boolean('active')->default(true);

            $t->timestamps();
        });

        Schema::create('estimated_costs', function (Blueprint $t) {

            $t->id();

            $t->foreignId('course_schedule_id')
                ->constrained();

            $t->foreignId('cost_category_id')
                ->constrained();

            $t->decimal('amount', 15, 2);

            $t->unique(
                ['course_schedule_id', 'cost_category_id'],
                'uq_schedule_estimated_category'
            );

            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('estimated_costs');
        Schema::dropIfExists('cost_categories');
        Schema::dropIfExists('schedule_resource_persons');
        Schema::dropIfExists('course_schedule_days');
        Schema::dropIfExists('course_schedules');
    }
};