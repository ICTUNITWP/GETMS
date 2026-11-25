<?php
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
Artisan::command('getms:provision-dev-admin',function(){if(!app()->environment('local')){ $this->error('Local development only');return 1; }$username=$this->ask('Username');$password=$this->secret('Password (minimum 4 characters)');if(!$username||strlen($password??'')<4)return 1;DB::table('users')->insert(['name'=>'Development Administrator','username'=>$username,'password'=>Hash::make($password),'role'=>'system_admin','active'=>true,'created_at'=>now(),'updated_at'=>now()]);$this->info('Development account created');});
