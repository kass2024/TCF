@php
    $compactPhone = preg_replace('/^\+1(\d{3})(\d{3})(\d{4})$/', '+1 $1 $2 $3', (string) config('tcf.phone'));
@endphp
<footer class="figma-compact-footer">
    <div class="container">
        <p>Une question ? <a href="https://wa.me/{{ preg_replace('/\D/', '', (string) config('tcf.phone')) }}">WhatsApp {{ $compactPhone }}</a> ou <a href="mailto:{{ config('tcf.email') }}">{{ config('tcf.email') }}</a></p>
        <nav aria-label="Informations légales">
            <a href="{{ route('page', 'politique-de-retour') }}">Politique de retour</a>
            <a href="{{ route('page', 'politique-de-confidentialite') }}"><span class="compact-label-desktop">Politique de confidentialité</span><span class="compact-label-mobile">Confidentialité</span></a>
            <a href="{{ route('page', 'mentions-legales-et-cgu') }}"><span class="compact-label-desktop">Mentions légales et CGU</span><span class="compact-label-mobile">CGU</span></a>
        </nav>
    </div>
</footer>
