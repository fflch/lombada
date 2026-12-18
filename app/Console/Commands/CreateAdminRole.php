<?php

namespace App\Console\Commands;

use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Spatie\Permission\PermissionRegistrar;

#[Signature('role:create {email? : E-mail do usuário que receberá a role admin}')]
#[Description('Cria roles e permissões padrão e, opcionalmente, atribui admin a um usuário')]
class CreateAdminRole extends Command
{
    public function handle(): int
    {
        $this->call('db:seed', [
            '--class' => RolePermissionSeeder::class,
            '--force' => true,
        ]);

        $email = $this->argument('email');

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        if ($email === null) {
            $this->info('Roles e permissões padrão criadas. Informe um e-mail para atribuir admin.');

            return Command::SUCCESS;
        }

        $user = User::where('email', $email)->first();

        if (! $user) {
            $this->error("Usuário não encontrado: {$email}");

            return Command::FAILURE;
        }

        $user->assignRole('admin');
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $this->info("Role admin atribuída a {$user->name} ({$user->email}).");

        return Command::SUCCESS;
    }
}
