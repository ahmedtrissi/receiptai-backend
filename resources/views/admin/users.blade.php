@extends('admin.layout')
@section('title', 'Utilisateurs')
@section('content')
<h4 class="mb-4">Gestion des utilisateurs</h4>

<div class="card stat-card">
    <div class="card-body p-0">
        <table class="table table-hover mb-0">
            <thead class="table-light">
                <tr>
                    <th>ID</th><th>Nom</th><th>Email</th><th>Rôle</th>
                    <th>Tickets</th><th>Inscrit le</th><th>Action</th>
                </tr>
            </thead>
            <tbody>
                @foreach($users as $user)
                <tr>
                    <td class="text-muted small">{{ $user->id }}</td>
                    <td class="fw-medium">{{ $user->name }}</td>
                    <td>{{ $user->email }}</td>
                    <td>
                        <span class="badge {{ $user->role === 'admin' ? 'badge-admin' : 'badge-user' }}">
                            {{ $user->role }}
                        </span>
                    </td>
                    <td>{{ $user->receipts_count }}</td>
                    <td class="text-muted">{{ $user->created_at->format('d/m/Y') }}</td>
                    <td>
                        @if($user->role !== 'admin')
                        <form method="POST" action="/admin/users/{{ $user->id }}"
                              onsubmit="return confirm('Supprimer cet utilisateur ?')">
                            @csrf
                            @method('DELETE')
                            <button class="btn btn-sm btn-outline-brand-danger">
                                <i class="bi bi-trash"></i>
                            </button>
                        </form>
                        @endif
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <div class="card-footer bg-white">
        {{ $users->links() }}
    </div>
</div>
@endsection
