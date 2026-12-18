@extends('layouts.member')

@section('content')
    <header class="member-heading">
        <div><h1>Mes résultats</h1><p>Retrouvez vos scores et reprenez vos séries en cours.</p></div>
        <a class="button button-outline" href="{{ route('member.tests') }}">Banque de tests</a>
    </header>
    @include('member.attempt-table')
    <div class="member-pagination">{{ $attempts->links() }}</div>
@endsection
