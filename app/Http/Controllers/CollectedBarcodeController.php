<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreCollectedBarcodeRequest;
use App\Models\CollectedBarcode;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class CollectedBarcodeController extends Controller
{
    public function __construct()
    {
        // Middleware gerenciado pelas rotas em routes/web.php
    }

    /**
     * Lista os códigos de barras coletados.
     */
    public function index(Request $request): View
    {
        $user = auth()->user();
        $setorFilter = $user->isAdmin()
            ? $request->query('setor', $user->setor ?? '')
            : ($user->setor ?? '');

        $barcodes = CollectedBarcode::with('user')
            ->when($setorFilter, fn ($q) => $q->where('setor', $setorFilter))
            ->orderBy('created_at', 'desc')
            ->paginate(20);

        $sectors = User::SECTORS;

        return view('collected-barcodes.index', compact('barcodes', 'setorFilter', 'sectors'));
    }

    /**
     * Exibe o formulário de cadastro de códigos de barras coletados.
     */
    public function create(): View
    {
        return view('collected-barcodes.create');
    }

    /**
     * Armazena os códigos de barras coletados com insert otimizado (batch).
     */
    public function store(StoreCollectedBarcodeRequest $request): RedirectResponse
    {
        $user = auth()->user();
        $setor = $user->setor;
        $linhas = array_map('trim', explode("\n", (string) $request->input('barcodes')));
        $linhas = array_values(array_filter($linhas, fn (string $barcode): bool => $barcode !== ''));
        $barcodes = array_values(array_unique($linhas));

        if (empty($barcodes)) {
            return redirect()->route('collected-barcodes.create')
                ->with('warning', 'Nenhum código de barras válido foi inserido.');
        }

        $longos = array_filter($barcodes, fn (string $barcode): bool => mb_strlen($barcode) > 100);

        if ($longos !== []) {
            return redirect()->route('collected-barcodes.create')
                ->withInput()
                ->withErrors(['barcodes' => 'Há códigos com mais de 100 caracteres. Corrija antes de enviar.']);
        }

        // Busca todos os barcodes já existentes (em chunks para evitar overflow de placeholders no MariaDB)
        $existentes = [];
        foreach (array_chunk($barcodes, 1000) as $chunk) {
            // Não usar array_merge aqui: chaves numéricas (barcodes) seriam reindexadas.
            $existentes += CollectedBarcode::whereIn('barcode', $chunk)
                ->where('setor', $setor)
                ->pluck('status', 'barcode')->toArray();
        }

        $novos = array_values(array_diff($barcodes, array_keys($existentes)));
        $reabrir = array_values(array_filter(
            $barcodes,
            fn ($barcode) => ($existentes[$barcode] ?? null) === 'Impresso'
        ));
        $ignorados = count($barcodes) - count($novos) - count($reabrir);

        $now = now();

        DB::transaction(function () use ($reabrir, $novos, $setor, $user, $now): void {
            foreach (array_chunk($reabrir, 1000) as $chunk) {
                CollectedBarcode::whereIn('barcode', $chunk)
                    ->where('setor', $setor)
                    ->update([
                        'status' => 'Novo',
                        'data_coleta' => $now,
                        'user_id' => $user->id,
                        'updated_at' => $now,
                    ]);
            }

            $insertData = [];

            foreach ($novos as $barcode) {
                $insertData[] = [
                    'barcode' => $barcode,
                    'data_coleta' => $now,
                    'status' => 'Novo',
                    'setor' => $setor,
                    'user_id' => $user->id,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }

            foreach (array_chunk($insertData, 500) as $chunk) {
                CollectedBarcode::insertOrIgnore($chunk);
            }
        });

        $mensagem = count($novos).' código(s) de barras registrado(s) com sucesso!';
        if (count($reabrir) > 0) {
            $mensagem .= ' '.count($reabrir).' código(s) reaberto(s) para nova impressão.';
        }
        if ($ignorados > 0) {
            $mensagem .= " {$ignorados} código(s) já estavam registrados.";
        }

        return redirect()->route('collected-barcodes.create')
            ->with('success', $mensagem);
    }
}
