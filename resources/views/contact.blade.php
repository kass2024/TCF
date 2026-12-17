@extends('layouts.site')

@section('content')
    @include('partials.banner')
    <section class="section">
        <div class="container contact-grid">
            <div>
                <h2>{{ $slug === 'consultation-tcf-canada' ? 'Réserver une consultation' : 'Envoyez-nous un message' }}</h2>
                @if (session('contact_preview'))
                    <p class="section-action" role="status">Formulaire vérifié. Aucun message n’a été envoyé.</p>
                @endif
                @if ($errors->any())
                    <p class="section-action" role="alert">{{ $errors->first() }}</p>
                @endif
                <form class="contact-form" method="post" action="{{ route('contact.preview', $slug) }}">
                    @csrf
                    <label>Nom <input name="name" autocomplete="name" maxlength="100" required></label>
                    <label>Adresse e-mail <input name="email" type="email" autocomplete="email" maxlength="254" required></label>
                    <label class="full-width">Sujet <input name="subject" value="{{ $slug === 'consultation-tcf-canada' ? 'Consultation TCF Canada' : '' }}" maxlength="120" required></label>
                    <label class="full-width">Message <textarea name="message" rows="6" maxlength="1500" required></textarea></label>
                    <div class="full-width"><button class="button" type="submit"><span class="icon icon-message-circle" aria-hidden="true"></span> Vérifier le formulaire</button></div>
                </form>
            </div>
            <aside class="info-card" id="coordonnees">
                <h2>Nos contacts</h2>
                <dl>
                    <dt>Téléphone</dt><dd>{{ config('tcf.phone') }}</dd>
                    <dt>E-mail</dt><dd>info@reussir-tcfcanada.com</dd>
                    <dt>Horaires</dt><dd>12 h 00 – 22 h 00</dd>
                </dl>
            </aside>
        </div>
    </section>
@endsection
