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

## Paiement et accès

Configurez la base MySQL et les prestataires dans `.env`, puis lancez `php artisan migrate --seed`. Lorsqu’un paiement est confirmé, le candidat a accès aux séries incluses dans son forfait jusqu’à son expiration. Le webhook Stripe, le retour du paiement et la réconciliation vérifient le paiement côté serveur. Pour la réconciliation en arrière-plan, exécutez le planificateur Laravel.

Les candidats peuvent choisir Stripe ou MoPay sur la page de leur forfait. Pour activer MoPay, configurez une passerelle HTTPS et les identifiants du prestataire dans la configuration locale. Enregistrez ensuite un numéro Mobile Money rwandais autorisé par MoPay dans **Administration → Réception MoPay**. Les nouveaux paiements utilisent ce numéro et sont facturés en RWF au taux affiché avant validation.

## Banque pCloud

Le dossier privé local `storage/app/private/pcloud-bank` contient `questions.json`, `inventory.json` et les documents sous `mirror/<fileid>`. Exécutez `php artisan tcf:import-pcloud` après les migrations. Le rapport privé conserve les positions et les références manquantes. L’option `--verify-local` exige que les tailles de tous les fichiers du dossier de sauvegarde correspondent à l’inventaire. Configurez `PCLOUD_ACCESS_TOKEN` localement pour mettre en cache au premier accès les documents encore absents du disque.

Depuis **Administration → Tests → Catalogue des tests**, ouvrez **Gérer les questions**. Préparez une révision pour éditer une série publiée, puis publiez le brouillon. Les anciennes tentatives conservent leur série d’origine.

## Accès aux séries par forfait

Dans **Administration → Tests → Catalogue des tests**, ouvrez **Accès par forfait** pour chaque série. Tout paiement confirmé avec un accès actif ouvre la totalité des séries publiées. Les restrictions par forfait concernent les accès accordés sans paiement confirmé. En sélectionnant **Forfaits cochés ci-dessous**, vous pouvez limiter l’accès à un ou plusieurs forfaits. Laissez la liste vide pour réserver la série aux administrateurs.

## Tests blancs

La banque conserve les séries existantes et ajoute six séries originales de compréhension, soit trois séries orales de 39 questions en 35 minutes et trois séries écrites de 39 questions en 60 minutes. Le format s’appuie sur la [présentation du TCF Canada par France Éducation international](https://www.france-education-international.fr/test/tcf-canada). Les documents oraux sont lus par la synthèse vocale du navigateur.

Pour générer de nouvelles séries, configurez `GEMINI_API_KEY` et, si nécessaire, `GEMINI_MODEL` dans le `.env` local. Exécutez `node --env-file=.env scripts/generate-gemini-practice.mjs --series 1 --from 4`. Relisez les documents et les corrigés avant d’importer les nouvelles séries avec `php artisan db:seed --class=GeneratedPracticeSeeder`. Les séries déjà importées conservent leurs questions et leurs corrigés.

La mise en page de l’accueil suit les captures de référence. Montserrat et Roboto sont hébergées localement, ainsi que le logo, la photo de formation et la photo de Nabil Mroussi. Les deux photographies de fond de remplacement sont créditées dans `public/licenses/photos.txt`.

## Déploiement VPS

Le serveur `66.29.135.120` exécute le projet sous `/opt/reussir-tcf-tef-canada` avec Docker Compose (Apache hôte en reverse proxy HTTPS vers `127.0.0.1:8097`).

Le script `scripts/deploy.sh` est installé sur le serveur sous `/opt/reussir-tcf-tef-canada/deploy.sh` et se charge de tout : `git fetch/reset` de la branche `project-function-analysis`, reconstruction de l'image taguée avec le SHA court, redémarrage des services, migrations et vérification de `/up`.

```bash
ssh -i ~/.ssh/tcf_vps_ed25519 root@66.29.135.120 /opt/reussir-tcf-tef-canada/deploy.sh                 # code uniquement
ssh -i ~/.ssh/tcf_vps_ed25519 root@66.29.135.120 /opt/reussir-tcf-tef-canada/deploy.sh --seed          # + TestBankSeeder
ssh -i ~/.ssh/tcf_vps_ed25519 root@66.29.135.120 /opt/reussir-tcf-tef-canada/deploy.sh --db dump.sql   # + restauration MySQL
```
