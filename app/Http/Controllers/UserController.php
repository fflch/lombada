<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreUserRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use Spatie\Permission\Models\Role;

class UserController extends Controller
{
    /**
     * Lista todos os usuários.
     */
    public function index(): View
    {
        $users = User::with('roles')->orderBy('name')->get();
        $roles = Role::all();

        return view('users.index', compact('users', 'roles'));
    }

    /**
     * Exibe o formulário de edição de usuário.
     */
    public function edit(User $user): View
    {
        $roles = Role::all();
        $setores = User::SECTORS;

        return view('users.edit', compact('user', 'roles', 'setores'));
    }

    /**
     * Atualiza um usuário (setor e permissões).
     */
    public function update(StoreUserRequest $request, User $user): RedirectResponse
    {
        $data = $request->validated();
        $rolesSubmitted = $request->boolean('roles_present') || array_key_exists('roles', $data);
        $roles = $data['roles'] ?? [];

        if ($rolesSubmitted
            && $user->is(auth()->user())
            && ! in_array('admin', $roles, true)) {
            return back()
                ->withErrors(['roles' => 'Você não pode remover sua própria permissão de administrador.'])
                ->withInput();
        }

        $user->update([
            'name' => $data['name'],
            'email' => $data['email'],
            'setor' => $data['setor'],
        ]);

        if ($rolesSubmitted) {
            $user->syncRoles($roles);
        }

        return redirect()->route('users.index')
            ->with('success', "Usuário {$user->name} atualizado com sucesso!");
    }
}
