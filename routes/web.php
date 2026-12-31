<?php

use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\MainController;
use App\Http\Controllers\Admin\MoodleSyncController;
use App\Http\Controllers\Admin\NotificationController;
use App\Http\Controllers\Admin\ScheduledCampaignController;
use App\Http\Controllers\Admin\ServerToolsController;
use App\Http\Controllers\Admin\AdminPermissionController;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Route;

//Clear All route
Route::get('/clear', function () {

    Artisan::call('optimize');
    Artisan::call('route:clear');
    Artisan::call('cache:clear');
    Artisan::call('config:clear');

    return 'Caching, routes, and configuration cleared successfully.';
})->name('clear');

//Home
Route::get('/', [MainController::class, 'index']);
Route::get('/privacy-policy', [MainController::class, 'privacyPolicy'])->name('privacy-policy');
Route::get('/test_connection', [MainController::class, 'testConnection']);

Route::prefix('admin')->name('admin.')->group(function () {

    Route::middleware('guest')->group(function () {
        Route::get('/', [AuthController::class, 'showLogin'])->name('login');
        Route::post('/login', [AuthController::class, 'login'])->name('login.submit');
    });

    /*
    |--------------------------------------------------------------------------
    | Protected Admin Area
    |--------------------------------------------------------------------------
    */

    Route::middleware('admin')->group(function () {


        Route::middleware('admin.permissions')->group(function () {

            Route::get('/users', [AdminPermissionController::class, 'manageUser'])
                ->name('users');

            Route::post('/users', [AdminPermissionController::class, 'storeUser'])
                ->name('users.store');

            Route::put('/users/{userId}', [AdminPermissionController::class, 'updateUser'])
                ->name('users.update');

            Route::delete('/users/{userId}', [AdminPermissionController::class, 'deleteUser'])
                ->name('users.destroy');

        });

        /*
        |--------------------------------------------------------------------------
        | User Permissions
        |--------------------------------------------------------------------------
        | Only role_id = 1 AND username = prince
        |--------------------------------------------------------------------------
        */

        Route::middleware('admin.permissions')->group(function () {

            Route::get('/permissions', [AdminPermissionController::class, 'index'])
                ->name('permissions');

            Route::post('/permissions/{userId}', [AdminPermissionController::class, 'update'])
                ->name('permissions.update');

        });


        /*
        |--------------------------------------------------------------------------
        | Server Tools (cache, migrate, maintenance, backups, logs)
        |--------------------------------------------------------------------------
        | Same access as User Permissions: role_id = 1 AND username = prince
        |--------------------------------------------------------------------------
        */

        Route::middleware(['admin.permissions', 'throttle:30,1'])->prefix('server-tools')->name('server-tools')->group(function () {

            Route::get('/', [ServerToolsController::class, 'index']);

            Route::post('/run', [ServerToolsController::class, 'run'])->name('.run');
            Route::post('/migrate', [ServerToolsController::class, 'migrate'])->name('.migrate');
            Route::post('/maintenance', [ServerToolsController::class, 'maintenance'])->name('.maintenance');

            Route::post('/backups', [ServerToolsController::class, 'backup'])->name('.backup');
            Route::get('/backups/{file}', [ServerToolsController::class, 'downloadBackup'])->name('.backup.download');
            Route::delete('/backups/{file}', [ServerToolsController::class, 'deleteBackup'])->name('.backup.delete');

            Route::get('/logs/{file}', [ServerToolsController::class, 'downloadLog'])->name('.log.download');
            Route::delete('/logs/{file}', [ServerToolsController::class, 'clearLog'])->name('.log.clear');

        });


        /*
        |--------------------------------------------------------------------------
        | Dashboard
        |--------------------------------------------------------------------------
        */

        Route::middleware('menu:dashboard')->group(function () {

            Route::get('/dashboard', [MainController::class, 'dashboard'])
                ->name('dashboard');

        });


        /*
        |--------------------------------------------------------------------------
        | Manage Application
        |--------------------------------------------------------------------------
        */

        Route::middleware('menu:manage_application')->group(function () {

            Route::post(
                '/manage/app-version',
                [MainController::class, 'storeAppVersion']
            )->name('manage.app-version.store');

            Route::put(
                '/manage/app-version/{id}',
                [MainController::class, 'updateAppVersion']
            )->name('manage.app-version.update');


            Route::delete(
                '/manage/app-version/{id}',
                [MainController::class, 'deleteAppVersion']
            )->name('manage.app-version.delete');

            Route::get('/manage', [MainController::class, 'manageApplication'])
                ->name('manage');

            Route::post('/manage', [MainController::class, 'updateApplication'])
                ->name('manage.update');

            Route::delete('/manage/settings/{setting}', [MainController::class, 'deleteApplicationSetting'])
                ->whereNumber('setting')
                ->name('manage.settings.delete');

        });


        /*
        |--------------------------------------------------------------------------
        | Notifications
        |--------------------------------------------------------------------------
        */

        Route::middleware('menu:notifications')->group(function () {

            Route::get('/notifications', [NotificationController::class, 'index'])
                ->name('notifications');

            Route::post('/notifications/push', [NotificationController::class, 'pushToGroup'])
                ->name('notifications.push');

            Route::post('/notifications/push-one', [NotificationController::class, 'pushToOne'])
                ->name('notifications.push.one');

            // First-login welcome message template
            Route::put('/notifications/welcome', [NotificationController::class, 'updateWelcome'])
                ->name('notifications.welcome.update');

            Route::get('/notifications/data', [NotificationController::class, 'data'])
                ->name('notifications.data');

            Route::delete('/notifications/{notification}', [NotificationController::class, 'destroy'])
                ->whereNumber('notification')
                ->name('notifications.destroy');

            Route::delete('/notifications', [NotificationController::class, 'destroyMany'])
                ->name('notifications.destroy.many');

            Route::delete('/notifications/all', [NotificationController::class, 'destroyAll'])
                ->name('notifications.destroy.all');

            Route::get('/notifications/test', [NotificationController::class, 'testFirebase']);

            // Scheduled campaigns (daily / weekly notifications from template sets)
            Route::post('/notifications/campaigns', [ScheduledCampaignController::class, 'store'])
                ->name('notifications.campaigns.store');

            Route::post('/notifications/campaigns/{campaign}/toggle', [ScheduledCampaignController::class, 'toggle'])
                ->name('notifications.campaigns.toggle');

            Route::post('/notifications/campaigns/{campaign}/send-now', [ScheduledCampaignController::class, 'sendNow'])
                ->name('notifications.campaigns.send');

            Route::put('/notifications/campaigns/{campaign}', [ScheduledCampaignController::class, 'update'])
                ->name('notifications.campaigns.update');

            Route::delete('/notifications/campaigns/{campaign}', [ScheduledCampaignController::class, 'destroy'])
                ->name('notifications.campaigns.destroy');

            Route::post('/notifications/templates', [ScheduledCampaignController::class, 'storeTemplate'])
                ->name('notifications.templates.store');

            Route::put('/notifications/templates/{template}', [ScheduledCampaignController::class, 'updateTemplate'])
                ->name('notifications.templates.update');

            Route::delete('/notifications/templates/{template}', [ScheduledCampaignController::class, 'destroyTemplate'])
                ->name('notifications.templates.destroy');

        });


        /*
        |--------------------------------------------------------------------------
        | Students
        |--------------------------------------------------------------------------
        */

        Route::middleware('menu:students')->group(function () {

            Route::get('/students', [MainController::class, 'students'])
                ->name('students');

            // Server-side data for the Students DataTable (must stay above /students/{studentId})
            Route::get('/students/data', [MainController::class, 'studentsData'])
                ->name('students.data');

            // Sync to Moodle tab: create Moodle accounts for SIS students
            Route::post('/students/moodle-sync/preview', [MoodleSyncController::class, 'preview'])
                ->name('students.moodle-sync.preview');

            Route::post('/students/moodle-sync/run', [MoodleSyncController::class, 'run'])
                ->middleware('throttle:60,1')
                ->name('students.moodle-sync.run');

            Route::get('/students/{studentId}', [MainController::class, 'showStudents'])
                ->name('students.show');

            // Suspend from the app: selected rows (JSON) and a single row
            Route::post('/students/suspend', [MainController::class, 'suspendStudents'])
                ->name('students.suspend-bulk');

            Route::patch('/students/{studentId}/suspend', [MainController::class, 'suspendStudent'])
                ->name('students.suspend');

            Route::patch('/students/{studentId}/status', [MainController::class, 'updateStudentAccountStatus'])
                ->name('students.status');

            Route::post('/students/{studentId}/reset-password', [MainController::class, 'resetPassword'])
                ->name('students.reset-password');

            Route::patch('/students/{studentId}/logout', [MainController::class, 'forceLogout'])
                ->name('students.logout');

            Route::patch('/students/logout-all', [MainController::class, 'forceLogoutAll'])
                ->name('students.forceLogoutAll');

        });


        /*
        |--------------------------------------------------------------------------
        | Reports
        |--------------------------------------------------------------------------
        */

        Route::middleware('menu:reports')->group(function () {

            Route::get('/reports', [MainController::class, 'reports'])
                ->name('reports');

        });


        /*
        |--------------------------------------------------------------------------
        | Pull Timetable
        |--------------------------------------------------------------------------
        */

        Route::middleware('menu:pull_timetable')->group(function () {

            Route::get('/timetable', [MainController::class, 'manageTimeTable'])
                ->name('timetable');

            Route::post('/timetable/fetch', [MainController::class, 'fetchTimetable'])
                ->name('timetable.fetch');

            Route::post('/timetable/server/config', [MainController::class, 'saveServerConfig'])
                ->name('timetable.server.config');

        });


        /*
        |--------------------------------------------------------------------------
        | Create / Edit / View Timetable
        |--------------------------------------------------------------------------
        */

        Route::middleware('menu:create_timetable')->group(function () {

            Route::get('/timetable/create', [MainController::class, 'createTimeTable'])
                ->name('timetable.create');

            Route::post('/timetable/create', [MainController::class, 'storeTimeTable'])
                ->name('timetable.store');

            Route::get('/timetable/display', [MainController::class, 'displayTimeTable'])
                ->name('timetable.display');

            Route::get(
                '/timetable/edit/{faculty_code}/{major_code}/{batch}/{ttid}/{type}',
                [MainController::class, 'editTimeTable']
            )->name('timetable.edit');

            Route::put(
                '/timetable/edit/{faculty_code}/{major_code}/{batch}/{ttid}',
                [MainController::class, 'updateTimeTable']
            )->name('timetable.update');

            Route::delete(
                '/timetable/{faculty_code}/{major_code}/{batch}/{ttid}',
                [MainController::class, 'deleteTimeTable']
            )->name('timetable.delete');

            Route::get(
                '/timetable/print/{faculty_code}/{major_code}/{batch}/{ttid}',
                [MainController::class, 'printTimeTable']
            )->name('timetable.print');

            Route::get(
                '/timetable/courses',
                [MainController::class, 'getTimetableCourses']
            )->name('timetable.courses');

        });

        /*
        |--------------------------------------------------------------------------
        | JS For Faculty, Major and Batch
        |--------------------------------------------------------------------------
        */

        Route::get('/manage/majors/{faculty_code}', [MainController::class, 'getMajors'])->name('manage.majors');

        /*
        |--------------------------------------------------------------------------
        | Logout
        |--------------------------------------------------------------------------
        */

        Route::post('/logout', [AuthController::class, 'logout'])
            ->name('logout');

    });

});