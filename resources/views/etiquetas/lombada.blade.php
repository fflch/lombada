@extends('layouts.app')

@section('page-content')
<div class="container py-4">
    <h1 class="h4 mb-4">Etiquetas de Lombada (A5 · 25 por folha)</h1>

    @if (session('aviso'))
        <div class="alert alert-warning">
            {{ session('aviso') }}
        </div>
    @endif

    @if (session('erro'))
        <div class="alert alert-danger">
            {{ session('erro') }}
        </div>
    @endif

    <p class="text-muted">
        Ao clicar no botão abaixo, o sistema busca todos os itens coletados com status
        <strong>"Novo"</strong> (e classificação preenchida, exceto as marcadas como "ESP"),
        gera o PDF com as etiquetas e marca esses registros como <strong>"Impresso"</strong>.
    </p>

    <form action="{{ route('etiquetas.lombada.gerar') }}" method="POST">
        @csrf
        <button type="submit" class="btn btn-primary">
            Gerar etiquetas e baixar PDF
        </button>
    </form>
</div>
@endsection
