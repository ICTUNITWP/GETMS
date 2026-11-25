<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('candidate_registrations', function (Blueprint $table) {
            $table->string('department')->nullable();
            $table->string('contact_number', 20)->nullable();
            $table->string('email')->nullable();
            $table->boolean('offline_approval_confirmed')
                ->default(false);
        });
    }

    public function down(): void
    {
        Schema::table('candidate_registrations', function (Blueprint $table) {
            $table->dropColumn([
                'department',
                'contact_number',
                'email',
                'offline_approval_confirmed'
            ]);
        });
    }
};