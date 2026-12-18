<?php

namespace App\Services;

use TCPDF;

/**
 * Code128EtiquetaService
 *
 * Gera etiquetas de lombada em folha A4 com 33 etiquetas
 * por página (3 colunas x 11 linhas), cada uma com um código de barras
 * Code128 sequencial.
 */
class Code128EtiquetaService
{
    private const LEFT_MARGIN = 7.0;

    private const TOP_MARGIN = 7.0;

    private const LABEL_WIDTH = 63.5;

    private const LABEL_HEIGHT = 25.4;

    private const HORIZONTAL_GAP = 3.0;

    private const VERTICAL_GAP = 0.0;

    private const NUM_COLUMNS = 3;

    private const NUM_ROWS = 11;

    /**
     * Gera o PDF com etiquetas Code128.
     *
     * @param  int  $startValue  Valor inicial da sequência
     * @param  int  $totalPages  Número de páginas (100 = 3300 etiquetas)
     * @return string Conteúdo binário do PDF
     */
    public function generate(int $startValue, int $totalPages = 100): string
    {
        $labelsPerPage = self::NUM_COLUMNS * self::NUM_ROWS; // 33
        $totalLabels = $totalPages * $labelsPerPage;

        $data = range($startValue, $startValue + $totalLabels - 1);

        $pdf = new TCPDF('P', 'mm', 'A4', true, 'UTF-8', false);
        $pdf->SetCreator('Code128EtiquetaService');
        $pdf->SetAuthor('DEDALUS - Acervo - FFLCH');
        $pdf->SetPrintHeader(false);
        $pdf->SetPrintFooter(false);
        $pdf->SetMargins(0, 0, 0);
        $pdf->SetAutoPageBreak(false, 0);

        // Layout de cada etiqueta (25.4mm de altura):
        $textYFromTop = 3.0;   // mm do topo da célula
        $barcodeYFromTop = 8.5;   // mm do topo da célula
        $barcodeHeight = 12.0;  // altura do barcode em mm
        $barModuleWidth = 0.35;  // largura do módulo em mm
        $numberYFromTop = 22.0;  // mm do topo da célula

        $barcodeStyle = [
            'position' => '',
            'align' => 'C',
            'stretch' => false,
            'fitwidth' => false,
            'cellfitalign' => '',
            'border' => false,
            'hpadding' => 0,
            'vpadding' => 0,
            'fgcolor' => [0, 0, 0],
            'bgcolor' => false,
            'text' => false,
        ];

        for ($page = 0; $page < $totalPages; $page++) {
            $pdf->AddPage();

            for ($row = 0; $row < self::NUM_ROWS; $row++) {
                for ($col = 0; $col < self::NUM_COLUMNS; $col++) {
                    $index = ($page * $labelsPerPage) + ($row * self::NUM_COLUMNS) + $col;
                    $currentNumber = $data[$index];

                    $cellLeftX = self::LEFT_MARGIN + $col * (self::LABEL_WIDTH + self::HORIZONTAL_GAP);
                    $cellTopY = self::TOP_MARGIN + $row * (self::LABEL_HEIGHT + self::VERTICAL_GAP);

                    // Texto fixo "DEDALUS - Acervo - FFLCH" centralizado
                    $pdf->SetFont('helvetica', '', 9);
                    $pdf->SetXY($cellLeftX, $cellTopY + $textYFromTop);
                    $pdf->Cell(self::LABEL_WIDTH, 4, 'DEDALUS - Acervo - FFLCH', 0, 1, 'C');

                    // Código de barras Code128 centralizado
                    $pdf->write1DBarcode(
                        (string) $currentNumber,
                        'C128',
                        $cellLeftX,
                        $cellTopY + $barcodeYFromTop,
                        self::LABEL_WIDTH,
                        $barcodeHeight,
                        $barModuleWidth,
                        $barcodeStyle,
                        'N'
                    );

                    // Número legível centralizado abaixo do código de barras
                    $pdf->SetFont('helvetica', '', 9);
                    $pdf->SetXY($cellLeftX, $cellTopY + $numberYFromTop);
                    $pdf->Cell(self::LABEL_WIDTH, 4, (string) $currentNumber, 0, 1, 'C');
                }
            }
        }

        return $pdf->Output('EtiquetaA4x33Code128.pdf', 'S');
    }
}
