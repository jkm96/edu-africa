<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SignInLink extends Model
{
    const UPDATED_AT = null;

    protected $guarded = [];

    protected $casts = ['expires_at' => 'datetime'];
}
