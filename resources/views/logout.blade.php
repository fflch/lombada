@extends('layouts.app')

@section('page-content')
<div class="row justify-content-center">
    <div class="col-md-6">
        <div class="card">
            <div class="card-body text-center py-5">
                <h1 class="h4 mb-3">Logout efetuado</h1>
                <p class="text-muted mb-4">
                    Você foi desconectado do sistema de etiquetas.
                </p>
                <p class="text-muted mb-4">
                    Sua sessão na USP continua ativa. Para trocar de usuário,
                    clique no botão abaixo para encerrar a sessão da USP primeiro.
                </p>
                <div class="d-grid gap-2">
                    <a href="https://uspdigital.usp.br/login" target="_blank" class="btn btn-danger" onclick="window.close()">
                        Encerrar sessão USP (abre nova aba)
                    </a>
                    <a href="/login" class="btn btn-primary">
                        Fazer login novamente
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
