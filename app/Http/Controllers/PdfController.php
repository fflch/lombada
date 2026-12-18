<?php

namespace App\Http\Controllers;

use App\Http\Requests\StorePdfRequest;
use App\Services\Code128EtiquetaService;
use App\Services\EtiquetaAvulsaService;
use App\Services\EtiquetaLombadaService;
use App\Services\ObrasRarasEtiquetaService;
use App\Services\PdfGenerationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class PdfController extends Controller
{
    protected $pdfService;

    protected $lombadaService;

    protected $code128Service;

    protected $avulsaService;

    protected $obrasRarasService;

    public function __construct(
        PdfGenerationService $pdfService,
        EtiquetaLombadaService $lombadaService,
        Code128EtiquetaService $code128Service,
        EtiquetaAvulsaService $avulsaService,
        ObrasRarasEtiquetaService $obrasRarasService
    ) {
        $this->pdfService = $pdfService;
        $this->lombadaService = $lombadaService;
        $this->code128Service = $code128Service;
        $this->avulsaService = $avulsaService;
        $this->obrasRarasService = $obrasRarasService;
    }

    /**
     * Exibe a página de seleção de tipo de etiqueta.
     */
    public function index(): View
    {
        $user = auth()->user();
        $tipos = $this->getAvailableLabelTypes($user);

        return view('pdf.index', compact('tipos', 'user'));
    }

    /**
     * Gera o PDF do tipo solicitado e retorna para download.
     */
    public function generate(StorePdfRequest $request): Response|RedirectResponse|BinaryFileResponse
    {
        $user = auth()->user();
        $tipo = $request->tipo;

        // Valida se o usuário tem permissão para este tipo de etiqueta
        $tiposDisponiveis = $this->getAvailableLabelTypes($user);
        if (! isset($tiposDisponiveis[$tipo])) {
            return back()->with('error', 'Você não tem permissão para gerar este tipo de etiqueta.');
        }

        try {
            $pdfPath = null;

            switch ($tipo) {
                case 'classificacao-a5':
                    $pdfPath = $this->pdfService->generateClassificationLabels($user->setor);
                    break;

                case 'classificacao-a4':
                    $resultado = $this->avulsaService->generate($user->setor);
                    if ($resultado['pdf'] === null) {
                        return back()->with('warning', $resultado['mensagem']);
                    }
                    $nomeArquivo = 'ClassificacaoA4x33_'.now()->format('Y-m-d_His').'.pdf';

                    return response($resultado['pdf'], 200, [
                        'Content-Type' => 'application/pdf',
                        'Content-Disposition' => 'attachment; filename="'.$nomeArquivo.'"',
                    ]);

                case 'code128':
                    $startValue = (int) $request->sequencia_inicial;
                    $pdfContent = $this->code128Service->generate($startValue);
                    $nomeArquivo = 'EtiquetaA4x33Code128_'.now()->format('Y-m-d_His').'.pdf';

                    return response($pdfContent, 200, [
                        'Content-Type' => 'application/pdf',
                        'Content-Disposition' => 'attachment; filename="'.$nomeArquivo.'"',
                    ]);

                case 'avulsa':
                    $pdfPath = $this->pdfService->generateCollectedLabelsA4($user->setor);
                    break;

                case 'lombada':
                    $resultado = $this->lombadaService->generate($user->setor);
                    if ($resultado['pdf'] === null) {
                        return back()->with('warning', $resultado['mensagem']);
                    }
                    $nomeArquivo = 'coletadosEtiquetaA5x25_DB_'.now()->format('Y-m-d_His').'.pdf';

                    return response($resultado['pdf'], 200, [
                        'Content-Type' => 'application/pdf',
                        'Content-Disposition' => 'attachment; filename="'.$nomeArquivo.'"',
                    ]);

                case 'obras-raras':
                    $resultado = $this->obrasRarasService->generate($user->setor);
                    if ($resultado['pdf'] === null) {
                        return back()->with('warning', $resultado['mensagem']);
                    }
                    $nomeArquivo = 'ObrasRarasEtiqueta125x70Avulsa_DB_'.now()->format('Y-m-d_His').'.pdf';

                    return response($resultado['pdf'], 200, [
                        'Content-Type' => 'application/pdf',
                        'Content-Disposition' => 'attachment; filename="'.$nomeArquivo.'"',
                    ]);
            }

            if (! $pdfPath || ! file_exists($pdfPath)) {
                return back()->with('warning', 'Nenhuma etiqueta pendente encontrada para o seu setor.');
            }

            $tipoPrefix = match ($tipo) {
                'classificacao-a5' => 'classificacaoEtiquetaA5x25',
                'avulsa' => 'coletadosEtiquetaA4x33_DB',
                default => 'etiqueta',
            };
            $nomeArquivo = $tipoPrefix.'_'.now()->format('Y-m-d_His').'.pdf';

            return response()->download($pdfPath, $nomeArquivo, [
                'Content-Type' => 'application/pdf',
            ])->deleteFileAfterSend(true);
        } catch (\Throwable $e) {
            report($e);

            return back()->with('error', 'Não foi possível gerar o PDF. Tente novamente ou contate o suporte.');
        }
    }

    /**
     * Retorna os tipos de etiqueta disponíveis para o usuário conforme seu setor.
     */
    private function getAvailableLabelTypes($user): array
    {
        $allTypes = [
            'classificacao-a5' => [
                'label' => 'Localização (A5)',
                'icon' => '🏷️',
                'description' => 'Etiquetas de classificação padrão A5 (5x5)',
                'setores' => ['SAU'],
            ],
            'classificacao-a4' => [
                'label' => 'Localização (A4)',
                'icon' => '📦',
                'description' => 'Etiquetas de classificação A4 (3x11)',
                'setores' => ['STL', 'Oficina'],
            ],
            'code128' => [
                'label' => 'Códigos de Barra (Code 128)',
                'icon' => '<i class="fas fa-barcode text-dark" style="font-size: 3.5rem;"></i>',
                'description' => '3300 etiquetas com código de barras Code 128 (100 páginas A4)',
                'setores' => ['STL'],
            ],
            'avulsa' => [
                'label' => 'Coletados A4 (33 por folha)',
                'icon' => '📄',
                'description' => 'Etiquetas de coletados A4 (3x11)',
                'setores' => ['STL', 'Oficina'],
            ],
            'lombada' => [
                'label' => 'Coletados Lombada (A5)',
                'icon' => '📥',
                'description' => 'Etiquetas de coletados A5 (5x5) via service',
                'setores' => ['SAU'],
            ],
            'obras-raras' => [
                'label' => 'Obras Especiais (70x125mm)',
                'icon' => '📖',
                'description' => 'Etiquetas para obras raras e especiais',
                'setores' => ['PCD'],
            ],
        ];

        $userIsAdmin = $user->isAdmin();

        return array_filter($allTypes, function ($type) use ($user, $userIsAdmin) {
            return $userIsAdmin || in_array($user->setor, $type['setores']);
        });
    }
}
