
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create(
            'annual_expiration_logs',
            function (Blueprint $t) {

                $t->id();

                $t->foreignId('course_request_id')
                    ->constrained('candidate_course_requests');

                $t->foreignId('training_year_id')
                    ->constrained('training_years');

                $t->string('previous_status', 30);

                $t->string('new_status', 30)
                    ->default('expired');

                $t->timestamp('expired_at')
                    ->useCurrent();

                $t->unique('course_request_id');
            }
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('annual_expiration_logs');
    }
};
