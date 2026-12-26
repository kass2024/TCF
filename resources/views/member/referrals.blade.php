@extends('layouts.member')

@section('content')
    @php
        $commissionTone = [
            'pending' => 'badge-warning',
            'approved' => 'badge-success',
            'paid' => 'badge-success',
            'cancelled' => 'badge-danger',
        ];
        $percentLabel = rtrim(rtrim(number_format($settings->commission_percent, 2, ',', ' '), '0'), ',');
        $uplineLabel = rtrim(rtrim(number_format($settings->tree_percent ?? 5, 2, ',', ' '), '0'), ',');
    @endphp

    <header class="member-heading">
        <div>
            <h1>Parrainage</h1>
            <p>Invitez vos amis et recevez {{ $percentLabel }} % du montant de leur premier paiement confirmé.</p>
        </div>
        <a class="button button-outline" href="{{ route('member.plans') }}">Voir mon forfait</a>
    </header>

    @unless ($settings->enabled)
        <p class="flash flash-error" role="status">Le programme de parrainage est momentanément suspendu.</p>
    @endunless

    <section class="member-card referral-share" aria-labelledby="referral-link-title">
        <div class="referral-share-head">
            <div>
                <h2 id="referral-link-title">Votre lien de parrainage</h2>
                <p>Les inscriptions faites avec votre code vous sont attribuées pendant {{ $settings->cookie_days }} jours après le clic.</p>
            </div>
            <span class="referral-code">Code : <strong>{{ $referralCode }}</strong></span>
        </div>
        <div class="referral-link-row">
            <input class="referral-link-input" type="text" value="{{ $referralLink }}" readonly aria-label="Votre lien de parrainage" onfocus="this.select()">
            <button class="button button-outline" type="button" data-copy="{{ $referralLink }}" data-copied-label="Lien copié !" data-copy-status="referral-copy-status">
                <span class="icon icon-copy" aria-hidden="true"></span><span data-copy-label>Copier le lien</span>
            </button>
        </div>
        <p class="referral-copy-status" id="referral-copy-status" role="status" aria-live="polite" hidden>
            <span class="icon icon-circle-check" aria-hidden="true"></span>Lien copié dans le presse-papiers !
        </p>
    </section>

    <section class="member-metrics referral-metrics" aria-label="Statistiques de parrainage">
        <article class="member-card member-metric">
            <span><span class="icon icon-eye" aria-hidden="true"></span>Clics sur votre lien</span>
            <strong>{{ number_format($stats['clicks'], 0, ',', ' ') }}</strong>
        </article>
        <article class="member-card member-metric">
            <span><span class="icon icon-users-round" aria-hidden="true"></span>Filleuls inscrits</span>
            <strong>{{ number_format($stats['signups'], 0, ',', ' ') }}</strong>
        </article>
        <article class="member-card member-metric">
            <span><span class="icon icon-badge-check" aria-hidden="true"></span>Premiers achats confirmés</span>
            <strong>{{ number_format($stats['qualified'], 0, ',', ' ') }}</strong>
        </article>
        <article class="member-card member-metric">
            <span><span class="icon icon-wallet" aria-hidden="true"></span>Gains disponibles</span>
            <strong>{{ $stats['available'] }}</strong>
        </article>
        <article class="member-card member-metric">
            <span><span class="icon icon-circle-check" aria-hidden="true"></span>Gains versés</span>
            <strong>{{ $stats['paid'] }}</strong>
        </article>
        <article class="member-card member-metric">
            <span><span class="icon icon-clock" aria-hidden="true"></span>En attente de validation</span>
            <strong>{{ $stats['pending'] }}</strong>
        </article>
    </section>

    <section class="member-section">
        <div class="member-section-heading"><h2>Comment ça marche</h2></div>
        <div class="referral-steps">
            <article class="member-card">
                <strong>1. Partagez votre lien</strong>
                <p>Envoyez votre lien ou votre code à vos amis, sur WhatsApp, les réseaux sociaux ou par e-mail.</p>
            </article>
            <article class="member-card">
                <strong>2. Votre filleul s’inscrit</strong>
                <p>Le code est enregistré automatiquement lorsqu’il crée son compte ou choisit un forfait.</p>
            </article>
            <article class="member-card">
                <strong>3. Vous touchez votre commission</strong>
                <p>
                    {{ $percentLabel }} % de son premier paiement confirmé.
                    @if ($settings->tree_enabled ?? true)
                        Vous touchez aussi {{ $uplineLabel }} % sur chaque achat des membres de votre réseau{{ ($settings->tree_depth ?? 0) > 0 ? ' jusqu’à '.$settings->tree_depth.' niveaux' : ', à tous les niveaux' }}.
                    @endif
                    La commission est validée après {{ $settings->hold_days }} {{ $settings->hold_days > 1 ? 'jours' : 'jour' }} de rétention, puis payée par notre équipe.
                </p>
            </article>
        </div>
    </section>

    <section class="member-section">
        <div class="member-section-heading"><h2>Mes commissions</h2></div>
        <div class="table-wrap member-table">
            <table>
                <thead>
                    <tr><th>Date</th><th>Filleul</th><th>Niveau</th><th>Forfait</th><th>Montant de base</th><th>Commission</th><th>Statut</th><th>Disponible le</th></tr>
                </thead>
                <tbody>
                    @forelse ($commissions as $commission)
                        <tr>
                            <td>{{ $commission->created_at?->translatedFormat('j M Y') }}</td>
                            <td>
                                <strong>{{ $commission->referredUser?->name ?? 'Compte supprimé' }}</strong>
                                <small>{{ $commission->referredUser?->email }}</small>
                            </td>
                            <td><span class="badge {{ $commission->level <= 1 ? 'badge-success' : '' }}">{{ $commission->levelLabel() }}</span></td>
                            <td>{{ $commission->enrollment?->plan?->name ?? '—' }}</td>
                            <td>{{ \App\Models\Enrollment::formatMoney($commission->base_amount_minor, $commission->currency) }}</td>
                            <td><strong>{{ $commission->formattedAmount() }}</strong> <small>({{ rtrim(rtrim(number_format($commission->commission_percent, 2, ',', ' '), '0'), ',') }} %)</small></td>
                            <td><span class="badge {{ $commissionTone[$commission->status] ?? '' }}">{{ \App\Models\ReferralCommission::STATUSES[$commission->status] ?? $commission->status }}</span></td>
                            <td>{{ $commission->available_at?->translatedFormat('j M Y') ?? '—' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="8">Aucune commission pour le moment. Partagez votre lien pour commencer.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <section class="member-section">
        <div class="member-section-heading"><h2>Mes filleuls</h2></div>
        <div class="table-wrap member-table">
            <table>
                <thead><tr><th>Filleul</th><th>Inscription</th><th>Statut</th></tr></thead>
                <tbody>
                    @forelse ($referrals as $referral)
                        <tr>
                            <td>
                                <strong>{{ $referral->referredUser?->name ?? 'Compte supprimé' }}</strong>
                                <small>{{ $referral->referredUser?->email }}</small>
                            </td>
                            <td>{{ $referral->created_at?->translatedFormat('j M Y') }}</td>
                            <td>
                                <span class="badge {{ $referral->qualified_at ? 'badge-success' : 'badge-warning' }}">
                                    {{ \App\Models\Referral::STATUSES[$referral->status] ?? $referral->status }}
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="3">Aucun filleul pour le moment.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endsection
