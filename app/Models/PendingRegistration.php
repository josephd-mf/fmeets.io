<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class PendingRegistration extends Model
{
    use HasUuids;

    protected $fillable = ['name', 'email', 'password', 'provider', 'provider_id', 'expires_at'];

    protected $hidden = ['password'];

    protected function casts(): array
    {
        return ['expires_at' => 'datetime'];
    }
}
