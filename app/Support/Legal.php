<?php

namespace App\Support;

class Legal
{
    /**
     * Whether the privacy page and the terms can be shown. A half-filled page must never go live.
     */
    public static function ready(): bool
    {
        return filled(config('legal.operator')) && filled(config('legal.email')) && filled(config('legal.host'));
    }
}
