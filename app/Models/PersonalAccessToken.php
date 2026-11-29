<?php

namespace App\Models;

use Laravel\Sanctum\PersonalAccessToken as SanctumPersonalAccessToken;

/**
 * Sanctum writes `last_used_at` on EVERY authenticated API request.
 * This model only lets that write through when the stored value is
 * older than LAST_USED_RESOLUTION_MINUTES, so a student moving between
 * screens no longer costs one UPDATE per request.
 *
 * Registered in AppServiceProvider via Sanctum::usePersonalAccessTokenModel().
 */
class PersonalAccessToken extends SanctumPersonalAccessToken
{
    private const LAST_USED_RESOLUTION_MINUTES = 10;

    public function save(array $options = []): bool
    {
        $onlyTouchingLastUsed = $this->exists
            && array_keys($this->getDirty()) === ['last_used_at'];

        if ($onlyTouchingLastUsed) {
            $previous = $this->getOriginal('last_used_at');

            if ($previous && $previous->gt(now()->subMinutes(self::LAST_USED_RESOLUTION_MINUTES))) {
                // Recent enough: keep the stored value and skip the query
                $this->syncOriginalAttribute('last_used_at');

                return true;
            }
        }

        return parent::save($options);
    }
}
