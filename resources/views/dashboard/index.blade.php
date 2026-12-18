@extends('layouts.app')

@section('page-content')
<div class="d-flex justify-content-between align-items-end mb-4">
    <div>
        <h1 class="h3 mb-0 text-dark fw-bold" style="color: #003882 !important;">
            <i class="fas fa-chart-bar me-2" style="color: #007bff;"></i> Dashboard
        </h1>
        <p class="text-muted mt-1 mb-0">Visão geral das atividades e emissões de etiquetas do sistema.</p>
    </div>
    <div class="text-muted small d-none d-md-block">
        <i class="fas fa-home text-primary"></i> <span class="text-primary">Início</span> &gt; Dashboard
    </div>
</div>

<hr class="my-4">

<div class="row g-4 mb-4">
    <div class="col-md-6 col-xl">
        <div class="card h-100 border-0 shadow-sm rounded-4" style="border-bottom: 4px solid #0d6efd !important;">
            <div class="card-body d-flex align-items-center p-3">
                <div class="rounded-circle d-flex align-items-center justify-content-center me-3" style="width: 60px; height: 60px; flex-shrink: 0; background-color: rgba(13, 110, 253, 0.1); color: #0d6efd;">
                    <i class="fas fa-book-open fa-2x"></i>
                </div>
                <div>
                    <div class="text-muted small text-uppercase fw-bold mb-1" style="font-size: 0.75rem;">Total de Etiquetas</div>
                    <div class="h3 mb-0 text-primary fw-bold">{{ number_format($summary['total_classifications'], 0, ',', '.') }}</div>
                    <small class="text-muted d-block mt-1">classificações registradas</small>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-6 col-xl">
        <div class="card h-100 border-0 shadow-sm rounded-4" style="border-bottom: 4px solid #198754 !important;">
            <div class="card-body d-flex align-items-center p-3">
                <div class="rounded-circle d-flex align-items-center justify-content-center me-3" style="width: 60px; height: 60px; flex-shrink: 0; background-color: rgba(25, 135, 84, 0.1); color: #198754;">
                    <i class="fas fa-barcode fa-2x"></i>
                </div>
                <div>
                    <div class="text-muted small text-uppercase fw-bold mb-1" style="font-size: 0.75rem;">Códigos Coletados</div>
                    <div class="h3 mb-0 text-success fw-bold">{{ number_format($summary['total_collected'], 0, ',', '.') }}</div>
                    <small class="text-muted d-block mt-1">barcodes registrados</small>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-6 col-xl">
        <div class="card h-100 border-0 shadow-sm rounded-4" style="border-bottom: 4px solid #fd7e14 !important;">
            <div class="card-body d-flex align-items-center p-3">
                <div class="rounded-circle d-flex align-items-center justify-content-center me-3" style="width: 60px; height: 60px; flex-shrink: 0; background-color: rgba(253, 126, 20, 0.1); color: #fd7e14;">
                    <i class="fas fa-university fa-2x"></i>
                </div>
                <div>
                    <div class="text-muted small text-uppercase fw-bold mb-1" style="font-size: 0.75rem;">Setores Ativos</div>
                    <div class="h3 mb-0 fw-bold" style="color: #fd7e14;">{{ $summary['active_sectors'] }}</div>
                    <small class="text-muted d-block mt-1">setores com atividade</small>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-6 col-xl">
        <div class="card h-100 border-0 shadow-sm rounded-4" style="border-bottom: 4px solid #6f42c1 !important;">
            <div class="card-body d-flex align-items-center p-3">
                <div class="rounded-circle d-flex align-items-center justify-content-center me-3" style="width: 60px; height: 60px; flex-shrink: 0; background-color: rgba(111, 66, 193, 0.1); color: #6f42c1;">
                    <i class="fas fa-user fa-2x"></i>
                </div>
                <div>
                    <div class="text-muted small text-uppercase fw-bold mb-1" style="font-size: 0.75rem;">Bem-vindo(a)</div>
                    <div class="h5 mb-0 fw-bold" style="color: #6f42c1; text-overflow: ellipsis; overflow: hidden; white-space: nowrap; max-width: 140px;" title="{{ auth()->user()->name }}">{{ auth()->user()->name }}</div>
                    <small class="text-muted text-uppercase d-block mt-1">{{ auth()->user()->setor ?? 'ADMIN' }}</small>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-6 col-xl">
        <div class="card h-100 border-0 shadow-sm rounded-4" style="border-bottom: 4px solid #0f766e !important;">
            <div class="card-body d-flex align-items-center p-3">
                <div class="rounded-circle d-flex align-items-center justify-content-center me-3" style="width: 60px; height: 60px; flex-shrink: 0; background-color: rgba(15, 118, 110, 0.1); color: #0f766e;">
                    <i class="fas fa-book fa-2x"></i>
                </div>
                <div>
                    <div class="text-muted small text-uppercase fw-bold mb-1" style="font-size: 0.75rem;">Base de Tombos</div>
                    <div class="h3 mb-0 fw-bold" style="color: #0f766e;">{{ number_format($summary['total_tombos'], 0, ',', '.') }}</div>
                    <small class="text-muted d-block mt-1">registros cadastrados</small>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-6">
        <div class="card border-0 shadow-sm rounded-4 h-100">
            <div class="card-header bg-white border-0 d-flex justify-content-between align-items-center py-3 px-4 rounded-top-4">
                <h5 class="card-title mb-0 text-dark fw-bold">
                    <i class="fas fa-chart-pie me-2" style="color: #003882;"></i> Distribuição por Setor
                </h5>
                <div class="d-flex gap-2">
                    <select class="form-select form-select-sm text-muted">
                        <option>Todos os setores</option>
                    </select>
                    <button class="btn btn-sm btn-outline-secondary"><i class="far fa-calendar-alt"></i></button>
                </div>
            </div>
            <div class="card-body px-4 pb-4 pt-0">
                @if(empty($summary['stats_by_sector']))
                    <div class="alert mb-5" style="background-color: #f0f7ff; border: 1px solid #d9e8fb; color: #005c99; border-radius: 8px;">
                        <i class="fas fa-info-circle me-2" style="color: #005c99;"></i> Ainda não há dados de etiquetas para exibir.
                    </div>
                    <div class="text-center py-4">
                        <div class="mb-4 d-inline-block">
                            <!-- Custom graphic for empty state matching the image -->
                            <div class="d-flex align-items-center justify-content-between p-3" style="width: 220px; height: 110px; border: 1px solid #e2e8f0; border-radius: 12px; background: white;">
                                <!-- Left side: Bar chart -->
                                <div class="d-flex flex-column h-100 justify-content-between" style="width: 50%;">
                                    <!-- Top horizontal bar -->
                                    <div style="width: 80%; height: 8px; background-color: #7099e0; border-radius: 4px;"></div>
                                    
                                    <!-- Vertical bars -->
                                    <div class="d-flex align-items-end justify-content-between h-100 pt-2" style="width: 90%;">
                                        <div style="width: 14%; height: 50%; background-color: #7099e0; border-radius: 2px 2px 0 0;"></div>
                                        <div style="width: 14%; height: 80%; background-color: #dbe4f5; border-radius: 2px 2px 0 0;"></div>
                                        <div style="width: 14%; height: 40%; background-color: #a4bcf0; border-radius: 2px 2px 0 0;"></div>
                                        <div style="width: 14%; height: 60%; background-color: #a4bcf0; border-radius: 2px 2px 0 0;"></div>
                                    </div>
                                </div>
                                
                                <!-- Right side: Pie chart -->
                                <div class="d-flex align-items-center justify-content-center" style="width: 50%;">
                                    <div style="width: 60px; height: 60px; border-radius: 50%; background: conic-gradient(#7099e0 0deg 90deg, #eef2fa 90deg 360deg);">
                                        <!-- Optional: inner cutout for donut, but image is a pie -->
                                    </div>
                                </div>
                            </div>
                        </div>
                        <p class="text-muted mb-0" style="font-size: 0.95rem; line-height: 1.5; color: #64748b !important;">As informações aparecerão aqui<br>quando houver dados disponíveis.</p>
                    </div>
                @else
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead class="table-light">
                                <tr>
                                    <th>Setor</th>
                                    <th class="text-end">Quantidade de Etiquetas</th>
                                    <th class="text-end">Percentual</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($summary['stats_by_sector'] as $setor => $stat)
                                <tr>
                                    <td>
                                        <span class="badge bg-primary bg-opacity-10 text-primary">{{ $setor }}</span>
                                    </td>
                                    <td class="text-end">{{ number_format($stat['count'], 0, ',', '.') }}</td>
                                    <td class="text-end">
                                        <div class="d-flex align-items-center justify-content-end gap-2">
                                            <div class="progress" style="width: 80px; height: 6px;">
                                                <div class="progress-bar bg-primary" role="progressbar"
                                                    style="width: {{ $stat['percent'] }}%"></div>
                                            </div>
                                            <small>{{ $stat['percent'] }}%</small>
                                        </div>
                                    </td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="card border-0 shadow-sm rounded-4 h-100">
            <div class="card-header bg-white border-0 py-3 px-4 rounded-top-4">
                <h5 class="card-title mb-0 text-dark fw-bold">
                    <i class="fas fa-bolt me-2" style="color: #003882;"></i> Ações Rápidas
                </h5>
            </div>
            <div class="card-body px-4 pb-4 pt-0">
                <div class="row g-3 h-100">
                    <div class="col-12 col-md-4">
                        <a href="{{ route('classifications.create') }}" class="text-decoration-none">
                            <div class="card h-100 border rounded-4 text-center action-card shadow-sm-hover transition-all">
                                <div class="card-body p-3 d-flex flex-column align-items-center justify-content-center">
                                    <div class="rounded-circle bg-primary text-white d-inline-flex align-items-center justify-content-center mb-3 shadow-sm" style="width: 65px; height: 65px;">
                                        <i class="fas fa-plus fa-2x"></i>
                                    </div>
                                    <h6 class="text-dark fw-bold mb-1">Cadastrar<br>Classificação</h6>
                                    <small class="text-muted d-block mb-3" style="font-size: 0.75rem;">Incluir nova classificação</small>
                                    <div class="text-end text-muted mt-auto w-100"><i class="fas fa-arrow-right"></i></div>
                                </div>
                            </div>
                        </a>
                    </div>
                    <div class="col-12 col-md-4">
                        <a href="{{ route('collected-barcodes.create') }}" class="text-decoration-none">
                            <div class="card h-100 border rounded-4 text-center action-card shadow-sm-hover transition-all">
                                <div class="card-body p-3 d-flex flex-column align-items-center justify-content-center">
                                    <div class="rounded-circle bg-success text-white d-inline-flex align-items-center justify-content-center mb-3 shadow-sm" style="width: 65px; height: 65px;">
                                        <i class="fas fa-barcode fa-2x"></i>
                                    </div>
                                    <h6 class="text-dark fw-bold mb-1">Registrar<br>Coleta</h6>
                                    <small class="text-muted d-block mb-3" style="font-size: 0.75rem;">Registrar códigos coletados</small>
                                    <div class="text-end text-muted mt-auto w-100"><i class="fas fa-arrow-right"></i></div>
                                </div>
                            </div>
                        </a>
                    </div>
                    <div class="col-12 col-md-4">
                        <a href="{{ route('pdf.index') }}" class="text-decoration-none">
                            <div class="card h-100 border rounded-4 text-center action-card shadow-sm-hover transition-all">
                                <div class="card-body p-3 d-flex flex-column align-items-center justify-content-center">
                                    <div class="rounded-circle bg-primary text-white d-inline-flex align-items-center justify-content-center mb-3 shadow-sm" style="width: 65px; height: 65px;">
                                        <i class="fas fa-file-pdf fa-2x"></i>
                                    </div>
                                    <h6 class="text-dark fw-bold mb-1">Gerar<br>PDF</h6>
                                    <small class="text-muted d-block mb-3" style="font-size: 0.75rem;">Emitir etiquetas em PDF</small>
                                    <div class="text-end text-muted mt-auto w-100"><i class="fas fa-arrow-right"></i></div>
                                </div>
                            </div>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<style>
.shadow-sm-hover:hover {
    box-shadow: 0 .5rem 1rem rgba(0,0,0,.15)!important;
    border-color: #0d6efd!important;
    cursor: pointer;
}
.transition-all {
    transition: all 0.3s ease;
}
</style>
@endsection
