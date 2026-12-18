<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use TCPDF;

class ObrasRarasEtiquetaService
{
    private const PAGE_WIDTH_MM = 70.0;

    private const PAGE_HEIGHT_MM = 125.0;

    private const MARGIN_X_MM = 6.0;

    private const TEXT_X_MM = 6.5;

    private const CONTENT_WIDTH_MM = 57.0;

    private const FONT_FAMILY = 'helvetica';

    private const FONT_STYLE_BOLD = 'B';

    private const FONT_SIZE_CLASS = 12;

    private const FONT_SIZE_TITLE = 8;

    private const FONT_SIZE_TITLE_MIN = 6.5;

    private const FONT_SIZE_DEDALUS = 10;

    private const FONT_SIZE_BARCODE_NUM = 11;

    private const FONT_SIZE_TOMBO_LABEL = 10;

    private const PT_TO_MM = 0.352778;

    private const CHAMADA_Y_MM = 9.0;

    private const NOT_AUTOR_Y_MM = 16.5;

    private const CLASS01_Y_MM = 24.0;

    private const CLASS_LINE_STEP_MM = 7.5;

    private const TITLE_LINE_SPACING_MM = 3.4;

    private const DEDALUS_Y_MM = 59.0;

    private const BARCODE_Y_MM = 66.5;

    private const BARCODE_HEIGHT_MM = 12.0;

    private const BARCODE_WIDTH_MM = 50.0;

    private const BARCODE_NUM_Y_MM = 80.5;

    private const TOMBO_LABEL_Y_MM = 88.5;

    private const TOMBO_BARCODE_Y_MM = 95.5;

    private const TOMBO_NUM_Y_MM = 109.5;

    public function fetchObrasRaras(?string $setor = null): array
    {
        $sql = <<<'SQL'
            SELECT t.barcode, t.tombo, t.classificacao, t.titulo
            FROM coletados c
            JOIN tombos_bff t ON t.barcode = c.barcode
            WHERE c.status = 'Novo'
              AND COALESCE(t.classificacao, '') <> ''
              AND t.classificacao LIKE '%ESP%'
        SQL;

        $bindings = [];

        if ($setor) {
            $sql .= ' AND c.setor = ?';
            $bindings[] = $setor;
        }

        $sql .= ' ORDER BY t.classificacao, t.barcode';

        return DB::select($sql, $bindings);
    }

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

    public function splitClassificacao(?string $text): array
    {
        if (empty($text)) {
            return ['', '', '', ''];
        }

        $partes = preg_split('/\s+/', trim($text), 4);
        $partes = array_pad($partes, 4, '');

        return array_slice($partes, 0, 4);
    }

    public function gerarPdf(array $rows): string
    {
        $pdf = new TCPDF('P', 'mm', [self::PAGE_WIDTH_MM, self::PAGE_HEIGHT_MM], true, 'UTF-8', false);
        $pdf->SetCreator('ObrasRarasEtiquetaService');
        $pdf->SetPrintHeader(false);
        $pdf->SetPrintFooter(false);
        $pdf->SetMargins(0, 0, 0);
        $pdf->SetAutoPageBreak(false);
        $pdf->setFontSubsetting(true);

        $barcodeStyle = [
            'position' => '',
            'align' => 'C',
            'stretch' => false,
            'fitwidth' => true,
            'cellfitalign' => 'C',
            'border' => false,
            'hpadding' => 0,
            'vpadding' => 0,
            'fgcolor' => [0, 0, 0],
            'bgcolor' => false,
            'text' => false,
        ];

        $barcodeX = (self::PAGE_WIDTH_MM - self::BARCODE_WIDTH_MM) / 2;

        foreach ($rows as $row) {
            $row = (array) $row;
            $barcode = (string) ($row['barcode'] ?? '');
            $tombo = (string) ($row['tombo'] ?? '');
            $classificacao = (string) ($row['classificacao'] ?? '');
            $titulo = trim((string) ($row['titulo'] ?? ''));

            $pdf->AddPage();

            [$chamada, $notAutor, $class01, $class02] = $this->splitClassificacao($classificacao);

            $pdf->SetFont(self::FONT_FAMILY, self::FONT_STYLE_BOLD, self::FONT_SIZE_CLASS);
            $this->drawClassLine($pdf, self::TEXT_X_MM, self::CHAMADA_Y_MM, $chamada);
            $this->drawClassLine($pdf, self::TEXT_X_MM, self::NOT_AUTOR_Y_MM, $notAutor);

            $classSlots = [
                ['text' => $class01, 'y' => self::CLASS01_Y_MM],
                ['text' => $class02, 'y' => self::CLASS01_Y_MM + self::CLASS_LINE_STEP_MM],
            ];

            $tituloY = null;
            $ultimaClassY = null;

            foreach ($classSlots as $slot) {
                if ($slot['text'] !== '') {
                    $this->drawClassLine($pdf, self::TEXT_X_MM, $slot['y'], $slot['text']);
                    $ultimaClassY = $slot['y'];
                } elseif ($tituloY === null) {
                    $tituloY = $slot['y'];
                }
            }

            if ($tituloY === null && $ultimaClassY !== null) {
                $tituloY = $ultimaClassY + self::CLASS_LINE_STEP_MM;
            }

            if ($tituloY !== null && $titulo !== '') {
                $this->drawTitulo($pdf, $titulo, $tituloY);
            }

            $pdf->SetFont(self::FONT_FAMILY, '', self::FONT_SIZE_DEDALUS);
            $this->drawText($pdf, self::TEXT_X_MM, self::DEDALUS_Y_MM, 'DEDALUS - Acervo - FFLCH');

            $pdf->write1DBarcode(
                $barcode,
                'C128',
                $barcodeX,
                self::BARCODE_Y_MM,
                self::BARCODE_WIDTH_MM,
                self::BARCODE_HEIGHT_MM,
                0.35,
                $barcodeStyle,
                'N'
            );

            $pdf->SetFont(self::FONT_FAMILY, self::FONT_STYLE_BOLD, self::FONT_SIZE_BARCODE_NUM);
            $this->drawText($pdf, $barcodeX, self::BARCODE_NUM_Y_MM, $barcode, self::BARCODE_WIDTH_MM, 'C');

            $pdf->SetFont(self::FONT_FAMILY, '', self::FONT_SIZE_TOMBO_LABEL);
            $this->drawText($pdf, $barcodeX, self::TOMBO_LABEL_Y_MM, 'TOMBO', self::BARCODE_WIDTH_MM, 'C');

            if ($tombo !== '') {
                $pdf->write1DBarcode(
                    $tombo,
                    'C128',
                    $barcodeX,
                    self::TOMBO_BARCODE_Y_MM,
                    self::BARCODE_WIDTH_MM,
                    self::BARCODE_HEIGHT_MM,
                    0.35,
                    $barcodeStyle,
                    'N'
                );

                $pdf->SetFont(self::FONT_FAMILY, self::FONT_STYLE_BOLD, self::FONT_SIZE_BARCODE_NUM);
                $this->drawText($pdf, $barcodeX, self::TOMBO_NUM_Y_MM, $tombo, self::BARCODE_WIDTH_MM, 'C');
            }
        }

        return $pdf->Output('', 'S');
    }

    public function generate(?string $setor = null): array
    {
        $etiquetas = $this->fetchObrasRaras($setor);

        if (empty($etiquetas)) {
            return [
                'pdf' => null,
                'total' => 0,
                'mensagem' => 'Nenhuma obra rara ou especial pendente.',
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
            'mensagem' => sprintf('PDF gerado com %d etiqueta(s) de obras raras.', count($barcodes)),
        ];
    }

    private function drawTitulo(TCPDF $pdf, string $titulo, float $yTop): void
    {
        $maxWidth = self::CONTENT_WIDTH_MM;
        $limiteY = self::DEDALUS_Y_MM - 2.0;

        $fontSize = self::FONT_SIZE_TITLE;
        $linhas = $this->wrapTexto($pdf, $titulo, $maxWidth, $fontSize);

        // Prefere sempre 2 linhas: reduz a fonte até caber, sem cortar o texto.
        while (count($linhas) > 2 && $fontSize > self::FONT_SIZE_TITLE_MIN) {
            $fontSize = max(self::FONT_SIZE_TITLE_MIN, $fontSize - 0.5);
            $linhas = $this->wrapTexto($pdf, $titulo, $maxWidth, $fontSize);
        }

        $espacamento = max(self::TITLE_LINE_SPACING_MM, $fontSize * self::PT_TO_MM * 1.2);

        $pdf->SetFont(self::FONT_FAMILY, '', $fontSize);

        foreach ($linhas as $i => $linha) {
            $y = $yTop + ($i * $espacamento);

            if (($y + $fontSize * self::PT_TO_MM) > $limiteY) {
                break;
            }

            $this->drawText($pdf, self::TEXT_X_MM, $y, $linha);
        }
    }

    private function wrapTexto(TCPDF $pdf, string $texto, float $maxWidth, float $fontSize): array
    {
        $palavras = preg_split('/\s+/u', trim($texto), -1, PREG_SPLIT_NO_EMPTY);
        $linhas = [];
        $linhaAtual = '';

        foreach ($palavras as $palavra) {
            $teste = $linhaAtual === '' ? $palavra : $linhaAtual.' '.$palavra;

            if ($this->stringWidth($pdf, $teste, $fontSize) <= $maxWidth) {
                $linhaAtual = $teste;

                continue;
            }

            if ($linhaAtual !== '') {
                $linhas[] = $linhaAtual;
                $linhaAtual = '';
            }

            if ($this->stringWidth($pdf, $palavra, $fontSize) <= $maxWidth) {
                $linhaAtual = $palavra;

                continue;
            }

            $fragmento = '';
            foreach (mb_str_split($palavra) as $char) {
                if ($this->stringWidth($pdf, $fragmento.$char, $fontSize) <= $maxWidth) {
                    $fragmento .= $char;
                } else {
                    if ($fragmento !== '') {
                        $linhas[] = $fragmento;
                    }
                    $fragmento = $char;
                }
            }
            $linhaAtual = $fragmento;
        }

        if ($linhaAtual !== '') {
            $linhas[] = $linhaAtual;
        }

        return $linhas;
    }

    private function drawClassLine(TCPDF $pdf, float $x, float $yTop, string $texto): void
    {
        if ($texto === '') {
            return;
        }

        $fontSize = self::FONT_SIZE_CLASS;

        while ($fontSize > 7 && $this->stringWidth($pdf, $texto, $fontSize, self::FONT_STYLE_BOLD) > self::CONTENT_WIDTH_MM) {
            $fontSize -= 0.5;
        }

        $pdf->SetFont(self::FONT_FAMILY, self::FONT_STYLE_BOLD, $fontSize);
        $this->drawText($pdf, $x, $yTop, $texto);
    }

    private function stringWidth(TCPDF $pdf, string $texto, float $fontSize, string $style = ''): float
    {
        return $pdf->GetStringWidth($texto, self::FONT_FAMILY, $style, $fontSize);
    }

    private function drawText(
        TCPDF $pdf,
        float $x,
        float $yTop,
        string $texto,
        float $width = 0,
        string $align = 'L'
    ): void {
        $pdf->SetXY($x, $yTop);
        $pdf->Cell($width, 0, $texto, 0, 0, $align, false, '', 0, false, 'T', 'T');
    }
}
