<?php

namespace App\Services;

use App\Models\TombosBff;
use Illuminate\Support\Facades\DB;

class TombosImportService
{
    /**
     * Insere um lote de tombos, ignorando duplicados no lote e já existentes.
     *
     * @param  array<int, array<string, mixed>>  $rows
     * @return array{inserted: int, skipped: int}
     */
    public function insertBatch(array $rows): array
    {
        $normalized = [];
        $seen = [];

        foreach ($rows as $row) {
            $barcode = trim((string) ($row['barcode'] ?? ''));

            if ($barcode === '') {
                continue;
            }

            if (isset($seen[$barcode])) {
                continue;
            }

            $seen[$barcode] = true;
            $normalized[] = [
                'barcode' => $barcode,
                'tombo' => $this->nullableString($row['tombo'] ?? null) ?? $barcode,
                'classificacao' => $this->nullableString($row['classificacao'] ?? null),
                'titulo' => $this->nullableString($row['titulo'] ?? null),
            ];
        }

        if ($normalized === []) {
            return ['inserted' => 0, 'skipped' => count($rows)];
        }

        $now = now();
        $inserted = 0;

        DB::transaction(function () use ($normalized, $now, &$inserted): void {
            $existentes = [];
            foreach (array_chunk(array_column($normalized, 'barcode'), 1000) as $chunk) {
                $existentes = array_merge(
                    $existentes,
                    TombosBff::whereIn('barcode', $chunk)->pluck('barcode')->all()
                );
            }

            $existentes = array_flip($existentes);
            $toInsert = [];

            foreach ($normalized as $row) {
                if (isset($existentes[$row['barcode']])) {
                    continue;
                }

                $toInsert[] = $row + [
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }

            foreach (array_chunk($toInsert, 500) as $chunk) {
                TombosBff::insert($chunk);
                $inserted += count($chunk);
            }
        });

        return [
            'inserted' => $inserted,
            'skipped' => count($rows) - $inserted,
        ];
    }

    private function nullableString(mixed $value): ?string
    {
        $value = trim((string) ($value ?? ''));

        return $value === '' ? null : $value;
    }
}
