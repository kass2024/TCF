@php
    $paymentTabCount = \App\Models\Enrollment::whereNotNull('payment_provider')->count();
    $promoAvailableCount = \App\Models\PromoCode::whereNull('used_at')->count();
@endphp
<nav class="adm-tabs" aria-label="Sections paiements">
    <a href="{{ route('admin.payments') }}" @if (($activeTab ?? '') === 'overview') aria-current="page" @endif>
        <span class="icon icon-layout-dashboard" aria-hidden="true"></span>Vue d’ensemble
    </a>
    <a href="{{ route('admin.payments.transactions') }}" @if (($activeTab ?? '') === 'transactions') aria-current="page" @endif>
        <span class="icon icon-receipt-text" aria-hidden="true"></span>Transactions
        <span class="adm-tab-count">{{ number_format($paymentTabCount, 0, ',', ' ') }}</span>
    </a>
    <a href="{{ route('admin.promos.index') }}" @if (($activeTab ?? '') === 'promos') aria-current="page" @endif>
        <span class="icon icon-ticket-check" aria-hidden="true"></span>Codes promo à usage unique
        <span class="adm-tab-count" title="{{ $promoAvailableCount }} code{{ $promoAvailableCount > 1 ? 's' : '' }} disponible{{ $promoAvailableCount > 1 ? 's' : '' }}">{{ number_format($promoAvailableCount, 0, ',', ' ') }}</span>
    </a>
</nav>
