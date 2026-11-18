<?php

namespace App\Filament\Resources\Users\Schemas;

use App\Enums\UserRole;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;
use Illuminate\Validation\Rules\Password;

class UserForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            TextInput::make('name')->label('Nombre')->required(),
            TextInput::make('email')->label('Correo')->email()->required()->unique(ignoreRecord: true),
            Select::make('role')->label('Rol')->required()
                ->options(collect(UserRole::cases())->mapWithKeys(fn ($c) => [$c->value => $c->label()])),
            Toggle::make('is_active')->label('Activo')->default(true)->inline(false),
            TextInput::make('password')->label('Contraseña')->password()->revealable()
                ->rule(Password::min(10)->letters()->numbers())
                ->required(fn (string $operation) => $operation === 'create')
                ->dehydrated(fn ($state) => filled($state))
                ->helperText('Mínimo 10 caracteres con letras y números. Déjala vacía para no cambiarla.'),
        ]);
    }
}
