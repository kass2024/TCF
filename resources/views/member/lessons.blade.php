@extends('layouts.member')

@section('content')
    <header class="member-heading">
        <div><h1>Mes cours de formation</h1><p>Retrouvez votre forfait, vos cours restants et l’historique de vos leçons particulières.</p></div>
        <a class="button button-outline" href="{{ route('member.plans') }}">Voir les forfaits</a>
    </header>

    @forelse ($formationEnrollments as $courseEnrollment)
        @php($total = $lessons->totalFor($courseEnrollment))
        @php($remaining = $lessons->remainingFor($courseEnrollment))
        <section class="member-card member-section">
            <div class="member-section-heading">
                <div>
                    <h2>{{ $courseEnrollment->plan?->name }}</h2>
                    <p>Acheté le {{ ($courseEnrollment->paid_at ?? $courseEnrollment->created_at)?->translatedFormat('j F Y') }} · {{ $courseEnrollment->plan?->lesson_minutes ?? $courseEnrollment->lesson_minutes ?? 60 }} minutes par cours</p>
                </div>
                <span class="badge {{ $courseEnrollment->isExpiredPackage() ? 'badge-warning' : 'badge-success' }}">
                    {{ $courseEnrollment->isExpiredPackage() ? 'Forfait expiré' : 'Forfait actif' }}
                </span>
            </div>
            <div class="member-metrics">
                <div class="member-mini"><span>Cours achetés</span><strong>{{ $total }}</strong></div>
                <div class="member-mini"><span>Cours restants</span><strong>{{ $remaining }}</strong></div>
                <div class="member-mini"><span>Date d’expiration</span><strong>{{ $courseEnrollment->expires_at?->translatedFormat('j F Y') ?? 'Sans limite' }}</strong></div>
            </div>

            <div class="member-section-heading" style="margin-top:1.25rem"><h3>Historique des cours</h3></div>
            <div class="table-wrap member-table">
                <table>
                    <thead><tr><th>Date</th><th>Statut</th><th>Professeur</th><th>Notes</th></tr></thead>
                    <tbody>
                        @forelse ($courseEnrollment->lessonSessions as $lesson)
                            <tr>
                                <td>{{ $lesson->scheduled_at?->translatedFormat('j M Y, H:i') ?? 'Date à définir' }}</td>
                                <td><span class="badge {{ $lesson->status === 'completed' ? 'badge-success' : ($lesson->status === 'cancelled' ? 'badge-warning' : 'badge-warning') }}">{{ $lesson->statusLabel() }}</span></td>
                                <td>{{ $lesson->teacher?->name ?? '—' }}</td>
                                <td>{{ $lesson->notes ?? '—' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4">Aucun cours planifié pour le moment.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if ($courseEnrollment->isExpiredPackage())
                <p class="member-pending" style="margin-top:1rem">Ce forfait est expiré : il n’est plus possible de réserver de nouveaux cours. Choisissez un nouveau forfait pour continuer.</p>
            @endif
        </section>
    @empty
        <div class="member-card member-section"><p>Aucun forfait Formation acheté pour le moment. <a class="text-link" href="{{ route('page', 'page-formation') }}">Découvrir les formations</a></p></div>
    @endforelse
@endsection
