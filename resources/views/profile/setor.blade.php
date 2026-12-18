@extends('layouts.app')

@section('page-content')
<div class="row justify-content-center">
    <div class="col-md-6">
        <div class="card">
            <div class="card-body text-center py-5">
                <h1 class="h4 mb-3">Bem-vindo ao Sistema de Etiquetas</h1>
                <p class="text-muted mb-4">Selecione seu setor para começar a utilizar o sistema.</p>

                <form method="POST" action="{{ route('profile.setor.update') }}">
                    @csrf

                    <div class="mb-3">
                        <select class="form-select form-select-lg @error('setor') is-invalid @enderror"
                            id="setor" name="setor">
                            <option value="">— Selecione o setor —</option>
                            @foreach($sectors as $sector)
                                <option value="{{ $sector }}" {{ old('setor', auth()->user()->setor) == $sector ? 'selected' : '' }}>
                                    {{ $sector }}
                                </option>
                            @endforeach
                        </select>
                        @error('setor')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <button type="submit" class="btn btn-primary btn-lg w-100">
                        Confirmar Setor
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
