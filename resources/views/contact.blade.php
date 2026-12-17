@extends('layouts.site')

@php($planName = request('forfait'))

@section('content')
    @include('partials.banner')
    <section class="section">
        <div class="container contact-grid">
            <div>
                <h2>{{ $slug === 'consultation-tcf-canada' ? 'Réserver une consultation' : ($planName ? 'Réserver le forfait '.$planName : 'Envoyez-nous un message') }}</h2>
                @if (session('contact_preview'))
                    <p class="section-action" role="status">Votre demande est complète. Un conseiller vous répond sous 24 h ouvrées.</p>
                @endif
                @if ($errors->any())
                    <p class="section-action" role="alert">{{ $errors->first() }}</p>
                @endif
                <form class="contact-form" method="post" action="{{ route('contact.preview', $slug) }}">
                    @csrf
                    <label>Nom <input name="name" autocomplete="name" maxlength="100" required></label>
                    <label>Adresse e-mail <input name="email" type="email" autocomplete="email" maxlength="254" required></label>
                    <label class="full-width">Sujet <input name="subject" value="{{ $planName ? 'Forfait '.$planName : ($slug === 'consultation-tcf-canada' ? 'Consultation TCF Canada' : '') }}" maxlength="120" required></label>
                    <label class="full-width">Message <textarea name="message" rows="6" maxlength="1500" required></textarea></label>
                    <div class="full-width"><button class="button" type="submit"><span class="icon icon-message-circle" aria-hidden="true"></span> Envoyer ma demande</button></div>
                </form>
            </div>
            <aside class="info-card" id="coordonnees">
                <h2>Nos contacts</h2>
                <dl>
                    <dt>Téléphone</dt><dd>{{ config('tcf.phone') }}</dd>
                    <dt>E-mail</dt><dd>{{ config('tcf.email') }}</dd>
                    <dt>Localisation</dt><dd>{{ config('tcf.location') }}</dd>
                    <dt>Horaires</dt><dd>12 h 00 – 22 h 00 (France, GMT+1)</dd>
                </dl>
                <div class="button-row section-action">
                    <a class="button" href="https://wa.me/{{ preg_replace('/\D/', '', config('tcf.phone')) }}" target="_blank" rel="noopener">WhatsApp</a>
                </div>
            </aside>
        </div>
    </section>
@endsection
