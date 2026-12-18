<?php

namespace App\Console\Commands;

use App\Services\TombosImportService;
use Illuminate\Console\Command;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Reader\IReadFilter;

class ChunkReadFilter implements IReadFilter
{
    private int $startRow = 0;

    private int $endRow = 0;

    public function setRows(int $startRow, int $endRow): void
    {
        $this->startRow = $startRow;
        $this->endRow = $endRow;
    }

    public function readCell(string $columnAddress, int $row, string $worksheetName = ''): bool
    {
        return $row >= $this->startRow && $row <= $this->endRow;
    }
}

class ImportTombos extends Command
{
    protected $signature = 'import:tombos {file : Caminho do arquivo Excel}';

    protected $description = 'Importa tombos de um arquivo Excel para a tabela tombos_bff';

    public function __construct(private readonly TombosImportService $importService)
    {
        parent::__construct();
    }

    public function handle(): int
    {
        $filePath = $this->argument('file');

        if (! file_exists($filePath)) {
            $this->error("Arquivo não encontrado: {$filePath}");

            return Command::FAILURE;
        }

        $this->info("Lendo arquivo: {$filePath}");

        try {
            $inputFileType = IOFactory::identify($filePath);
            $reader = IOFactory::createReader($inputFileType);
            $reader->setReadDataOnly(true);

            $chunkSize = 500;
            $dataStart = 2;
            $header = null;
            $barcodeIdx = null;
            $tomboIdx = null;
            $classificacaoIdx = null;
            $tituloIdx = null;
            $totalImported = 0;
            $totalSkipped = 0;
            $firstChunk = true;

            while (true) {
                $filter = new ChunkReadFilter;
                $filter->setRows(
                    $firstChunk ? 1 : $dataStart,
                    $firstChunk ? $chunkSize + 1 : $dataStart + $chunkSize - 1
                );
                $reader->setReadFilter($filter);

                $spreadsheet = $reader->load($filePath);
                $rows = $spreadsheet->getActiveSheet()->toArray();

                if ($rows === []) {
                    unset($spreadsheet);

                    break;
                }

                if ($firstChunk) {
                    $header = array_map(
                        fn ($cell): string => strtolower(trim((string) ($cell ?? ''))),
                        $rows[0]
                    );
                    $this->info('Cabeçalhos: '.implode(', ', $header));

                    $barcodeIdx = array_search('barcode', $header, true);
                    $tomboIdx = array_search('tombo', $header, true);
                    $classificacaoIdx = array_search('classificacao', $header, true);
                    $tituloIdx = array_search('titulo', $header, true);

                    if ($barcodeIdx === false) {
                        $this->error("Coluna 'barcode' não encontrada no arquivo.");

                        unset($spreadsheet);

                        return Command::FAILURE;
                    }

                    $rows = array_slice($rows, 1);
                    $firstChunk = false;
                }

                if ($rows === []) {
                    unset($spreadsheet);

                    break;
                }

                $batch = [];

                foreach ($rows as $row) {
                    $barcode = trim((string) ($row[$barcodeIdx] ?? ''));

                    if ($barcode === '') {
                        $totalSkipped++;

                        continue;
                    }

                    $batch[] = [
                        'barcode' => $barcode,
                        'tombo' => $tomboIdx !== false ? trim((string) ($row[$tomboIdx] ?? '')) : null,
                        'classificacao' => $classificacaoIdx !== false ? trim((string) ($row[$classificacaoIdx] ?? '')) : null,
                        'titulo' => $tituloIdx !== false ? trim((string) ($row[$tituloIdx] ?? '')) : null,
                    ];
                }

                $rowsRead = count($rows);
                $result = $this->importService->insertBatch($batch);
                $totalImported += $result['inserted'];
                $totalSkipped += $result['skipped'];
                $this->line("  Linhas lidas: {$dataStart} a ".($dataStart + $rowsRead - 1)." — importados: {$result['inserted']}, ignorados: {$result['skipped']}.");

                $dataStart += $chunkSize;

                unset($spreadsheet, $rows, $batch);
                gc_collect_cycles();

                if ($rowsRead < $chunkSize) {
                    break;
                }
            }

            $this->info('Importação concluída!');
            $this->info("  Total importado: {$totalImported}");
            $this->info("  Total ignorado: {$totalSkipped}");

            return Command::SUCCESS;
        } catch (\Throwable $e) {
            report($e);
            $this->error('Erro ao importar: '.$e->getMessage());

            return Command::FAILURE;
        }
    }
}
