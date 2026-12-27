<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Organisation extends Model
{
    use HasFactory;

    public static function logoUrl(?string $path): string
    {
        return $path ? asset('storage/'.$path) : asset('logo.png');
    }

     protected $fillable = [
        'name',
        'description',
        'address_1',
        'address_2',
        'town_city',
        'post_code',
        'admin_email',
        'claimed_at'
    ];

    public function users() {
        return $this->belongsToMany(User::class);
    }

    public function channels()
    {
        return $this->hasMany(OrganisationChannel::class);
    }

    public function associationCodes()
    {
        return $this->hasMany(
            Association::class);
    }
}
