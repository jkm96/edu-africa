<?php

namespace App\Support;

use App\Exceptions\ApiException;
use Illuminate\Support\Facades\RateLimiter;

/**
 * Limits that apply to an action, whether it comes from the API or a panel.
 */
class HourlyLimit
{
    /**
     * Count one attempt for each key, in order, and stop at the first that is over its limit.
     *
     * @param  array<string, int>  $limits  key => attempts an hour
     */
    public static function hit(array $limits): void
    {
        foreach ($limits as $key => $max) {
            // Counting before comparing leaves no gap for parallel requests.
            if (RateLimiter::hit($key, 3600) > $max) {
                throw new ApiException(429, __('Too many attempts. Try again in an hour.'));
            }
        }
    }
}
