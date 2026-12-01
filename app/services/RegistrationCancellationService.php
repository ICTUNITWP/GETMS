<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RegistrationCancellationService
{
    /*
    |--------------------------------------------------------------------------
    | Cancellation Readiness
    |--------------------------------------------------------------------------
    |
    | Cancellation remains disabled until the Attendance
    | Management and MFA modules are fully integrated.
    |
    */

    public function isAvailable(): bool
    {
        return false;
    }

    /*
    |--------------------------------------------------------------------------
    | Cancel Registration
    |--------------------------------------------------------------------------
    */

    public function cancel(
        int $registrationId,
        int $actorId,
        string $reason
    ): void {

        $actor = DB::table('users')
            ->where('id', $actorId)
            ->where('active', true)
            ->first();

        abort_unless(
            $actor &&
            $actor->role === 'ptr_officer',
            403
        );

        $reason = trim($reason);

        if (
            $reason === '' ||
            mb_strlen($reason) > 2000
        ) {
            throw ValidationException::withMessages([
                'reason' =>
                    'A valid cancellation reason is required.'
            ]);
        }

        /*
         * Fail closed until security and attendance
         * verification are implemented.
         */

        abort_unless(
            $this->isAvailable(),
            403,
            'Registration cancellation is not yet available.'
        );

        /*
         * This guard must be replaced with actual
         * server-side MFA and attendance verification
         * during integration.
         */

        abort(
            403,
            'MFA and attendance verification are required.'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Internal Cancellation Transaction
    |--------------------------------------------------------------------------
    |
    | This method must only be called after successful
    | server-side MFA verification and an attendance
    | eligibility check within the same transaction.
    |
    */

    private function applyCancellation(
        object $registration,
        object $actor,
        string $reason,
        $mfaVerifiedAt
    ): void {

        $now = now();

        $requests = DB::table('candidate_course_requests')
            ->where('registration_id', $registration->id)
            ->orderBy('id')
            ->lockForUpdate()
            ->get();

        $enrollments = DB::table('course_enrollments')
            ->whereIn(
                'candidate_course_request_id',
                $requests->pluck('id')
            )
            ->orderBy('id')
            ->lockForUpdate()
            ->get();

        /*
         * Preserve previous states before making changes.
         */

        DB::table('registration_cancellation_logs')
            ->insert([

                'registration_id' => $registration->id,

                'cancelled_by' => $actor->id,

                'reason' => $reason,

                'previous_course_requests' =>
                    json_encode(
                        $requests->map(fn ($record) => [
                            'id' => $record->id,
                            'status' => $record->status,
                        ])->values(),
                        JSON_THROW_ON_ERROR
                    ),

                'previous_enrollments' =>
                    json_encode(
                        $enrollments->map(fn ($record) => [
                            'id' => $record->id,
                            'status' => $record->status,
                        ])->values(),
                        JSON_THROW_ON_ERROR
                    ),

                'mfa_verified_at' => $mfaVerifiedAt,

                'cancelled_at' => $now,
            ]);

        /*
         * Cancel active enrollments.
         * Historical enrollment records are preserved.
         */

        foreach ($enrollments as $enrollment) {

            if ($enrollment->status !== 'enrolled') {
                continue;
            }

            DB::table('course_enrollments')
                ->where('id', $enrollment->id)
                ->update([
                    'status' => 'cancelled',

                    'status_reason' =>
                        'Registration cancelled: ' . $reason,

                    'status_changed_by' => $actor->id,

                    'status_changed_at' => $now,

                    'updated_at' => $now,
                ]);

            DB::table('enrollment_status_histories')
                ->insert([

                    'course_enrollment_id' =>
                        $enrollment->id,

                    'previous_status' =>
                        $enrollment->status,

                    'new_status' => 'cancelled',

                    'reason' =>
                        'Registration cancelled: ' . $reason,

                    'changed_by' => $actor->id,

                    'changed_at' => $now,

                    'created_at' => $now,

                    'updated_at' => $now,
                ]);

            DB::table('management_audits')
                ->insert([

                    'actor_id' => $actor->id,

                    'action' =>
                        'enrollment_cancelled',

                    'entity' =>
                        'course_enrollments',

                    'entity_id' => $enrollment->id,

                    'created_at' => $now,

                    'updated_at' => $now,
                ]);
        }

        /*
         * Cancel associated course requests.
         */

        DB::table('candidate_course_requests')
            ->where(
                'registration_id',
                $registration->id
            )
            ->update([
                'status' => 'cancelled',
                'updated_at' => $now,
            ]);

        /*
         * Cancel the annual registration.
         */

        DB::table('candidate_registrations')
            ->where('id', $registration->id)
            ->update([
                'status' => 'cancelled',

                'cancellation_reason' => $reason,

                'cancelled_by' => $actor->id,

                'cancelled_at' => $now,

                'updated_at' => $now,
            ]);

        /*
         * Registration cancellation audit.
         */

        DB::table('management_audits')
            ->insert([

                'actor_id' => $actor->id,

                'action' =>
                    'candidate_registration_cancelled',

                'entity' =>
                    'candidate_registrations',

                'entity_id' => $registration->id,

                'created_at' => $now,

                'updated_at' => $now,
            ]);
    }
}
