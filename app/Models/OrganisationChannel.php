<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OrganisationChannel extends Model
{
    public const PLATFORM_TELEGRAM = 'telegram';
    public const PLATFORM_DISCORD = 'discord';

    protected $fillable = [
        'organisation_id',
        'platform',
        'external_id',
        'name',
        'linked_by_external_user_id',
        'verified_at',
        'is_active',
    ];

      protected function casts(): array
    {
        return [
            'verified_at' => 'datetime',
            'is_active' => 'boolean',
        ];
    }

    public function organisation()
    {
        return $this->belongsTo(Organisation::class);
    }

}
