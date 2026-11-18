<?php

namespace App\Models;

use App\Enums\DuplicateRule;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Event extends Model
{
    use HasFactory;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'event_date' => 'datetime',
            'registration_opens_at' => 'datetime',
            'registration_closes_at' => 'datetime',
            'is_published' => 'boolean',
            'duplicate_rule' => DuplicateRule::class,
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Event $event) {
            $event->uuid ??= (string) Str::uuid();
        });
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    /** 'upcoming' | 'open' | 'closed', en la zona horaria de la app. */
    public function registrationState(?CarbonInterface $now = null): string
    {
        $now ??= now();

        return match (true) {
            $now->lt($this->registration_opens_at) => 'upcoming',
            $now->gt($this->registration_closes_at) => 'closed',
            default => 'open',
        };
    }

    /** El evento publicado abierto ahora; si no hay, el próximo publicado. */
    public static function current(?CarbonInterface $now = null): ?self
    {
        $now ??= now();

        return static::query()->where('is_published', true)
            ->where('registration_opens_at', '<=', $now)
            ->where('registration_closes_at', '>=', $now)
            ->first()
            ?? static::query()->where('is_published', true)
                ->where('registration_opens_at', '>', $now)
                ->orderBy('registration_opens_at')
                ->first();
    }

    public function station(): BelongsTo
    {
        return $this->belongsTo(Station::class);
    }

    public function eventType(): BelongsTo
    {
        return $this->belongsTo(EventType::class);
    }

    public function manager(): BelongsTo
    {
        return $this->belongsTo(User::class, 'manager_user_id');
    }

    public function sponsors(): BelongsToMany
    {
        return $this->belongsToMany(Sponsor::class);
    }

    /** Preguntas vigentes, en orden. */
    public function questions(): HasMany
    {
        return $this->allQuestions()->whereNull('archived_at');
    }

    public function allQuestions(): HasMany
    {
        return $this->hasMany(EventQuestion::class)->orderBy('sort')->orderBy('id');
    }

    public function tickets(): HasMany
    {
        return $this->hasMany(Ticket::class);
    }

    public function blockedAttempts(): HasMany
    {
        return $this->hasMany(BlockedAttempt::class);
    }
}
