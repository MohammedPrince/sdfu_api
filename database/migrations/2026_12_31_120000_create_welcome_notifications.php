<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Welcome notification sent once, on a student's first login.
     * The template (one row) is editable in Admin → Notifications → Welcome message.
     */
    public function up(): void
    {
        Schema::create('welcome_notifications', function (Blueprint $table) {
            $table->id();
            $table->string('title', 255);
            $table->text('body');
            $table->string('type', 50)->default('general');
            $table->boolean('is_active')->default(true);
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();
        });

        DB::table('welcome_notifications')->insert([
            'title' => '🎓 Welcome to Student Desk',
            'body' => "Your university experience just got easier. Stay connected with Future University and access your academic services, updates, and announcements — all in one place.\n\nWe're glad to have you on board!",
            'type' => 'general',
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        Schema::table('users', function (Blueprint $table) {
            // Inbox message created (first login)
            $table->timestamp('welcome_sent_at')->nullable()->after('suspension_reason');
            // Push delivered to the phone (once the app registered its FCM token)
            $table->timestamp('welcome_pushed_at')->nullable()->after('welcome_sent_at');
        });

        // Students who already used the app are not "new": mark them as welcomed
        DB::table('users')
            ->where('role_id', 2)
            ->update([
                'welcome_sent_at' => DB::raw('COALESCE(created_at, NOW())'),
                'welcome_pushed_at' => DB::raw('COALESCE(created_at, NOW())'),
            ]);
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['welcome_sent_at', 'welcome_pushed_at']);
        });

        Schema::dropIfExists('welcome_notifications');
    }
};
