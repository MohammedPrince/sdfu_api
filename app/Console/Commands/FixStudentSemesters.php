<?php

namespace App\Console\Commands;

use App\Helpers\Helper;
use App\Models\User;
use Illuminate\Console\Command;

/**
 * Students created with semester = curr_sem + 1 got 11 (or 7 in the 6-semester
 * majors) after finishing their last semester. Cap them at their programme's
 * last semester. Shows what would change; pass --force to save.
 */
class FixStudentSemesters extends Command
{
    protected $signature = 'students:fix-semesters {--force : Save the changes (otherwise only shows them)}';

    protected $description = 'Cap student semesters at the last semester of their major (10, or 6 for the 6-semester majors)';

    public function handle(): int
    {
        $rows = [];
        $fixes = []; // "major|max" => ids

        User::query()
            ->where('role_id', Helper::STUDENT_ROLE)
            ->where('semester', '>', 6) // the lowest possible cap; checked per major below
            ->orderBy('id')
            ->get(['id', 'stud_index', 'name', 'major_code', 'semester'])
            ->each(function (User $user) use (&$rows, &$fixes) {
                $max = Helper::maxSemester($user->major_code);

                if ((int) $user->semester > $max) {
                    $rows[] = [$user->id, $user->stud_index, $user->name, $user->major_code, $user->semester, $max];
                    $fixes[$max][] = $user->id;
                }
            });

        if ($rows === []) {
            $this->info('All student semesters are within their programme. Nothing to fix.');

            return self::SUCCESS;
        }

        $this->table(['ID', 'Index', 'Name', 'Major', 'Semester now', 'Becomes'], $rows);

        if (!$this->option('force')) {
            $this->warn(count($rows) . ' student(s) would be changed. Run again with --force to save.');

            return self::SUCCESS;
        }

        $updated = 0;

        foreach ($fixes as $max => $ids) {
            foreach (array_chunk($ids, 500) as $chunk) {
                $updated += User::query()->whereIn('id', $chunk)->update(['semester' => $max]);
            }
        }

        $this->info("Updated {$updated} student(s).");

        return self::SUCCESS;
    }
}
