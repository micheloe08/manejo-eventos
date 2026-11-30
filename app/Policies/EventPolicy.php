<?php

namespace App\Policies;

use App\Models\Event;
use App\Models\User;
use Illuminate\Auth\Access\Response;

/** Ambos roles gestionan eventos; solo el administrador borra, y nunca un evento con registros. */
class EventPolicy
{
    public function viewAny(User $user): bool { return true; }
    public function view(User $user, Event $event): bool { return true; }
    public function create(User $user): bool { return true; }
    public function update(User $user, Event $event): bool { return true; }

    public function delete(User $user, Event $event): Response
    {
        if (! $user->isAdmin()) {
            return Response::deny('Solo el administrador puede borrar eventos.');
        }

        $n = $event->tickets()->count();

        return $n > 0
            ? Response::deny("No se puede borrar este evento porque ya tiene {$n} ".($n === 1 ? 'registro' : 'registros').'. Si ya no quieres mostrarlo, despublícalo.')
            : Response::allow();
    }

    public function deleteAny(User $user): bool { return $user->isAdmin(); }
}
