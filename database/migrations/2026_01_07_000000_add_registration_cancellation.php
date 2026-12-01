
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table(
            'candidate_registrations',
            function (Blueprint $t) {

                $t->text('cancellation_reason')
                    ->nullable();

                $t->foreignId('cancelled_by')
                    ->nullable()
                    ->constrained('users');

                $t->timestamp('cancelled_at')
                    ->nullable();
            }
        );

        Schema::create(
            'registration_cancellation_logs',
            function (Blueprint $t) {

                $t->id();

                $t->foreignId('registration_id')
                    ->constrained('candidate_registrations');

                $t->foreignId('cancelled_by')
                    ->constrained('users');

                $t->text('reason');

                $t->json('previous_course_requests');

                $t->json('previous_enrollments');

                $t->timestamp('mfa_verified_at');

                $t->timestamp('cancelled_at')
                    ->useCurrent();

                $t->unique('registration_id');
            }
        );
    }

    public function down(): void
    {
        Schema::dropIfExists(
            'registration_cancellation_logs'
        );

        Schema::table(
            'candidate_registrations',
            function (Blueprint $t) {

                $t->dropConstrainedForeignId(
                    'cancelled_by'
                );

                $t->dropColumn([
                    'cancellation_reason',
                    'cancelled_at',
                ]);
            }
        );
    }
};
