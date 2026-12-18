<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class FixRoles extends Command
{
    protected $signature = 'fix:roles {user? : ID ou e-mail do usuário que receberá a role admin}';

    protected $description = 'Corrige roles e permissões para compatibilidade com senhaunica';

    public function handle(): int
    {
        $hierarquiaNs = 'senhaunica';
        $appNs = 'web';

        $hierarquiaPerms = ['admin', 'boss', 'manager', 'poweruser', 'user'];
        $vinculoPerms = ['Servidor', 'Docente', 'Estagiario', 'Alunogr', 'Alunopos', 'Alunoceu', 'Alunoead', 'Alunopd', 'Servidorusp', 'Docenteusp', 'Estagiariousp', 'Alunogrusp', 'Alunoposusp', 'Alunoceuusp', 'Alunoeadusp', 'Alunopdusp', 'Outros'];

        $this->info('Criando permissões hierárquicas (guard: '.$hierarquiaNs.')...');
        foreach ($hierarquiaPerms as $perm) {
            Permission::findOrCreate($perm, $hierarquiaNs);
            $this->line("  - $perm");
        }

        $this->info('Criando permissões de vínculo (guard: '.$hierarquiaNs.')...');
        foreach ($vinculoPerms as $perm) {
            Permission::findOrCreate($perm, $hierarquiaNs);
            $this->line("  - $perm");
        }

        $this->info('Criando roles da aplicação (guard: '.$appNs.')...');
        $roles = ['admin', 'stl', 'sau', 'pcd', 'oficina'];
        foreach ($roles as $roleName) {
            $role = Role::findOrCreate($roleName, $appNs);
            $this->line("  - $roleName (guard: $appNs)");
        }

        $userArg = $this->argument('user');

        if ($userArg !== null) {
            $user = User::where('id', $userArg)->orWhere('email', $userArg)->first();

            if ($user) {
                $user->assignRole('admin');
                $this->info("Role admin atribuída a {$user->name} ({$user->email}).");
            } else {
                $this->warn("Usuário não encontrado: {$userArg}");
            }
        } else {
            $this->line('Nenhum usuário informado; role admin não foi atribuída. Use: php artisan fix:roles email@usp.br');
        }

        $this->info('Cache de permissões limpo.');
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        return Command::SUCCESS;
    }
}
