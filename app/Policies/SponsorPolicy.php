<?php

namespace App\Policies;

use App\Models\Sponsor;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Auth\Access\Response;

/** Ambos roles gestionan patrocinadores; solo el administrador borra, y nunca uno con registros. */
class SponsorPolicy
{
    public function viewAny(User $user): bool { return true; }
    public function view(User $user, Sponsor $sponsor): bool { return true; }
    public function create(User $user): bool { return true; }
    public function update(User $user, Sponsor $sponsor): bool { return true; }

    public function delete(User $user, Sponsor $sponsor): Response
    {
        if (! $user->isAdmin()) {
            return Response::deny('Solo el administrador puede borrar patrocinadores.');
        }

        $n = Ticket::where('sponsor_id', $sponsor->getKey())->count();

        return $n > 0
            ? Response::deny("No se puede borrar este patrocinador porque tiene {$n} ".($n === 1 ? 'registro' : 'registros').'.')
            : Response::allow();
    }

    public function deleteAny(User $user): bool { return $user->isAdmin(); }
}
