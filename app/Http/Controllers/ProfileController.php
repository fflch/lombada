<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateProfileSectorRequest;
use App\Models\User;
use Illuminate\Http\Request;

class ProfileController extends Controller
{
    public function editSetor(Request $request)
    {
        if ($request->user()->setor !== null) {
            return redirect()->route('dashboard')
                ->with('error', 'Seu setor já está definido. Solicite alteração a um administrador.');
        }

        $sectors = array_values(array_diff(User::SECTORS, ['ADMIN']));

        return view('profile.setor', compact('sectors'));
    }

    public function updateSetor(UpdateProfileSectorRequest $request)
    {
        $user = $request->user();

        if ($user->setor !== null) {
            return redirect()->route('dashboard')
                ->with('error', 'Seu setor já está definido. Solicite alteração a um administrador.');
        }

        $data = $request->validated();

        $updated = User::whereKey($user->getKey())
            ->whereNull('setor')
            ->update([
                'setor' => $data['setor'],
                'updated_at' => now(),
            ]);

        if ($updated === 0) {
            return redirect()->route('dashboard')
                ->with('error', 'Seu setor já está definido. Solicite alteração a um administrador.');
        }

        return redirect()->intended(route('dashboard'))
            ->with('success', "Setor definido como {$data['setor']}.");
    }
}
