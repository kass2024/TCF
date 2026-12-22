@extends('layouts.site')

@php($planName = request('forfait'))

@section('body-class', $slug === 'consultation-tcf-canada' ? 'figma-public-page figma-consultation' : '')

@section('content')
    @if ($slug === 'consultation-tcf-canada')
        <section class="figma-public-intro">
            <div class="container">
                @include('partials.figma-page-trail', ['label' => 'Consultation TCF Canada'])
                <h1>Réserver une consultation</h1>
                <p>Parlez-nous de votre projet et de votre date d’examen. Nous vous aidons à choisir la bonne préparation.</p>
            </div>
        </section>
    @else
        @include('partials.banner')
    @endif
    <section class="section">
        <div class="container contact-grid">
            <div class="figma-contact-form">
                <h2>{{ $slug === 'consultation-tcf-canada' ? 'Votre demande' : ($planName ? 'Réserver le forfait '.$planName : 'Envoyez-nous un message') }}</h2>
                @if (session('contact_success'))
                    <p class="section-action" role="status">Votre message a bien été envoyé. Un conseiller vous répond sous 24 h ouvrées.</p>
                @endif
                @if ($errors->any())
                    <p class="section-action" role="alert">{{ $errors->first() }}</p>
                @endif
                <form class="contact-form" method="post" action="{{ route('contact.preview', $slug) }}">
                    @csrf
                    <label>Nom <input name="name" value="{{ old('name') }}" placeholder="Votre nom complet" autocomplete="name" maxlength="100" required></label>
                    <label>Adresse e-mail <input name="email" type="email" value="{{ old('email') }}" placeholder="nom@exemple.com" autocomplete="email" maxlength="254" required></label>
                    <label class="full-width">Sujet <input name="subject" value="{{ old('subject', $planName ? 'Forfait '.$planName : ($slug === 'consultation-tcf-canada' ? 'Consultation TCF Canada' : '')) }}" maxlength="120" required></label>
                    <label class="full-width">Message <textarea name="message" rows="6" maxlength="1500" placeholder="Votre niveau actuel, votre objectif et votre date d’examen" required>{{ old('message') }}</textarea></label>
                    <div class="full-width"><button class="button" type="submit"><span class="icon icon-message-circle" aria-hidden="true"></span> Envoyer ma demande</button></div>
                </form>
            </div>
            <aside class="info-card" id="coordonnees">
                <h2>Nos contacts</h2>
                <dl>
                    <dt>Téléphone</dt><dd><a href="tel:{{ config('tcf.phone') }}">{{ config('tcf.phone') }}</a></dd>
                    <dt>E-mail</dt><dd><a href="mailto:{{ config('tcf.email') }}">{{ config('tcf.email') }}</a></dd>
                    <dt>Localisation</dt><dd>{{ config('tcf.location') }}</dd>
                    <dt>Horaires</dt><dd>12 h 00 – 22 h 00 (France, GMT+1)</dd>
                </dl>
                <div class="button-row section-action">
                    <a class="button button-outline" href="https://wa.me/{{ preg_replace('/\D/', '', config('tcf.phone')) }}" target="_blank" rel="noopener">Écrire sur WhatsApp</a>
                </div>
            </aside>
        </div>
    </section>
    @if ($slug === 'consultation-tcf-canada')
        @include('partials.figma-public-cta')
    @endif
@endsection
