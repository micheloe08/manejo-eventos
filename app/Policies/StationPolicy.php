<?php

namespace App\Policies;

use App\Models\Station;
use App\Models\User;
use Illuminate\Auth\Access\Response;

/** Solo el administrador gestiona este catálogo; una estación con eventos no se borra. */
class StationPolicy
{
    public function before(User $user): ?bool
    {
        return $user->isAdmin() ? null : false;
    }

    public function viewAny(User $user): bool { return true; }
    public function view(User $user, Station $station): bool { return true; }
    public function create(User $user): bool { return true; }
    public function update(User $user, Station $station): bool { return true; }

    public function delete(User $user, Station $station): Response
    {
        $n = $station->events()->count();

        return $n > 0
            ? Response::deny("No se puede borrar esta estación porque tiene {$n} ".($n === 1 ? 'evento' : 'eventos').'.')
            : Response::allow();
    }

    public function deleteAny(User $user): bool { return true; }
}
