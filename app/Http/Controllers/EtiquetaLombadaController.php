<?php

namespace App\Http\Controllers;

use App\Services\EtiquetaLombadaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;
use Illuminate\View\View;

class EtiquetaLombadaController extends Controller
{
    public function __construct(private readonly EtiquetaLombadaService $service) {}

    /**
     * Exibe a tela com o botão de geração.
     */
    public function index(): View
    {
        return view('etiquetas.lombada');
    }

    /**
     * Gera o PDF, marca os registros como 'Impresso' e devolve o arquivo
     * para download. Se não houver etiquetas pendentes, volta para a
     * tela anterior com uma mensagem informativa.
     */
    public function gerar(): Response|RedirectResponse
    {
        try {
            $resultado = $this->service->generate(auth()->user()->setor);
        } catch (\Throwable $e) {
            report($e);

            return redirect()
                ->route('etiquetas.lombada.index')
                ->with('erro', 'Não foi possível gerar as etiquetas. Tente novamente ou contate o suporte.');
        }

        if ($resultado['pdf'] === null) {
            return redirect()
                ->route('etiquetas.lombada.index')
                ->with('aviso', $resultado['mensagem']);
        }

        $nomeArquivo = 'coletadosEtiquetaA5x25_DB_'.now()->format('Y-m-d_His').'.pdf';

        return response($resultado['pdf'], 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$nomeArquivo.'"',
        ]);
    }
}
