@extends('admin.layout')
@section('title', 'Dashboard')
@section('content')
<h4 class="mb-4">Dashboard</h4>

<div class="row g-4 mb-4">
    <div class="col-md-3">
        <div class="card stat-card p-4">
            <div class="stat-label">Utilisateurs</div>
            <div class="stat-value text-brand-primary">{{ $totalUsers }}</div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card stat-card p-4">
            <div class="stat-label">Tickets scannés</div>
            <div class="stat-value text-brand-success">{{ $totalReceipts }}</div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card stat-card p-4">
            <div class="stat-label">Appels Groq aujourd'hui</div>
            <div class="stat-value text-brand-warning">{{ $callsToday }}</div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card stat-card p-4">
            <div class="stat-label">Coût estimé ce mois</div>
            <div class="stat-value text-brand-danger">${{ number_format($costMonth, 6) }}</div>
        </div>
    </div>
</div>

<div class="card stat-card p-4">
    <h6 class="fw-bold mb-3">Derniers utilisateurs inscrits</h6>
    <table class="table table-hover mb-0">
        <thead class="table-light">
            <tr>
                <th>Nom</th><th>Email</th><th>Rôle</th><th>Inscrit le</th>
            </tr>
        </thead>
        <tbody>
            @foreach($recentUsers as $user)
            <tr>
                <td class="fw-medium">{{ $user->name }}</td>
                <td>{{ $user->email }}</td>
                <td>
                    <span class="badge {{ $user->role === 'admin' ? 'badge-admin' : 'badge-user' }}">
                        {{ $user->role }}
                    </span>
                </td>
                <td class="text-muted">{{ $user->created_at->format('d/m/Y') }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>
</div>
@endsection
