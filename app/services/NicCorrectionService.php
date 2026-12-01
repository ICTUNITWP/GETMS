<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Validation\ValidationException;
use Illuminate\Database\QueryException;

class NicCorrectionService
{
    /*
    |--------------------------------------------------------------------------
    | Feature Availability
    |--------------------------------------------------------------------------
    */

    public function isAvailable(): bool
    {
        return false;
    }

    /*
    |--------------------------------------------------------------------------
    | Public NIC Correction Entry Point
    |--------------------------------------------------------------------------
    */

    public function correct(
        int $registrationId,
        int $actorId,
        string $correctedNic,
        string $reason,
        bool $identityVerified
    ): void {

        $actor = DB::table('users')
            ->where('id', $actorId)
            ->where('active', true)
            ->where('role', 'ptr_officer')
            ->first();

        abort_unless($actor, 403);

        /*
         * Keep NIC correction disabled until
         * actual MFA integration is completed.
         */

        abort_unless(
            $this->isAvailable(),
            403,
            'NIC correction is not yet available.'
        );

        /*
         * Validate correction reason.
         */

        $reason = trim($reason);

        if (
            $reason === '' ||
            mb_strlen($reason) > 2000
        ) {

            throw ValidationException::withMessages([
                'reason' =>
                    'A valid correction reason is required.'
            ]);
        }

        /*
         * Supporting document verification.
         */

        if (!$identityVerified) {

            throw ValidationException::withMessages([
                'identity_verified' =>
                    'Candidate identity must be verified.'
            ]);
        }

        /*
         * Reuse existing GETMS NIC normalization.
         */

        $normalizedNic = \getmsNormalizeNic(
            $correctedNic
        );

        /*
         * Actual server-side MFA verification
         * will be integrated in Phase 08.
         *
         * Never accept an MFA verification
         * timestamp directly from form input.
         */

        abort(
            403,
            'MFA verification is required.'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Internal NIC Correction Transaction
    |--------------------------------------------------------------------------
    |
    | This method must only be called after successful
    | server-side MFA verification.
    |
    */

    private function applyCorrection(
        int $registrationId,
        int $actorId,
        string $normalizedNic,
        string $reason,
        $mfaVerifiedAt
    ): void {

        $newNicLookup = hash_hmac(
            'sha256',
            $normalizedNic,
            config('app.key')
        );

        try {

            DB::transaction(function () use (
                $registrationId,
                $actorId,
                $normalizedNic,
                $newNicLookup,
                $reason,
                $mfaVerifiedAt
            ) {

                /*
                 * Revalidate authorized officer.
                 */

                $actor = DB::table('users')
                    ->where('id', $actorId)
                    ->where('active', true)
                    ->where('role', 'ptr_officer')
                    ->lockForUpdate()
                    ->first();

                abort_unless($actor, 403);

                /*
                 * Locate the annual registration.
                 */

                $initialRegistration = DB::table(
                    'candidate_registrations'
                )->find($registrationId);

                abort_unless(
                    $initialRegistration,
                    404
                );

                /*
                 * Lock the candidate identity.
                 */

                $candidate = DB::table('candidates')
                    ->where(
                        'id',
                        $initialRegistration->candidate_id
                    )
                    ->lockForUpdate()
                    ->first();

                abort_unless($candidate, 404);

                /*
                 * Lock and revalidate registration.
                 */

                $registration = DB::table(
                    'candidate_registrations'
                )
                    ->where('id', $registrationId)
                    ->lockForUpdate()
                    ->first();

                abort_unless(
                    $registration &&
                    (int) $registration->candidate_id ===
                    (int) $candidate->id,
                    404
                );

                abort_unless(
                    $registration->status === 'registered',
                    422,
                    'Registration is not active.'
                );

                /*
                 * Prevent correction to the same NIC.
                 */

                if (
                    hash_equals(
                        $candidate->nic_lookup,
                        $newNicLookup
                    )
                ) {

                    throw ValidationException::withMessages([
                        'nic' =>
                            'The corrected NIC is identical to the current NIC.'
                    ]);
                }

                /*
                 * Check whether the corrected NIC
                 * belongs to another candidate.
                 */

                $duplicateExists = DB::table('candidates')
                    ->where('nic_lookup', $newNicLookup)
                    ->where('id', '<>', $candidate->id)
                    ->exists();

                if ($duplicateExists) {

                    throw ValidationException::withMessages([
                        'nic' =>
                            'This NIC belongs to another candidate.'
                    ]);
                }

                /*
                 * Encrypt corrected NIC.
                 */

                $newNicEncrypted = Crypt::encryptString(
                    $normalizedNic
                );

                $now = now();

                /*
                 * Preserve NIC correction history.
                 */

                DB::table('nic_correction_logs')
                    ->insert([

                        'candidate_id' =>
                            $candidate->id,

                        'registration_id' =>
                            $registration->id,

                        'previous_nic_encrypted' =>
                            $candidate->nic_encrypted,

                        'corrected_nic_encrypted' =>
                            $newNicEncrypted,

                        'reason' =>
                            $reason,

                        'identity_verified' =>
                            true,

                        'corrected_by' =>
                            $actor->id,

                        'mfa_verified_at' =>
                            $mfaVerifiedAt,

                        'corrected_at' =>
                            $now,
                    ]);

                /*
                 * Update candidate identity.
                 */

                DB::table('candidates')
                    ->where('id', $candidate->id)
                    ->update([

                        'nic_encrypted' =>
                            $newNicEncrypted,

                        'nic_lookup' =>
                            $newNicLookup,

                        'updated_at' =>
                            $now,
                    ]);

                /*
                 * Operational audit log.
                 */

                DB::table('management_audits')
                    ->insert([

                        'actor_id' =>
                            $actor->id,

                        'action' =>
                            'candidate_nic_corrected',

                        'entity' =>
                            'candidates',

                        'entity_id' =>
                            $candidate->id,

                        'created_at' =>
                            $now,

                        'updated_at' =>
                            $now,
                    ]);

            }, 3);

        } catch (QueryException $e) {

            /*
             * Handle concurrent duplicate NIC updates.
             */

            if (
                (int) ($e->errorInfo[1] ?? 0) === 1062
            ) {

                throw ValidationException::withMessages([
                    'nic' =>
                        'A duplicate record prevented NIC correction.'
                ]);
            }

            throw $e;
        }
    }
}
