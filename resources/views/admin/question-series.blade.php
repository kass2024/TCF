@extends('layouts.admin')

@section('content')
    <div class="admin-page-heading">
        <div>
            <h1>{{ $title }}</h1>
            @if ($test)
                <p>{{ $test->skillLabel() }} · {{ $test->duration_minutes }} min · {{ $test->published ? 'En ligne' : 'Hors ligne' }}
                    @if ($test->pcloud_quiz_id) · pCloud {{ $test->pcloud_quiz_id }} @endif
                </p>
            @endif
        </div>
        <a class="text-link" href="{{ route('admin.tests') }}#catalogue">Retour au catalogue</a>
    </div>

    @if (! $test)
        <section class="admin-panel">
            <form class="admin-settings-form" method="POST" action="{{ route('admin.tests.create') }}">
                @csrf
                <div class="field"><label for="title">Titre</label><input id="title" name="title" value="{{ old('title') }}" maxlength="180" required></div>
                <div class="field"><label for="skill">Épreuve</label><select id="skill" name="skill">
                    <option value="reading" @selected(old('skill') === 'reading')>Compréhension écrite</option>
                    <option value="listening" @selected(old('skill') === 'listening')>Compréhension orale</option>
                </select></div>
                <div class="field"><label for="duration">Durée (minutes)</label><input id="duration" type="number" name="duration_minutes" min="1" max="180" value="{{ old('duration_minutes', 60) }}" required></div>
                <button class="button" type="submit">Créer le brouillon</button>
            </form>
        </section>
    @else
        <section class="admin-panel">
            <div class="admin-panel-heading admin-panel-heading-split">
                <h2>Questions <span class="badge badge-success">{{ $questions->total() }}</span></h2>
                <div class="button-row">
                    @if ($editable)
                        <a class="button button-outline" href="{{ route('admin.questions.create', $test) }}">Ajouter une question</a>
                        <form method="POST" action="{{ route('admin.tests.publish', $test) }}">
                            @csrf
                            <button class="button" type="submit">Publier la série</button>
                        </form>
                    @elseif ($test->published)
                        <form method="POST" action="{{ route('admin.tests.revise', $test) }}">
                            @csrf
                            <button class="button" type="submit">Préparer une révision</button>
                        </form>
                    @endif
                </div>
            </div>
            @if ($test->published)
                <p>Les révisions permettent de modifier les questions sans changer les tentatives déjà enregistrées.</p>
            @elseif (! $editable)
                <p>Cette version reste consultable pour l’historique des tentatives.</p>
            @endif
            <div class="table-wrap">
                <table>
                    <thead><tr><th>Nº</th><th>Énoncé</th><th>Médias</th><th>État</th><th></th></tr></thead>
                    <tbody>
                        @forelse ($questions as $question)
                            <tr>
                                <td>{{ $question->position }}</td>
                                <td>{{ str($question->prompt)->limit(120) }}</td>
                                <td>{{ collect(['Image' => $question->image, 'Audio' => $question->audio ?: $question->audio_script])->filter()->keys()->join(' · ') ?: '—' }}</td>
                                <td>{{ $question->available ? 'Disponible' : 'À compléter' }}</td>
                                <td><a class="text-link" href="{{ route('admin.questions.edit', [$test, $question]) }}">{{ $editable ? 'Modifier' : 'Consulter' }}</a></td>
                            </tr>
                        @empty
                            <tr><td colspan="5">Aucune question.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            {{ $questions->links() }}
        </section>
    @endif
@endsection
