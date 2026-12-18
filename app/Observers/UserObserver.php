<?php

namespace App\Observers;

use App\Models\User;
use Illuminate\Support\Facades\Log;
use Spatie\Permission\Models\Role;

class UserObserver
{
    public function created(User $user): void
    {
        $this->assignDefaultSectorAndRole($user);
    }

    public function updated(User $user): void
    {
        if ($user->wasChanged('codpes')) {
            $this->assignDefaultSectorAndRole($user);
        }
    }

    protected function assignDefaultSectorAndRole(User $user): void
    {
        if ($user->getRoleNames()->isEmpty()) {
            $stlRole = Role::where('name', 'stl')->first();
            if ($stlRole) {
                $user->assignRole($stlRole);
                Log::info("UserObserver: Role 'stl' atribuída ao usuário {$user->codpes}");
            }
        }
    }
}
