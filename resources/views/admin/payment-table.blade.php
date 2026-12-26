@php
    $statusTone = ['paid' => 'pill-success', 'pending' => 'pill-warning', 'failed' => 'pill-danger', 'cancelled' => 'pill-neutral', 'refunded' => 'pill-danger', 'partially_refunded' => 'pill-warning'];
@endphp
<div class="adm-table-wrap">
    <table class="adm-table">
        <thead>
            <tr><th>Client et forfait</th><th>Prestataire</th><th>Montant</th><th>Statut</th><th>Référence</th><th class="is-num">Tests</th>@if ($showRefresh)<th class="is-actions"><span class="sr-only">Actions</span></th>@endif</tr>
        </thead>
        <tbody>
            @forelse ($payments as $payment)
                <tr>
                    <td>
                        <div class="adm-person">
                            <span class="adm-avatar adm-avatar-sm" aria-hidden="true">{{ mb_strtoupper(mb_substr($payment->user?->name ?? '?', 0, 1)) }}</span>
                            <span><strong>{{ $payment->user?->name ?? 'Compte supprimé' }}</strong><small>{{ $payment->user?->email }} · {{ $payment->plan?->name }}</small></span>
                        </div>
                    </td>
                    <td>
                        <span class="adm-provider is-{{ in_array($payment->payment_provider, ['dodo', 'mopay'], true) ? $payment->payment_provider : 'stripe' }}">{{ $payment->paymentProviderLabel() }}</span>
                        <small class="adm-sub">{{ ['live' => 'Réel', 'test' => 'Test'][$payment->payment_mode] ?? 'Historique' }}
                            @if ($payment->payment_provider === 'mopay' && isset($payment->metadata['mopay_receiver'])) · ••••{{ substr($payment->metadata['mopay_receiver'], -4) }} @endif
                        </small>
                    </td>
                    <td>
                        <strong class="adm-amount">{{ \App\Models\Enrollment::formatMoney($payment->payment_amount_minor ?? $payment->amount_cents, $payment->payment_currency ?? $payment->currency) }}</strong>
                        @if ($payment->refunded_amount_minor > 0)
                            <small class="adm-sub is-red">Remboursé {{ \App\Models\Enrollment::formatMoney($payment->refunded_amount_minor, $payment->payment_currency) }}</small>
                        @endif
                    </td>
                    <td>
                        <span class="adm-pill {{ $statusTone[$payment->payment_status] ?? 'pill-neutral' }}">{{ \App\Models\Enrollment::PAYMENT_STATUSES[$payment->payment_status] ?? 'À vérifier' }}</span>
                        <small class="adm-sub"><span class="adm-dot {{ $payment->isCurrentlyActive() ? 'is-on' : '' }}"></span>{{ $payment->isCurrentlyActive() ? 'Accès actif' : 'Accès inactif' }}</small>
                    </td>
                    <td class="adm-ref">
                        @if ($payment->paymentReference())
                            <button type="button" class="adm-copy" data-copy="{{ $payment->paymentReference() }}" title="Copier la référence">
                                <code>{{ \Illuminate\Support\Str::limit($payment->paymentReference(), 26) }}</code><span class="icon icon-copy" aria-hidden="true"></span>
                            </button>
                        @else
                            <span class="adm-muted">—</span>
                        @endif
                        <small class="adm-sub">{{ ($payment->paid_at ?? $payment->created_at)?->translatedFormat('j M Y · H:i') }}</small>
                    </td>
                    <td class="is-num"><a class="adm-count-link" href="{{ route('admin.tests', ['payment' => $payment->id]) }}" aria-label="Tentatives liées au paiement {{ $payment->id }}">{{ $payment->attempts_count }}</a></td>
                    @if ($showRefresh)
                        <td class="is-actions">
                            @if ($payment->payment_status === 'pending' && $payment->paymentReference())
                                <form method="POST" action="{{ route('admin.payments.refresh', $payment) }}">
                                    @csrf
                                    <button class="adm-btn adm-btn-sm adm-btn-outline" type="submit"><span class="icon icon-refresh-cw" aria-hidden="true"></span>Vérifier</button>
                                </form>
                            @endif
                            @if ($payment->isInvoiceEligible())
                                <div class="adm-row-actions">
                                    <a class="adm-btn adm-btn-sm adm-btn-outline" href="{{ route('admin.invoices.preview', $payment) }}" target="_blank" rel="noopener"><span class="icon icon-eye" aria-hidden="true"></span>Aperçu</a>
                                    <a class="adm-btn adm-btn-sm adm-btn-outline" href="{{ route('admin.invoices.download', $payment) }}"><span class="icon icon-receipt-text" aria-hidden="true"></span>Facture PDF</a>
                                    <form method="POST" action="{{ route('admin.invoices.email', $payment) }}">
                                        @csrf
                                        <button class="adm-btn adm-btn-sm adm-btn-ghost" type="submit" title="Envoyer la facture par e-mail"><span class="icon icon-send" aria-hidden="true"></span>Envoyer</button>
                                    </form>
                                </div>
                            @endif
                        </td>
                    @endif
                </tr>
            @empty
                <tr><td colspan="{{ $showRefresh ? 7 : 6 }}"><div class="adm-empty"><span class="icon icon-receipt-text" aria-hidden="true"></span><p>Aucun paiement correspondant.</p></div></td></tr>
            @endforelse
        </tbody>
    </table>
</div>
