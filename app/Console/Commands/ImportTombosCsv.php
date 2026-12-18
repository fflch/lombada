<?php

namespace App\Console\Commands;

use App\Services\TombosImportService;
use Illuminate\Console\Command;

class ImportTombosCsv extends Command
{
    protected $signature = 'import:tombos-csv {file : Caminho do arquivo CSV}';

    protected $description = 'Importa tombos de um arquivo CSV para a tabela tombos_bff';

    public function __construct(private readonly TombosImportService $importService)
    {
        parent::__construct();
    }

    public function handle(): int
    {
        $filePath = $this->argument('file');

        if (! is_file($filePath)) {
            $this->error("Arquivo não encontrado: {$filePath}");

            return Command::FAILURE;
        }

        $this->info("Lendo arquivo: {$filePath}");

        try {
            $handle = fopen($filePath, 'r');
            if ($handle === false) {
                throw new \RuntimeException('Não foi possível abrir o arquivo CSV para leitura.');
            }

            $header = null;
            $barcodeIdx = null;
            $tomboIdx = null;
            $classificacaoIdx = null;
            $tituloIdx = null;
            $batch = [];
            $rowNumber = 0;
            $totalImported = 0;
            $totalSkipped = 0;

            while (($row = fgetcsv($handle, null, ',', '"', '')) !== false) {
                $rowNumber++;

                if ($header === null) {
                    $header = array_map(
                        fn ($cell): string => strtolower(trim(ltrim((string) $cell, "\xEF\xBB\xBF"))),
                        $row
                    );
                    $this->info('Cabeçalhos: '.implode(', ', $header));

                    $barcodeIdx = array_search('barcode', $header, true);
                    $tomboIdx = array_search('tombo', $header, true);
                    $classificacaoIdx = array_search('classificacao', $header, true);
                    $tituloIdx = array_search('titulo', $header, true);

                    if ($barcodeIdx === false) {
                        $this->error("Coluna 'barcode' não encontrada no CSV.");

                        return Command::FAILURE;
                    }

                    continue;
                }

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

                if (count($batch) >= 500) {
                    $result = $this->importService->insertBatch($batch);
                    $totalImported += $result['inserted'];
                    $totalSkipped += $result['skipped'];
                    $this->line("  Processadas {$rowNumber} linhas...");
                    $batch = [];
                }
            }

            if ($batch !== []) {
                $result = $this->importService->insertBatch($batch);
                $totalImported += $result['inserted'];
                $totalSkipped += $result['skipped'];
            }

            $this->info('Importação concluída!');
            $this->info("  Total importado: {$totalImported}");
            $this->info("  Total ignorado: {$totalSkipped}");

            fclose($handle);

            return Command::SUCCESS;
        } catch (\Throwable $e) {
            if (isset($handle) && is_resource($handle)) {
                fclose($handle);
            }

            report($e);
            $this->error('Erro ao importar: '.$e->getMessage());

            return Command::FAILURE;
        }
    }
}
