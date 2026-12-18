@extends('layouts.app')

@section('page-content')
<div class="row mb-4">
    <div class="col">
        <h1 class="h3 mb-0">
            <i class="fas fa-edit me-2 text-warning"></i> Editar Tombo
        </h1>
    </div>
</div>

<hr class="my-4">

<form action="{{ route('tombos-bff.update', $tombo) }}" method="POST">
    @csrf
    @method('PATCH')

    <div class="row">
        <div class="col-md-6">
            <div class="mb-3">
                <label for="barcode" class="form-label">Barcode <span class="text-danger">*</span></label>
                <input type="text" class="form-control @error('barcode') is-invalid @enderror" id="barcode" name="barcode" value="{{ old('barcode', $tombo->barcode) }}" required>
                @error('barcode')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>
        </div>
        <div class="col-md-6">
            <div class="mb-3">
                <label for="tombo" class="form-label">Tombo</label>
                <input type="text" class="form-control @error('tombo') is-invalid @enderror" id="tombo" name="tombo" value="{{ old('tombo', $tombo->tombo) }}">
                @error('tombo')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-md-6">
            <div class="mb-3">
                <label for="classificacao" class="form-label">Classificação</label>
                <input type="text" class="form-control @error('classificacao') is-invalid @enderror" id="classificacao" name="classificacao" value="{{ old('classificacao', $tombo->classificacao) }}">
                @error('classificacao')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>
        </div>
    </div>

    <div class="mb-3">
        <label for="titulo" class="form-label">Título</label>
        <textarea class="form-control @error('titulo') is-invalid @enderror" id="titulo" name="titulo" rows="3">{{ old('titulo', $tombo->titulo) }}</textarea>
        @error('titulo')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div class="d-flex gap-2">
        <button type="submit" class="btn btn-success">
            <i class="fas fa-save me-2"></i> Salvar
        </button>
        <a href="{{ route('tombos-bff.index') }}" class="btn btn-outline-secondary">
            <i class="fas fa-arrow-left me-2"></i> Voltar
        </a>
    </div>
</form>
@endsection