<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void {
 Schema::create('offices',function(Blueprint $t){$t->id();$t->string('code')->unique();$t->string('name');$t->text('address');$t->string('email');$t->boolean('active')->default(true);$t->timestamps();});
 Schema::create('users',function(Blueprint $t){$t->id();$t->string('name');$t->string('username')->unique();$t->string('password');$t->string('role');$t->foreignId('office_id')->nullable()->constrained();$t->boolean('active')->default(true);$t->timestamps();});
 Schema::create('training_years',function(Blueprint $t){$t->id();$t->unsignedSmallInteger('year')->unique();$t->boolean('registration_open')->default(false);$t->timestamps();});
 Schema::create('courses',function(Blueprint $t){$t->id();$t->string('code')->unique();$t->string('name');$t->boolean('active')->default(true);$t->timestamps();});
 Schema::create('course_offerings',function(Blueprint $t){$t->id();$t->foreignId('course_id')->constrained();$t->foreignId('training_year_id')->constrained();$t->unique(['course_id','training_year_id']);$t->timestamps();});
 Schema::create('candidates',function(Blueprint $t){$t->id();$t->text('nic_encrypted');$t->string('nic_lookup',64)->unique();$t->timestamps();});
 Schema::create('candidate_registrations',function(Blueprint $t){$t->id();$t->foreignId('candidate_id')->constrained();$t->foreignId('office_id')->constrained();$t->foreignId('training_year_id')->constrained();$t->foreignId('registered_by')->constrained('users');$t->string('name');$t->string('designation');$t->string('status')->default('registered');$t->unsignedTinyInteger('active_key')->nullable()->storedAs("CASE WHEN status = 'registered' THEN 1 ELSE NULL END");$t->unique(['candidate_id','training_year_id','active_key'], 'uq_candidate_year_active');$t->timestamps();});
 Schema::create('candidate_course_requests',function(Blueprint $t){$t->id();$t->foreignId('registration_id')->constrained('candidate_registrations');$t->foreignId('course_offering_id')->constrained();$t->string('status')->default('pending_enrollment');$t->unique(['registration_id','course_offering_id'], 'uq_registration_offering');$t->timestamps();});
 }
 public function down(): void {foreach(['candidate_course_requests','candidate_registrations','candidates','course_offerings','courses','training_years','users','offices'] as $table) Schema::dropIfExists($table);}
};
