# Réussir TCF Canada

Frontend public en français, construit avec Laravel 12, Blade, Tailwind CSS 4, Alpine.js et Vite.

## Démarrer en local

Sur cette machine, les dépendances PHP et les ressources compilées sont déjà installées. Depuis le dossier du projet, lancez PowerShell et exécutez la commande suivante.

```powershell
& 'C:\xampp\php\php.exe' artisan serve --host=127.0.0.1 --port=8013
```

Ouvrez [http://127.0.0.1:8013](http://127.0.0.1:8013).

Sur un nouvel environnement, installez d’abord les dépendances avec `composer install` et `npm ci`, copiez `.env.example` vers `.env`, puis lancez `php artisan key:generate` et `npm run build`. Apache doit utiliser le dossier `public` comme racine du site.

## Modifier le site

- `resources/views` contient les pages et composants Blade.
- `resources/css/app.css` contient les styles communs. `resources/css/home.css` contient la mise en page de l’accueil et des forfaits.
- `resources/js/app.js` contient le menu mobile, le compteur de mots du simulateur et la correction du test de compréhension écrite.
- `config/tcf.php` contient les liens de navigation et les forfaits.
- `config/library.php` contient les archives, les guides et la liste des articles.
- `config/content.php` contient le programme de formation, les méthodologies et les pages juridiques.
- `config/posts.php` contient le texte des articles du blog.
- `config/topics.php` contient les sujets mensuels d’expression écrite et orale.
- `config/listening-tests.php` contient les trois séries de compréhension orale (10 questions chacune) et leurs corrigés.

Les pages, ressources et formulaires de la prévisualisation sont locaux. Sur la page Compréhension orale, les trois séries s’ouvrent désormais dans le site (`/comprehension-orale-test-1` à `-3`) : chaque série propose un navigateur de questions, une limite de temps, une seule écoute par document, un choix unique par question puis un corrigé détaillé. Les documents sonores sont lus par la synthèse vocale du navigateur, faute de fichiers audio dans le dépôt. Les ancres de préparation et les forfaits restent locaux. Le formulaire de contact valide la saisie sans envoyer de message. Les forfaits affichent un récapitulatif sans paiement. Les pages de contenu sont complètes : programme de formation, méthodologies, sujets du mois, articles et pages juridiques. Le frontend fonctionne sans base de données.

La mise en page de l’accueil suit les captures de référence. Montserrat et Roboto sont hébergées localement, ainsi que le logo, la photo de formation et la photo de Nabil Mroussi. Les deux photographies de fond de remplacement sont créditées dans `public/licenses/photos.txt`.
