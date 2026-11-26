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