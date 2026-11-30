<?php

namespace App\Console\Commands;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;

class CreateAdmin extends Command
{
    protected $signature = 'registro:crear-admin {email} {name}';

    protected $description = 'Crea (o reactiva) un administrador del panel';

    public function handle(): int
    {
        $this->line('Usa al menos 10 caracteres con mayúsculas, minúsculas y números.');
        $password = $this->secret('Contraseña (mínimo 10 caracteres, letras y números)');

        $v = Validator::make(
            ['email' => $this->argument('email'), 'password' => $password],
            ['email' => ['required', 'email'], 'password' => ['required', User::passwordRule()]],
        );

        if ($v->fails()) {
            foreach ($v->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        User::updateOrCreate(['email' => $this->argument('email')], [
            'name' => $this->argument('name'),
            'password' => $password,
            'role' => UserRole::Admin,
            'is_active' => true,
        ]);

        $this->info('Administrador listo. Entra en /'.config('registro.panel_path'));

        return self::SUCCESS;
    }
}
