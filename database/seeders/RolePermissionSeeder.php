<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;

class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        // Cria as permissões padrão do SenhaÚnica
        // Necessário porque o pacote registra Gates que buscam permissions
        try {
            (new User)->criarPermissoesPadrao();
        } catch (\Exception $e) {
            // Ignora erros de guard mismatch do Spatie
            $this->command->warn('Permissões USP já existem ou há conflito de guard: '.$e->getMessage());
        }

        // Cria as roles da aplicação (guard: web)
        $roles = ['admin', 'stl', 'sau', 'pcd', 'oficina'];

        foreach ($roles as $roleName) {
            $role = Role::where('name', $roleName)->first();
            if (! $role) {
                $role = Role::create(['name' => $roleName, 'guard_name' => 'web']);
            } elseif ($role->guard_name !== 'web') {
                // Atualiza guard se necessário
                $role->guard_name = 'web';
                $role->save();
            }
        }
    }
}
