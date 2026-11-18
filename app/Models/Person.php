<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Person extends Model
{
    use HasFactory;

    protected $table = 'people';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'promo_consent' => 'boolean',
            'promo_consent_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Person $person) {
            $person->uuid ??= (string) Str::uuid();
        });
    }

    public function tickets(): HasMany
    {
        return $this->hasMany(Ticket::class);
    }

    public function consentLogs(): HasMany
    {
        return $this->hasMany(ConsentLog::class);
    }
}
