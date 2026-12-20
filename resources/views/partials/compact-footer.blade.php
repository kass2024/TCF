<footer class="figma-compact-footer">
    <div class="container">
        <p>Une question ? <a href="{{ route('page', 'contactez-nous') }}">Contactez-nous</a> ou écrivez à <a href="mailto:{{ config('tcf.email') }}">{{ config('tcf.email') }}</a></p>
        <nav aria-label="Informations légales">
            <a href="{{ route('page', 'politique-de-retour') }}">Politique de retour</a>
            <a href="{{ route('page', 'politique-de-confidentialite') }}">Confidentialité</a>
            <a href="{{ route('page', 'mentions-legales-et-cgu') }}">CGU</a>
        </nav>
    </div>
</footer>
