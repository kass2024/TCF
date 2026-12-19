<div class="adm-table-wrap">
    <table class="adm-table">
        <thead><tr><th>Candidat</th><th>Test</th><th>Forfait et paiement</th><th>Statut</th><th>Résultat</th><th>Début</th></tr></thead>
        <tbody>
            @forelse ($attempts as $attempt)
                @php($score = $attempt->scorePercent())
                <tr>
                    <td>
                        <div class="adm-person">
                            <span class="adm-avatar adm-avatar-sm" aria-hidden="true">{{ mb_strtoupper(mb_substr($attempt->user?->name ?? '?', 0, 1)) }}</span>
                            <span><strong>{{ $attempt->user?->name ?? 'Compte supprimé' }}</strong><small>{{ $attempt->user?->email }}</small></span>
                        </div>
                    </td>
                    <td>
                        @if ($attempt->test)
                            <a class="adm-strong-link" href="{{ route('admin.tests.editor', $attempt->test) }}">{{ $attempt->test->title }}</a>
                            <small class="adm-sub">{{ $attempt->test->skillLabel() }}</small>
                        @else
                            <span class="adm-muted">Série supprimée</span>
                        @endif
                    </td>
                    <td>
                        @if ($attempt->enrollment)
                            <strong class="adm-cell-strong">{{ $attempt->enrollment->plan?->name }}</strong>
                            @if ($attempt->enrollment->payment_provider !== null)
                                <small class="adm-sub">{{ ucfirst($attempt->enrollment->payment_provider) }} · {{ \App\Models\Enrollment::PAYMENT_STATUSES[$attempt->enrollment->payment_status] ?? 'À vérifier' }}</small>
                            @else
                                <small class="adm-sub">Accès accordé</small>
                            @endif
                        @else
                            <span class="adm-pill pill-neutral">Sans inscription</span>
                        @endif
                    </td>
                    <td>
                        @if ($attempt->isSubmitted())
                            @if ($attempt->isPendingGrading())
                                <span class="adm-pill pill-warning">En cours de correction</span>
                            @else
                                <span class="adm-pill pill-success"><span class="icon icon-check" aria-hidden="true"></span>Terminé</span>
                            @endif
                        @else
                            <span class="adm-pill pill-info"><span class="adm-dot is-live"></span>En cours</span>
                        @endif
                    </td>
                    <td>
                        @if ($attempt->isPendingGrading())
                            <details class="adm-menu" style="margin-bottom:.35rem">
                                <summary class="adm-plan-summary">Corriger l’expression</summary>
                                <form class="adm-menu-panel" method="POST" action="{{ route('admin.results.grade', $attempt) }}" style="display:grid;gap:.4rem;min-width:220px">
                                    @csrf
                                    <label>Note tâche 1 <input type="number" name="task_grades[]" min="0" max="20" required style="width:100%"></label>
                                    <label>Note tâche 2 <input type="number" name="task_grades[]" min="0" max="20" required style="width:100%"></label>
                                    <label>Note tâche 3 <input type="number" name="task_grades[]" min="0" max="20" required style="width:100%"></label>
                                    <label>Note finale /20 <input type="number" name="final_grade" min="0" max="20" style="width:100%"></label>
                                    <input type="hidden" name="grading_source" value="human">
                                    <button class="adm-btn adm-btn-primary adm-btn-sm" type="submit">Enregistrer</button>
                                </form>
                            </details>
                            <span class="adm-muted">En attente</span>
                        @elseif ($score === null)
                            <span class="adm-muted">—</span>
                        @else
                            <div class="adm-score {{ $score >= 70 ? 'is-good' : ($score >= 50 ? 'is-mid' : 'is-low') }}">
                                <span class="adm-score-bar"><span style="width: {{ $score }}%"></span></span>
                                <strong>{{ $score }} %</strong>
                            </div>
                        @endif
                    </td>
                    <td><span class="adm-date-cell">{{ $attempt->started_at?->translatedFormat('j M Y') }}<small>{{ $attempt->started_at?->format('H:i') }}</small></span></td>
                </tr>
            @empty
                <tr><td colspan="6"><div class="adm-empty"><span class="icon icon-clipboard-list" aria-hidden="true"></span><p>Aucune tentative correspondante.</p></div></td></tr>
            @endforelse
        </tbody>
    </table>
</div>
