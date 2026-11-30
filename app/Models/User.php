<?php

namespace App\Models;

use App\Enums\UserRole;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Validation\Rules\Password;

class User extends Authenticatable implements FilamentUser
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'is_active',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => UserRole::class,
            'is_active' => 'boolean',
        ];
    }

    protected $attributes = [
        'role' => 'operator',
        'is_active' => true,
    ];

    /** Rol leído sin lanzar error si la base trae un valor desconocido (el cast lanzaría ValueError). */
    public function safeRole(): ?UserRole
    {
        return UserRole::tryFrom((string) ($this->getAttributes()['role'] ?? ''));
    }

    public function canAccessPanel(Panel $panel): bool
    {
        return (bool) $this->is_active && $this->safeRole() !== null;
    }

    public function isAdmin(): bool
    {
        return $this->safeRole() === UserRole::Admin;
    }

    /** Regla de contraseña del personal: consola y panel. */
    public static function passwordRule(): Password
    {
        return Password::min(10)->letters()->mixedCase()->numbers()
            ->rules([function (string $attribute, mixed $value, \Closure $fail) {
                $v = mb_strtolower((string) $value);
                foreach (['password', 'contrasena', 'contraseña', 'qwerty', 'admin', 'gpm', 'registro'] as $palabra) {
                    if (str_contains($v, $palabra)) {
                        $fail('La contraseña es demasiado fácil de adivinar.');

                        return;
                    }
                }
                if (count(array_unique(mb_str_split($v))) < 5) {
                    $fail('La contraseña repite demasiado los mismos caracteres.');
                }
            }]);
    }
}
