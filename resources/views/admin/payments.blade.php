@extends('layouts.site')

@section('content')
    <section class="section admin-section"><div class="container">
        @include('admin.nav')
        <div class="section-heading dash-heading">
            <h1>Paiements</h1>
            <p>Recherchez une transaction et vérifiez son statut auprès du prestataire.</p>
        </div>
        <form method="GET" action="{{ route('admin.payments') }}" class="admin-filters">
            <div class="field"><label for="q">Recherche</label><input id="q" name="q" type="search" value="{{ $search }}" placeholder="Nom, e-mail ou référence"></div>
            <div class="field"><label for="provider">Prestataire</label><select id="provider" name="provider">
                <option value="">Tous</option><option value="stripe" @selected($provider === 'stripe')>Stripe</option><option value="mopay" @selected($provider === 'mopay')>MoPay</option>
            </select></div>
            <div class="field"><label for="status">Paiement</label><select id="status" name="status">
                <option value="">Tous les statuts</option>
                @foreach (\App\Models\Enrollment::PAYMENT_STATUSES as $key => $label)
                    <option value="{{ $key }}" @selected($status === $key)>{{ $label }}</option>
                @endforeach
            </select></div>
            <div class="field"><label for="mode">Mode</label><select id="mode" name="mode">
                <option value="">Tous</option><option value="test" @selected($mode === 'test')>Test</option><option value="live" @selected($mode === 'live')>Réel</option>
            </select></div>
            <button class="button" type="submit">Filtrer</button>
        </form>
        @if (session('status'))<p class="form-alert" role="status">{{ session('status') }}</p>@endif
        @include('admin.payment-table', ['showRefresh' => true])
        {{ $payments->links() }}
    </div></section>
@endsection
