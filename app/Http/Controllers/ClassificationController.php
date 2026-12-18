<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreClassificationRequest;
use App\Models\Classification;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ClassificationController extends Controller
{
    public function __construct()
    {
        // Middleware gerenciado pelas rotas em routes/web.php
    }

    /**
     * Lista as classificações cadastradas.
     */
    public function index(Request $request): View
    {
        $user = auth()->user();
        $setorFilter = $user->isAdmin()
            ? $request->query('setor', $user->setor ?? '')
            : ($user->setor ?? '');

        $classifications = Classification::with('user')
            ->when($setorFilter, fn ($q) => $q->where('setor', $setorFilter))
            ->orderBy('created_at', 'desc')
            ->paginate(20);

        $sectors = User::SECTORS;

        return view('classifications.index', compact('classifications', 'setorFilter', 'sectors'));
    }

    /**
     * Exibe o formulário de cadastro de códigos de classificação.
     */
    public function create(): View
    {
        return view('classifications.create');
    }

    /**
     * Armazena os códigos de classificação com insert otimizado (batch).
     */
    public function store(StoreClassificationRequest $request): RedirectResponse
    {
        $user = auth()->user();
        $setor = $user->setor;

        // Normaliza a entrada e remove duplicatas do próprio lote antes de consultar o banco.
        $linhas = array_map('trim', explode("\n", (string) $request->input('codigos')));
        $linhas = array_values(array_filter($linhas, fn (string $codigo): bool => $codigo !== ''));
        $codigos = array_values(array_unique($linhas));
        $duplicadosNoLote = count($linhas) - count($codigos);

        if (empty($codigos)) {
            return redirect()->route('classifications.create')
                ->with('warning', 'Nenhum código válido foi inserido.');
        }

        $existentes = [];
        foreach (array_chunk($codigos, 1000) as $chunk) {
            $existentes = array_merge(
                $existentes,
                Classification::whereIn('classificacao', $chunk)
                    ->where('setor', $setor)
                    ->pluck('classificacao')
                    ->all()
            );
        }

        $novos = array_values(array_diff($codigos, $existentes));
        $ignorados = count($codigos) - count($novos);

        if (! empty($novos)) {
            $now = now();
            $insertData = [];

            foreach ($novos as $codigo) {
                $insertData[] = [
                    'classificacao' => $codigo,
                    'data_coleta' => $now,
                    'data' => $now,
                    'status' => 'Novo',
                    'setor' => $setor,
                    'user_id' => $user->id,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }

            DB::transaction(function () use ($insertData): void {
                foreach (array_chunk($insertData, 500) as $chunk) {
                    Classification::insert($chunk);
                }
            });
        }

        $mensagem = count($novos).' código(s) salvo(s) com sucesso!';
        if ($ignorados > 0) {
            $mensagem .= " {$ignorados} código(s) já existiam e foram ignorados.";
        }
        if ($duplicadosNoLote > 0) {
            $mensagem .= " {$duplicadosNoLote} duplicado(s) no mesmo envio foram ignorados.";
        }

        return redirect()->route('classifications.create')
            ->with('success', $mensagem);
    }
}
