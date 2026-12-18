@extends('layouts.app')

@section('page-content')
<div class="row justify-content-center">
    <div class="col-md-8">
        <div class="card border-0 shadow-sm">
            <div class="card-body text-center py-5">
                <div class="mb-4">
                    <i class="fas fa-tags fa-4x text-primary"></i>
                </div>

                <h1 class="h3 mb-2">Sistema de Etiquetas</h1>
                <p class="text-muted mb-1">FFLCH — Faculdade de Filosofia, Letras e Ciências Humanas</p>
                <p class="text-muted mb-4">Universidade de São Paulo</p>

                <hr class="w-50 mx-auto mb-4">

                <p class="mb-4">
                    Gerenciamento de classificação, coleta de códigos de barras
                    e geração de etiquetas para tombamento do acervo bibliográfico.
                </p>

                <div class="d-grid gap-2 d-sm-flex justify-content-sm-center">
                    <a href="/login" class="btn btn-primary btn-lg px-4">
                        <i class="fas fa-sign-in-alt me-2"></i> Entrar com Senha Única USP
                    </a>
                </div>

                <hr class="w-50 mx-auto my-4">

                <div class="row g-3 justify-content-center">
                    <div class="col-sm-4">
                        <div class="p-3 bg-light rounded">
                            <i class="fas fa-list-alt fs-2 text-primary mb-2"></i>
                            <h6 class="mb-1">Classificação</h6>
                            <small class="text-muted">Registro de códigos CDD</small>
                        </div>
                    </div>
                    <div class="col-sm-4">
                        <div class="p-3 bg-light rounded">
                            <i class="fas fa-barcode fs-2 text-primary mb-2"></i>
                            <h6 class="mb-1">Coleta</h6>
                            <small class="text-muted">Códigos de barras do acervo</small>
                        </div>
                    </div>
                    <div class="col-sm-4">
                        <div class="p-3 bg-light rounded">
                            <i class="fas fa-file-pdf fs-2 text-primary mb-2"></i>
                            <h6 class="mb-1">Etiquetas</h6>
                            <small class="text-muted">Impressão de etiquetas padrão</small>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <p class="text-center text-muted mt-3 small">
            <i class="fas fa-lock me-1"></i> Autenticação via Senha Única USP
        </p>
    </div>
</div>
@endsection
