@extends('layouts.app')

@section('page-content')
<div class="row mb-4">
    <div class="col">
        <h1 class="h3 mb-0">
            <i class="fas fa-inbox me-2 text-success"></i> Cadastrar Barras para Coleta
        </h1>
<p class="text-muted mt-1">
    Insira os <strong>códigos de barras</strong>, um por linha. Serão registrados para o setor:
    <span class="badge bg-success">{{ strtoupper(auth()->user()->setor) }}</span>
</p>
    </div>
</div>

<hr class="my-4">

<div class="row">
    <div class="col-md-8">
        <div class="card">
            <div class="card-body">
                <form method="POST" action="{{ route('collected-barcodes.store') }}">
                    @csrf

                    <div class="alert alert-info">
                        <i class="fas fa-info-circle me-2"></i>
                        Esta função salva os códigos na tabela de coleta para processamento posterior.
                    </div>

                    <div class="mb-3">
                        <label for="barcodes" class="form-label">Cole ou digite os códigos de barras:</label>
                        <textarea class="form-control textarea-codes @error('barcodes') is-invalid @enderror"
                            id="barcodes" name="barcodes" rows="12"
                            placeholder="Ex:&#10;31000123456&#10;31000789101&#10;31000111213">{{ old('barcodes') }}</textarea>
                        @error('barcodes')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="d-grid">
                        <button type="submit" class="btn btn-success btn-lg">
                            <i class="fas fa-plus-circle me-2"></i> Registrar Códigos para Coleta
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card bg-light">
            <div class="card-body">
                <h5 class="card-title"><i class="fas fa-lightbulb me-2"></i> Dicas</h5>
                <ul class="list-unstyled mb-0">
                    <li class="mb-2">
                        <i class="fas fa-check-circle text-success me-1"></i>
                        Um código de barras por linha
                    </li>
                    <li class="mb-2">
                        <i class="fas fa-check-circle text-success me-1"></i>
                        Códigos já registrados são ignorados
                    </li>
                    <li class="mb-2">
                        <i class="fas fa-check-circle text-success me-1"></i>
                        Use o leitor de barras para agilizar
                    </li>
                </ul>
            </div>
        </div>
    </div>
</div>
@endsection
