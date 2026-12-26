@extends('layouts.admin')

@section('content')
    <div class="adm-page-head">
        <div>
            <h1>Clients</h1>
            <p>Comptes, forfaits actifs, paiements et tests terminés.</p>
        </div>
        <span class="adm-chip"><span class="icon icon-users-round" aria-hidden="true"></span>{{ number_format($customers->total(), 0, ',', ' ') }} résultat{{ $customers->total() > 1 ? 's' : '' }}</span>
    </div>

    <section class="adm-card adm-card-flush">
        <form method="GET" action="{{ route('admin.customers') }}" class="adm-toolbar" data-live-search="customers-results">
            <label class="adm-search">
                <span class="icon icon-search" aria-hidden="true"></span>
                <input name="q" type="search" value="{{ $search }}" placeholder="Nom, e-mail ou téléphone…" aria-label="Rechercher un client" autocomplete="off">
                <span class="adm-spinner" aria-hidden="true"></span>
            </label>
            <div class="adm-segment" role="group" aria-label="Accès">
                @foreach (['' => 'Tous', 'active' => 'Forfait actif', 'inactive' => 'Sans forfait', 'disabled' => 'Désactivés'] as $value => $label)
                    <label><input type="radio" name="access" value="{{ $value }}" @checked($access === $value)><span>{{ $label }}</span></label>
                @endforeach
            </div>
            <button class="adm-btn adm-btn-primary adm-nojs" type="submit">Filtrer</button>
        </form>

        <div id="customers-results" data-live-results aria-live="polite">
            <div class="adm-table-wrap">
                <table class="adm-table">
                    <thead><tr><th>Client</th><th>Forfait actif</th><th>Essai gratuit</th><th class="is-num">Paiements</th><th class="is-num">Tests terminés</th><th>Dernière activité</th><th class="is-actions">Actions</th></tr></thead>
                    <tbody>
                        @forelse ($customers as $customer)
                            @php($enrollment = $customer->enrollments->first())
                            <tr>
                                <td>
                                    <div class="adm-person">
                                        <span class="adm-avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr($customer->name, 0, 1)) }}</span>
                                        <span>
                                            <strong>{{ $customer->name }}</strong>
                                            <small>{{ $customer->email }}@if ($customer->phone) · {{ $customer->phone }}@endif</small>
                                            @if ($customer->disabled_at)
                                                <span class="adm-pill pill-danger">Compte désactivé</span>
                                            @endif
                                            @if (! $customer->has_referrer)
                                                <span class="adm-pill pill-neutral">Client plateforme</span>
                                            @endif
                                        </span>
                                    </div>
                                </td>
                                <td>
                                    @if ($enrollment)
                                        <span class="adm-pill pill-success">{{ $enrollment->plan->name }}</span>
                                        <small class="adm-sub">{{ $enrollment->expires_at ? 'Jusqu’au '.$enrollment->expires_at->translatedFormat('j M Y') : 'Sans échéance' }}</small>
                                    @else
                                        <span class="adm-pill pill-neutral">Sans forfait actif</span>
                                    @endif
                                </td>
                                <td>
                                    @if ($enrollment)
                                        <span class="adm-muted">—</span>
                                    @elseif (\App\Support\FreeTrial::hasExpired($customer))
                                        <span class="adm-pill pill-danger">Essai terminé</span>
                                        <small class="adm-sub is-red">Accès limité au paiement</small>
                                    @elseif ($trialEndsAt = \App\Support\FreeTrial::endsAt($customer))
                                        <span class="adm-trial-countdown" data-trial-countdown data-ends-at="{{ $trialEndsAt->toIso8601String() }}">{{ \App\Support\FreeTrial::remainingLabel($customer) }}</span>
                                        <small class="adm-sub">Fin le {{ $trialEndsAt->translatedFormat('j M Y à H:i') }}</small>
                                    @endif
                                </td>
                                <td class="is-num"><a class="adm-count-link" href="{{ route('admin.payments.transactions', ['q' => $customer->email]) }}" title="Voir les paiements">{{ $customer->confirmed_payments_count }}</a></td>
                                <td class="is-num"><a class="adm-count-link" href="{{ route('admin.tests', ['q' => $customer->email]) }}" title="Voir les tests">{{ $customer->completed_tests_count }}</a></td>
                                <td>
                                    @if ($customer->last_seen_at)
                                        <span class="adm-date-cell">{{ $customer->last_seen_at->translatedFormat('j M Y') }}<small>{{ $customer->last_seen_at->diffForHumans() }}</small></span>
                                    @else
                                        <span class="adm-muted">Aucune connexion</span>
                                    @endif
                                </td>
                                <td class="is-actions">
                                    @php($hasActivePaidAccess = $customer->hasActivePaidAccess())
                                    <details class="adm-menu">
                                        <summary class="adm-btn adm-btn-sm adm-btn-outline">Gérer <span class="icon icon-chevron-down" aria-hidden="true"></span></summary>
                                        <div class="adm-menu-panel">
                                            <form method="POST" action="{{ route('admin.customers.update', $customer) }}">
                                                @csrf
                                                @method('PATCH')
                                                <input type="hidden" name="action" value="{{ $customer->disabled_at ? 'enable' : 'disable' }}">
                                                <button type="submit">
                                                    <span class="icon icon-{{ $customer->disabled_at ? 'circle-check' : 'lock-keyhole' }}" aria-hidden="true"></span>
                                                    {{ $customer->disabled_at ? 'Réactiver le compte' : 'Désactiver le compte' }}
                                                </button>
                                            </form>
                                            <form method="POST" action="{{ route('admin.customers.destroy', $customer) }}">
                                                @csrf
                                                @method('DELETE')
                                                <button class="is-danger" type="submit" data-confirm="Supprimer définitivement le compte de {{ $customer->name }} ?" @disabled($hasActivePaidAccess) @if ($hasActivePaidAccess) title="Ce compte possède un forfait payé encore actif" @endif>
                                                    <span class="icon icon-trash-2" aria-hidden="true"></span>
                                                    Supprimer le compte
                                                </button>
                                                @if ($hasActivePaidAccess)
                                                    <p class="adm-menu-title">Forfait payé encore actif : suppression impossible</p>
                                                @endif
                                            </form>
                                        </div>
                                    </details>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="7"><div class="adm-empty"><span class="icon icon-search" aria-hidden="true"></span><p>Aucun client ne correspond à la recherche.</p></div></td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            {{ $customers->links('admin.partials.pagination') }}
        </div>
    </section>
@endsection
