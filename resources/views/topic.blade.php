@extends('layouts.site')

@php($topic = config('topics.'.$month['path']))
@php($guide = config('library.practice.'.$month['skill']))

@section('content')
    @include('partials.banner')
    <section class="section">
        <div class="container article-body">
            @if ($topic)
                <p class="notice">{{ $topic['note'] }}</p>
                @foreach ($topic['combinations'] ?? [] as $combination)
                    <article class="task-card">
                        <h2>{{ $combination['label'] }}</h2>
                        @foreach ($combination['tasks'] as $task)
                            <div class="task">
                                <h3>{{ $task['title'] }} <span class="task-limit">{{ $task['limit'] }}</span></h3>
                                @isset($task['topic'])
                                    <p class="task-topic">{{ $task['topic'] }}</p>
                                @endisset
                                <p>{{ $task['prompt'] }}</p>
                                @foreach ($task['documents'] ?? [] as $document)
                                    <blockquote class="task-document">
                                        <span>{{ $document['label'] }} — {{ $document['author'] }}</span>
                                        <p>{{ $document['text'] }}</p>
                                    </blockquote>
                                @endforeach
                            </div>
                        @endforeach
                    </article>
                @endforeach
                @foreach ($topic['parts'] ?? [] as $part)
                    <article class="task-card">
                        <h2>{{ $part['label'] }}</h2>
                        <ol class="subject-list">
                            @foreach ($part['subjects'] as $subject)
                                <li>{{ $subject }}</li>
                            @endforeach
                        </ol>
                    </article>
                @endforeach
            @else
                <p>Ce mois est conservé dans les archives. Voici le format des trois tâches pour continuer à vous entraîner.</p>
                @foreach ($guide['tips'] as [$heading, $text])
                    <h2>{{ $heading }}</h2>
                    <p>{{ $text }}</p>
                @endforeach
            @endif
            <div class="button-row section-action">
                <a class="button" href="{{ route('page', [$month['archive'], 'annee' => $month['year']]) }}">Retour aux sujets de {{ $month['year'] }}</a>
                <a class="button button-outline" href="{{ route('simulator') }}">Essayer le simulateur</a>
            </div>
        </div>
    </section>
@endsection
