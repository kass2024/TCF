<div class="table-wrap">
    <table>
        <thead><tr><th>Candidat</th><th>Test</th><th>Forfait et paiement</th><th>Statut</th><th>Résultat</th><th>Début</th></tr></thead>
        <tbody>
            @forelse ($attempts as $attempt)
                <tr>
                    <td>{{ $attempt->user?->name }}<br><small>{{ $attempt->user?->email }}</small></td>
                    <td>{{ $attempt->test?->title }}</td>
                    <td>
                        @if ($attempt->enrollment)
                            {{ $attempt->enrollment->plan?->name }}
                            @if ($attempt->enrollment->payment_provider !== null)
                                <br><small>{{ ucfirst($attempt->enrollment->payment_provider) }} · {{ \App\Models\Enrollment::PAYMENT_STATUSES[$attempt->enrollment->payment_status] ?? 'À vérifier' }}</small>
                            @else
                                <br><small>Accès accordé</small>
                            @endif
                        @else
                            <small>Sans inscription associée</small>
                        @endif
                    </td>
                    <td>{{ $attempt->isSubmitted() ? 'Terminé' : 'En cours' }}</td>
                    <td>{{ $attempt->scorePercent() === null ? '—' : $attempt->scorePercent().' %' }}</td>
                    <td>{{ $attempt->started_at?->translatedFormat('j M Y H:i') }}</td>
                </tr>
            @empty
                <tr><td colspan="6">Aucune tentative correspondante.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
