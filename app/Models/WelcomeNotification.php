<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * The welcome message template (a single row).
 * Placeholders: {name} = full name, {first_name} = first name.
 */
class WelcomeNotification extends Model
{
    public const TYPES = [
        'general' => 'Announcement',
        'timetable' => 'Timetable',
        'result' => 'Result',
        'fees' => 'Fees',
    ];

    protected $fillable = [
        'title',
        'body',
        'type',
        'is_active',
        'updated_by',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    /**
     * The saved template (unsaved defaults if the row is missing).
     */
    public static function current(): self
    {
        return static::query()->orderBy('id')->first() ?? new static([
            'title' => '🎓 Welcome to Student Desk',
            'body' => "Your university experience just got easier. Stay connected with Future University and access your academic services, updates, and announcements — all in one place.\n\nWe're glad to have you on board!",
            'type' => 'general',
            'is_active' => true,
        ]);
    }

    /**
     * Title and body with the student's placeholders filled in.
     *
     * @return array{title:string, body:string}
     */
    public function renderFor(User $user): array
    {
        $name = trim((string) $user->name);
        $firstName = $name !== '' ? strtok($name, ' ') : '';

        $replace = [
            '{name}' => $name !== '' ? $name : 'Student',
            '{first_name}' => $firstName !== '' ? $firstName : 'Student',
        ];

        return [
            'title' => strtr((string) $this->title, $replace),
            'body' => strtr((string) $this->body, $replace),
        ];
    }
}
