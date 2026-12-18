@extends('layouts.app')

@section('page-content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h1 class="h3 mb-0">
            <i class="fas fa-users-cog me-2 text-primary"></i> Gerenciar Usuários
        </h1>
        <p class="text-muted mt-1">Visualize e gerencie setores e permissões dos usuários.</p>
    </div>
</div>

<hr class="my-4">

<div class="card">
    <div class="card-body">
        @if($users->isEmpty())
            <div class="alert alert-info mb-0">
                <i class="fas fa-info-circle me-2"></i> Nenhum usuário cadastrado.
            </div>
        @else
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead class="table-light">
                        <tr>
                            <th>Nome</th>
                            <th>E-mail</th>
                            <th>NUSP</th>
                            <th>Setor</th>
                            <th>Permissões</th>
                            <th class="text-end">Ações</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($users as $user)
                        <tr>
                            <td>
                                <strong>{{ $user->name }}</strong>
                                @if($user->id === auth()->id())
                                    <span class="badge bg-info ms-1">Você</span>
                                @endif
                            </td>
                            <td>{{ $user->email }}</td>
                            <td><code>{{ $user->codpes ?? $user->nusp ?? '-' }}</code></td>
                            <td>
                                <span class="badge bg-secondary">{{ $user->setor ?? '-' }}</span>
                            </td>
                            <td>
                                @forelse($user->getRoleNames() as $role)
                                    <span class="badge bg-primary bg-opacity-10 text-primary me-1">{{ $role }}</span>
                                @empty
                                    <span class="text-muted">-</span>
                                @endforelse
                            </td>
                            <td class="text-end">
                                <a href="{{ route('users.edit', $user) }}" class="btn btn-sm btn-outline-primary">
                                    <i class="fas fa-edit"></i> Editar
                                </a>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>
@endsection