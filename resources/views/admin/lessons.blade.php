@extends('layouts.admin')

@section('content')
    <div class="adm-page-head">
        <div>
            <h1>Cours de formation</h1>
            <p>Planifiez les cours particuliers, marquez-les terminés pour déduire automatiquement un cours du solde, ou gérez les annulations et reports.</p>
        </div>
        <a class="adm-btn adm-btn-outline" href="{{ route('admin.formation-plans.index') }}"><span class="icon icon-graduation-cap" aria-hidden="true"></span>Forfaits Formation</a>
    </div>

    <div class="adm-plan-groups">
        @forelse ($enrollments as $enrollment)
            @php($remaining = $lessons->remainingFor($enrollment))
            @php($total = $lessons->totalFor($enrollment))
            @php($canBook = $lessons->canBook($enrollment))
            <section class="adm-card" data-reveal>
                <header class="adm-card-head">
                    <div>
                        <h2>{{ $enrollment->user?->name }} — {{ $enrollment->plan?->name }}</h2>
                        <p>{{ $enrollment->user?->email }} · {{ $remaining }} cours restant{{ $remaining > 1 ? 's' : '' }} sur {{ $total }} · valable jusqu’au {{ $enrollment->expires_at?->translatedFormat('j F Y') ?? 'sans limite' }}</p>
                    </div>
                    <span class="adm-pill {{ $enrollment->isExpiredPackage() ? 'pill-danger' : ($canBook ? 'pill-success' : 'pill-warning') }}">
                        {{ $enrollment->isExpiredPackage() ? 'Forfait expiré' : ($canBook ? 'Réservation ouverte' : 'Indisponible') }}
                    </span>
                </header>

                @if ($canBook)
                    <form method="POST" action="{{ route('admin.lessons.store', $enrollment) }}" class="adm-toolbar" style="border-top:1px solid var(--border)">
                        @csrf
                        <div class="adm-field">
                            <label>Date et heure du cours</label>
                            <input type="datetime-local" name="scheduled_at" value="{{ old('scheduled_at') }}">
                        </div>
                        <div class="adm-field">
                            <label>Professeur</label>
                            <select name="teacher_id">
                                <option value="">— Aucun —</option>
                                @foreach ($teachers as $teacher)
                                    <option value="{{ $teacher->id }}" @selected((int) old('teacher_id') === $teacher->id)>{{ $teacher->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="adm-field" style="flex:1 1 14rem">
                            <label>Notes</label>
                            <input type="text" name="notes" maxlength="2000" placeholder="Objectif du cours…">
                        </div>
                        <button class="adm-btn adm-btn-primary" type="submit"><span class="icon icon-plus" aria-hidden="true"></span>Planifier un cours</button>
                    </form>
                @elseif ($enrollment->isExpiredPackage())
                    <p class="adm-filter-note"><span class="icon icon-circle-alert" aria-hidden="true"></span>Forfait expiré : aucune nouvelle réservation n’est autorisée.</p>
                @elseif ($remaining <= 0)
                    <p class="adm-filter-note"><span class="icon icon-circle-alert" aria-hidden="true"></span>Tous les cours de ce forfait ont été utilisés.</p>
                @endif

                <div class="adm-table-wrap" style="margin-top:1rem">
                    <table class="adm-table">
                        <thead><tr><th>Date</th><th>Statut</th><th>Professeur</th><th>Notes</th><th>Actions</th></tr></thead>
                        <tbody>
                            @forelse ($enrollment->lessonSessions as $lesson)
                                <tr>
                                    <td>{{ $lesson->scheduled_at?->translatedFormat('j M Y, H:i') ?? '—' }}</td>
                                    <td><span class="adm-pill {{ $lesson->status === 'completed' ? 'pill-success' : ($lesson->status === 'cancelled' ? 'pill-danger' : 'pill-warning') }}">{{ $lesson->statusLabel() }}</span></td>
                                    <td>{{ $lesson->teacher?->name ?? '—' }}</td>
                                    <td>{{ $lesson->notes ?? '—' }}</td>
                                    <td>
                                        @if ($lesson->status !== 'completed' && $lesson->status !== 'cancelled')
                                            <form method="POST" action="{{ route('admin.lessons.complete', $lesson) }}" style="display:inline">
                                                @csrf
                                                <button class="adm-btn adm-btn-primary adm-btn-sm" type="submit">Marquer terminé</button>
                                            </form>
                                            <details class="adm-menu" style="display:inline-block">
                                                <summary class="adm-plan-summary">Reporter</summary>
                                                <form class="adm-menu-panel" method="POST" action="{{ route('admin.lessons.reschedule', $lesson) }}" style="display:grid;gap:.4rem;min-width:220px">
                                                    @csrf
                                                    <label>Nouvelle date <input type="datetime-local" name="scheduled_at" required></label>
                                                    <label>Note <input type="text" name="notes"></label>
                                                    <button class="adm-btn adm-btn-primary adm-btn-sm" type="submit">Enregistrer</button>
                                                </form>
                                            </details>
                                            <form method="POST" action="{{ route('admin.lessons.cancel', $lesson) }}" style="display:inline">
                                                @csrf
                                                <button class="adm-btn adm-btn-outline adm-btn-sm" type="submit">Annuler</button>
                                            </form>
                                        @else
                                            <span class="adm-muted">—</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="5"><div class="adm-empty"><p>Aucun cours planifié pour ce client.</p></div></td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>
        @empty
            <div class="adm-empty adm-empty-lg"><span class="icon icon-calendar-check" aria-hidden="true"></span><p>Aucun forfait Formation payé pour le moment.</p></div>
        @endforelse
    </div>
@endsection
