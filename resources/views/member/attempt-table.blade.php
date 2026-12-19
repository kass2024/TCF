<div class="table-wrap member-table">
    <table>
        <thead><tr><th>Série</th><th>Date</th><th>Statut</th><th>Score</th><th>CECR / NCLC</th><th>Action</th></tr></thead>
        <tbody>
            @forelse ($attempts as $attempt)
                <tr>
                    <td>
                        <strong>{{ $attempt->test?->title ?? 'Série archivée' }}</strong>
                        @if ($attempt->section)<small>{{ $attempt->section }}</small>@endif
                    </td>
                    <td>{{ ($attempt->completed_at ?? $attempt->started_at)?->translatedFormat('j M Y') ?? '—' }}</td>
                    <td>
                        @if ($attempt->isSubmitted())
                            @if ($attempt->isPendingGrading())
                                <span class="badge badge-warning">En cours de correction</span>
                            @else
                                <span class="badge badge-success">Terminé</span>
                            @endif
                        @else
                            <span class="badge badge-warning">En cours</span>
                        @endif
                    </td>
                    <td>
                        @if ($attempt->isPendingGrading())
                            En attente
                        @elseif ($attempt->score !== null)
                            {{ $attempt->score }} / {{ $attempt->total }}
                        @else
                            —
                        @endif
                    </td>
                    <td>
                        @if ($attempt->cefr || $attempt->nclc)
                            {{ $attempt->cefr ?? '—' }} · {{ $attempt->nclc ? 'NCLC '.$attempt->nclc : '—' }}
                        @else
                            —
                        @endif
                    </td>
                    <td>
                        @if ($enrollment && $attempt->test)
                            @if ($attempt->isSubmitted())
                                <a class="text-link" href="{{ route('member.result', $attempt) }}">Voir les résultats</a>
                                @unless ($attempt->isPendingGrading())
                                    <a class="text-link" href="{{ route('member.certificate', $attempt) }}" target="_blank" rel="noopener">Attestation TEST</a>
                                @endunless
                            @else
                                <a class="text-link" href="{{ route('tests.show', $attempt->test->slug) }}">Reprendre</a>
                            @endif
                        @else
                            —
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="6">Aucune tentative enregistrée.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
