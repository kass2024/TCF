<div class="table-wrap member-table">
    <table>
        <thead><tr><th>Série</th><th>Date</th><th>Statut</th><th>Score</th><th>Action</th></tr></thead>
        <tbody>
            @forelse ($attempts as $attempt)
                <tr>
                    <td><strong>{{ $attempt->test?->title ?? 'Série archivée' }}</strong></td>
                    <td>{{ $attempt->started_at?->translatedFormat('j M Y') ?? '—' }}</td>
                    <td><span class="badge {{ $attempt->isSubmitted() ? 'badge-success' : 'badge-warning' }}">{{ $attempt->isSubmitted() ? 'Terminé' : 'En cours' }}</span></td>
                    <td>{{ $attempt->scorePercent() !== null ? $attempt->scorePercent().' %' : '—' }}</td>
                    <td>
                        @if ($enrollment && $attempt->test)
                            @if ($attempt->isSubmitted())
                                <a class="text-link" href="{{ route('member.result', $attempt) }}">Voir la correction</a>
                            @else
                                <a class="text-link" href="{{ route('tests.show', $attempt->test->slug) }}">Reprendre</a>
                            @endif
                        @else
                            —
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="5">Aucune tentative enregistrée.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
