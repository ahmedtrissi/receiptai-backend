@extends('admin.layout')
@section('title', 'Paramètres')
@section('content')
<h4 class="mb-4">Paramètres</h4>

<div class="card stat-card" style="max-width:500px;">
    <div class="card-body p-4">
        <h6 class="fw-bold mb-1">Tarification API Groq</h6>
        <p class="text-muted small mb-3">
            Consultez <a href="https://groq.com/pricing" target="_blank" class="text-brand-primary">groq.com/pricing</a>
            pour les tarifs actuels. Modèle utilisé : <strong>llama-4-scout-17b</strong>
        </p>
        <form method="POST" action="/admin/settings">
            @csrf
            <div class="mb-3">
                <label class="form-label fw-semibold">Coût par token INPUT ($)</label>
                <input type="number" name="cost_per_token" class="form-control"
                       value="{{ number_format($costPerToken, 11, '.', '') }}"
                       step="0.000000001" min="0" required>
                <div class="form-text">
                    Valeur actuelle : ${{ number_format($costPerToken, 11, '.', '') }} par token
                    <span class="text-muted">(Groq: $0.11 / 1M tokens)</span>
                </div>
            </div>
            <div class="mb-4">
                <label class="form-label fw-semibold">Coût par token OUTPUT ($)</label>
                <input type="number" name="cost_per_output_token" class="form-control"
                       value="{{ number_format($costPerOutputToken, 11, '.', '') }}"
                       step="0.000000001" min="0" required>
                <div class="form-text">
                    Valeur actuelle : ${{ number_format($costPerOutputToken, 11, '.', '') }} par token
                    <span class="text-muted">(Groq: $0.34 / 1M tokens)</span>
                </div>
            </div>
            <button type="submit" class="btn btn-brand-primary">
                <i class="bi bi-save me-1"></i>Enregistrer
            </button>
        </form>
    </div>
</div>
@endsection
