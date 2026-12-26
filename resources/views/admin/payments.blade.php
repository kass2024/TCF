@extends('layouts.admin')

@section('content')
    <div class="adm-page-head">
        <div>
            <h1>Paiements</h1>
            <p>Recherchez une transaction et vérifiez son statut auprès du prestataire.</p>
        </div>
        <span class="adm-chip"><span class="icon icon-receipt-text" aria-hidden="true"></span>{{ number_format($payments->total(), 0, ',', ' ') }} transaction{{ $payments->total() > 1 ? 's' : '' }}</span>
    </div>

    <section class="adm-card" aria-labelledby="promo-codes-title">
        <header class="adm-card-head">
            <div class="adm-card-title-icon">
                <span class="adm-kpi-icon tone-emerald"><span class="icon icon-ticket-check" aria-hidden="true"></span></span>
                <div>
                    <h2 id="promo-codes-title">Codes promo à usage unique</h2>
                    <p>Générez un code pour offrir l’accès complet à un forfait. Chaque code ne peut être utilisé qu’une seule fois.</p>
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

        @if ($promoCodes->isNotEmpty())
            <div class="adm-table-wrap" style="margin-top:1rem">
                <table class="adm-table">
                    <thead><tr><th>Code</th><th>Forfait</th><th>Client réservé</th><th>Statut</th><th>Utilisé par</th><th class="is-actions">Actions</th></tr></thead>
                    <tbody>
                        @foreach ($promoCodes as $promo)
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
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>

    <section class="adm-card adm-card-flush">
        <form method="GET" action="{{ route('admin.payments') }}" class="adm-toolbar" data-live-search="payments-results">
            <label class="adm-search">
                <span class="icon icon-search" aria-hidden="true"></span>
                <input name="q" type="search" value="{{ $search }}" placeholder="Nom, e-mail ou référence…" aria-label="Rechercher un paiement" autocomplete="off">
                <span class="adm-spinner" aria-hidden="true"></span>
            </label>
            <div class="adm-select">
                <select name="provider" aria-label="Prestataire">
                    <option value="">Tous les prestataires</option>
                    <option value="dodo" @selected($provider === 'dodo')>Dodo Payments</option>
                    <option value="stripe" @selected($provider === 'stripe')>Carte bancaire (ancien)</option>
                    <option value="mopay" @selected($provider === 'mopay')>MoPay</option>
                    <option value="promo" @selected($provider === 'promo')>Code promo</option>
                </select>
            </div>
            <div class="adm-select">
                <select name="status" aria-label="Statut du paiement">
                    <option value="">Tous les statuts</option>
                    @foreach (\App\Models\Enrollment::PAYMENT_STATUSES as $key => $label)
                        <option value="{{ $key }}" @selected($status === $key)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="adm-segment" role="group" aria-label="Mode">
                @foreach (['' => 'Tous', 'live' => 'Réel', 'test' => 'Test'] as $value => $label)
                    <label><input type="radio" name="mode" value="{{ $value }}" @checked($mode === $value)><span>{{ $label }}</span></label>
                @endforeach
            </div>
            <button class="adm-btn adm-btn-primary adm-nojs" type="submit">Filtrer</button>
        </form>

        <div id="payments-results" data-live-results aria-live="polite">
            @include('admin.payment-table', ['showRefresh' => true])
            {{ $payments->links('admin.partials.pagination') }}
        </div>
    </section>
@endsection
