@extends('layouts.app')

@section('page-content')
<div class="row mb-4">
    <div class="col">
        <h1 class="h3 mb-0">
            <i class="fas fa-database me-2 text-primary"></i> Tombos BFF
        </h1>
        <p class="text-muted mt-1">Gerenciar tombos e códigos de barras.</p>
    </div>
    <div class="col-auto">
        <a href="{{ route('tombos-bff.create') }}" class="btn btn-primary">
            <i class="fas fa-plus me-2"></i> Novo Tombo
        </a>
        <a href="{{ route('tombos-bff.import') }}" class="btn btn-success">
            <i class="fas fa-file-import me-2"></i> Importar CSV
        </a>
    </div>
</div>

<hr class="my-4">

<form method="GET" action="{{ route('tombos-bff.index') }}" class="mb-4">
    <div class="row g-3">
        <div class="col-md-4">
            <input type="text" name="search" class="form-control" placeholder="Buscar por barcode, tombo, classificação..." value="{{ request('search') }}">
        </div>
        <div class="col-md-3">
            <input type="text" name="setor" class="form-control" placeholder="Classificação" value="{{ request('setor') }}">
        </div>
        <div class="col-auto">
            <button type="submit" class="btn btn-outline-primary">
                <i class="fas fa-search me-2"></i> Filtrar
            </button>
            <a href="{{ route('tombos-bff.index') }}" class="btn btn-outline-secondary">
                <i class="fas fa-times me-2"></i> Limpar
            </a>
        </div>
    </div>
</form>

<div class="table-responsive">
    <table class="table table-hover">
        <thead class="table-light">
            <tr>
                <th>Barcode</th>
                <th>Tombo</th>
                <th>Classificação</th>
                <th>Título</th>
                <th>Ações</th>
            </tr>
        </thead>
        <tbody>
            @forelse($tombos as $tombo)
            <tr>
                <td>{{ $tombo->barcode }}</td>
                <td>{{ $tombo->tombo }}</td>
                <td>{{ $tombo->classificacao }}</td>
                <td>{{ Str::limit($tombo->titulo, 50) }}</td>
                <td>
                    <a href="{{ route('tombos-bff.show', $tombo) }}" class="btn btn-sm btn-outline-info">
                        <i class="fas fa-eye"></i>
                    </a>
                    <a href="{{ route('tombos-bff.edit', $tombo) }}" class="btn btn-sm btn-outline-warning">
                        <i class="fas fa-edit"></i>
                    </a>
                    <form action="{{ route('tombos-bff.destroy', $tombo) }}" method="POST" class="d-inline">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-sm btn-outline-danger" onclick="return confirm('Excluir este tombo?')">
                            <i class="fas fa-trash"></i>
                        </button>
                    </form>
                </td>
            </tr>
            @empty
            <tr>
                <td colspan="5" class="text-center text-muted py-4">
                    Nenhum tombo encontrado.
                </td>
            </tr>
            @endforelse
        </tbody>
    </table>
</div>

<div class="d-flex justify-content-center">
    {{ $tombos->withQueryString()->links() }}
</div>
@endsection