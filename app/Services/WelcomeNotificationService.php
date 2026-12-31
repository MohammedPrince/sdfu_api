<?php

namespace App\Services;

use App\Models\Notification;
use App\Models\User;
use App\Models\UserDevice;
use App\Models\WelcomeNotification;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;

/**
 * Welcome message on a student's first login only.
 *
 * 1. First login        → the message goes into the student's in-app inbox.
 * 2. Device registered  → the same message is pushed to the phone (once).
 *
 * The app registers its FCM token right after login, so step 2 is what
 * actually shows the notification. Each step is claimed with a conditional
 * UPDATE, so two requests at the same time can't send it twice.
 * Errors are logged and never break login or token registration.
 */
class WelcomeNotificationService
{
    /** Don't push a "welcome" to someone who first logged in long ago. */
    private const PUSH_WINDOW_HOURS = 24;

    public function afterLogin(User $user): void
    {
        try {
            if ($user->welcome_sent_at !== null || (int) $user->role_id !== 2) {
                return;
            }

            // Claim the first-login welcome (only one request can win)
            $claimed = User::query()
                ->whereKey($user->id)
                ->whereNull('welcome_sent_at')
                ->update(['welcome_sent_at' => now()]);

            if ($claimed !== 1) {
                return;
            }

            $template = WelcomeNotification::current();

            // Turned off: this login still counts as the first one
            if (!$template->is_active) {
                User::query()->whereKey($user->id)->update(['welcome_pushed_at' => now()]);

                return;
            }

            $message = $template->renderFor($user);

            Notification::create([
                'user_id' => $user->id,
                'title' => $message['title'],
                'body' => $message['body'],
                'type' => $template->type,
                'data' => ['welcome' => true],
            ]);

            // A device registered earlier (e.g. reinstall) can be pushed right away
            $devices = UserDevice::query()
                ->where('user_id', $user->id)
                ->where('is_active', true)
                ->whereNotNull('fcm_token')
                ->get();

            if ($devices->isNotEmpty()) {
                $this->push($user, $devices, $message, $template->type);
            }
        } catch (\Throwable $e) {
            Log::error('Welcome notification (login) failed', [
                'user_id' => $user->id,
                'message' => $e->getMessage(),
            ]);
        }
    }

    public function afterDeviceRegistered(User $user, UserDevice $device): void
    {
        try {
            $user->refresh();

            if ($user->welcome_sent_at === null || $user->welcome_pushed_at !== null) {
                return;
            }

            $template = WelcomeNotification::current();

            if (!$template->is_active || $user->welcome_sent_at->lt(now()->subHours(self::PUSH_WINDOW_HOURS))) {
                User::query()->whereKey($user->id)->update(['welcome_pushed_at' => now()]);

                return;
            }

            $this->push($user, collect([$device]), $template->renderFor($user), $template->type);
        } catch (\Throwable $e) {
            Log::error('Welcome notification (device) failed', [
                'user_id' => $user->id,
                'message' => $e->getMessage(),
            ]);
        }
    }

    /**
     * @param array{title:string, body:string} $message
     */
    private function push(User $user, Collection $devices, array $message, string $type): void
    {
        $claimed = User::query()
            ->whereKey($user->id)
            ->whereNull('welcome_pushed_at')
            ->update(['welcome_pushed_at' => now()]);

        if ($claimed !== 1) {
            return;
        }

        $result = app(FirebaseNotificationService::class)->pushToDevices(
            $devices,
            $message['title'],
            $message['body'],
            $type,
            ['welcome' => true]
        );

        // Nothing delivered (bad token, FCM down): allow the next registration to retry
        if ($result['success'] === 0) {
            User::query()->whereKey($user->id)->update(['welcome_pushed_at' => null]);
        }
    }
}
