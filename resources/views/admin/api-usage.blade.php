@extends('admin.layout')
@section('title', 'Utilisation API')
@section('content')
<h4 class="mb-4">Utilisation API Groq</h4>

<div class="row g-4 mb-4">
    <div class="col-md-3">
        <div class="card stat-card p-4">
            <div class="stat-label">Appels aujourd'hui</div>
            <div class="stat-value text-brand-primary">{{ $callsToday }}</div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card stat-card p-4">
            <div class="stat-label">Appels ce mois</div>
            <div class="stat-value text-brand-success">{{ $callsMonth }}</div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card stat-card p-4">
            <div class="stat-label">Coût aujourd'hui</div>
            <div class="stat-value text-brand-warning">${{ number_format($costToday, 6) }}</div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card stat-card p-4">
            <div class="stat-label">Coût ce mois</div>
            <div class="stat-value text-brand-danger">${{ number_format($costMonth, 6) }}</div>
        </div>
    </div>
</div>

<div class="row g-4">
    <div class="col-md-8">
        <div class="card stat-card p-4">
            <h6 class="fw-bold mb-3">Appels des 7 derniers jours</h6>
            <canvas id="chart" height="100"></canvas>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card stat-card p-4">
            <h6 class="fw-bold mb-3">Résumé</h6>
            <div class="d-flex justify-content-between py-2 border-bottom">
                <span class="text-muted">Total appels</span>
                <strong>{{ $callsTotal }}</strong>
            </div>
            <div class="d-flex justify-content-between py-2 border-bottom">
                <span class="text-muted">Total tokens input</span>
                <strong>{{ number_format($inputTokensTotal) }}</strong>
            </div>
            <div class="d-flex justify-content-between py-2 border-bottom">
                <span class="text-muted">Total tokens output</span>
                <strong>{{ number_format($outputTokensTotal) }}</strong>
            </div>
            <div class="d-flex justify-content-between py-2 border-bottom">
                <span class="text-muted">Coût/token input</span>
                <strong>${{ number_format($costPerToken, 9) }}</strong>
            </div>
            <div class="d-flex justify-content-between py-2 border-bottom">
                <span class="text-muted">Coût/token output</span>
                <strong>${{ number_format($costPerOutputToken, 9) }}</strong>
            </div>
            <div class="d-flex justify-content-between py-2">
                <span class="text-muted">Coût total estimé</span>
                <strong class="text-brand-primary">${{ number_format($costTotal, 6) }}</strong>
            </div>
        </div>
    </div>
</div>

<div class="card stat-card mt-4">
    <div class="card-body p-0">
        <div class="p-4 border-bottom"><h6 class="fw-bold mb-0">Appels récents</h6></div>
        <table class="table table-hover mb-0">
            <thead class="table-light">
                <tr>
                    <th>Date</th>
                    <th>Utilisateur</th>
                    <th>Tokens input</th>
                    <th>Tokens output</th>
                    <th>Coût</th>
                    <th>Statut</th>
                </tr>
            </thead>
            <tbody>
                @foreach($recentCalls as $call)
                <tr>
                    <td class="small text-muted">{{ $call->created_at->format('d/m/Y H:i') }}</td>
                    <td>{{ $call->user?->email ?? 'Supprimé' }}</td>
                    <td>{{ number_format($call->input_tokens) }}</td>
                    <td>{{ number_format($call->output_tokens) }}</td>
                    <td>${{ number_format(($call->input_tokens * $costPerToken) + ($call->output_tokens * $costPerOutputToken), 8) }}</td>
                    <td>
                        <span class="badge {{ $call->success ? 'badge-success' : 'badge-danger' }}">
                            {{ $call->success ? 'OK' : 'Erreur' }}
                        </span>
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection

@section('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
new Chart(document.getElementById('chart'), {
    type: 'bar',
    data: {
        labels: {!! json_encode($last7->pluck('date')) !!},
        datasets: [{
            label: 'Appels Groq',
            data: {!! json_encode($last7->pluck('calls')) !!},
            backgroundColor: 'rgba(31,111,191,0.75)',
            borderRadius: 6,
        }]
    },
    options: {
        plugins: { legend: { display: false } },
        scales: { y: { beginAtZero: true, ticks: { stepSize: 1 } } }
    }
});
</script>
@endsection
