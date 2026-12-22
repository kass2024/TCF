<aside class="payment-status-card">
    <h2>Votre commande</h2>
    <dl>
        <div><dt>Forfait</dt><dd>{{ $order->plan->name }}</dd></div>
        <div><dt>Durée</dt><dd>{{ $order->plan->accessDurationLabel() }}</dd></div>
        <div><dt>Facturation</dt><dd>Paiement unique (non récurrent)</dd></div>
        @if ($order->expires_at)
            <div><dt>Accès jusqu’au</dt><dd>{{ $order->expires_at->translatedFormat('j F Y') }}</dd></div>
        @endif
        <div><dt>Moyen de paiement</dt><dd>{{ $order->payment_provider === 'mopay' ? 'Mobile Money' : ($order->payment_provider === 'dodo' ? 'Dodo Payments' : 'Carte bancaire') }}</dd></div>
        <div><dt>Statut</dt><dd>{{ \App\Models\Enrollment::PAYMENT_STATUSES[$order->payment_status] ?? 'À vérifier' }}</dd></div>
        @if ($order->paid_at)
            <div><dt>Date</dt><dd>{{ $order->paid_at->translatedFormat('j F Y') }}</dd></div>
        @endif
        @if ($order->payment_amount_minor !== null && $order->payment_currency)
            <div class="payment-total"><dt>{{ $order->payment_status === 'paid' ? 'Total payé' : 'Total' }}</dt><dd>{{ \App\Models\Enrollment::formatMoney($order->payment_amount_minor, $order->payment_currency) }}</dd></div>
        @endif
    </dl>
</aside>
