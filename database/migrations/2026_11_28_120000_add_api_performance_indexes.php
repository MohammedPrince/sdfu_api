<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Indexes for the student API hot paths:
 *  - notifications(user_id, read_at): unread badge counts and "mark all as read".
 *  - user_devices(fcm_token(191)): token register / unregister / invalid-token cleanup
 *    look devices up by token; fcm_token is TEXT, so MySQL needs a prefix index.
 */
return new class extends Migration {
    public function up(): void
    {
        Schema::table('notifications', function (Blueprint $table) {
            $table->index(['user_id', 'read_at'], 'notifications_user_id_read_at_index');
        });

        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            DB::statement('CREATE INDEX user_devices_fcm_token_index ON user_devices (fcm_token(191))');
        }
    }

    public function down(): void
    {
        Schema::table('notifications', function (Blueprint $table) {
            $table->dropIndex('notifications_user_id_read_at_index');
        });

        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            DB::statement('DROP INDEX user_devices_fcm_token_index ON user_devices');
        }
    }
};
