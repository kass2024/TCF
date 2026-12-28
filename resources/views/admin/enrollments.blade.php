@extends('layouts.admin')

@section('content')
    @php
        $statusLabels = ['pending' => 'En attente', 'active' => 'Actif', 'expired' => 'Expiré', 'cancelled' => 'Annulé', 'refunded' => 'Remboursé'];
        $statusTone = ['pending' => 'pill-warning', 'active' => 'pill-success', 'expired' => 'pill-neutral', 'cancelled' => 'pill-neutral', 'refunded' => 'pill-danger'];
    @endphp
    <div class="adm-page-head">
        <div>
            <h1>Inscriptions et accès</h1>
            <p>Recherchez un client, filtrez par statut et ajustez un accès en cas de besoin.</p>
        </div>
        <span class="adm-chip"><span class="icon icon-clipboard-list" aria-hidden="true"></span>{{ number_format($enrollments->total(), 0, ',', ' ') }} inscription{{ $enrollments->total() > 1 ? 's' : '' }}</span>
    </div>

    <section class="adm-card adm-card-flush">
        <form method="GET" action="{{ route('admin.enrollments') }}" class="adm-toolbar" data-live-search="enrollments-results">
            <label class="adm-search">
                <span class="icon icon-search" aria-hidden="true"></span>
                <input name="q" type="search" value="{{ $search }}" placeholder="E-mail ou nom…" aria-label="Rechercher une inscription" autocomplete="off">
                <span class="adm-spinner" aria-hidden="true"></span>
            </label>
            <div class="adm-segment" role="group" aria-label="Statut">
                <label><input type="radio" name="statut" value="" @checked($status === '')><span>Tous</span></label>
                @foreach ($statusLabels as $option => $label)
                    <label><input type="radio" name="statut" value="{{ $option }}" @checked($status === $option)><span>{{ $label }}</span></label>
                @endforeach
            </div>
            <button class="adm-btn adm-btn-primary adm-nojs" type="submit">Filtrer</button>
        </form>

        <div id="enrollments-results" data-live-results aria-live="polite">
            <div class="adm-table-wrap">
                <table class="adm-table">
                    <thead><tr><th>Client</th><th>Forfait</th><th>Montant</th><th>Statut</th><th>Période d’accès</th><th class="is-actions">Actions</th></tr></thead>
                    <tbody>
                        @forelse ($enrollments as $enrollment)
                            @php($effective = $enrollment->effectiveStatus())
                            <tr>
                                <td>
                                    <div class="adm-person">
                                        <span class="adm-avatar adm-avatar-sm" aria-hidden="true">{{ mb_strtoupper(mb_substr($enrollment->user?->name ?? '?', 0, 1)) }}</span>
                                        <span><strong>{{ $enrollment->user?->name ?? 'Compte supprimé' }}</strong><small>{{ $enrollment->user?->email }}</small></span>
                                    </div>
                                </td>
                                <td><strong class="adm-cell-strong">{{ $enrollment->plan?->name ?? '—' }}</strong></td>
                                <td><span class="adm-amount">{{ \App\Models\Plan::formatPrice((int) $enrollment->amount_cents) }} {{ strtoupper($enrollment->currency) }}</span></td>
                                <td><span class="adm-pill {{ $statusTone[$effective] ?? 'pill-neutral' }}">{{ $statusLabels[$effective] ?? ucfirst($effective) }}</span></td>
                                <td>
                                    <span class="adm-period">
                                        {{ $enrollment->starts_at?->translatedFormat('j M Y') ?? '—' }}
                                        <span class="icon icon-arrow-right" aria-hidden="true"></span>
                                        {{ $enrollment->expires_at?->translatedFormat('j M Y') ?? 'Sans fin' }}
                                    </span>
                                </td>
                                <td class="is-actions">
                                    <details class="adm-menu">
                                        <summary class="adm-btn adm-btn-sm adm-btn-outline">Gérer <span class="icon icon-chevron-down" aria-hidden="true"></span></summary>
                                        <form method="POST" action="{{ route('admin.enrollments.update', $enrollment) }}" class="adm-menu-panel">
                                            @csrf
                                            @method('PATCH')
                                            <button name="action" value="activate" type="submit"><span class="icon icon-circle-check" aria-hidden="true"></span>Activer l’accès</button>
                                            <button name="action" value="cancel" type="submit"><span class="icon icon-circle-slash" aria-hidden="true"></span>Annuler l’inscription</button>
                                            <button class="is-danger" name="action" value="refund" type="submit" data-confirm="Retirer l’accès de {{ $enrollment->user?->name }} après remboursement ?"><span class="icon icon-undo-2" aria-hidden="true"></span>Retirer après remboursement</button>
                                        </form>
                                    </details>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6"><div class="adm-empty"><span class="icon icon-search" aria-hidden="true"></span><p>Aucune inscription ne correspond à cette recherche.</p></div></td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            {{ $enrollments->links('admin.partials.pagination') }}
        </div>
    </section>
@endsection
