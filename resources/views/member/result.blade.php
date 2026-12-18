@extends('layouts.member')

@section('content')
    <header class="member-heading">
        <div><h1>Correction</h1><p>{{ $result['test']['title'] }} · {{ $result['score'] }} / {{ $result['total'] }}</p></div>
        <a class="button button-outline" href="{{ route('member.results') }}">Retour aux résultats</a>
    </header>
    <ol class="member-review">
        @foreach ($result['questions'] as $question)
            <li class="member-card">
                <h2>Question {{ $question['position'] }}</h2>
                <p>{{ $question['prompt'] }}</p>
                <p><strong>Bonne réponse</strong> · {{ $question['correct_label'] }} {{ $question['correct_text'] }}</p>
                @if ($question['explanation'])<p>{{ $question['explanation'] }}</p>@endif
            </li>
        @endforeach
    </ol>
@endsection
