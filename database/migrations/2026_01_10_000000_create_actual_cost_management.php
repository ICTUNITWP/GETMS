
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        /*
        |--------------------------------------------------------------------------
        | Actual Course Costs
        |--------------------------------------------------------------------------
        */

        Schema::create('actual_costs', function (Blueprint $t) {

            $t->id();

            $t->foreignId('course_schedule_id')
                ->constrained('course_schedules')
                ->restrictOnDelete();

            $t->foreignId('cost_category_id')
                ->constrained('cost_categories')
                ->restrictOnDelete();

            $t->decimal('amount', 15, 2);

            $t->foreignId('created_by')
                ->constrained('users')
                ->restrictOnDelete();

            $t->foreignId('updated_by')
                ->constrained('users')
                ->restrictOnDelete();

            $t->unique(
                ['course_schedule_id', 'cost_category_id'],
                'uq_schedule_actual_category'
            );

            $t->timestamps();
        });

        /*
         * Prevent negative actual cost amounts.
         */

        DB::statement("
            ALTER TABLE actual_costs
            ADD CONSTRAINT chk_actual_cost_non_negative
            CHECK (amount >= 0)
        ");


        /*
        |--------------------------------------------------------------------------
        | Cost Finalization Records
        |--------------------------------------------------------------------------
        */

        Schema::create('cost_finalizations', function (Blueprint $t) {

            $t->id();

            $t->foreignId('course_schedule_id')
                ->constrained('course_schedules')
                ->restrictOnDelete();

            $t->decimal('estimated_total', 18, 2);

            $t->decimal('actual_total', 18, 2);

            $t->decimal('variance', 18, 2)
                ->storedAs(
                    'actual_total - estimated_total'
                );

            $t->foreignId('finalized_by')
                ->constrained('users')
                ->restrictOnDelete();

            $t->timestamp('finalized_at')
                ->useCurrent();

            $t->unique(
                'course_schedule_id',
                'uq_schedule_cost_finalization'
            );

            $t->timestamps();
        });

        /*
         * Prevent invalid negative final totals.
         */

        DB::statement("
            ALTER TABLE cost_finalizations
            ADD CONSTRAINT chk_final_estimated_non_negative
            CHECK (estimated_total >= 0)
        ");

        DB::statement("
            ALTER TABLE cost_finalizations
            ADD CONSTRAINT chk_final_actual_non_negative
            CHECK (actual_total >= 0)
        ");
    }


    public function down(): void
    {
        Schema::dropIfExists('cost_finalizations');

        Schema::dropIfExists('actual_costs');
    }
};
