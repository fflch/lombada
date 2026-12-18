@extends('layouts.app')

@section('page-content')
<div class="row mb-4">
    <div class="col">
        <h1 class="h3 mb-0">
            <i class="fas fa-pen me-2 text-primary"></i> Cadastrar Códigos de Classificação
        </h1>
<p class="text-muted mt-1">
    Insira os códigos de classificação, um por linha. Serão associados ao seu setor:
    <span class="badge bg-primary">{{ strtoupper(auth()->user()->setor) }}</span>
</p>
    </div>
</div>

<hr class="my-4">

<div class="row">
    <div class="col-md-8">
        <div class="card">
            <div class="card-body">
                <form method="POST" action="{{ route('classifications.store') }}">
                    @csrf

                    <div class="alert alert-info">
                        <i class="fas fa-info-circle me-2"></i>
                        Esta função salva os códigos na tabela principal de classificações.
                        Códigos já existentes serão ignorados automaticamente.
                    </div>

                    <div class="mb-3">
                        <label for="codigos" class="form-label">Cole ou digite os códigos abaixo:</label>
                        <textarea class="form-control textarea-codes @error('codigos') is-invalid @enderror"
                            id="codigos" name="codigos" rows="10"
                            placeholder="Ex:&#10;CDU 821.134.3&#10;B869p&#10;025.4:004">{{ old('codigos') }}</textarea>
                        @error('codigos')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="d-grid">
                        <button type="submit" class="btn btn-primary btn-lg">
                            <i class="fas fa-save me-2"></i> Salvar Códigos de Classificação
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
                        Um código por linha
                    </li>
                    <li class="mb-2">
                        <i class="fas fa-check-circle text-success me-1"></i>
                        Códigos duplicados são ignorados
                    </li>
                    <li class="mb-2">
                        <i class="fas fa-check-circle text-success me-1"></i>
                        Associados automaticamente ao seu setor
                    </li>
                </ul>
            </div>
        </div>
    </div>
</div>
@endsection
