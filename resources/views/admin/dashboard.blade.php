@extends('layouts.site')

@section('content')
    <section class="section admin-section">
        <div class="container">
            @include('admin.nav')

            <div class="section-heading dash-heading">
                <p class="eyebrow">Administration</p>
                <h1>Tableau de bord</h1>
                <p>Suivi des comptes, des inscriptions Stripe et de l’activité des tests.</p>
            </div>

            <div class="stat-grid">
                <div class="stat-card"><span>Comptes</span><strong>{{ $stats['users'] }}</strong></div>
                <div class="stat-card"><span>Accès actifs</span><strong>{{ $stats['active'] }}</strong></div>
                <div class="stat-card"><span>Paiements en attente</span><strong>{{ $stats['pending'] }}</strong></div>
                <div class="stat-card"><span>Revenus</span><strong>{{ number_format($stats['revenue'] / 100, 2, ',', ' ') }} $</strong></div>
                <div class="stat-card"><span>Tests publiés</span><strong>{{ $stats['tests'] }}</strong></div>
                <div class="stat-card"><span>Tests terminés</span><strong>{{ $stats['attempts'] }}</strong></div>
            </div>

            <div class="section-heading dash-heading">
                <p class="eyebrow">Inscriptions</p>
                <h2>Derniers paiements</h2>
                <p><a class="text-link" href="{{ route('admin.enrollments') }}">Voir toutes les inscriptions</a></p>
            </div>

            <div class="table-wrap">
                <table>
                    <thead>
                        <tr><th>Client</th><th>Forfait</th><th>Montant</th><th>Statut</th><th>Date</th></tr>
                    </thead>
                    <tbody>
                        @forelse ($enrollments as $enrollment)
                            <tr>
                                <td>{{ $enrollment->user?->email ?? 'Compte supprimé' }}</td>
                                <td>{{ $enrollment->plan?->name ?? '—' }}</td>
                                <td>{{ number_format($enrollment->amount_cents / 100, 2, ',', ' ') }} $</td>
                                <td><span class="badge {{ $enrollment->isCurrentlyActive() ? 'badge-success' : 'badge-warning' }}">{{ ucfirst($enrollment->effectiveStatus()) }}</span></td>
                                <td>{{ $enrollment->created_at?->translatedFormat('j M Y H:i') }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5">Aucune inscription pour le moment.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="section-heading dash-heading">
                <p class="eyebrow">Comptes</p>
                <h2>Derniers inscrits</h2>
            </div>

            <div class="table-wrap">
                <table>
                    <thead>
                        <tr><th>Nom</th><th>E-mail</th><th>Rôle</th><th>Appareil</th><th>Inscription</th></tr>
                    </thead>
                    <tbody>
                        @forelse ($users as $user)
                            <tr>
                                <td>{{ $user->name }}</td>
                                <td>{{ $user->email }}</td>
                                <td><span class="badge {{ $user->isAdmin() ? 'badge-success' : '' }}">{{ $user->isAdmin() ? 'Admin' : 'Étudiant' }}</span></td>
                                <td>{{ $user->active_device ?? '—' }}</td>
                                <td>{{ $user->created_at?->translatedFormat('j M Y') }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5">Aucun compte.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </section>
@endsection
