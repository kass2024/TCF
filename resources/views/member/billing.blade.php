@extends('layouts.member')

@section('content')
    <header class="member-heading">
        <div><h1>Facturation et paiements</h1><p>Consultez les montants, références et statuts de vos transactions.</p></div>
        <a class="button button-outline" href="{{ route('member.plans') }}">Voir mon forfait</a>
    </header>
    @include('member.current-plan')

    <section class="member-section">
        <div class="member-section-heading"><h2>Historique des paiements</h2></div>
        <div class="table-wrap member-table">
            <table>
                <thead><tr><th>Forfait et date</th><th>Moyen</th><th>Montant</th><th>Statut</th><th>Référence</th><th>Suivi</th></tr></thead>
                <tbody>
                    @forelse ($payments as $payment)
                        <tr>
                            <td>
                                <strong>{{ $payment->plan->name }}</strong>
                                <small>{{ ($payment->paid_at ?? $payment->created_at)?->translatedFormat('j M Y') }}</small>
                                @if ($payment->previousEnrollment)<small>Mise à niveau depuis {{ $payment->previousEnrollment->plan->name }}</small>@endif
                            </td>
                            <td>{{ $payment->paymentProviderLabel() }} @if ($payment->payment_mode === 'test')<small>Mode test</small>@endif</td>
                            <td>
                                {{ \App\Models\Enrollment::formatMoney($payment->payment_amount_minor ?? $payment->amount_cents, $payment->payment_currency ?? $payment->currency) }}
                                @if ($payment->refunded_amount_minor > 0)
                                    <small>Remboursé · {{ \App\Models\Enrollment::formatMoney($payment->refunded_amount_minor, $payment->payment_currency ?? $payment->currency) }}</small>
                                @endif
                            </td>
                            <td><span class="badge {{ in_array($payment->payment_status, ['paid', 'partially_refunded'], true) ? 'badge-success' : 'badge-warning' }}">{{ \App\Models\Enrollment::PAYMENT_STATUSES[$payment->payment_status] ?? 'À vérifier' }}</span></td>
                            <td class="member-reference">{{ $payment->paymentReference() ?? '—' }}</td>
                            <td>
                                @if ($payment->payment_status === 'pending')
                                    @if ($payment->paymentReference())
                                        <form method="POST" action="{{ route('member.payments.refresh', $payment) }}">
                                            @csrf
                                            <button class="text-link" type="submit">Vérifier le paiement</button>
                                        </form>
                                    @endif
                                    @if (in_array($payment->payment_provider, ['dodo', 'stripe'], true) && $payment->paymentReference() && $payment->plan->canBePurchased($enrollment))
                                        <form method="POST" action="{{ route('member.payments.resume', $payment) }}">
                                            @csrf
                                            <button class="text-link" type="submit">Reprendre le paiement</button>
                                        </form>
                                    @elseif ($payment->payment_provider === 'mopay')
                                        <a class="text-link" href="{{ route('mopay.payment', $payment) }}">Suivre MoPay</a>
                                    @endif
                                @elseif ($payment->payment_provider === 'dodo' && $payment->provider_reference)
                                    <a class="text-link" href="{{ route('payment.success', ['payment_id' => $payment->provider_reference]) }}">Détails</a>
                                @elseif ($payment->payment_provider === 'stripe' && $payment->stripe_checkout_session_id)
                                    <a class="text-link" href="{{ route('payment.success', ['session_id' => $payment->stripe_checkout_session_id]) }}">Détails</a>
                                @elseif ($payment->payment_provider === 'mopay')
                                    <a class="text-link" href="{{ route('mopay.payment', $payment) }}">Détails</a>
                                @else
                                    —
                                @endif
                                @if ($payment->isInvoiceEligible())
                                    <a class="text-link" href="{{ route('member.invoices.preview', $payment) }}" target="_blank" rel="noopener">Aperçu</a>
                                    <a class="text-link" href="{{ route('member.invoices.download', $payment) }}">Facture PDF</a>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6">Aucun paiement enregistré.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="member-pagination">{{ $payments->links() }}</div>
    </section>
@endsection
