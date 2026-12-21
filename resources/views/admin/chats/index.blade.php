@extends('layouts.admin')

@section('content')
    <div class="adm-page-head">
        <div>
            <h1>Discussions IA</h1>
            <p>Consultez les échanges entre les visiteurs et l’assistant, puis supprimez les conversations indésirables.</p>
        </div>
        <span class="adm-chip"><span class="icon icon-message-circle" aria-hidden="true"></span>{{ number_format($conversations->total(), 0, ',', ' ') }} discussion{{ $conversations->total() > 1 ? 's' : '' }}</span>
    </div>

    <section class="adm-card adm-card-flush">
        <form method="GET" action="{{ route('admin.chats.index') }}" class="adm-toolbar">
            <label class="adm-search">
                <span class="icon icon-search" aria-hidden="true"></span>
                <input name="q" type="search" value="{{ $search }}" placeholder="Client, page ou message…" aria-label="Rechercher une discussion" autocomplete="off">
            </label>
            <button class="adm-btn adm-btn-primary" type="submit">Filtrer</button>
            @if ($search !== '')
                <a class="adm-btn adm-btn-outline" href="{{ route('admin.chats.index') }}">Tout afficher</a>
            @endif
        </form>

        <div class="adm-table-wrap">
            <table class="adm-table">
                <thead>
                    <tr><th>Discussion</th><th>Client</th><th>Page</th><th class="is-num">Messages</th><th>Dernier message</th><th>Activité</th><th class="is-actions"><span class="sr-only">Actions</span></th></tr>
                </thead>
                <tbody>
                    @forelse ($conversations as $conversation)
                        <tr>
                            <td>
                                <a class="adm-link" href="{{ route('admin.chats.show', $conversation) }}"><strong>{{ \Illuminate\Support\Str::limit($conversation->title ?? 'Discussion sans titre', 70) }}</strong></a>
                            </td>
                            <td>
                                <div class="adm-person">
                                    <span class="adm-avatar adm-avatar-sm" aria-hidden="true">{{ mb_strtoupper(mb_substr($conversation->displayName(), 0, 1)) }}</span>
                                    <span>
                                        <strong>{{ $conversation->displayName() }}</strong>
                                        <small>{{ $conversation->displayEmail() ?? 'Visiteur non connecté' }}</small>
                                    </span>
                                </div>
                            </td>
                            <td><span class="adm-muted">{{ $conversation->page ?: '—' }}</span></td>
                            <td class="is-num"><span class="adm-pill pill-neutral">{{ $conversation->messages_count }}</span></td>
                            <td>
                                @if ($conversation->latestMessage)
                                    <p class="adm-chat-preview">{{ $conversation->latestMessage->content }}</p>
                                    <small class="adm-sub">{{ $conversation->latestMessage->role === 'user' ? 'Client' : 'Assistant' }}</small>
                                @else
                                    <span class="adm-muted">—</span>
                                @endif
                            </td>
                            <td>
                                <span class="adm-date-cell">{{ ($conversation->last_message_at ?? $conversation->updated_at)?->translatedFormat('j M Y') }}<small>{{ ($conversation->last_message_at ?? $conversation->updated_at)?->diffForHumans() }}</small></span>
                            </td>
                            <td class="is-actions">
                                <div class="adm-chat-actions">
                                    <a class="adm-btn adm-btn-sm adm-btn-outline" href="{{ route('admin.chats.show', $conversation) }}">Voir</a>
                                    <form method="POST" action="{{ route('admin.chats.destroy', $conversation) }}" onsubmit="return confirm('Supprimer cette discussion et tous ses messages ?');">
                                        @csrf
                                        @method('DELETE')
                                        <button class="adm-btn adm-btn-sm adm-btn-danger" type="submit">Supprimer</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7"><div class="adm-empty"><span class="icon icon-message-circle" aria-hidden="true"></span><p>Aucune discussion pour le moment.</p></div></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $conversations->links('admin.partials.pagination') }}
    </section>
@endsection
