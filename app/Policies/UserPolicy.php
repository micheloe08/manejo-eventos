<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Auth\Access\Response;

/** Solo el administrador gestiona usuarios; nadie se borra a sí mismo ni al último administrador activo. */
class UserPolicy
{
    public function before(User $user): ?bool
    {
        return $user->isAdmin() ? null : false;
    }

    public function viewAny(User $user): bool { return true; }
    public function view(User $user, User $model): bool { return true; }
    public function create(User $user): bool { return true; }
    public function update(User $user, User $model): bool { return true; }

    public function delete(User $user, User $model): Response
    {
        if ($user->is($model)) {
            return Response::deny('No puedes borrar tu propia cuenta.');
        }

        if ($model->isAdmin() && $model->is_active
            && User::where('role', 'admin')->where('is_active', true)->count() <= 1) {
            return Response::deny('No se puede borrar al último administrador activo.');
        }

        return Response::allow();
    }

    public function deleteAny(User $user): bool { return true; }
}
