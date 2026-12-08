<?php
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
Artisan::command('getms:provision-dev-admin',function(){if(!app()->environment('local')){ $this->error('Local development only');return 1; }$username=$this->ask('Username');$password=$this->secret('Password (minimum 4 characters)');if(!$username||strlen($password??'')<4)return 1;DB::table('users')->insert(['name'=>'Development Administrator','username'=>$username,'password'=>Hash::make($password),'role'=>'system_admin','active'=>true,'created_at'=>now(),'updated_at'=>now()]);$this->info('Development account created');});

Artisan::command('getms:dev-offerings {year}', function () {

    if (!app()->environment('local')) {
        $this->error('Local development only.');
        return 1;
    }

    $year = DB::table('training_years')
        ->where('year', $this->argument('year'))
        ->where('registration_open', true)
        ->first();

    if (!$year) {
        $this->error('Open training year not found.');
        return 1;
    }

    $courses = DB::table('courses')
        ->where('active', true)
        ->get();

    if ($courses->isEmpty()) {
        $this->error('No active courses found.');
        return 1;
    }

    foreach ($courses as $course) {

        DB::table('course_offerings')->insertOrIgnore([
            'course_id' => $course->id,
            'training_year_id' => $year->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

    }

    $this->info('Development course offerings created.');

    return 0;

});


/*
|--------------------------------------------------------------------------
| Annual Pending and Pool Expiration
|--------------------------------------------------------------------------
*/

Artisan::command(
    'getms:expire-requests {--dry-run}',
    function () {

        $currentYear = now('Asia/Colombo')->year;

        $query = DB::table('candidate_course_requests as ccr')
            ->join(
                'candidate_registrations as cr',
                'cr.id',
                '=',
                'ccr.registration_id'
            )
            ->join(
                'training_years as ty',
                'ty.id',
                '=',
                'cr.training_year_id'
            )
            ->where('ty.year', '<', $currentYear)
            ->where('cr.status', 'registered')
            ->whereIn('ccr.status', [
                'pending_enrollment',
                'pool'
            ]);

        if ($this->option('dry-run')) {

            $count = (clone $query)->count();

            $this->info(
                $count . ' course request(s) eligible for expiration.'
            );

            return 0;
        }

        $expiredCount = 0;

        $query->select('ccr.id as request_id')
            ->chunkById(
                200,
                function ($records) use (
                    &$expiredCount,
                    $currentYear
                ) {

                    foreach ($records as $record) {

                        $updated = DB::transaction(
                            function () use (
                                $record,
                                $currentYear
                            ) {

                                $initial = DB::table(
                                    'candidate_course_requests'
                                )->find($record->request_id);

                                if (!$initial) {
                                    return 0;
                                }

                                $registration = DB::table(
                                    'candidate_registrations'
                                )
                                    ->where(
                                        'id',
                                        $initial->registration_id
                                    )
                                    ->lockForUpdate()
                                    ->first();

                                if (
                                    !$registration ||
                                    $registration->status !== 'registered'
                                ) {
                                    return 0;
                                }

                                $year = DB::table('training_years')
                                    ->find(
                                        $registration->training_year_id
                                    );

                                if (
                                    !$year ||
                                    $year->year >= $currentYear
                                ) {
                                    return 0;
                                }

                                $courseRequest = DB::table(
                                    'candidate_course_requests'
                                )
                                    ->where(
                                        'id',
                                        $record->request_id
                                    )
                                    ->lockForUpdate()
                                    ->first();

                                if (
                                    !$courseRequest ||
                                    !in_array(
                                        $courseRequest->status,
                                        [
                                            'pending_enrollment',
                                            'pool'
                                        ],
                                        true
                                    )
                                ) {
                                    return 0;
                                }

                                $hasActiveEnrollment = DB::table(
                                    'course_enrollments'
                                )
                                    ->where(
                                        'candidate_course_request_id',
                                        $courseRequest->id
                                    )
                                    ->where('status', 'enrolled')
                                    ->exists();

                                if ($hasActiveEnrollment) {

                                    throw new \RuntimeException(
                                        'Inconsistent enrollment for request ID: '
                                        . $courseRequest->id
                                    );
                                }

                                DB::table('annual_expiration_logs')
                                    ->insert([
                                        'course_request_id' =>
                                            $courseRequest->id,

                                        'training_year_id' =>
                                            $registration->training_year_id,

                                        'previous_status' =>
                                            $courseRequest->status,

                                        'new_status' => 'expired',

                                        'expired_at' => now(),
                                    ]);

                                return DB::table(
                                    'candidate_course_requests'
                                )
                                    ->where('id', $courseRequest->id)
                                    ->update([
                                        'status' => 'expired',
                                        'updated_at' => now(),
                                    ]);

                            },
                            3
                        );

                        $expiredCount += $updated;
                    }

                },
                'ccr.id',
                'request_id'
            );

        $this->info(
            $expiredCount . ' course request(s) expired successfully.'
        );

        return 0;

    }
)->purpose(
    'Expire pending and pool course requests from previous training years'
);

\Illuminate\Support\Facades\Schedule::command(
    'getms:expire-requests'
)
    ->dailyAt('00:05')
    ->timezone('Asia/Colombo')
    ->withoutOverlapping();

/*
|--------------------------------------------------------------------------
| Temporary Report Export Cleanup
|--------------------------------------------------------------------------
*/

Artisan::command(
    'getms:cleanup-report-exports {--dry-run}',
    function () {

        $directory = storage_path(
            'app/private/report-exports'
        );

        if (!is_dir($directory)) {

            $this->info(
                'No temporary report export directory found.'
            );

            return 0;
        }

        if (is_link($directory)) {

            $this->error(
                'Invalid report export directory.'
            );

            return 1;
        }

        $cutoff = now()->subHours(24)->timestamp;

        $eligibleCount = 0;
        $deletedCount = 0;
        $failedCount = 0;

        foreach (
            new \DirectoryIterator($directory)
            as $file
        ) {

            if (
                $file->isDot() ||
                $file->isLink() ||
                !$file->isFile()
            ) {
                continue;
            }

            $filename = $file->getFilename();

            if (!preg_match(
                '/^getms_excel_[a-f0-9]{32}\.tmp$/D',
                $filename
            )) {
                continue;
            }

            if ($file->getMTime() >= $cutoff) {
                continue;
            }

            $eligibleCount++;

            if ($this->option('dry-run')) {
                continue;
            }

            if (@unlink($file->getPathname())) {

                $deletedCount++;

            } else {

                $failedCount++;

            }
        }

        if ($this->option('dry-run')) {

            $this->info(
                $eligibleCount
                . ' temporary export file(s) eligible for cleanup.'
            );

            return 0;
        }

        $this->info(
            $deletedCount
            . ' temporary export file(s) deleted.'
        );

        if ($failedCount > 0) {

            $this->warn(
                $failedCount
                . ' temporary export file(s) could not be deleted.'
            );

            return 1;
        }

        return 0;

    }

)->purpose(
    'Remove abandoned temporary report export files'
);


/*
|--------------------------------------------------------------------------
| Scheduled Report Export Cleanup
|--------------------------------------------------------------------------
*/

\Illuminate\Support\Facades\Schedule::command(
    'getms:cleanup-report-exports'
)
    ->dailyAt('02:15')
    ->timezone('Asia/Colombo')
    ->withoutOverlapping();