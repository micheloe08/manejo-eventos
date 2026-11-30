<?php

namespace App\Policies;

use App\Models\EventType;
use App\Models\User;
use Illuminate\Auth\Access\Response;

/** Solo el administrador gestiona este catálogo; un tipo en uso no se borra. */
class EventTypePolicy
{
    public function before(User $user): ?bool
    {
        return $user->isAdmin() ? null : false;
    }

    public function viewAny(User $user): bool { return true; }
    public function view(User $user, EventType $eventType): bool { return true; }
    public function create(User $user): bool { return true; }
    public function update(User $user, EventType $eventType): bool { return true; }

    public function delete(User $user, EventType $eventType): Response
    {
        $n = $eventType->events()->count();

        return $n > 0
            ? Response::deny("No se puede borrar este tipo de evento porque lo ".($n === 1 ? 'usa 1 evento' : "usan {$n} eventos").'.')
            : Response::allow();
    }

    public function deleteAny(User $user): bool { return true; }
}
