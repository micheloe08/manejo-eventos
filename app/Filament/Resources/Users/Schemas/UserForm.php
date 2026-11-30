<?php

namespace App\Filament\Resources\Users\Schemas;

use App\Enums\UserRole;
use App\Models\User;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class UserForm
{
    public static function configure(Schema $schema): Schema
    {
        // El administrador no puede quitarse el rol ni desactivarse; disabled() además impide guardar el valor.
        $isSelf = fn (?User $record): bool => $record !== null && $record->is(auth()->user());

        return $schema->columns(2)->components([
            TextInput::make('name')->label('Nombre')->required(),
            TextInput::make('email')->label('Correo')->email()->required()->unique(ignoreRecord: true),
            Select::make('role')->label('Rol')->required()
                ->options(collect(UserRole::cases())->mapWithKeys(fn ($c) => [$c->value => $c->label()]))
                ->disabled($isSelf)
                ->helperText(fn (?User $record) => $isSelf($record) ? 'No puedes cambiar tu propio rol.' : null),
            Toggle::make('is_active')->label('Activo')->default(true)->inline(false)
                ->disabled($isSelf)
                ->helperText(fn (?User $record) => $isSelf($record) ? 'No puedes desactivar tu propia cuenta.' : null),
            TextInput::make('password')->label('Contraseña')->password()->revealable()
                ->rule(User::passwordRule())
                ->required(fn (string $operation) => $operation === 'create')
                ->dehydrated(fn ($state) => filled($state))
                ->helperText('Mínimo 10 caracteres con mayúsculas, minúsculas y números. Déjala vacía para no cambiarla.'),
        ]);
    }
}
