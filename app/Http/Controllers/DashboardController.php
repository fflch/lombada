<?php

namespace App\Http\Controllers;

use App\Services\DashboardService;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(private readonly DashboardService $dashboardService) {}

    /**
     * Exibe o dashboard com estatísticas do sistema.
     */
    public function index(): View
    {
        $user = auth()->user();

        $summary = $user->isAdmin()
            ? $this->dashboardService->getDashboardSummary()
            : $this->dashboardService->getDashboardSummaryForSector($user->setor);

        return view('dashboard.index', compact('summary'));
    }
}
