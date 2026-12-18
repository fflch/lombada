@extends('layouts.app')

@section('page-content')
<div class="row mb-4">
    <div class="col">
        <h1 class="h3 mb-0">
            <i class="fas fa-user-edit me-2 text-primary"></i> Editar Usuário: {{ $user->name }}
        </h1>
        <p class="text-muted mt-1">Edite os dados e permissões do usuário.</p>
    </div>
    <div class="col-auto">
        <a href="{{ route('users.index') }}" class="btn btn-outline-secondary">
            <i class="fas fa-arrow-left me-2"></i> Voltar
        </a>
    </div>
</div>

<hr class="my-4">

<div class="row">
    <div class="col-md-8">
        <div class="card">
            <div class="card-body">
                <form method="POST" action="{{ route('users.update', $user) }}">
                    @csrf
                    @method('PATCH')

                    @if ($errors->any())
                        <div class="alert alert-danger" role="alert">
                            <ul class="mb-0">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <div class="mb-3">
                        <label for="name" class="form-label">Nome Completo</label>
                        <input type="text" class="form-control @error('name') is-invalid @enderror"
                            id="name" name="name" value="{{ old('name', $user->name) }}" required>
                        @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="mb-3">
                        <label for="email" class="form-label">E-mail</label>
                        <input type="email" class="form-control @error('email') is-invalid @enderror"
                            id="email" name="email" value="{{ old('email', $user->email) }}" required>
                        @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="mb-3">
                        <label for="setor" class="form-label">Setor</label>
                        <select class="form-select @error('setor') is-invalid @enderror" id="setor" name="setor" required>
                            @foreach($setores as $setor)
                                <option value="{{ $setor }}" {{ old('setor', $user->setor) == $setor ? 'selected' : '' }}>
                                    {{ $setor }}
                                </option>
                            @endforeach
                        </select>
                        @error('setor')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Permissões (Roles)</label>
                        <div class="row">
                            @if($roles->isNotEmpty())
                                <input type="hidden" name="roles_present" value="1">
                            @endif
                            @forelse($roles as $role)
                            <div class="col-md-4 mb-2">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="roles[]"
                                        value="{{ $role->name }}" id="role_{{ $role->id }}"
                                        {{ $user->hasRole($role->name) ? 'checked' : '' }}>
                                    <label class="form-check-label" for="role_{{ $role->id }}">
                                        {{ ucfirst($role->name) }}
                                    </label>
                                </div>
                            </div>
                            @empty
                            <div class="col-12">
                                <p class="text-muted mb-0">Nenhuma permissão disponível. Os dados cadastrais podem ser salvos normalmente.</p>
                            </div>
                            @endforelse
                        </div>
                    </div>

                    <div class="d-grid">
                        <button type="submit" class="btn btn-primary btn-lg">
                            <i class="fas fa-save me-2"></i> Salvar Alterações
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card bg-light">
            <div class="card-body">
                <h5 class="card-title"><i class="fas fa-info-circle me-2"></i> Informações</h5>
                <ul class="list-unstyled mb-0">
                    <li class="mb-2">
                        <strong>NUSP:</strong>
                        <code>{{ $user->codpes ?? $user->nusp ?? '-' }}</code>
                    </li>
                    <li class="mb-2">
                        <strong>Criado em:</strong>
                        {{ $user->created_at?->format('d/m/Y H:i') ?? '-' }}
                    </li>
                    <li class="mb-2">
                        <strong>Atualizado em:</strong>
                        {{ $user->updated_at?->format('d/m/Y H:i') ?? '-' }}
                    </li>
                </ul>
            </div>
        </div>
    </div>
</div>
@endsection
