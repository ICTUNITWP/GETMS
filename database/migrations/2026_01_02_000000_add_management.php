<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void {
 Schema::create('resource_persons',function(Blueprint $t){$t->id();$t->string('name');$t->string('designation');$t->string('organization');$t->boolean('active')->default(true);$t->timestamps();});
 Schema::create('management_audits',function(Blueprint $t){$t->id();$t->foreignId('actor_id')->constrained('users');$t->string('action');$t->string('entity');$t->unsignedBigInteger('entity_id');$t->timestamps();});
 }
 public function down(): void {Schema::dropIfExists('management_audits');Schema::dropIfExists('resource_persons');}
};
