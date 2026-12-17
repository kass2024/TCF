@extends('layouts.site')

@section('content')
    @include('partials.banner', ['intro' => 'Vos tests, vos sujets et vos corrections réunis dans un seul espace.'])
    <section class="section">
        <div class="container article-body">
            <p>L’espace membre est ouvert aux candidats inscrits à un forfait. Il donne accès aux séries d’entraînement, aux sujets d’expression du mois et aux corrections réalisées par les formateurs.</p>

            <h2>Comment obtenir votre accès</h2>
            <ol>
                <li>Choisissez le forfait adapté à votre projet et à votre niveau.</li>
                <li>Confirmez votre inscription avec un conseiller par téléphone, WhatsApp ou e-mail.</li>
                <li>Recevez vos identifiants et commencez votre préparation.</li>
            </ol>

            <h2>Ce que contient votre espace</h2>
            <ul>
                <li>Les tests de compréhension écrite et orale au format officiel.</li>
                <li>Les sujets d’expression écrite et orale classés par mois.</li>
                <li>Les corrections détaillées et les conseils des formateurs.</li>
                <li>Le simulateur d’expression avec deux passages par test.</li>
            </ul>

            <div class="button-row section-action">
                <a class="button" href="{{ route('page', 'page-formation') }}#formations">Choisir un forfait</a>
                <a class="button button-outline" href="{{ route('page', 'contactez-nous') }}">Contacter un conseiller</a>
            </div>
            <p class="section-action">Vous avez déjà un accès et rencontrez un problème de connexion ? Écrivez à <a href="mailto:{{ config('tcf.email') }}">{{ config('tcf.email') }}</a> pour réinitialiser vos identifiants.</p>
        </div>
    </section>
@endsection
