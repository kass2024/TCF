<footer class="figma-compact-footer">
    <div class="container">
        <p>Une question ? <a href="{{ route('page', 'contactez-nous') }}">Contactez-nous</a> ou écrivez à <a href="mailto:{{ config('tcf.email') }}">{{ config('tcf.email') }}</a></p>
        <nav aria-label="Informations légales">
            <a href="{{ route('page', 'mentions-legales-et-cgu') }}">Conditions d’utilisation</a>
            <a href="{{ route('page', 'politique-de-confidentialite') }}">Politique de confidentialité</a>
            <a href="{{ route('page', 'politique-de-retour') }}">Politique de remboursement et d’annulation</a>
        </nav>
    </div>
</footer>
