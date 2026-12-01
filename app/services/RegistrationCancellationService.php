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
    | Registration Attendance Verification
    |--------------------------------------------------------------------------
    */

    public function hasAttendance(
        int $registrationId
    ): bool {

        return DB::table('attendance_records as ar')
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
            ->where(
                'ccr.registration_id',
                $registrationId
            )
            ->exists();
    }


    /*
    |--------------------------------------------------------------------------
    | Registration Cancellation Eligibility
    |--------------------------------------------------------------------------
    */

    public function getEligibility(
        int $registrationId
    ): array {

        $registration = DB::table(
            'candidate_registrations'
        )
            ->where('id', $registrationId)
            ->first();

        if (!$registration) {

            return [
                'eligible' => false,
                'message' => 'Registration not found.',
            ];
        }

        if ($registration->status !== 'registered') {

            return [
                'eligible' => false,
                'message' =>
                    'Only active registrations can be cancelled.',
            ];
        }

        /*
        * Check all historical attendance records,
        * regardless of current enrollment status.
        */

        if ($this->hasAttendance($registrationId)) {

            return [
                'eligible' => false,
                'message' =>
                    'Registration cannot be cancelled because attendance has already been recorded.',
            ];
        }

        /*
        * Protect historical terminal enrollments.
        */

        $hasTerminalEnrollment =
            DB::table('course_enrollments as ce')
                ->join(
                    'candidate_course_requests as ccr',
                    'ccr.id',
                    '=',
                    'ce.candidate_course_request_id'
                )
                ->where(
                    'ccr.registration_id',
                    $registrationId
                )
                ->whereIn(
                    'ce.status',
                    ['absent', 'completed']
                )
                ->exists();

        if ($hasTerminalEnrollment) {

            return [
                'eligible' => false,
                'message' =>
                    'Registration contains finalized enrollment history and cannot be cancelled.',
            ];
        }

        return [
            'eligible' => true,
            'message' =>
                'No attendance records or finalized enrollments were found. MFA verification is required before cancellation.',
        ];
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


    /*
    * Cancellation must execute inside a transaction.
    */

    abort_unless(
        DB::transactionLevel() > 0,
        500,
        'Registration cancellation requires a database transaction.'
    );

    /*
    * Lock and revalidate the annual registration.
    */

    $registration = DB::table('candidate_registrations')
        ->where('id', $registration->id)
        ->lockForUpdate()
        ->first();

    abort_unless($registration, 404);

    abort_unless(
        $registration->status === 'registered',
        422,
        'Registration is no longer active.'
    );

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
        * Final attendance check using a locking read.
        *
        * Check historical enrollments as well as
        * currently active enrollments.
        */

        $attendanceRecord = DB::table('attendance_records')
            ->whereIn(
                'course_enrollment_id',
                $enrollments->pluck('id')
            )
            ->lockForUpdate()
            ->first();

        if ($attendanceRecord) {

            throw ValidationException::withMessages([

                'registration' =>
                    'Registration cannot be cancelled because attendance has already been recorded.',

            ]);
        }

        /*
        * Protect finalized enrollment states.
        */

        $hasTerminalEnrollment = $enrollments->contains(
            fn ($enrollment) => in_array(
                $enrollment->status,
                ['absent', 'completed'],
                true
            )
        );

        if ($hasTerminalEnrollment) {

            throw ValidationException::withMessages([

                'registration' =>
                    'Registration contains finalized enrollment history.',

            ]);
        }

        $hasTerminalRequest = $requests->contains(
            fn ($request) => in_array(
                $request->status,
                ['absent', 'completed'],
                true
            )
        );

        if ($hasTerminalRequest) {

            throw ValidationException::withMessages([

                'registration' =>
                    'Registration contains finalized course requests.',

            ]);
        }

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
            ->whereIn('status', [
                'pending_enrollment',
                'enrolled',
                'pool',
            ])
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
