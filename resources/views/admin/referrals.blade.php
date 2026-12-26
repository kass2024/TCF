@extends('layouts.admin')

@section('content')
    @php
        $tone = [
            'pending' => 'pill-warning',
            'approved' => 'pill-success',
            'paid' => 'pill-info',
            'cancelled' => 'pill-danger',
        ];
    @endphp
    <div class="adm-page-head">
        <div>
            <h1>Parrainage</h1>
            <p>Suivez les filleuls, validez les commissions et réglez le taux de récompense.</p>
        </div>
        <span class="adm-chip"><span class="icon icon-handshake" aria-hidden="true"></span>{{ number_format($stats['pending_count'], 0, ',', ' ') }} commission{{ $stats['pending_count'] > 1 ? 's' : '' }} en attente</span>
    </div>

    <section class="adm-kpis" aria-label="Indicateurs du parrainage">
        <article class="adm-kpi">
            <span class="adm-kpi-label">Clics sur les liens</span>
            <strong>{{ number_format($stats['clicks'], 0, ',', ' ') }}</strong>
            <span class="adm-kpi-foot">Depuis le lancement</span>
        </article>
        <article class="adm-kpi">
            <span class="adm-kpi-label">Filleuls inscrits</span>
            <strong>{{ number_format($stats['referrals'], 0, ',', ' ') }}</strong>
            <span class="adm-kpi-foot">{{ $stats['qualified'] }} avec premier achat confirmé</span>
        </article>
        <article class="adm-kpi">
            <span class="adm-kpi-label">En attente</span>
            <strong>{{ $stats['pending'] }}</strong>
            <span class="adm-kpi-foot">Rétention avant validation</span>
        </article>
        <article class="adm-kpi">
            <span class="adm-kpi-label">Validées</span>
            <strong>{{ $stats['approved'] }}</strong>
            <span class="adm-kpi-foot">À verser : {{ $stats['paid'] }} déjà payé</span>
        </article>
    </section>

    <section class="adm-card" aria-labelledby="referral-settings-title">
        <header class="adm-card-head">
            <div class="adm-card-title-icon">
                <span class="adm-kpi-icon tone-emerald"><span class="icon icon-settings" aria-hidden="true"></span></span>
                <div><h2 id="referral-settings-title">Réglages du programme</h2><p>Les nouvelles commissions utilisent ces valeurs.</p></div>
            </div>
            <span class="adm-pill {{ $settings->enabled ? 'pill-success' : 'pill-danger' }}">
                <span class="adm-dot {{ $settings->enabled ? 'is-on' : 'is-off' }}"></span>{{ $settings->enabled ? 'Actif' : 'Suspendu' }}
            </span>
        </header>
        <form class="adm-form" method="POST" action="{{ route('admin.referrals.settings') }}">
            @csrf
            @method('PATCH')
            <div class="adm-field">
                <label for="referral-percent">Taux de commission (%)</label>
                <div class="adm-input-affix">
                    <input id="referral-percent" name="commission_percent" type="number" inputmode="decimal" min="0" max="50" step="0.01" value="{{ old('commission_percent', $settings->commission_percent) }}" required>
                    <span aria-hidden="true">%</span>
                </div>
                <p class="adm-help">Pourcentage du montant encaissé attribué au parrain.</p>
            </div>
            <div class="adm-field">
                <label for="referral-hold">Délai de rétention (jours)</label>
                <div class="adm-input-affix">
                    <input id="referral-hold" name="hold_days" type="number" min="0" max="120" step="1" value="{{ old('hold_days', $settings->hold_days) }}" required>
                    <span aria-hidden="true">jours</span>
                </div>
                <p class="adm-help">Après ce délai, la commission passe automatiquement en « Validée ».</p>
            </div>
            <div class="adm-field">
                <label for="referral-cookie">Durée d’attribution du lien (jours)</label>
                <div class="adm-input-affix">
                    <input id="referral-cookie" name="cookie_days" type="number" min="1" max="365" step="1" value="{{ old('cookie_days', $settings->cookie_days) }}" required>
                    <span aria-hidden="true">jours</span>
                </div>
                <p class="adm-help">Le code de parrainage reste mémorisé sur l’appareil du visiteur.</p>
            </div>
            <div class="adm-field">
                <input type="hidden" name="enabled" value="0">
                <label class="adm-check"><input type="checkbox" name="enabled" value="1" @checked(old('enabled', $settings->enabled))> Programme de parrainage actif</label>
            </div>
            <div class="adm-field">
                <input type="hidden" name="first_purchase_only" value="0">
                <label class="adm-check"><input type="checkbox" name="first_purchase_only" value="1" @checked(old('first_purchase_only', $settings->first_purchase_only))> Commissionner uniquement le premier achat du filleul</label>
            </div>
            <div class="adm-field">
                <input type="hidden" name="tree_enabled" value="0">
                <label class="adm-check"><input type="checkbox" name="tree_enabled" value="1" @checked(old('tree_enabled', $settings->tree_enabled ?? true))> Mode arbre : rémunérer aussi les parrains des niveaux supérieurs</label>
                <p class="adm-help">Chaque parrain touche une commission sur les achats de tous les filleuls de son réseau, jusqu’au niveau maximal.</p>
            </div>
            <div class="adm-field">
                <label for="referral-tree-depth">Niveaux du réseau</label>
                <div class="adm-input-affix">
                    <input id="referral-tree-depth" name="tree_depth" type="number" min="0" max="100" step="1" value="{{ old('tree_depth', $settings->tree_depth ?? 0) }}" required>
                    <span aria-hidden="true">niveaux</span>
                </div>
                <p class="adm-help">0 = tous les niveaux du réseau (illimité). 1 = parrain direct seulement. 3 = parrain direct + 2 niveaux supérieurs.</p>
            </div>
            <div class="adm-field">
                <label for="referral-tree-percent">Taux des niveaux supérieurs (%)</label>
                <div class="adm-input-affix">
                    <input id="referral-tree-percent" name="tree_percent" type="number" inputmode="decimal" min="0" max="50" step="0.01" value="{{ old('tree_percent', $settings->tree_percent ?? 5) }}" required>
                    <span aria-hidden="true">%</span>
                </div>
                <p class="adm-help">Pourcentage appliqué au parrain de niveau 2, 3, etc. sur le montant encaissé.</p>
            </div>
            <div class="adm-form-actions">
                <button class="adm-btn adm-btn-primary" type="submit"><span class="icon icon-save" aria-hidden="true"></span>Enregistrer les réglages</button>
            </div>
        </form>
    </section>

    <section class="adm-card adm-card-flush" aria-labelledby="commissions-title">
        <header class="adm-card-head">
            <div><h2 id="commissions-title">Commissions</h2></div>
        </header>
        <form method="GET" action="{{ route('admin.referrals') }}" class="adm-toolbar">
            <label class="adm-select adm-select-wide">
                <span class="adm-help">Statut</span>
                <select name="statut">
                    <option value="">Tous les statuts</option>
                    @foreach ($statuses as $value => $label)
                        <option value="{{ $value }}" @selected($status === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </label>
            <button class="adm-btn adm-btn-primary" type="submit">Filtrer</button>
        </form>
        <div class="adm-table-wrap">
            <table class="adm-table">
                <thead><tr><th>Date</th><th>Parrain</th><th>Niveau</th><th>Filleul</th><th>Forfait</th><th>Base</th><th>Commission</th><th>Statut</th><th class="is-actions">Actions</th></tr></thead>
                <tbody>
                    @forelse ($commissions as $commission)
                        <tr>
                            <td>{{ $commission->created_at?->translatedFormat('j M Y') }}</td>
                            <td>
                                <div class="adm-person">
                                    <span class="adm-avatar adm-avatar-sm" aria-hidden="true">{{ mb_strtoupper(mb_substr($commission->referrer?->name ?? '?', 0, 1)) }}</span>
                                    <span><strong>{{ $commission->referrer?->name ?? 'Compte supprimé' }}</strong><small>{{ $commission->referrer?->email }}</small></span>
                                </div>
                            </td>
                            <td><span class="adm-pill {{ $commission->level <= 1 ? 'pill-success' : 'pill-info' }}">{{ $commission->levelLabel() }}</span></td>
                            <td>
                                <strong>{{ $commission->referredUser?->name ?? 'Compte supprimé' }}</strong>
                                <small>{{ $commission->referredUser?->email }}</small>
                            </td>
                            <td>{{ $commission->enrollment?->plan?->name ?? '—' }}</td>
                            <td>{{ \App\Models\Enrollment::formatMoney($commission->base_amount_minor, $commission->currency) }}</td>
                            <td><strong class="adm-cell-strong">{{ $commission->formattedAmount() }}</strong> <small>{{ rtrim(rtrim(number_format($commission->commission_percent, 2, ',', ' '), '0'), ',') }} %</small></td>
                            <td><span class="adm-pill {{ $tone[$commission->status] ?? 'pill-neutral' }}">{{ $statuses[$commission->status] ?? $commission->status }}</span></td>
                            <td class="is-actions">
                                @if (in_array($commission->status, ['pending', 'approved'], true))
                                    <div class="adm-row-actions">
                                        @if ($commission->status === 'pending')
                                            <form method="POST" action="{{ route('admin.referrals.commissions.update', $commission) }}">
                                                @csrf
                                                @method('PATCH')
                                                <input type="hidden" name="action" value="approve">
                                                <button class="adm-btn adm-btn-sm adm-btn-outline" type="submit">Valider</button>
                                            </form>
                                        @endif
                                        <form method="POST" action="{{ route('admin.referrals.commissions.update', $commission) }}">
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="action" value="pay">
                                            <button class="adm-btn adm-btn-sm adm-btn-primary" type="submit">Marquer payée</button>
                                        </form>
                                        <form method="POST" action="{{ route('admin.referrals.commissions.update', $commission) }}">
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="action" value="cancel">
                                            <button class="adm-btn adm-btn-sm adm-btn-ghost" type="submit" data-confirm="Annuler cette commission ?">Annuler</button>
                                        </form>
                                    </div>
                                @elseif ($commission->status === 'paid')
                                    <span class="adm-muted">{{ $commission->paid_at?->translatedFormat('j M Y') ?? 'Payée' }}</span>
                                @else
                                    <span class="adm-muted">—</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="9"><div class="adm-empty"><span class="icon icon-handshake" aria-hidden="true"></span><p>Aucune commission ne correspond à ce filtre.</p></div></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $commissions->links('admin.partials.pagination') }}
    </section>

    <section class="adm-card adm-card-flush" aria-labelledby="referrals-title">
        <header class="adm-card-head">
            <div><h2 id="referrals-title">Filleuls</h2></div>
        </header>
        <div class="adm-table-wrap">
            <table class="adm-table">
                <thead><tr><th>Parrain</th><th>Filleul</th><th>Code</th><th>Inscription</th><th>Statut</th><th>Commissions</th></tr></thead>
                <tbody>
                    @forelse ($referrals as $referral)
                        <tr>
                            <td>
                                <strong>{{ $referral->referrer?->name ?? 'Compte supprimé' }}</strong>
                                <small>{{ $referral->referrer?->email }}</small>
                            </td>
                            <td>
                                <strong>{{ $referral->referredUser?->name ?? 'Compte supprimé' }}</strong>
                                <small>{{ $referral->referredUser?->email }}</small>
                            </td>
                            <td><code>{{ $referral->code }}</code></td>
                            <td>{{ $referral->created_at?->translatedFormat('j M Y') }}</td>
                            <td>
                                <span class="badge {{ $referral->qualified_at ? 'badge-success' : 'badge-warning' }}">
                                    {{ \App\Models\Referral::STATUSES[$referral->status] ?? $referral->status }}
                                </span>
                            </td>
                            <td>{{ $referral->commissions_count }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6"><div class="adm-empty"><span class="icon icon-users-round" aria-hidden="true"></span><p>Aucun filleul pour le moment.</p></div></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $referrals->links('admin.partials.pagination') }}
    </section>
@endsection
