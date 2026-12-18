<?php

namespace App\Services;

use App\Models\CollectedBarcode;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use TCPDF;

class PdfGenerationService
{
    private const PAGE_WIDTH = 210;

    private const PAGE_HEIGHT = 148.0;

    private const LEFT_MARGIN = 9.75;

    private const TOP_MARGIN = 18.5;

    private const LABEL_WIDTH = 37;

    private const LABEL_HEIGHT = 23;

    private const HORIZONTAL_GAP = 2;

    private const EXTRA_X_SHIFT = 3;

    private const NUM_COLUMNS = 5;

    private const TEXT_OFFSET_X = 6;

    private const LABEL_VERTICAL_PADDING = 3.2;

    private const TWO_LINE_SPACING_MM = 4.0;

    // Ajuste fino baseline -> topo do texto (Helvetica-Bold 11pt). Calibrar após teste de impressão.
    private const FONT_BASELINE_ADJUST_MM = 2.9;

    private const A4_LEFT_MARGIN = 10.7;

    private const A4_TOP_MARGIN = 11.4;

    private const A4_LABEL_WIDTH = 63.5;

    private const A4_LABEL_HEIGHT = 25.4;

    private const A4_HORIZONTAL_GAP = 2.5;

    private const A4_NUM_COLUMNS = 3;

    private const A4_NUM_ROWS = 11;

    private const A4_TEXT_OFFSET_X = 21;

    private const A4_LABEL_VERTICAL_PADDING = 3.5;

    private function outputPath(string $prefix): string
    {
        $directory = storage_path('app/private/etiquetas');

        File::ensureDirectoryExists($directory);

        return $directory.'/'.$prefix.'_'.Str::uuid().'.pdf';
    }

    public function generateClassificationLabels(string $setor, string $status = 'Novo'): ?string
    {
        $classifications = DB::table('tbclassificacao')
            ->where('status', $status)
            ->whereNotNull('classificacao')
            ->where('classificacao', 'not like', '%ESP%')
            ->when($setor, fn ($q) => $q->where('setor', $setor))
            ->select('classificacao')
            ->distinct()
            ->get();

        if ($classifications->isEmpty()) {
            return null;
        }

        $filename = $this->outputPath('classificacao-a5');
        $pdf = new TCPDF('L', 'mm', 'A5', true, 'UTF-8', false);

        $pdf->SetMargins(0, 0, 0);
        $pdf->SetAutoPageBreak(false, 0);
        $pdf->setPrintHeader(false);
        $pdf->setPrintFooter(false);
        $pdf->setFontSubsetting(true);

        $numPerPage = 25;
        $pages = $classifications->chunk($numPerPage)->values();

        foreach ($pages as $pageItems) {
            $pdf->AddPage();
            $pdf->SetFont('helvetica', 'B', 11);

            $pageItems = $pageItems->values();
            foreach ($pageItems as $itemIndex => $classification) {
                $colIndex = $itemIndex % 5;
                $rowIndex = intdiv($itemIndex, 5);

                $xBase = self::LEFT_MARGIN
                    + $colIndex * (self::LABEL_WIDTH + self::HORIZONTAL_GAP)
                    + self::EXTRA_X_SHIFT;
                $yBaseReportlab = self::PAGE_HEIGHT
                    - self::TOP_MARGIN
                    - ($rowIndex + 1) * self::LABEL_HEIGHT;

                $partes = $this->splitClassification($classification->classificacao);

                $x = $xBase + 6;

                // Centraliza verticalmente: calcula os offsets Y de cada linha
                // preenchida dentro da etiqueta, de modo que o bloco de texto
                // fique sempre centralizado (qualquer n de 1..5 linhas).
                $linhasY = $this->calcularLinhasY($partes, self::LABEL_HEIGHT, self::LABEL_VERTICAL_PADDING);
                foreach ($linhasY as $texto => $yOffset) {
                    $this->drawLineA5($pdf, $x, $yBaseReportlab, $yOffset, $texto);
                }
            }
        }

        $pdf->Output($filename, 'F');

        $classificacoesPrinted = $classifications->pluck('classificacao')->toArray();
        if (! empty($classificacoesPrinted)) {
            foreach (array_chunk($classificacoesPrinted, 1000) as $chunk) {
                DB::table('tbclassificacao')
                    ->whereIn('classificacao', $chunk)
                    ->where('status', $status)
                    ->when($setor, fn ($q) => $q->where('setor', $setor))
                    ->update(['status' => 'Impresso', 'updated_at' => now()]);
            }
        }

        return $filename;
    }

    private function drawLineA5(TCPDF $pdf, float $x, float $yBaseReportlab, float $lineOffsetMm, string $texto): void
    {
        $yReportlab = $yBaseReportlab + $lineOffsetMm;
        $yTopTcpdf = self::PAGE_HEIGHT - $yReportlab - self::FONT_BASELINE_ADJUST_MM;

        $pdf->SetXY($x, $yTopTcpdf);
        $pdf->Cell(0, 0, $texto, 0, 0, 'L', false, '', 0, false, 'T', 'T');
    }

    /**
     * Calcula os offsets Y (desde a base da etiqueta, em mm, no sistema ReportLab)
     * para cada linha de texto preenchida, centralizando o bloco verticalmente
     * dentro da etiqueta.
     *
     * - Espacamento entre linhas = (ALTURA - 2*PADDING) / nLinhas.
     * - Linhas sao distribuidas de cima para baixo (campo 0 = topo).
     * - Retorna array associativo [texto => y_offset] apenas para textos nao vazios.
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

    /**
     * Variante do calcularLinhasY que retorna os offsets Y medidos desde o
     * TOPO da etiqueta (sistema TCPDF/PIL, y cresce para baixo). Usado pelos
     * metodos A4 que usam $pdf->Text(x, yTop, texto).
     *
     * @param  array<int,string>  $campos  Campos possivelmente vazios (ate 5)
     * @param  float  $altura  Altura da etiqueta (mm)
     * @param  float  $padding  Margem interna vertical (mm)
     * @return array<string,float> texto => offset Y desde o topo (mm)
     */
    private function calcularLinhasYTop(array $campos, float $altura, float $padding): array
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
            $resultado[$naoVazios[0]] = $centro - $meta;
            $resultado[$naoVazios[1]] = $centro + $meta;
        } else {
            $espaco = ($altura - 2 * $padding) / $n;
            for ($i = 0; $i < $n; $i++) {
                $yTop = $padding + ($i + 0.5) * $espaco;
                $resultado[$naoVazios[$i]] = $yTop;
            }
        }

        return $resultado;
    }

    public function generateClassificationLabelsA4(?string $setor = null, string $status = 'Novo'): ?string
    {
        $classifications = DB::table('tbclassificacao')
            ->where('status', $status)
            ->whereNotNull('classificacao')
            ->where('classificacao', 'not like', '%ESP%')
            ->when($setor, fn ($q) => $q->where('setor', $setor))
            ->select('classificacao')
            ->distinct()
            ->get();

        if ($classifications->isEmpty()) {
            return null;
        }

        $filename = $this->outputPath('classificacao-a4');
        $pdf = new TCPDF('P', 'mm', 'A4', true, 'UTF-8', false);

        $pdf->SetMargins(self::A4_LEFT_MARGIN, self::A4_TOP_MARGIN, 5);
        $pdf->SetAutoPageBreak(false, 0);
        $pdf->setPrintHeader(false);
        $pdf->setPrintFooter(false);
        $pdf->setFontSubsetting(true);

        $numPerPage = self::A4_NUM_COLUMNS * self::A4_NUM_ROWS;
        $pages = $classifications->chunk($numPerPage)->values();

        foreach ($pages as $pageItems) {
            $pdf->AddPage();
            $pdf->SetFont('helvetica', 'B', 12);

            $pageItems = $pageItems->values();
            foreach ($pageItems as $itemIndex => $classification) {
                $col = $itemIndex % self::A4_NUM_COLUMNS;
                $rowIdx = intdiv($itemIndex, self::A4_NUM_COLUMNS);

                $x = self::A4_LEFT_MARGIN + $col * (self::A4_LABEL_WIDTH + self::A4_HORIZONTAL_GAP);
                $yBase = self::A4_TOP_MARGIN + $rowIdx * self::A4_LABEL_HEIGHT;
                $xTexto = $x + self::A4_TEXT_OFFSET_X;

                $partes = $this->splitClassification($classification->classificacao);

                // Centraliza verticalmente: calcula as posicoes Y (desde o TOPO da
                // etiqueta, em mm, sistema TCPDF) de cada linha preenchida.
                $linhasYTop = $this->calcularLinhasYTop(
                    $partes,
                    self::A4_LABEL_HEIGHT,
                    self::A4_LABEL_VERTICAL_PADDING
                );
                foreach ($linhasYTop as $texto => $yTop) {
                    $pdf->Text($xTexto, $yBase + $yTop, $texto);
                }
            }
        }

        $pdf->Output($filename, 'F');

        $classificacoesPrinted = $classifications->pluck('classificacao')->toArray();
        if (! empty($classificacoesPrinted)) {
            foreach (array_chunk($classificacoesPrinted, 1000) as $chunk) {
                DB::table('tbclassificacao')
                    ->whereIn('classificacao', $chunk)
                    ->where('status', $status)
                    ->when($setor, fn ($q) => $q->where('setor', $setor))
                    ->update(['status' => 'Impresso', 'updated_at' => now()]);
            }
        }

        return $filename;
    }

    public function generateCode128Labels(int $startValue, int $totalPages = 100): ?string
    {
        $filename = $this->outputPath('code128');
        $pdf = new TCPDF('P', 'mm', 'A4', true, 'UTF-8', false);

        $pdf->SetMargins(7, 0, 5);
        $pdf->SetAutoPageBreak(false, 0);
        $pdf->setPrintHeader(false);
        $pdf->setPrintFooter(false);

        $numPerPage = 33;
        $numColumns = 3;
        $numRows = 11;
        $labelWidth = 63.5;
        $labelHeight = 25.4;
        $horizontalGap = 3;

        for ($page = 0; $page < $totalPages; $page++) {
            $pdf->AddPage();

            for ($row = 0; $row < $numRows; $row++) {
                for ($col = 0; $col < $numColumns; $col++) {
                    $currentNumber = $startValue + ($page * $numPerPage) + ($row * $numColumns) + $col;

                    $x = 7 + $col * ($labelWidth + $horizontalGap);
                    $y = 287 - ($row + 1) * $labelHeight;

                    $pdf->SetFont('helvetica', '', 10);
                    $pdf->Text($x + 18, $y + 19, 'DEDALUS - Acervo - FFLCH');

                    $style = [
                        'position' => '',
                        'align' => 'C',
                        'stretch' => false,
                        'fitwidth' => true,
                        'cellfitalign' => '',
                        'border' => false,
                        'padding' => 0,
                        'fgcolor' => [0, 0, 0],
                        'bgcolor' => false,
                        'text' => false,
                    ];
                    $pdf->write1DBarcode((string) $currentNumber, 'C128', $x + 12, $y + 8, 50, 15, 0.5, $style, '');

                    $pdf->SetFont('helvetica', '', 11);
                    $pdf->Text($x + 47, $y + 3, (string) $currentNumber);
                }
            }
        }

        $pdf->Output($filename, 'F');

        return $filename;
    }

    public function generateCollectedLabelsA4(?string $setor = null): ?string
    {
        $barcodes = CollectedBarcode::whereHas('tombosBff', function ($query) {
            $query->whereNotNull('classificacao')
                ->where('classificacao', '<>', '')
                ->where('classificacao', 'not like', '%ESP%');
        })
            ->where('status', 'Novo')
            ->when($setor, fn ($q) => $q->where('setor', $setor))
            ->with('tombosBff')
            ->orderBy('id')
            ->get();

        if ($barcodes->isEmpty()) {
            return null;
        }

        $filename = $this->outputPath('coletados-a4');

        $pdf = new TCPDF('P', 'mm', 'A4', true, 'UTF-8', false);
        $pdf->SetMargins(self::A4_LEFT_MARGIN, self::A4_TOP_MARGIN, 5);
        $pdf->SetAutoPageBreak(false, 0);
        $pdf->setPrintHeader(false);
        $pdf->setPrintFooter(false);
        $pdf->setFontSubsetting(true);

        $numPerPage = self::A4_NUM_COLUMNS * self::A4_NUM_ROWS;
        $pages = $barcodes->chunk($numPerPage);

        foreach ($pages as $pageItems) {
            $pageItems = $pageItems->values();
            $pdf->AddPage();
            $pdf->SetFont('helvetica', 'B', 12);

            foreach ($pageItems as $index => $item) {
                $col = $index % self::A4_NUM_COLUMNS;
                $rowIdx = intdiv($index, self::A4_NUM_COLUMNS);

                $x = self::A4_LEFT_MARGIN + $col * (self::A4_LABEL_WIDTH + self::A4_HORIZONTAL_GAP);
                $yBase = self::A4_TOP_MARGIN + $rowIdx * self::A4_LABEL_HEIGHT;
                $xTexto = $x + self::A4_TEXT_OFFSET_X;

                $classificacao = $item->tombosBff->classificacao ?? '';
                $partes = $this->splitClassification($classificacao);

                // Centraliza verticalmente com 5 linhas dinamicas (sistema TCPDF: Y desde o topo).
                $linhasYTop = $this->calcularLinhasYTop(
                    $partes,
                    self::A4_LABEL_HEIGHT,
                    self::A4_LABEL_VERTICAL_PADDING
                );
                foreach ($linhasYTop as $texto => $yTop) {
                    $pdf->Text($xTexto, $yBase + $yTop, $texto);
                }
            }
        }

        $pdf->Output($filename, 'F');

        foreach ($barcodes->pluck('id')->chunk(1000) as $chunk) {
            CollectedBarcode::whereIn('id', $chunk)
                ->update(['status' => 'Impresso', 'updated_at' => now()]);
        }

        return $filename;
    }

    private function splitClassification(?string $text): array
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
}
