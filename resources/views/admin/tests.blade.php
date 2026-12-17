@extends('layouts.site')

@section('content')
    <section class="section admin-section"><div class="container">
        @include('admin.nav')
        <div class="section-heading dash-heading">
            <h1>Suivi des tests</h1>
            <p>Consultez les tentatives et retrouvez le forfait qui a autorisé chaque passage.</p>
        </div>
        <form method="GET" action="{{ route('admin.tests') }}" class="admin-filters">
            <div class="field"><label for="q">Candidat</label><input id="q" name="q" type="search" value="{{ $search }}" placeholder="Nom ou e-mail"></div>
            <div class="field"><label for="test">Test</label><select id="test" name="test">
                <option value="">Tous</option>
                @foreach ($tests as $test)
                    <option value="{{ $test->id }}" @selected($testId === $test->id)>{{ $test->title }}</option>
                @endforeach
            </select></div>
            <div class="field"><label for="plan">Forfait</label><select id="plan" name="plan">
                <option value="">Tous</option>
                @foreach ($plans as $plan)
                    <option value="{{ $plan->id }}" @selected($planId === $plan->id)>{{ $plan->name }}</option>
                @endforeach
            </select></div>
            <div class="field"><label for="status">Statut</label><select id="status" name="status">
                <option value="">Tous</option><option value="in_progress" @selected($status === 'in_progress')>En cours</option><option value="submitted" @selected($status === 'submitted')>Terminé</option>
            </select></div>
            @if ($paymentId > 0)<input type="hidden" name="payment" value="{{ $paymentId }}">@endif
            <button class="button" type="submit">Filtrer</button>
        </form>
        @if ($paymentId > 0)
            <p>Filtre actif · paiement {{ $paymentId }} <a class="text-link" href="{{ route('admin.tests') }}">Tout afficher</a></p>
        @endif
        @include('admin.attempt-table')
        {{ $attempts->links() }}

        <div class="section-heading dash-heading"><h2>Catalogue des tests</h2></div>
        <div class="table-wrap"><table>
            <thead><tr><th>Test</th><th>Épreuve</th><th>Questions</th><th>Tentatives</th><th>Publication</th></tr></thead>
            <tbody>
                @forelse ($catalog as $test)
                    <tr><td>{{ $test->title }}</td><td>{{ $test->skill }}</td><td>{{ $test->questions_count }}</td>
                        <td><a class="text-link" href="{{ route('admin.tests', ['test' => $test->id]) }}">{{ $test->attempts_count }}</a></td>
                        <td>{{ $test->published ? 'Publié' : 'Brouillon' }}</td></tr>
                @empty
                    <tr><td colspan="5">Aucun test disponible.</td></tr>
                @endforelse
            </tbody>
        </table></div>
        {{ $catalog->links() }}
    </div></section>
@endsection
