@extends('layouts.site')

@section('content')
    <section class="section admin-section">
        <div class="container">
            @include('admin.nav')

            <div class="section-heading dash-heading">
                <p class="eyebrow">Administration</p>
                <h1>Inscriptions</h1>
                <p>Recherchez un client, filtrez par statut et ajustez un accès en cas de besoin.</p>
            </div>

            <form method="GET" action="{{ route('admin.enrollments') }}" class="admin-filters">
                <div class="field">
                    <label for="q">Recherche</label>
                    <input id="q" name="q" type="search" value="{{ $search }}" placeholder="E-mail ou nom">
                </div>
                <div class="field">
                    <label for="statut">Statut</label>
                    <select id="statut" name="statut">
                        <option value="">Tous</option>
                        @foreach (['pending', 'active', 'expired', 'cancelled', 'refunded'] as $option)
                            <option value="{{ $option }}" @selected($status === $option)>{{ ucfirst($option) }}</option>
                        @endforeach
                    </select>
                </div>
                <button class="button" type="submit">Filtrer</button>
            </form>

            <div class="table-wrap">
                <table>
                    <thead>
                        <tr><th>Client</th><th>Forfait</th><th>Montant</th><th>Statut</th><th>Accès</th><th>Actions</th></tr>
                    </thead>
                    <tbody>
                        @forelse ($enrollments as $enrollment)
                            <tr>
                                <td>
                                    {{ $enrollment->user?->name ?? 'Compte supprimé' }}<br>
                                    <small>{{ $enrollment->user?->email }}</small>
                                </td>
                                <td>{{ $enrollment->plan?->name ?? '—' }}</td>
                                <td>{{ number_format($enrollment->amount_cents / 100, 2, ',', ' ') }} $</td>
                                <td><span class="badge {{ $enrollment->isCurrentlyActive() ? 'badge-success' : 'badge-warning' }}">{{ ucfirst($enrollment->effectiveStatus()) }}</span></td>
                                <td>
                                    {{ $enrollment->starts_at?->translatedFormat('j M Y') ?? '—' }}
                                    →
                                    {{ $enrollment->expires_at?->translatedFormat('j M Y') ?? '—' }}
                                </td>
                                <td>
                                    <form method="POST" action="{{ route('admin.enrollments.update', $enrollment) }}" class="admin-actions">
                                        @csrf
                                        @method('PATCH')
                                        <button name="action" value="activate" type="submit">Activer</button>
                                        <button name="action" value="cancel" type="submit">Annuler</button>
                                        <button name="action" value="refund" type="submit">Retirer l’accès après remboursement</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6">Aucune inscription ne correspond à cette recherche.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{ $enrollments->links() }}
        </div>
    </section>
@endsection
