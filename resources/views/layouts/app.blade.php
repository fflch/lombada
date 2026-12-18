{{-- Master layout com laravel-usp-theme --}}{{-- Master layout com laravel-usp-theme --}}
@extends('laravel-usp-theme::master')

@section('title')
    Sistema de Etiquetas - FFLCH/USP
@endsection

@section('styles')
<style>
    /* Ajustes customizados para o Sistema de Etiquetas */
    .card-label-type {
        transition: transform 0.2s, box-shadow 0.2s;
        cursor: pointer;
    }
    .card-label-type:hover {
        transform: translateY(-4px);
        box-shadow: 0 8px 25px rgba(0,0,0,0.1);
    }
    .card-label-type.selected {
        border: 2px solid #005c99;
        background-color: #f0f7ff;
    }
    .stat-card {
        border-left: 4px solid #005c99;
        background: #f8f9fa;
    }
    .stat-card .stat-value {
        font-size: 2rem;
        font-weight: 700;
        color: #005c99;
    }
    .stat-card .stat-label {
        font-size: 0.875rem;
        color: #6c757d;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }
    .textarea-codes {
        font-family: 'Courier New', monospace;
        font-size: 0.9rem;
    }
    .flash-message {
        animation: fadeIn 0.3s ease-in;
    }
    @keyframes fadeIn {
        from { opacity: 0; transform: translateY(-10px); }
        to { opacity: 1; transform: translateY(0); }
    }
</style>
@endsection

@section('content')
<div class="container-fluid">
    {{-- Flash messages --}}
    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show flash-message" role="alert">
            <i class="fas fa-check-circle me-2"></i> {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    @if(session('info'))
        <div class="alert alert-info alert-dismissible fade show flash-message" role="alert">
            <i class="fas fa-info-circle me-2"></i> {{ session('info') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    @if(session('warning'))
        <div class="alert alert-warning alert-dismissible fade show flash-message" role="alert">
            <i class="fas fa-exclamation-triangle me-2"></i> {{ session('warning') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show flash-message" role="alert">
            <i class="fas fa-times-circle me-2"></i> {{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    {{-- Conteúdo da página --}}
    @yield('page-content')
</div>
@endsection

@section('javascripts_bottom')
<script>
    // Auto-dismiss alerts after 5 seconds
    document.addEventListener('DOMContentLoaded', function() {
        setTimeout(function() {
            document.querySelectorAll('.alert-dismissible').forEach(function(alert) {
                var bsAlert = new bootstrap.Alert(alert);
                bsAlert.close();
            });
        }, 5000);
    });
</script>
@endsection
