<div class="table-wrap">
    <table>
        <thead>
            <tr><th>Client et forfait</th><th>Prestataire</th><th>Montant</th><th>Paiement</th><th>Référence et date</th><th>Tests</th>@if ($showRefresh)<th>Suivi</th>@endif</tr>
        </thead>
        <tbody>
            @forelse ($payments as $payment)
                <tr>
                    <td>{{ $payment->user?->name }}<br><small>{{ $payment->user?->email }} · {{ $payment->plan?->name }}</small></td>
                    <td>{{ $payment->payment_provider === 'mopay' ? 'MoPay' : 'Stripe' }}<br><small>{{ ['live' => 'Réel', 'test' => 'Test'][$payment->payment_mode] ?? 'Historique' }}</small>
                        @if ($payment->payment_provider === 'mopay' && isset($payment->metadata['mopay_receiver']))
                            <br><small>Réception · ••••{{ substr($payment->metadata['mopay_receiver'], -4) }}</small>
                        @endif
                    </td>
                    <td>
                        {{ \App\Models\Enrollment::formatMoney($payment->payment_amount_minor ?? $payment->amount_cents, $payment->payment_currency ?? $payment->currency) }}
                        @if ($payment->refunded_amount_minor > 0)
                            <br><small>Remboursé {{ \App\Models\Enrollment::formatMoney($payment->refunded_amount_minor, $payment->payment_currency) }}</small>
                        @endif
                    </td>
                    <td><span class="badge {{ $payment->payment_status === 'paid' ? 'badge-success' : 'badge-warning' }}">{{ \App\Models\Enrollment::PAYMENT_STATUSES[$payment->payment_status] ?? 'À vérifier' }}</span>
                        <br><small>{{ $payment->isCurrentlyActive() ? 'Accès actif' : 'Accès inactif' }}</small>
                    </td>
                    <td class="payment-reference">
                        {{ $payment->paymentReference() ?? '—' }}<br><small>{{ ($payment->paid_at ?? $payment->created_at)?->translatedFormat('j M Y H:i') }}</small>
                    </td>
                    <td><a class="text-link" href="{{ route('admin.tests', ['payment' => $payment->id]) }}" aria-label="Tentatives liées au paiement {{ $payment->id }}">{{ $payment->attempts_count }}</a></td>
                    @if ($showRefresh)
                        <td>
                            @if ($payment->payment_status === 'pending' && $payment->paymentReference())
                                <form method="POST" action="{{ route('admin.payments.refresh', $payment) }}">
                                    @csrf
                                    <button class="button button-outline" type="submit">Vérifier</button>
                                </form>
                            @endif
                        </td>
                    @endif
                </tr>
            @empty
                <tr><td colspan="{{ $showRefresh ? 7 : 6 }}">Aucun paiement correspondant.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
