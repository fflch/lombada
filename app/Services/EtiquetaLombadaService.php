<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use TCPDF;

/**
 * Porte 1:1 do script Python ColetaEtiquetaA5x25_Refatorado.py.
 *
 * Diferença de sistema de coordenadas entre as bibliotecas:
 * - ReportLab (Python): origem (0,0) no canto INFERIOR esquerdo da página,
 *   y cresce para CIMA. drawString(x, y, texto) usa y como a LINHA DE BASE
 *   (baseline) do texto.
 * - TCPDF (PHP): origem (0,0) no canto SUPERIOR esquerdo da página,
 *   y cresce para BAIXO. Text(x, y, texto) usa y como o TOPO do texto,
 *   não a baseline.
 *
 * Por isso, além de inverter o eixo Y (PAGE_HEIGHT_MM - y_reportlab),
 * aplicamos FONT_BASELINE_ADJUST_MM para compensar a diferença entre
 * "baseline" e "topo do texto". O valor abaixo é uma estimativa para
 * Helvetica-Bold 11pt; recomenda-se imprimir UMA folha de teste e
 * ajustar essa constante (exatamente como o script original já fazia
 * "ajuste fino" manual com números mágicos nos comentários).
 */
class EtiquetaLombadaService
{
    // ---------- CONFIGURAÇÕES DA PÁGINA E ETIQUETA (Pimaco A5Q-1824) ----------
    private const PAGE_WIDTH_MM = 210.0;

    private const PAGE_HEIGHT_MM = 148.0;

    private const LEFT_MARGIN_MM = 9.75;

    private const TOP_MARGIN_MM = 18.5;

    private const LABEL_WIDTH_MM = 37.0;

    private const LABEL_HEIGHT_MM = 23.0;

    private const HORIZONTAL_GAP_MM = 2.0;

    private const VERTICAL_GAP_MM = 0.0;

    private const NUM_COLUMNS = 5;

    private const NUM_ROWS = 5;

    private const LABELS_PER_PAGE = self::NUM_COLUMNS * self::NUM_ROWS;

    private const EXTRA_X_SHIFT_MM = 3.0;

    private const TEXT_OFFSET_X_MM = 6.0;

    /**
     * Margem interna vertical (de cima e de baixo) dentro da etiqueta,
     * em mm. Usada para centralizar o bloco de linhas.
     */
    private const LABEL_VERTICAL_PADDING_MM = 3.2;

    private const TWO_LINE_SPACING_MM = 4.0;

    // Ajuste fino baseline -> topo do texto (Helvetica-Bold 11pt). Calibrar após teste de impressão.
    private const FONT_BASELINE_ADJUST_MM = 2.9;

    private const FONT_FAMILY = 'helvetica';

    private const FONT_STYLE = 'B';

    private const FONT_SIZE = 11;

    /**
     * Busca no banco as etiquetas a serem impressas.
     * Equivalente a fetch_etiquetas() no script Python.
     *
     * @param  string|null  $setor  Filtrar registros pelo setor do usuário
     * @return array<int, array{classificacao: string, barcode: string}>
     */
    public function fetchEtiquetas(?string $setor = null): array
    {
        $sql = <<<'SQL'
            SELECT
                t.classificacao,
                t.barcode
            FROM coletados c
            JOIN tombos_bff t ON t.barcode = c.barcode
            WHERE c.status = 'Novo'
              AND t.classificacao IS NOT NULL AND t.classificacao <> ''
              AND UPPER(t.classificacao) NOT LIKE '%ESP%'
            SQL;

        $bindings = [];

        if ($setor) {
            $sql .= ' AND c.setor = ?';
            $bindings[] = $setor;
        }

        $sql .= ' ORDER BY t.classificacao, t.barcode';

        return DB::select($sql, $bindings);
    }

    /**
     * Atualiza o status dos registros para 'Impresso'.
     * Equivalente a mark_as_printed() no script Python.
     *
     * @param  array<int, string>  $barcodes
     */
    public function markAsPrinted(array $barcodes, ?string $setor = null): void
    {
        if (empty($barcodes)) {
            return;
        }

        foreach (array_chunk($barcodes, 1000) as $chunk) {
            $query = DB::table('coletados')->whereIn('barcode', $chunk);

            if ($setor) {
                $query->where('setor', $setor);
            }

            $query->update(['status' => 'Impresso', 'updated_at' => now()]);
        }
    }

    /**
     * Quebra o texto da classificação em exatamente 5 partes.
     * Partes excedentes são ignoradas; partes faltantes viram string vazia.
     * Equivalente a split_classificacao() no script Python.
     *
     * @return array{0: string, 1: string, 2: string, 3: string, 4: string}
     */
    public function splitClassificacao(?string $text): array
    {
        if (empty($text)) {
            return ['', '', '', '', ''];
        }

        $partes = preg_split('/\s+/', trim($text));
        $partes = array_pad($partes, 5, '');

        return array_slice($partes, 0, 5);
    }

    /**
     * Gera o PDF com as etiquetas e retorna o conteúdo binário do arquivo.
     * Equivalente a gerar_pdf() no script Python.
     *
     * @param  array<int, object|array>  $rows
     */
    public function gerarPdf(array $rows): string
    {
        $pdf = new TCPDF('L', 'mm', 'A5', true, 'UTF-8', false);
        $pdf->SetCreator('EtiquetaLombadaService');
        $pdf->SetPrintHeader(false);
        $pdf->SetPrintFooter(false);
        $pdf->SetMargins(0, 0, 0);
        $pdf->SetAutoPageBreak(false);
        $pdf->setFontSubsetting(true);
        $pdf->SetFont(self::FONT_FAMILY, self::FONT_STYLE, self::FONT_SIZE);

        $pages = array_chunk($rows, self::LABELS_PER_PAGE);

        foreach ($pages as $pageData) {
            $pdf->AddPage();

            foreach ($pageData as $idx => $row) {
                $row = (array) $row;

                $colIndex = $idx % self::NUM_COLUMNS;
                $rowIndex = intdiv($idx, self::NUM_COLUMNS);

                // x_base: mesma fórmula do script Python (inclui o deslocamento extra de 3mm)
                $xBase = self::LEFT_MARGIN_MM
                    + $colIndex * (self::LABEL_WIDTH_MM + self::HORIZONTAL_GAP_MM)
                    + self::EXTRA_X_SHIFT_MM;

                // y_base no sistema do reportlab (origem embaixo, cresce para cima)
                $yBaseReportlab = self::PAGE_HEIGHT_MM
                    - self::TOP_MARGIN_MM
                    - ($rowIndex + 1) * self::LABEL_HEIGHT_MM
                    - $rowIndex * self::VERTICAL_GAP_MM;

                [$campo1, $campo2, $campo3, $campo4, $campo5] = $this->splitClassificacao(
                    $row['classificacao'] ?? ''
                );

                $x = $xBase + self::TEXT_OFFSET_X_MM;

                // Centraliza verticalmente: calcula os offsets Y de cada linha
                // preenchida dentro da etiqueta, de modo que o bloco de texto
                // fique sempre centralizado (qualquer n de 1..5 linhas).
                $linhasY = $this->calcularLinhasY(
                    [$campo1, $campo2, $campo3, $campo4, $campo5],
                    self::LABEL_HEIGHT_MM,
                    self::LABEL_VERTICAL_PADDING_MM
                );

                foreach ($linhasY as $texto => $yOffset) {
                    $this->drawLine($pdf, $x, $yBaseReportlab, $yOffset, $texto);
                }
            }
        }

        return $pdf->Output('', 'S'); // 'S' = retorna a string binária do PDF
    }

    /**
     * Calcula os offsets Y (medidos desde a base da etiqueta, em mm, no sistema
     * ReportLab) para cada linha de texto preenchida, centralizando o bloco
     * verticalmente dentro da etiqueta.
     *
     * - Espacamento entre linhas = (ALTURA - 2*PADDING) / nLinhas.
     * - Linhas sao distribuidas de baixo para cima.
     * - Retorna array associativo [texto => y_offset] apenas para os textos
     *   nao vazios.
     *
     * @param  array<int,string>  $campos  Campos possivelmente vazios (ate 5)
     * @param  float  $altura  Altura da etiqueta (mm)
     * @param  float  $padding  Margem interna vertical (mm)
     * @return array<string,float> texto => offset Y desde a base (mm)
     */
    private function calcularLinhasY(array $campos, float $altura, float $padding): array
    {
        $naoVazios = array_values(array_filter($campos, fn ($c) => trim((string) $c) !== ''));
        $n = count($naoVazios);
        if ($n === 0) {
            return [];
        }

        $resultado = [];

        if ($n === 2) {
            // Duas linhas: fixa espacamento pequeno (coladas) e centraliza o par.
            $centro = $altura / 2;
            $meta = self::TWO_LINE_SPACING_MM / 2;
            $resultado[$naoVazios[0]] = $centro + $meta;
            $resultado[$naoVazios[1]] = $centro - $meta;
        } else {
            $espaco = ($altura - 2 * $padding) / $n;
            for ($i = 0; $i < $n; $i++) {
                $yOffset = $altura - $padding - ($i + 0.5) * $espaco;
                $resultado[$naoVazios[$i]] = $yOffset;
            }
        }

        return $resultado;
    }

    /**
     * Converte uma coordenada (x, y_base + offset) no sistema de eixos do
     * reportlab (origem embaixo, y = baseline) para o sistema do TCPDF
     * (origem em cima, y = topo do texto) e desenha o texto.
     */
    private function drawLine(TCPDF $pdf, float $x, float $yBaseReportlab, float $lineOffsetMm, string $texto): void
    {
        $yReportlab = $yBaseReportlab + $lineOffsetMm;
        $yTopTcpdf = self::PAGE_HEIGHT_MM - $yReportlab - self::FONT_BASELINE_ADJUST_MM;

        $pdf->SetXY($x, $yTopTcpdf);
        $pdf->Cell(0, 0, $texto, 0, 0, 'L', false, '', 0, false, 'T', 'T');
    }

    /**
     * Orquestra o processo completo: busca, gera PDF, marca como impresso.
     * Equivalente a main() no script Python, mas devolve os dados para o
     * controller decidir o que fazer (download, salvar em disco, etc).
     *
     * @return array{pdf: string|null, total: int, mensagem: string}
     */
    public function generate(?string $setor = null): array
    {
        $etiquetas = $this->fetchEtiquetas($setor);

        if (empty($etiquetas)) {
            return [
                'pdf' => null,
                'total' => 0,
                'mensagem' => 'Nenhuma etiqueta encontrada. Nada a fazer.',
            ];
        }

        $pdfContent = $this->gerarPdf($etiquetas);

        $barcodes = array_map(fn ($item) => (array) $item, $etiquetas);
        $barcodes = array_column($barcodes, 'barcode');

        DB::transaction(function () use ($barcodes, $setor) {
            $this->markAsPrinted($barcodes, $setor);
        });

        return [
            'pdf' => $pdfContent,
            'total' => count($etiquetas),
            'mensagem' => sprintf(
                'PDF gerado com %d etiqueta(s); registros marcados como "Impresso".',
                count($barcodes)
            ),
        ];
    }
}
