<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckPermission
{
    public function handle(Request $request, Closure $next, string ...$setores): Response
    {
        $user = $request->user();

        if (! $user) {
            return redirect()->route('login');
        }

        if ($user->isAdmin()) {
            return $next($request);
        }

        if (empty($user->setor)) {
            return redirect()->route('profile.setor')
                ->with('warning', 'Defina seu setor antes de acessar o sistema.');
        }

        foreach ($setores as $setor) {
            if ($user->hasSector($setor)) {
                return $next($request);
            }
        }

        abort(403, 'Você não tem permissão para acessar esta página.');
    }
}
