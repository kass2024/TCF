@extends('layouts.admin')

@section('content')
    <div class="adm-page-head">
        <div>
            <h1>Transactions</h1>
            <p>Recherchez une transaction et vérifiez son statut auprès du prestataire.</p>
        </div>
        <span class="adm-chip"><span class="icon icon-receipt-text" aria-hidden="true"></span>{{ number_format($payments->total(), 0, ',', ' ') }} transaction{{ $payments->total() > 1 ? 's' : '' }}</span>
    </div>

    @include('admin.partials.payment-tabs', ['activeTab' => 'transactions'])

    <section class="adm-card adm-card-flush">
        <form method="GET" action="{{ route('admin.payments.transactions') }}" class="adm-toolbar" data-live-search="payments-results">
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
