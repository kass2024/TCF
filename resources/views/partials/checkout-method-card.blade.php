@php
    $quoteLabel = $methodQuotes[$method['key']]['label'] ?? null;
    $isCard = in_array($method['key'], ['credit', 'debit'], true);
    $canPay = $cardAvailable ?? true;
@endphp
<form method="POST" action="{{ $action }}" class="pm-method-form">
    @csrf
    <input type="hidden" name="payment_method" value="{{ $method['key'] }}">
    <button type="submit" class="pm-method-card {{ ! empty($regional) ? 'is-regional' : '' }}" aria-label="Payer avec {{ $method['label'] }}" @disabled(! $canPay)>
        <span class="pm-method-logo {{ $isCard ? 'is-cards' : '' }}">
            @if ($method['key'] === 'credit')
                <span class="pm-card-logos">
                    <img src="{{ asset('media/payments/brands/visa.svg') }}" alt="" width="38" height="24">
                    <img src="{{ asset('media/payments/brands/master.svg') }}" alt="" width="38" height="24">
                </span>
            @elseif ($method['key'] === 'debit')
                <span class="pm-card-logos">
                    <img src="{{ asset('media/payments/brands/visa.svg') }}" alt="" width="38" height="24">
                    <img src="{{ asset('media/payments/brands/maestro.svg') }}" alt="" width="38" height="24">
                </span>
            @else
                <img src="{{ asset('media/payments/'.$method['key'].'.svg') }}" alt="" class="pm-method-logo-img" loading="lazy">
            @endif
        </span>
        <span class="pm-method-copy">
            <strong>{{ $method['label'] }}</strong>
            @if (! empty($quoteLabel))
                <small>{{ $quoteLabel }}</small>
            @elseif (! empty($showHint) && ! empty($method['hint']))
                <small>{{ $method['hint'] }}</small>
            @endif
            @include('partials.local-equivalent')
        </span>
        <span class="pm-method-go" aria-hidden="true">
            <svg viewBox="0 0 20 20" width="18" height="18" fill="none"><path d="M7.5 4.5 13 10l-5.5 5.5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
        </span>
    </button>
</form>
