@extends('layouts.app')

@section('page-content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h1 class="h3 mb-0">
            <i class="fas fa-list me-2 text-primary"></i> Listar Classificações
        </h1>
        <p class="text-muted mt-1">Histórico de códigos de classificação registrados.</p>
    </div>
    <a href="{{ route('classifications.create') }}" class="btn btn-primary">
        <i class="fas fa-plus-circle me-2"></i> Cadastrar Novos Códigos
    </a>
</div>

<hr class="my-4">

<div class="card mb-3">
    <div class="card-body py-2">
        <form method="GET" class="row g-2 align-items-center">
            <div class="col-auto">
                <label for="setor" class="form-label mb-0">Filtrar por setor:</label>
            </div>
            <div class="col-auto">
                <select class="form-select form-select-sm" id="setor" name="setor" onchange="this.form.submit()">
                    @foreach($sectors as $sector)
                        <option value="{{ $sector }}" {{ ($setorFilter ?? auth()->user()->setor) == $sector ? 'selected' : '' }}>
                            {{ $sector }}
                        </option>
                    @endforeach
                </select>
            </div>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-body">
        @if($classifications->isEmpty())
            <div class="alert alert-info mb-0">
                <i class="fas fa-info-circle me-2"></i> Nenhuma classificação cadastrada no sistema.
            </div>
        @else
            <div class="table-responsive">
                <table class="table table-hover table-striped">
                    <thead class="table-light">
                        <tr>
                            <th>Código CDD/Classificação</th>
                            <th>Status</th>
                            <th>Setor</th>
                            <th>Data do Registro</th>
                            <th>Usuário</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($classifications as $classification)
                        <tr>
                            <td>
                                <strong>{{ $classification->classificacao }}</strong>
                            </td>
                            <td>
                                <span class="badge bg-success">{{ $classification->status }}</span>
                            </td>
                            <td>
                                <span class="badge bg-secondary">{{ $classification->setor ?? '-' }}</span>
                            </td>
                            <td>
                                {{ $classification->data->format('d/m/Y H:i') }}
                            </td>
                            <td>
                                {{ $classification->user->name ?? '-' }}
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="mt-4 d-flex justify-content-center">
                {{ $classifications->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
