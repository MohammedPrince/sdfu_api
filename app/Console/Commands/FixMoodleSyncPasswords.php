<?php

namespace App\Console\Commands;

use App\Helpers\Helper;
use App\Models\User;
use App\Services\MoodleSyncService;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * The first version of the Moodle sync set passwords to "{stud_id}@@FUni".
 * The agreed format is "{stud_id}@FUni". This command moves accounts that
 * STILL have the old default password to the new one, in Moodle (mdl_user)
 * and in the app's local copy (users.password). An account whose password
 * was changed by the student or an admin no longer matches and is left alone.
 *
 * Dry run by default; --apply writes.
 */
class FixMoodleSyncPasswords extends Command
{
    protected $signature = 'moodle:fix-sync-passwords
        {--since=2026-12-28 : Only accounts created on or after this date (when the sync was introduced)}
        {--apply : Write the changes (without it, only reports what would change)}';

    protected $description = 'Change synced Moodle/app passwords from {stud_id}@@FUni to {stud_id}@FUni';

    public function handle(): int
    {
        $since = Carbon::parse($this->option('since'))->startOfDay();
        $apply = (bool) $this->option('apply');
        $old = MoodleSyncService::OLD_PASSWORD_SUFFIX;
        $new = MoodleSyncService::PASSWORD_SUFFIX;

        $this->info(($apply ? 'APPLYING' : 'DRY RUN') . " – accounts created since {$since->toDateString()}, {$old} -> {$new}");

        /*
        | Moodle accounts
        */
        $moodle = DB::connection('mysql_moodle');
        $checked = 0;
        $moodleFixed = [];

        $moodle->table('user')
            ->select(['id', 'username', 'idnumber', 'password'])
            ->where('deleted', 0)
            ->where('auth', 'manual')
            ->where('idnumber', '!=', '')
            ->where('timecreated', '>=', $since->timestamp)
            ->orderBy('id')
            ->chunkById(200, function ($accounts) use (&$checked, &$moodleFixed, $old, $new, $apply, $moodle) {
                foreach ($accounts as $account) {
                    $checked++;
                    $studId = trim($account->idnumber);

                    if (!password_verify($studId . $old, $account->password)) {
                        continue; // not the old default (already fixed or changed by the student)
                    }

                    $hash = password_hash($studId . $new, PASSWORD_BCRYPT, ['cost' => 10]);
                    $moodleFixed[$studId] = $hash;

                    if ($apply) {
                        $moodle->table('user')->where('id', $account->id)->update([
                            'password' => $hash,
                            'timemodified' => time(),
                        ]);
                    }
                }
            });

        $this->line("Moodle: checked {$checked}, old default password on " . count($moodleFixed));

        /*
        | Local app accounts: the app keeps its own copy of the Moodle hash from
        | the first login, so students who already logged in need it updated too.
        */
        $localFixed = 0;

        User::query()
            ->where('role_id', Helper::STUDENT_ROLE)
            ->where('created_at', '>=', $since)
            ->select(['id', 'stud_index', 'password'])
            ->chunkById(200, function ($users) use (&$localFixed, &$moodleFixed, $old, $new, $apply) {
                foreach ($users as $user) {
                    $studId = trim((string) $user->stud_index);

                    if ($studId === '' || !password_verify($studId . $old, (string) $user->password)) {
                        continue;
                    }

                    $localFixed++;

                    if ($apply) {
                        // Same hash as Moodle got, so both stay identical
                        $hash = $moodleFixed[$studId] ?? password_hash($studId . $new, PASSWORD_BCRYPT, ['cost' => 10]);

                        // Raw update: the model's "hashed" cast would hash the hash again
                        DB::table('users')->where('id', $user->id)->update(['password' => $hash]);
                    }
                }
            });

        $this->line("App: old default password on {$localFixed} local student account(s)");

        if ($apply) {
            Log::info('Moodle sync passwords changed to the @FUni format', [
                'moodle_accounts' => count($moodleFixed),
                'app_accounts' => $localFixed,
            ]);
            $this->info('Done. Students now log in with <student ID>' . $new);
        } else {
            $this->comment('Nothing was changed. Run again with --apply to update these accounts.');
        }

        return self::SUCCESS;
    }
}
