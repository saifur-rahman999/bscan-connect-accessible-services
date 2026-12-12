<?php

namespace App\Models;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Foundation\Auth\User as Authenticatable;

final class Member extends Authenticatable implements MustVerifyEmail
{
    protected $fillable = ['name', 'email', 'password', 'preferred_area', 'access_features'];
    protected $hidden = ['password', 'remember_token', 'access_features', 'preferred_area'];

    protected $casts = [
        'password' => 'hashed',
        'email_verified_at' => 'datetime',
        'preferred_area' => 'encrypted',
        'access_features' => 'encrypted:array',
    ];
}
