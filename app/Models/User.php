<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Traits\HasRoles;
use Uspdev\SenhaunicaSocialite\Traits\HasSenhaunica;

class User extends Authenticatable
{
    use HasFactory, HasRoles, HasSenhaunica, Notifiable;

    public const SECTORS = ['STL', 'SAU', 'PCD', 'Oficina', 'ADMIN'];

    protected $fillable = [
        'name',
        'email',
        'password',
        'codpes',
        'nusp',
        'setor',
        'local',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function classifications()
    {
        return $this->hasMany(Classification::class);
    }

    public function collectedBarcodes()
    {
        return $this->hasMany(CollectedBarcode::class);
    }

    public function hasSector(string $sector): bool
    {
        return strtolower((string) $this->setor) === strtolower($sector);
    }

    public function isAdmin(): bool
    {
        if ($this->hasRole('admin')) {
            return true;
        }

        // Não usar hasPermissionTo(): ele lança PermissionDoesNotExist quando a
        // permissão ainda não foi criada (por exemplo, em instalações novas).
        return $this->getAllPermissions()
            ->contains(fn ($permission): bool => $permission->name === 'admin');
    }

    public function criarPermissoesPadrao(): void
    {
        $hierarquiaPerms = ['admin', 'boss', 'manager', 'poweruser', 'user'];
        $vinculoPerms = ['Servidor', 'Docente', 'Estagiario', 'Alunogr', 'Alunopos', 'Alunoceu', 'Alunoead', 'Alunopd', 'Servidorusp', 'Docenteusp', 'Estagiariousp', 'Alunogrusp', 'Alunoposusp', 'Alunoceuusp', 'Alunoeadusp', 'Alunopdusp', 'Outros'];

        foreach ($hierarquiaPerms as $perm) {
            Permission::findOrCreate($perm, 'senhaunica');
        }
        foreach ($vinculoPerms as $perm) {
            Permission::findOrCreate($perm, 'senhaunica');
        }
    }
}
