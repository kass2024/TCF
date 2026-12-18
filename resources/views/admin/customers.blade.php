@extends('layouts.admin')

@section('content')
    <div class="section-heading dash-heading">
        <h1>Clients</h1>
        <p>Retrouvez les comptes, les forfaits actifs, les paiements et les tests terminés.</p>
    </div>

    <form method="GET" action="{{ route('admin.customers') }}" class="admin-filters">
        <div class="field">
            <label for="customer-search">Rechercher un client</label>
            <input id="customer-search" name="q" type="search" value="{{ $search }}" placeholder="Nom, e-mail ou téléphone">
        </div>
        <div class="field">
            <label for="customer-access">Accès</label>
            <select id="customer-access" name="access">
                <option value="">Tous les accès</option>
                <option value="active" @selected($access === 'active')>Forfait actif</option>
                <option value="inactive" @selected($access === 'inactive')>Sans forfait actif</option>
            </select>
        </div>
        <button class="button" type="submit">Filtrer</button>
    </form>

    <div class="table-wrap">
        <table>
            <thead>
                <tr><th>Client</th><th>Forfait actif</th><th>Paiements confirmés</th><th>Tests terminés</th><th>Dernière activité</th></tr>
            </thead>
            <tbody>
                @forelse ($customers as $customer)
                    @php($enrollment = $customer->enrollments->first())
                    <tr>
                        <td>
                            <strong>{{ $customer->name }}</strong><br>
                            {{ $customer->email }}
                            @if ($customer->phone)<br><small>{{ $customer->phone }}</small>@endif
                        </td>
                        <td>
                            @if ($enrollment)
                                <span class="badge badge-success">{{ $enrollment->plan->name }}</span>
                                <br><small>{{ $enrollment->expires_at?->translatedFormat('j M Y') ?? 'Sans échéance' }}</small>
                            @else
                                <span class="badge badge-warning">Sans forfait actif</span>
                            @endif
                        </td>
                        <td>
                            <a class="text-link" href="{{ route('admin.payments', ['q' => $customer->email]) }}">{{ $customer->confirmed_payments_count }} · Voir les paiements</a>
                        </td>
                        <td>
                            <a class="text-link" href="{{ route('admin.tests', ['q' => $customer->email]) }}">{{ $customer->completed_tests_count }} · Voir les tests</a>
                        </td>
                        <td>{{ $customer->last_seen_at?->translatedFormat('j M Y à H:i') ?? 'Aucune connexion' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5">Aucun client ne correspond à la recherche.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $customers->links() }}
@endsection
