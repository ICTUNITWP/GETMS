
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create(
            'actual_cost_histories',
            function (Blueprint $t) {

                $t->id();

                $t->foreignId('actual_cost_id')
                    ->constrained('actual_costs')
                    ->restrictOnDelete();

                $t->decimal('previous_amount', 15, 2)
                    ->nullable();

                $t->decimal('new_amount', 15, 2);

                $t->enum('action', [
                    'created',
                    'updated'
                ]);

                $t->foreignId('changed_by')
                    ->constrained('users')
                    ->restrictOnDelete();

                $t->timestamp('changed_at')
                    ->useCurrent();

                $t->index([
                    'actual_cost_id',
                    'changed_at'
                ], 'idx_actual_cost_history');

            }
        );
    }

    public function down(): void
    {
        Schema::dropIfExists(
            'actual_cost_histories'
        );
    }
};
