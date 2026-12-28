<?php

namespace App\Services;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Creates Moodle accounts (mdl_user) for SIS students who do not have one yet.
 *
 * Source:  sis.student_profile_common + sis.student_profile_e
 * Target:  moodle.mdl_user
 *
 * Accounts are filled the same way as the existing student accounts:
 *   username    = stud_id (lowercase, as Moodle requires)
 *   password    = bcrypt("{stud_id}@FUni")       (Moodle and the app both verify bcrypt)
 *   idnumber    = stud_id
 *   firstname   = stud_name
 *   lastname    = stud_surname + familyname
 *   email       = {first name}{stud_id}@futureuni.com
 *   institution = Future University, department = faculty name
 *
 * A student who already exists in mdl_user (username OR idnumber = stud_id,
 * deleted or not) is never inserted again.
 */
class MoodleSyncService
{
    /** Students created per request: bcrypt takes ~60 ms each, so ~3 s per call */
    public const CHUNK_SIZE = 50;

    public const PASSWORD_SUFFIX = '@FUni';

    /** Suffix used by the first version of the sync; see moodle:fix-sync-passwords */
    public const OLD_PASSWORD_SUFFIX = '@@FUni';

    private const EMAIL_DOMAIN = 'futureuni.com';

    private const INSTITUTION = 'Future University';

    /** SIS status codes skipped by default: Not Active, Dismiss, Withdrawal, Left */
    public const INACTIVE_STATUSES = [2, 4, 5, 1288];

    private const SIS = 'mysql_sis';

    private const MOODLE = 'mysql_moodle';

    /**
     * SIS batches with their student counts, newest first (for the batch dropdown).
     */
    public function batches(): Collection
    {
        return Cache::remember('moodle-sync:batches', 600, function () {
            return DB::connection(self::SIS)
                ->table('student_profile_common')
                ->select('batch', DB::raw('COUNT(*) AS students'))
                ->whereRaw("batch REGEXP '^[A-Za-z0-9]{2,6}$'")
                ->groupBy('batch')
                // Year batches (2025, 2024…) first, then codes like E22A / m25A
                ->orderByRaw("batch REGEXP '^[0-9]{4}$' DESC")
                ->orderByDesc('batch')
                ->get();
        });
    }

    /**
     * Counts and a sample of who would be created, without writing anything.
     */
    public function preview(array $filters): array
    {
        $base = $this->sisQuery($filters, includeInactive: true);

        $inSis = (clone $base)->count();
        $noProfile = $this->sisQuery($filters)->whereNull('e.stud_id')->count();
        $inactive = $filters['skip_inactive']
            ? (clone $base)->whereIn('c.status_code', self::INACTIVE_STATUSES)->count()
            : 0;

        $candidates = $this->candidates($filters);
        $existing = $this->existingKeys();

        $alreadyInMoodle = 0;
        $noName = 0;
        $toCreate = collect();

        foreach ($candidates as $student) {
            if ($this->existsInMoodle($student, $existing)) {
                $alreadyInMoodle++;
            } elseif (trim((string) $student->stud_name) === '') {
                $noName++;
            } else {
                $toCreate->push($student);
            }
        }

        return [
            'in_sis' => $inSis,
            'already_in_moodle' => $alreadyInMoodle,
            'skipped_inactive' => $inactive,
            'skipped_no_profile' => $noProfile,
            'skipped_no_name' => $noName,
            'to_create' => $toCreate->count(),
            'sample' => $toCreate->take(10)->map(function ($student) {
                $row = $this->moodleRow($student, 0, 0, withPassword: false);

                return [
                    'username' => $row['username'],
                    'name' => trim($row['firstname'] . ' ' . $row['lastname']),
                    'email' => $row['email'],
                    'faculty' => $row['department'],
                    'batch' => (string) $student->batch,
                ];
            })->values(),
        ];
    }

    /**
     * Create the next CHUNK_SIZE missing accounts for these filters.
     * Safe to call repeatedly (and from two browsers at once): everything is
     * re-checked against mdl_user first, and the unique (mnethostid, username)
     * index ignores any duplicate that still slips through.
     */
    public function syncChunk(array $filters): array
    {
        $existing = $this->existingKeys();

        $pending = $this->candidates($filters)
            ->reject(fn($student) => $this->existsInMoodle($student, $existing))
            ->reject(fn($student) => trim((string) $student->stud_name) === '')
            ->values();

        $batch = $pending->take(self::CHUNK_SIZE);

        if ($batch->isEmpty()) {
            return ['created' => 0, 'attempted' => 0, 'remaining' => 0, 'usernames' => []];
        }

        $hostId = $this->mnetHostId();
        $now = time();

        $rows = $batch->map(fn($student) => $this->moodleRow($student, $hostId, $now))->all();

        $created = DB::connection(self::MOODLE)->table('user')->insertOrIgnore($rows);

        return [
            'created' => $created,
            'attempted' => count($rows),
            'remaining' => max(0, $pending->count() - count($rows)),
            'usernames' => array_column($rows, 'username'),
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Internals
    |--------------------------------------------------------------------------
    */

    /**
     * SIS students matching the filters (deleted SIS records excluded).
     */
    private function sisQuery(array $filters, bool $includeInactive = false): Builder
    {
        $query = DB::connection(self::SIS)
            ->table('student_profile_common as c')
            ->leftJoin('student_profile_e as e', 'e.stud_id', '=', 'c.stud_id')
            ->where('c.batch', $filters['batch'])
            ->where(fn($q) => $q->whereNull('c.deleted')->orWhere('c.deleted', 0))
            ->where('c.stud_id', '!=', '');

        if (!empty($filters['faculty_code'])) {
            $query->where('c.faculty_code', $filters['faculty_code']);
        }

        if (!empty($filters['major_code'])) {
            $query->where('c.major_code', $filters['major_code']);
        }

        if ($filters['skip_inactive'] && !$includeInactive) {
            $query->where(fn($q) => $q->whereNull('c.status_code')
                ->orWhereNotIn('c.status_code', self::INACTIVE_STATUSES));
        }

        return $query;
    }

    /**
     * Students that can be created: they need a student_profile_e row for their name.
     */
    private function candidates(array $filters): Collection
    {
        return $this->sisQuery($filters)
            ->whereNotNull('e.stud_id')
            ->leftJoin('faculty as f', 'f.faculty_code', '=', 'c.faculty_code')
            ->orderBy('c.stud_id')
            ->get([
                'c.stud_id',
                'c.batch',
                'e.stud_name',
                'e.stud_surname',
                'e.familyname',
                'f.faculty_desc_e',
            ]);
    }

    /**
     * Every username and idnumber already in mdl_user (deleted accounts included,
     * so a removed account is not silently re-created).
     */
    private function existingKeys(): array
    {
        $keys = [];

        DB::connection(self::MOODLE)
            ->table('user')
            ->select(['id', 'username', 'idnumber'])
            ->orderBy('id')
            ->chunk(5000, function ($users) use (&$keys) {
                foreach ($users as $user) {
                    $keys[mb_strtolower(trim($user->username))] = true;

                    if ($user->idnumber !== '') {
                        $keys[mb_strtolower(trim($user->idnumber))] = true;
                    }
                }
            });

        return $keys;
    }

    private function existsInMoodle(object $student, array $existing): bool
    {
        $id = mb_strtolower(trim($student->stud_id));

        // Old SIS IDs have a dash (2010-07009); their Moodle username may not (201007009)
        return isset($existing[$id]) || isset($existing[str_replace('-', '', $id)]);
    }

    /**
     * Moodle's own host id (mnet_localhost_id), normally 1.
     */
    private function mnetHostId(): int
    {
        return Cache::remember('moodle-sync:mnethostid', 3600, function () {
            $moodle = DB::connection(self::MOODLE);

            if (Schema::connection(self::MOODLE)->hasTable('config')) {
                $id = $moodle->table('config')->where('name', 'mnet_localhost_id')->value('value');

                if ($id) {
                    return (int) $id;
                }
            }

            // Fallback: the host id the existing accounts use
            return (int) ($moodle->table('user')
                ->select('mnethostid', DB::raw('COUNT(*) AS c'))
                ->where('deleted', 0)
                ->groupBy('mnethostid')
                ->orderByDesc('c')
                ->value('mnethostid') ?? 1);
        });
    }

    /**
     * One mdl_user row. Every NOT NULL column without a default is set,
     * because the Moodle connection runs in strict mode.
     */
    private function moodleRow(object $student, int $hostId, int $now, bool $withPassword = true): array
    {
        $studId = trim($student->stud_id);
        $username = mb_strtolower($studId);

        $first = $this->clean($student->stud_name);
        $last = $this->clean(trim($student->stud_surname . ' ' . $student->familyname));
        $emailName = strtolower(preg_replace('/[^A-Za-z0-9]/', '', $first));

        return [
            'auth' => 'manual',
            'confirmed' => 1,
            'policyagreed' => 0,
            'deleted' => 0,
            'suspended' => 0,
            'mnethostid' => $hostId,
            'username' => $username,
            // Cost 10 = Moodle's own setting (PHP 8.4 defaults to 12, which is 4x slower)
            'password' => $withPassword
                ? password_hash($studId . self::PASSWORD_SUFFIX, PASSWORD_BCRYPT, ['cost' => 10])
                : '',
            'idnumber' => $studId,
            'firstname' => mb_substr($first, 0, 100),
            'lastname' => mb_substr($last !== '' ? $last : '-', 0, 100),
            'email' => mb_substr($emailName . $username . '@' . self::EMAIL_DOMAIN, 0, 100),
            'emailstop' => 0,
            'icq' => '',
            'skype' => '',
            'yahoo' => '',
            'aim' => '',
            'msn' => '',
            'phone1' => '',
            'phone2' => '',
            'institution' => self::INSTITUTION,
            'department' => mb_substr($this->clean($student->faculty_desc_e), 0, 255),
            'address' => '',
            'city' => '',
            'country' => 'SD',
            'lang' => 'en',
            'calendartype' => 'gregorian',
            'theme' => '',
            'timezone' => '99',
            'firstaccess' => 0,
            'lastaccess' => 0,
            'lastlogin' => 0,
            'currentlogin' => 0,
            'lastip' => '',
            'secret' => '',
            'picture' => 0,
            'url' => '',
            'description' => null,
            'descriptionformat' => 1,
            'mailformat' => 1,
            'maildigest' => 0,
            'maildisplay' => 2,
            'autosubscribe' => 1,
            'trackforums' => 0,
            'timecreated' => $now,
            'timemodified' => $now,
            'trustbitmask' => 0,
        ];
    }

    /**
     * Trimmed and single-spaced; otherwise exactly as stored in the SIS.
     */
    private function clean(?string $value): string
    {
        return trim(preg_replace('/\s+/u', ' ', (string) $value));
    }
}
