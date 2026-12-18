<?php

namespace App\Services;

use App\Models\Classification;
use App\Models\CollectedBarcode;
use App\Models\TombosBff;
use Illuminate\Support\Facades\DB;

class DashboardService
{
    /**
     * Retorna as estatísticas de etiquetas por setor, com contagem e percentual.
     *
     * Quando $setor é informado, apenas os dados daquele setor são considerados.
     *
     * @return array<string, array{count: int, percent: float}>
     */
    public function getClassificationStatsBySector(?string $setor = null): array
    {
        $raw = Classification::select('setor', DB::raw('COUNT(*) as count'))
            ->whereNotNull('setor')
            ->when($setor !== null, fn ($query) => $query->where('setor', $setor))
            ->groupBy('setor')
            ->orderByDesc('count')
            ->pluck('count', 'setor')
            ->toArray();

        $total = array_sum($raw);
        $stats = [];

        foreach ($raw as $nomeSetor => $count) {
            $stats[$nomeSetor] = [
                'count' => $count,
                'percent' => $total > 0 ? round($count / $total * 100, 1) : 0,
            ];
        }

        return $stats;
    }

    /**
     * Retorna o total de etiquetas geradas, opcionalmente por setor.
     */
    public function getTotalClassifications(?string $setor = null): int
    {
        return Classification::when(
            $setor !== null,
            fn ($query) => $query->where('setor', $setor)
        )->count();
    }

    /**
     * Retorna o total de códigos coletados, opcionalmente por setor.
     */
    public function getTotalCollectedBarcodes(?string $setor = null): int
    {
        return CollectedBarcode::when(
            $setor !== null,
            fn ($query) => $query->where('setor', $setor)
        )->count();
    }

    /**
     * Retorna o total de registros na base global de tombos.
     */
    public function getTotalTombos(): int
    {
        return TombosBff::count();
    }

    /**
     * Retorna o número de setores ativos com classificações.
     */
    public function getActiveSectorsCount(?string $setor = null): int
    {
        return Classification::whereNotNull('setor')
            ->when($setor !== null, fn ($query) => $query->where('setor', $setor))
            ->distinct('setor')
            ->count('setor');
    }

    /**
     * Retorna resumo global do dashboard (uso exclusivo de administradores).
     */
    public function getDashboardSummary(): array
    {
        return $this->buildSummary();
    }

    /**
     * Retorna o resumo do dashboard restrito ao setor do usuário.
     *
     * Usuário sem setor recebe um resumo vazio, nunca os dados globais.
     */
    public function getDashboardSummaryForSector(?string $setor): array
    {
        if ($setor === null) {
            return [
                'total_classifications' => 0,
                'total_collected' => 0,
                'total_tombos' => $this->getTotalTombos(),
                'active_sectors' => 0,
                'stats_by_sector' => [],
            ];
        }

        return $this->buildSummary($setor);
    }

    /**
     * @return array{
     *     total_classifications: int,
     *     total_collected: int,
     *     total_tombos: int,
     *     active_sectors: int,
     *     stats_by_sector: array<string, array{count: int, percent: float}>
     * }
     */
    private function buildSummary(?string $setor = null): array
    {
        return [
            'total_classifications' => $this->getTotalClassifications($setor),
            'total_collected' => $this->getTotalCollectedBarcodes($setor),
            'total_tombos' => $this->getTotalTombos(),
            'active_sectors' => $this->getActiveSectorsCount($setor),
            'stats_by_sector' => $this->getClassificationStatsBySector($setor),
        ];
    }
}
