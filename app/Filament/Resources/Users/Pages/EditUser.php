<?php

namespace App\Filament\Resources\Users\Pages;

use App\Filament\Resources\Users\UserResource;
use Filament\Actions\DeleteAction;
use App\Models\User;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Validation\ValidationException;

class EditUser extends EditRecord
{
    protected static string $resource = UserResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make()->authorizationNotification(),
        ];
    }

    /** Defensa extra: siempre debe quedar al menos un administrador activo. */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        $record = $this->getRecord();
        $demotes = ($data['role'] ?? $record->role->value) !== 'admin' || ! ($data['is_active'] ?? $record->is_active);

        if ($record->isAdmin() && $record->is_active && $demotes
            && User::where('role', 'admin')->where('is_active', true)->whereKeyNot($record->getKey())->doesntExist()) {
            throw ValidationException::withMessages(['data.role' => 'Debe quedar al menos un administrador activo.']);
        }

        return $data;
    }
}
