<?php

namespace App\Http\Controllers;

use App\Services\EtiquetaAvulsaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;
use Illuminate\View\View;

class EtiquetaAvulsaController extends Controller
{
    public function __construct(private readonly EtiquetaAvulsaService $service) {}

    public function form(): View
    {
        return view('etiquetas.avulsa');
    }

    public function gerar(): Response|RedirectResponse
    {
        try {
            $resultado = $this->service->generate(auth()->user()->setor);
        } catch (\Throwable $e) {
            report($e);

            return redirect()
                ->route('etiquetas.avulsa.form')
                ->with('erro', 'Não foi possível gerar as etiquetas. Tente novamente ou contate o suporte.');
        }

        if ($resultado['pdf'] === null) {
            return redirect()
                ->route('etiquetas.avulsa.form')
                ->with('aviso', $resultado['mensagem']);
        }

        $fileName = 'EtiquetaAvulsaA4x33_DB_'.now()->format('Ymd_His').'.pdf';

        return response($resultado['pdf'], 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$fileName.'"',
        ]);
    }
}
