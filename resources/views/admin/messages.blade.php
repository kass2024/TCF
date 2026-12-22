@extends('layouts.admin')

@section('content')
    <div class="adm-page-head">
        <div>
            <h1>Messages</h1>
            <p>Demandes envoyées depuis le formulaire de contact du site.</p>
        </div>
        <span class="adm-chip"><span class="icon icon-mail" aria-hidden="true"></span>{{ number_format($messages->total(), 0, ',', ' ') }} message{{ $messages->total() > 1 ? 's' : '' }}</span>
    </div>

    <section class="adm-card adm-card-flush">
        <form method="GET" action="{{ route('admin.messages') }}" class="adm-toolbar">
            <label class="adm-search">
                <span class="icon icon-search" aria-hidden="true"></span>
                <input name="q" type="search" value="{{ $search }}" placeholder="Nom, e-mail, sujet ou message…" aria-label="Rechercher un message" autocomplete="off">
            </label>
            <button class="adm-btn adm-btn-primary" type="submit">Filtrer</button>
            @if ($search !== '')
                <a class="adm-btn adm-btn-outline" href="{{ route('admin.messages') }}">Tout afficher</a>
            @endif
        </form>

        <div class="adm-table-wrap">
            <table class="adm-table">
                <thead>
                    <tr><th>Expéditeur</th><th>Sujet</th><th>Message</th><th>Page</th><th>Reçu</th></tr>
                </thead>
                <tbody>
                    @forelse ($messages as $message)
                        <tr>
                            <td>
                                <div class="adm-person">
                                    <span class="adm-avatar adm-avatar-sm" aria-hidden="true">{{ mb_strtoupper(mb_substr($message->name, 0, 1)) }}</span>
                                    <span>
                                        <strong>{{ $message->name }}</strong>
                                        <small><a href="mailto:{{ $message->email }}">{{ $message->email }}</a></small>
                                    </span>
                                </div>
                            </td>
                            <td><strong>{{ $message->subject }}</strong></td>
                            <td><p class="adm-chat-preview">{{ $message->message }}</p></td>
                            <td><span class="adm-muted">{{ $message->slug ?: '—' }}</span></td>
                            <td>
                                <span class="adm-date-cell">{{ $message->created_at?->translatedFormat('j M Y') }}<small>{{ $message->created_at?->diffForHumans() }}</small></span>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5"><div class="adm-empty"><span class="icon icon-mail" aria-hidden="true"></span><p>Aucun message pour le moment.</p></div></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $messages->links('admin.partials.pagination') }}
    </section>
@endsection
