<?php

namespace App\Jobs;

use App\Models\TombosImport;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

class ImportTombosCsv implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 1;

    public int $timeout = 7200;

    public bool $failOnTimeout = true;

    public function __construct(public readonly string $importId) {}

    public function handle(): void
    {
        $import = TombosImport::findOrFail($this->importId);
        $path = Storage::disk('local')->path($import->file_path);
        $fileSize = filesize($path);

        if ($fileSize === false) {
            throw new RuntimeException('Não foi possível determinar o tamanho do arquivo CSV.');
        }

        $handle = fopen($path, 'r');
        if ($handle === false) {
            throw new RuntimeException('Não foi possível abrir o arquivo CSV para leitura.');
        }

        $import->update([
            'status' => 'processing',
            'total_bytes' => $fileSize,
            'processed_bytes' => 0,
            'processed_rows' => 0,
            'imported_rows' => 0,
            'skipped_rows' => 0,
            'error' => null,
        ]);

        try {
            $delimiter = $this->detectDelimiter($path);
            $header = null;
            $batch = [];
            $processedRows = 0;
            $importedRows = 0;

            while (($row = fgetcsv($handle, null, $delimiter, '"', '')) !== false) {
                if ($header === null) {
                    $header = array_map(
                        fn ($cell): string => strtolower(trim(ltrim((string) $cell, "\xEF\xBB\xBF"))),
                        $row
                    );

                    $barcodeIndex = array_search('barcode', $header, true);
                    $tomboIndex = array_search('tombo', $header, true);

                    if ($barcodeIndex === false && $tomboIndex === false) {
                        throw new RuntimeException('O CSV precisa conter a coluna barcode ou tombo.');
                    }

                    $classificationIndex = array_search('classificacao', $header, true);
                    $titleIndex = array_search('titulo', $header, true);

                    continue;
                }

                $barcode = $barcodeIndex !== false ? trim((string) ($row[$barcodeIndex] ?? '')) : '';
                $tombo = $tomboIndex !== false ? trim((string) ($row[$tomboIndex] ?? '')) : '';

                if ($barcode === '' && $tombo === '') {
                    continue;
                }

                $barcode = $barcode !== '' ? $barcode : $tombo;
                $batch[] = [
                    'barcode' => $barcode,
                    'tombo' => $tombo !== '' ? $tombo : $barcode,
                    'classificacao' => $classificationIndex !== false
                        ? $this->nullableString($row[$classificationIndex] ?? null)
                        : null,
                    'titulo' => $titleIndex !== false
                        ? $this->nullableString($row[$titleIndex] ?? null)
                        : null,
                ];
                $processedRows++;

                if (count($batch) >= 500) {
                    $importedRows += $this->stageBatch($import->id, $batch);
                    $batch = [];
                    $this->updateProgress($import, $handle, $fileSize, $processedRows, $importedRows);
                }
            }

            if ($header === null) {
                throw new RuntimeException('O arquivo CSV está vazio ou não contém cabeçalho.');
            }

            if ($batch !== []) {
                $importedRows += $this->stageBatch($import->id, $batch);
            }

            if ($processedRows === 0 || $importedRows === 0) {
                throw new RuntimeException('O CSV não contém registros válidos para importar.');
            }

            $import->update([
                'status' => 'publishing',
                'processed_bytes' => $fileSize,
                'processed_rows' => $processedRows,
                'imported_rows' => $importedRows,
                'skipped_rows' => $processedRows - $importedRows,
            ]);

            DB::transaction(function () use ($import, $processedRows, $importedRows): void {
                DB::table('tombos_bff')->delete();

                DB::statement(
                    'INSERT INTO tombos_bff (barcode, tombo, classificacao, titulo, created_at, updated_at)
                    SELECT barcode, tombo, classificacao, titulo, created_at, updated_at
                    FROM tombos_import_staging
                    WHERE import_id = ?',
                    [$import->id]
                );

                DB::table('tombos_import_staging')->where('import_id', $import->id)->delete();

                $import->update([
                    'status' => 'completed',
                    'processed_rows' => $processedRows,
                    'imported_rows' => $importedRows,
                    'skipped_rows' => $processedRows - $importedRows,
                    'completed_at' => now(),
                ]);
            });
        } finally {
            fclose($handle);
        }

        Storage::disk('local')->delete($import->file_path);
    }

    public function failed(?Throwable $exception): void
    {
        Log::error('Falha ao importar a base completa de tombos.', [
            'import_id' => $this->importId,
            'exception' => $exception?->getMessage(),
        ]);

        TombosImport::whereKey($this->importId)->update([
            'status' => 'failed',
            'error' => 'A importação falhou. A base anterior foi mantida. Verifique o CSV e tente novamente.',
        ]);

        DB::table('tombos_import_staging')->where('import_id', $this->importId)->delete();

        $import = TombosImport::find($this->importId);
        if ($import) {
            Storage::disk('local')->delete($import->file_path);
        }
    }

    private function stageBatch(string $importId, array $rows): int
    {
        $now = now();
        $stagingRows = array_map(
            fn (array $row): array => $row + [
                'import_id' => $importId,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            $rows
        );

        return DB::table('tombos_import_staging')->insertOrIgnore($stagingRows);
    }

    private function updateProgress(
        TombosImport $import,
        $handle,
        int $fileSize,
        int $processedRows,
        int $importedRows
    ): void {
        $import->update([
            'processed_bytes' => min(ftell($handle), $fileSize),
            'processed_rows' => $processedRows,
            'imported_rows' => $importedRows,
            'skipped_rows' => $processedRows - $importedRows,
        ]);
    }

    private function detectDelimiter(string $path): string
    {
        $handle = fopen($path, 'r');
        if ($handle === false) {
            throw new RuntimeException('Não foi possível ler o cabeçalho do CSV.');
        }

        try {
            $firstLine = fgets($handle);
        } finally {
            fclose($handle);
        }

        if ($firstLine === false) {
            return ',';
        }

        $delimiters = [',', ';', "\t", '|'];
        $delimiter = ',';
        $maximumColumns = 1;

        foreach ($delimiters as $candidate) {
            $columns = count(str_getcsv($firstLine, $candidate, '"', ''));
            if ($columns > $maximumColumns) {
                $maximumColumns = $columns;
                $delimiter = $candidate;
            }
        }

        return $delimiter;
    }

    private function nullableString(mixed $value): ?string
    {
        $value = trim((string) ($value ?? ''));

        return $value === '' ? null : $value;
    }
}
