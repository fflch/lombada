<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use TCPDF;

class EtiquetaAvulsaService
{
    private const PAGE_WIDTH_MM = 210.0;

    private const PAGE_HEIGHT_MM = 297.0;

    private const LEFT_MARGIN_MM = 10.7;

    private const TOP_MARGIN_MM = 11.4;

    private const BOTTOM_MARGIN_MM = 11.4;

    private const LABEL_WIDTH_MM = 63.5;

    private const LABEL_HEIGHT_MM = 25.4;

    private const HORIZONTAL_GAP_MM = 2.5;

    private const VERTICAL_GAP_MM = 0.0;

    private const NUM_COLUMNS = 3;

    private const NUM_ROWS = 11;

    private const LABELS_PER_PAGE = self::NUM_COLUMNS * self::NUM_ROWS;

    private const TEXT_OFFSET_X_MM = 21.0;

    private const LABEL_VERTICAL_PADDING_MM = 3.5;

    private const TWO_LINE_SPACING_MM = 4.0;

    private const FONT_FAMILY = 'helvetica';

    private const FONT_STYLE = 'B';

    private const FONT_SIZE = 12;

    private const FONT_BASELINE_ADJUST_MM = 3.0;

    public function fetchEtiquetas(?string $setor = null): array
    {
        $sql = <<<'SQL'
            SELECT DISTINCT classificacao
            FROM tbclassificacao
            WHERE status = 'Novo'
              AND classificacao IS NOT NULL AND classificacao <> ''
              AND UPPER(classificacao) NOT LIKE '%ESP%'
            SQL;

        $bindings = [];

        if ($setor) {
            $sql .= ' AND setor = ?';
            $bindings[] = $setor;
        }

        $sql .= ' ORDER BY classificacao';

        return DB::select($sql, $bindings);
    }

    public function markAsPrinted(array $classificacoes, ?string $setor = null): void
    {
        if (empty($classificacoes)) {
            return;
        }

        foreach (array_chunk($classificacoes, 1000) as $chunk) {
            $query = DB::table('tbclassificacao')->whereIn('classificacao', $chunk);

            if ($setor) {
                $query->where('setor', $setor);
            }

            $query->update(['status' => 'Impresso', 'updated_at' => now()]);
        }
    }

    public function splitClassificacao(?string $text): array
    {
        if (empty($text)) {
            return ['', '', '', '', ''];
        }

        $text = trim($text);

        if (str_contains($text, 'NÃO CIRCULA')) {
            $text = str_replace('NÃO CIRCULA', 'NAO_CIRCULA_TEMP', $text);
            $partes = explode(' ', $text);
            $partes = array_map(fn ($p) => str_replace('NAO_CIRCULA_TEMP', 'NÃO CIRCULA', $p), $partes);
        } else {
            $partes = explode(' ', $text);
        }

        return array_pad($partes, 5, '');
    }

    public function gerarPdf(array $rows): string
    {
        $pdf = new TCPDF('P', 'mm', 'A4', true, 'UTF-8', false);
        $pdf->SetCreator('EtiquetaAvulsaService');
        $pdf->SetPrintHeader(false);
        $pdf->SetPrintFooter(false);
        $pdf->SetMargins(self::LEFT_MARGIN_MM, self::TOP_MARGIN_MM, 5);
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

                $xBase = self::LEFT_MARGIN_MM
                    + $colIndex * (self::LABEL_WIDTH_MM + self::HORIZONTAL_GAP_MM);

                $yBase = self::TOP_MARGIN_MM
                    + $rowIndex * (self::LABEL_HEIGHT_MM + self::VERTICAL_GAP_MM);

                [$campo1, $campo2, $campo3, $campo4, $campo5] = $this->splitClassificacao(
                    $row['classificacao'] ?? ''
                );

                $x = $xBase + self::TEXT_OFFSET_X_MM;

                // Usa a mesma origem superior e o mesmo espaçamento da folha A4 de coletados.
                $linhasYTop = $this->calcularLinhasYTop(
                    [$campo1, $campo2, $campo3, $campo4, $campo5],
                    self::LABEL_HEIGHT_MM,
                    self::LABEL_VERTICAL_PADDING_MM
                );
                foreach ($linhasYTop as $texto => $yOffset) {
                    $pdf->Text($x, $yBase + $yOffset, $texto);
                }
            }
        }

        return $pdf->Output('', 'S');
    }

    /**
     * Calcula posições Y desde o topo da etiqueta, como no gerador de coletados A4.
     *
     * @param  array<int,string>  $campos
     * @return array<string,float>
     */
    private function calcularLinhasYTop(array $campos, float $altura, float $padding): array
    {
        $naoVazios = array_values(array_filter($campos, fn ($campo) => trim((string) $campo) !== ''));
        $quantidade = count($naoVazios);

        if ($quantidade === 0) {
            return [];
        }

        if ($quantidade === 2) {
            $centro = $altura / 2;
            $metadeEspacamento = self::TWO_LINE_SPACING_MM / 2;

            return [
                $naoVazios[0] => $centro - $metadeEspacamento,
                $naoVazios[1] => $centro + $metadeEspacamento,
            ];
        }

        $espacamento = ($altura - 2 * $padding) / $quantidade;
        $posicoes = [];

        foreach ($naoVazios as $index => $texto) {
            $posicoes[$texto] = $padding + ($index + 0.5) * $espacamento;
        }

        return $posicoes;
    }

    /**
     * Calcula os offsets Y (desde a base da etiqueta, em mm, no sistema ReportLab)
     * para cada linha de texto preenchida, centralizando o bloco verticalmente
     * dentro da etiqueta.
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

    private function drawLine(TCPDF $pdf, float $x, float $yBaseReportlab, float $lineOffsetMm, string $texto): void
    {
        $yReportlab = $yBaseReportlab + $lineOffsetMm;
        $yTopTcpdf = self::PAGE_HEIGHT_MM - $yReportlab - self::FONT_BASELINE_ADJUST_MM;

        $pdf->SetXY($x, $yTopTcpdf);
        $pdf->Cell(0, 0, $texto, 0, 0, 'L', false, '', 0, false, 'T', 'T');
    }

    public function generate(?string $setor = null): array
    {
        $etiquetas = $this->fetchEtiquetas($setor);

        if (empty($etiquetas)) {
            return [
                'pdf' => null,
                'total' => 0,
                'mensagem' => 'Nenhuma etiqueta encontrada para impressão.',
            ];
        }

        $pdfContent = $this->gerarPdf($etiquetas);

        $classificacoes = array_map(fn ($item) => (array) $item, $etiquetas);
        $classificacoes = array_column($classificacoes, 'classificacao');

        DB::transaction(function () use ($classificacoes, $setor) {
            $this->markAsPrinted($classificacoes, $setor);
        });

        return [
            'pdf' => $pdfContent,
            'total' => count($etiquetas),
            'mensagem' => sprintf(
                'PDF gerado com %d etiqueta(s) e registros marcados como "Impresso".',
                count($classificacoes)
            ),
        ];
    }
}
