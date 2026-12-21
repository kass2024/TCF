@extends('layouts.admin')

@section('content')
    <div class="adm-page-head">
        <div>
            <a class="adm-link" href="{{ route('admin.chats.index') }}"><span class="icon icon-arrow-left" aria-hidden="true"></span> Retour aux discussions</a>
            <h1>{{ $conversation->title ?? 'Discussion sans titre' }}</h1>
            <p>
                {{ $conversation->displayName() }}@if ($conversation->displayEmail()) · {{ $conversation->displayEmail() }}@endif
                · {{ $conversation->messages->count() }} message{{ $conversation->messages->count() > 1 ? 's' : '' }}
                @if ($conversation->page) · page : {{ $conversation->page }}@endif
            </p>
        </div>
        <form method="POST" action="{{ route('admin.chats.destroy', $conversation) }}" onsubmit="return confirm('Supprimer cette discussion et tous ses messages ?');">
            @csrf
            @method('DELETE')
            <button class="adm-btn adm-btn-danger" type="submit"><span class="icon icon-trash-2" aria-hidden="true"></span>Supprimer la discussion</button>
        </form>
    </div>

    <section class="adm-card adm-card-flush">
        <div class="adm-chat-thread">
            @forelse ($conversation->messages as $message)
                <article class="adm-chat-message is-{{ $message->role === 'user' ? 'user' : 'assistant' }}">
                    <div class="adm-chat-bubble">{!! nl2br(e($message->content)) !!}</div>
                    <div class="adm-chat-message-meta">
                        <span>{{ $message->role === 'user' ? ($conversation->displayName()) : 'Assistant IA' }}</span>
                        <span>·</span>
                        <time datetime="{{ $message->created_at?->toIso8601String() }}">{{ $message->created_at?->translatedFormat('j M Y, H:i') }}</time>
                        <form method="POST" action="{{ route('admin.chats.messages.destroy', [$conversation, $message]) }}" onsubmit="return confirm('Supprimer ce message ?');">
                            @csrf
                            @method('DELETE')
                            <button class="adm-chat-message-delete" type="submit">Supprimer</button>
                        </form>
                    </div>
                </article>
            @empty
                <div class="adm-empty"><span class="icon icon-message-circle" aria-hidden="true"></span><p>Cette discussion ne contient plus de message.</p></div>
            @endforelse
        </div>
    </section>
@endsection
