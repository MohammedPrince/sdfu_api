<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SystemSetting extends Model
{
    protected $table = 'system_settings';

    protected $fillable = [
        'faculty_code',
        'major_code',
        'batch',
        'semester',

        'api_active',

        'fee_active',
        'result_active',
        'timetable_active',

        'show_result',
        'show_timetable',
        'server_ip',
    ];

    protected $casts = [
        'api_active' => 'boolean',

        'fee_active' => 'boolean',
        'result_active' => 'boolean',
        'timetable_active' => 'boolean',

        'show_result' => 'boolean',
        'show_timetable' => 'boolean',

        'semester' => 'integer',
    ];

    /** Scope columns, broadest first. An empty (NULL) column means "all". */
    public const SCOPE = ['faculty_code', 'major_code', 'batch', 'semester'];

    public const FEATURES = ['api_active', 'fee_active', 'result_active', 'timetable_active'];

    /**
     * The rule that applies to a student: the most specific saved setting whose
     * filled columns all match (empty columns match everyone). With no rule the
     * application is fully active.
     */
    public static function forStudent(?User $user): self
    {
        if (!$user) {
            return static::defaults();
        }

        $query = static::query();

        foreach (self::SCOPE as $column) {
            $value = $user->{$column};

            $query->where(function ($q) use ($column, $value) {
                $q->whereNull($column);

                if ($value !== null && $value !== '') {
                    $q->orWhere($column, $value);
                }
            });
        }

        return static::mostSpecific($query->get(), $user) ?? static::defaults();
    }

    /**
     * Same rule as forStudent(), resolved in memory against preloaded settings
     * (for reports that check many students at once).
     */
    public static function resolve(iterable $settings, $student): ?self
    {
        return static::mostSpecific(collect($settings), $student);
    }

    private static function mostSpecific($settings, $student): ?self
    {
        $best = null;
        $bestScore = -1;

        foreach ($settings as $setting) {
            $score = 0;

            foreach (self::SCOPE as $i => $column) {
                $ruleValue = $setting->{$column};

                if ($ruleValue === null || $ruleValue === '') {
                    continue;
                }

                if ((string) $ruleValue !== (string) data_get($student, $column)) {
                    continue 2; // does not match this student
                }

                // Faculty outweighs major, major outweighs batch, ... (8/4/2/1)
                $score += 1 << (count(self::SCOPE) - 1 - $i);
            }

            if ($score > $bestScore || ($score === $bestScore && $setting->id > $best->id)) {
                $best = $setting;
                $bestScore = $score;
            }
        }

        return $best;
    }

    public static function defaults(): self
    {
        return new static([
            'api_active' => true,
            'fee_active' => true,
            'result_active' => true,
            'timetable_active' => true,
        ]);
    }

    public function isGlobal(): bool
    {
        foreach (self::SCOPE as $column) {
            if ($this->{$column} !== null && $this->{$column} !== '') {
                return false;
            }
        }

        return true;
    }
}