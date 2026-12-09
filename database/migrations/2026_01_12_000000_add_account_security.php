<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {

            $table->string('session_token_hash', 64)
                ->nullable();

            $table->unsignedBigInteger('session_last_activity')
                ->nullable();

            $table->unsignedTinyInteger('failed_login_attempts')
                ->default(0);

            $table->unsignedBigInteger('login_locked_until')
                ->nullable();

        });

        Schema::create('security_events', function (Blueprint $table) {

            $table->id();

            $table->foreignId('user_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->string('event', 50);

            $table->string('ip_address', 45)
                ->nullable();

            $table->timestamp('occurred_at');

            $table->index(
                ['user_id', 'occurred_at'],
                'sec_user_time_idx'
            );

            $table->index(
                ['event', 'occurred_at'],
                'sec_event_time_idx'
            );

            $table->index('occurred_at');

        });
    }

    public function down(): void
    {
        Schema::dropIfExists('security_events');

        Schema::table('users', function (Blueprint $table) {

            $table->dropColumn([
                'session_token_hash',
                'session_last_activity',
                'failed_login_attempts',
                'login_locked_until',
            ]);

        });
    }
};
