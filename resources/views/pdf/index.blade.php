@extends('layouts.app')

@section('page-content')
<div class="row mb-4">
    <div class="col">
        <h1 class="h3 mb-0 text-dark">
            <i class="fas fa-file-pdf me-2 text-primary"></i> Gerar Etiquetas
        </h1>
        <p class="text-muted mt-1">Selecione o tipo de etiqueta que deseja gerar.</p>
    </div>
</div>

<hr class="my-4">

<div class="row g-4">
    @foreach($tipos as $tipo => $config)
    <div class="col-md-6 col-lg-4">
        <div class="card card-label-type h-100" onclick="selectTipo('{{ $tipo }}')">
            <div class="card-body text-center py-4">
                <div style="font-size: 3rem; line-height: 1;">
                    {!! $config['icon'] !!}
                </div>
                <h5 class="card-title mt-3 mb-1">{{ $config['label'] }}</h5>
                <p class="card-text text-muted small">{{ $config['description'] }}</p>

                @if($tipo === 'code128')
                    <form method="POST" action="{{ route('pdf.generate') }}" class="mt-3">
                        @csrf
                        <input type="hidden" name="tipo" value="code128">
                        <div class="mb-2">
                            <input type="number" name="sequencia_inicial" class="form-control form-control-sm"
                                value="1" min="1" required placeholder="Valor inicial da sequência">
                        </div>
                        <button type="submit" class="btn btn-primary w-100">
                            <i class="fas fa-download me-2"></i> Gerar 3300 etiquetas (100 páginas)
                        </button>
                    </form>
                @else
                    <form method="POST" action="{{ route('pdf.generate') }}" class="mt-3">
                        @csrf
                        <input type="hidden" name="tipo" value="{{ $tipo }}">
                        <button type="submit" class="btn btn-primary w-100">
                            <i class="fas fa-download me-2"></i> Gerar PDF
                        </button>
                    </form>
                @endif
            </div>
        </div>
    </div>
    @endforeach
</div>

@if(empty($tipos))
<div class="row">
    <div class="col-12">
        <div class="alert alert-info">
            <i class="fas fa-info-circle me-2"></i>
            Nenhum tipo de etiqueta disponível para o seu setor.
        </div>
    </div>
</div>
@endif
@endsection

@section('javascripts_bottom')
@parent
<script>
    function selectTipo(tipo) {
        // Remove selection from all cards
        document.querySelectorAll('.card-label-type').forEach(c => c.classList.remove('selected'));
        // Select the clicked card
        const cards = document.querySelectorAll('.card-label-type');
        const tipos = {!! json_encode(array_keys($tipos)) !!};
        const index = tipos.indexOf(tipo);
        if (index >= 0 && cards[index]) {
            cards[index].classList.add('selected');
        }
    }
</script>
@endsection
