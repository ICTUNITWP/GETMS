
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create(
            'nic_correction_logs',
            function (Blueprint $t) {

                $t->id();

                $t->foreignId('candidate_id')
                    ->constrained('candidates');

                $t->foreignId('registration_id')
                    ->constrained('candidate_registrations');

                $t->text('previous_nic_encrypted');

                $t->text('corrected_nic_encrypted');

                $t->text('reason');

                $t->boolean('identity_verified')
                    ->default(false);

                $t->foreignId('corrected_by')
                    ->constrained('users');

                $t->timestamp('mfa_verified_at');

                $t->timestamp('corrected_at')
                    ->useCurrent();

                $t->index([
                    'candidate_id',
                    'corrected_at'
                ]);
            }
        );
    }

    public function down(): void
    {
        Schema::dropIfExists(
            'nic_correction_logs'
        );
    }
};
