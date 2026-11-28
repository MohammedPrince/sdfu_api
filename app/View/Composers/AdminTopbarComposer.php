<?php

namespace App\View\Composers;

use App\Helpers\Helper;
use App\Models\Notification;
use App\Models\ScheduledCampaign;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Throwable;

/**
 * Feeds the notifications bell in the admin top bar:
 * the latest push "sends" (one row per send, not per student) and
 * the scheduled campaigns that are running.
 */
class AdminTopbarComposer
{
    private const SEND_LIMIT = 6;

    public function compose(View $view): void
    {
        $canSeeNotifications = Helper::canAccessAdminMenu('notifications');

        $view->with([
            'topbarCanSeeNotifications' => $canSeeNotifications,
            'topbarSends' => $canSeeNotifications ? $this->recentSends() : collect(),
            'topbarCampaigns' => $canSeeNotifications ? $this->activeCampaigns() : collect(),
        ]);
    }

    /**
     * One push to many students is stored as one row per student,
     * so rows sharing title + type + minute are folded into one "send".
     */
    private function recentSends(): Collection
    {
        try {
            return Notification::query()
                ->select([
                    'title',
                    'type',
                    DB::raw('MIN(created_at) as sent_at'),
                    DB::raw('COUNT(*) as recipients'),
                    DB::raw('SUM(CASE WHEN read_at IS NULL THEN 0 ELSE 1 END) as read_count'),
                ])
                ->where('created_at', '>=', now()->subDays(30))
                ->groupBy('title', 'type', DB::raw("DATE_FORMAT(created_at, '%Y-%m-%d %H:%i')"))
                ->orderByDesc('sent_at')
                ->limit(self::SEND_LIMIT)
                ->get()
                ->map(function ($send) {
                    $send->sent_at = Carbon::parse($send->sent_at);
                    $send->recipients = (int) $send->recipients;
                    $send->read_count = (int) $send->read_count;

                    return $send;
                });
        } catch (Throwable $e) {
            report($e);

            return collect();
        }
    }

    private function activeCampaigns(): Collection
    {
        try {
            return ScheduledCampaign::query()
                ->where('status', ScheduledCampaign::STATUS_ACTIVE)
                ->latest()
                ->limit(3)
                ->get();
        } catch (Throwable $e) {
            // Table missing until the campaigns migration has run
            return collect();
        }
    }
}
