@extends('layouts.app')

@section('page-content')
<div class="row mb-4">
    <div class="col">
        <h1 class="h3 mb-0">
            <i class="fas fa-eye me-2 text-info"></i> Detalhes do Tombo
        </h1>
    </div>
</div>

<hr class="my-4">

<div class="card">
    <div class="card-body">
        <dl class="row mb-0">
            <dt class="col-sm-3">Barcode</dt>
            <dd class="col-sm-9">{{ $tombo->barcode }}</dd>

            <dt class="col-sm-3">Tombo</dt>
            <dd class="col-sm-9">{{ $tombo->tombo ?? '-' }}</dd>

            <dt class="col-sm-3">Classificação</dt>
            <dd class="col-sm-9">{{ $tombo->classificacao ?? '-' }}</dd>

            <dt class="col-sm-3">Título</dt>
            <dd class="col-sm-9">{{ $tombo->titulo ?? '-' }}</dd>

            <dt class="col-sm-3">Criado em</dt>
            <dd class="col-sm-9">{{ $tombo->created_at?->format('d/m/Y H:i') ?? '-' }}</dd>

            <dt class="col-sm-3">Atualizado em</dt>
            <dd class="col-sm-9">{{ $tombo->updated_at?->format('d/m/Y H:i') ?? '-' }}</dd>
        </dl>
    </div>
</div>

<div class="d-flex gap-2 mt-4">
    <a href="{{ route('tombos-bff.edit', $tombo) }}" class="btn btn-warning">
        <i class="fas fa-edit me-2"></i> Editar
    </a>
    <form action="{{ route('tombos-bff.destroy', $tombo) }}" method="POST" class="d-inline" id="delete-tombo-form">
        @csrf
        @method('DELETE')
        <button type="submit" class="btn btn-danger" onclick="return confirm('Excluir este tombo?')">
            <i class="fas fa-trash me-2"></i> Excluir
        </button>
    </form>
    <a href="{{ route('tombos-bff.index') }}" class="btn btn-outline-secondary">
        <i class="fas fa-arrow-left me-2"></i> Voltar
    </a>
</div>
@endsection