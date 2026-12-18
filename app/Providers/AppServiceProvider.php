<?php

namespace App\Providers;

use App\Models\User;
use App\Observers\UserObserver;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Spatie\Permission\Models\Role;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        if ($this->app->environment('production')) {
            URL::forceScheme('https');
        }

        if (! defined('K_ALLOWED_PATHS')) {
            define('K_ALLOWED_PATHS', [storage_path('app/private/etiquetas')]);
        }

        if ($this->app->runningUnitTests()) {
            config()->set('auth.providers.users.driver', 'eloquent');
        }

        User::observe(UserObserver::class);

        // Gate usado pelo laravel-usp-theme ('can' => 'admin') para ocultar
        // itens de menu restritos a administradores (Tombos BFF e Usuários).
        Gate::define('admin', fn (?User $user) => $user?->isAdmin() ?? false);

        Role::updated(function ($role) {
            if ($role->guard_name !== 'web') {
                $role->guard_name = 'web';
                $role->saveQuietly();
            }
        });

        Role::created(function ($role) {
            if ($role->guard_name !== 'web') {
                $role->guard_name = 'web';
                $role->saveQuietly();
            }
        });
    }
}
