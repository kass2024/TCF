@extends('layouts.admin')

@section('content')
    <div class="adm-page-head">
        <div>
            <h1>Codes promo à usage unique</h1>
            <p>Générez un code pour offrir l’accès complet à un forfait. Chaque code ne peut être utilisé qu’une seule fois.</p>
        </div>
        <span class="adm-chip"><span class="icon icon-ticket-check" aria-hidden="true"></span>{{ number_format($promoStats['available'], 0, ',', ' ') }} disponible{{ $promoStats['available'] > 1 ? 's' : '' }}</span>
    </div>

    @include('admin.partials.payment-tabs', ['activeTab' => 'promos'])

    <section class="adm-kpis adm-kpis-compact" aria-label="Indicateurs des codes promo">
        <div class="adm-kpi">
            <span class="adm-kpi-icon tone-emerald"><span class="icon icon-ticket-check" aria-hidden="true"></span></span>
            <span class="adm-kpi-label">Codes générés</span>
            <strong>{{ number_format($promoStats['total'], 0, ',', ' ') }}</strong>
            <span class="adm-kpi-foot">Depuis le lancement</span>
        </div>
        <div class="adm-kpi">
            <span class="adm-kpi-icon tone-forest"><span class="icon icon-circle-check" aria-hidden="true"></span></span>
            <span class="adm-kpi-label">Disponibles</span>
            <strong>{{ number_format($promoStats['available'], 0, ',', ' ') }}</strong>
            <span class="adm-kpi-foot">Prêts à être utilisés</span>
        </div>
        <div class="adm-kpi">
            <span class="adm-kpi-icon tone-navy"><span class="icon icon-users-round" aria-hidden="true"></span></span>
            <span class="adm-kpi-label">Utilisés</span>
            <strong>{{ number_format($promoStats['used'], 0, ',', ' ') }}</strong>
            <span class="adm-kpi-foot">Codes déjà réclamés</span>
        </div>
        <div class="adm-kpi">
            <span class="adm-kpi-icon tone-mint"><span class="icon icon-trending-up" aria-hidden="true"></span></span>
            <span class="adm-kpi-label">Taux d’utilisation</span>
            <strong>{{ number_format($promoStats['usage_rate'], 1, ',', ' ') }} %</strong>
            <span class="adm-kpi-foot">Utilisés / générés</span>
        </div>
    </section>

    <section class="adm-card" aria-labelledby="promo-codes-title">
        <header class="adm-card-head">
            <div class="adm-card-title-icon">
                <span class="adm-kpi-icon tone-emerald"><span class="icon icon-ticket-check" aria-hidden="true"></span></span>
                <div>
                    <h2 id="promo-codes-title">Générer un code promo</h2>
                    <p>Le code est immédiatement actif et verrouillé sur le forfait et l’e-mail choisis.</p>
                </div>
            </div>
        </header>
        <form class="adm-form" method="POST" action="{{ route('admin.promos.store') }}">
            @csrf
            <div class="adm-field">
                <label for="promo-plan">Forfait offert</label>
                <select id="promo-plan" name="plan_id" required>
                    <option value="">Choisir un forfait</option>
                    @foreach ($plans as $plan)
                        <option value="{{ $plan->id }}" @selected((string) old('plan_id') === (string) $plan->id)>{{ $plan->name }} · {{ $plan->formatted_price }} {{ strtoupper($plan->currency) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="adm-field">
                <label for="promo-email">E-mail du client <span class="adm-optional">(facultatif)</span></label>
                <input id="promo-email" name="assigned_email" type="email" value="{{ old('assigned_email') }}" placeholder="client@exemple.com" maxlength="254">
                <p class="adm-help">Laissez vide pour un code valable pour n’importe quel client.</p>
            </div>
            <div class="adm-field adm-field-full">
                <label for="promo-note">Note interne <span class="adm-optional">(facultatif)</span></label>
                <input id="promo-note" name="note" type="text" value="{{ old('note') }}" maxlength="255" placeholder="Ex. : geste commercial, paiement échoué…">
            </div>
            <div class="adm-form-actions">
                <button class="adm-btn adm-btn-primary" type="submit"><span class="icon icon-plus" aria-hidden="true"></span>Générer le code promo</button>
            </div>
        </form>
    </section>

    <section class="adm-card adm-card-flush" aria-labelledby="promo-list-title">
        <header class="adm-card-head">
            <div>
                <h2 id="promo-list-title">Historique des codes</h2>
                <p>{{ number_format($promoCodes->total(), 0, ',', ' ') }} code{{ $promoCodes->total() > 1 ? 's' : '' }} généré{{ $promoCodes->total() > 1 ? 's' : '' }}</p>
            </div>
        </header>
        <div class="adm-table-wrap">
            <table class="adm-table">
                <thead><tr><th>Code</th><th>Forfait</th><th>Client réservé</th><th>Statut</th><th>Utilisé par</th><th>Créé</th><th class="is-actions">Actions</th></tr></thead>
                <tbody>
                    @forelse ($promoCodes as $promo)
                        <tr>
                            <td>
                                <button type="button" class="adm-copy" data-copy="{{ $promo->code }}" title="Copier le code">
                                    <code>{{ $promo->code }}</code><span class="icon icon-copy" aria-hidden="true"></span>
                                </button>
                                @if ($promo->note)<small class="adm-sub">{{ $promo->note }}</small>@endif
                            </td>
                            <td>{{ $promo->plan?->name ?? '—' }}</td>
                            <td>{{ $promo->assigned_email ?: 'Tous les clients' }}</td>
                            <td>
                                <span class="adm-pill {{ $promo->isUsed() ? 'pill-neutral' : 'pill-success' }}">{{ $promo->isUsed() ? 'Utilisé' : 'Disponible' }}</span>
                                <small class="adm-sub">{{ ($promo->used_at ?? $promo->created_at)?->translatedFormat('j M Y · H:i') }}</small>
                            </td>
                            <td>
                                @if ($promo->usedBy)
                                    <strong>{{ $promo->usedBy->name }}</strong>
                                    <small class="adm-sub">{{ $promo->usedBy->email }}</small>
                                @else
                                    <span class="adm-muted">—</span>
                                @endif
                            </td>
                            <td>
                                <span class="adm-date-cell">{{ $promo->created_at?->translatedFormat('j M Y') }}<small>{{ $promo->creator?->name ?? 'Système' }}</small></span>
                            </td>
                            <td class="is-actions">
                                @unless ($promo->isUsed())
                                    <form method="POST" action="{{ route('admin.promos.destroy', $promo) }}">
                                        @csrf
                                        @method('DELETE')
                                        <button class="adm-btn adm-btn-sm adm-btn-ghost" type="submit" data-confirm="Supprimer ce code promo ?">Supprimer</button>
                                    </form>
                                @endunless
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7"><div class="adm-empty"><span class="icon icon-ticket-check" aria-hidden="true"></span><p>Aucun code promo généré pour l’instant.</p></div></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $promoCodes->links('admin.partials.pagination') }}
    </section>
@endsection
