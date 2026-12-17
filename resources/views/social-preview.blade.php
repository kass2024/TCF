@extends('layouts.site')

@section('content')
    @include('partials.banner')
    <section class="section">
        <div class="container article-body">
            <p>Les comptes de réseaux sociaux ne sont pas reliés à cet aperçu local.</p>
            <ul class="section-action">
                <li id="facebook">Facebook</li>
                <li id="instagram">Instagram</li>
                <li id="youtube">YouTube</li>
            </ul>
            <div class="section-action"><a class="button button-outline" href="{{ route('page', 'contactez-nous') }}">Contacter l’équipe</a></div>
        </div>
    </section>
@endsection
