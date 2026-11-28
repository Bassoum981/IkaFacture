# IkaFacture

IkaFacture est une application Laravel de génération de factures PDF en FCFA. On saisit ses coordonnées, celles du client et les prestations (quantités décimales acceptées), puis une TVA, une remise, une échéance, des conditions de règlement et des notes. L'aperçu se met à jour en direct et le PDF téléchargé lui est identique, montant en toutes lettres compris.

Une facture peut être créée sans compte : le brouillon et les coordonnées de l'émetteur sont conservés dans le navigateur. Après le téléchargement, l'utilisateur peut créer un compte pour rattacher cette facture à son espace, où il suit les paiements (payée, en attente, en retard), filtre et duplique ses factures.

## Prérequis

- PHP 8.3 ou supérieur
- Composer
- Node.js et npm
- SQLite (ou une base compatible Laravel)

## Installation

```bash
git clone <url-du-depot>
cd IkaFacture
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
```

Configurez `DB_CONNECTION` et `DB_DATABASE` dans `.env`, puis exécutez :

```bash
php artisan migrate
npm install
npm run build
```

## Utilisation

Lancez l'application avec :

```bash
php artisan serve
```

Ouvrez ensuite `http://127.0.0.1:8000`. Remplissez le formulaire, ajoutez les lignes de prestation et téléchargez le PDF. Le numéro de facture suit le format `FAC-AAAA-NNNN` et est protégé contre les collisions concurrentes par une séquence annuelle et une contrainte unique.

Le tableau de bord `/tableau-de-bord` affiche les montants facturés, encaissés et restant à encaisser. On peut y filtrer et rechercher ses factures, les marquer comme payées, les dupliquer et régénérer leur PDF. Un compte peut aussi être créé directement sur `/inscription`.

La page d’accueil explique le service sur `/`. L’éditeur est disponible sur `/creer-facture`. Les pages ont des métadonnées SEO, des balises Open Graph et une URL canonique, et suivent le thème clair ou sombre du système, avec un choix manuel possible. Les routes publiques sont exposées dans `/sitemap.xml`; `/robots.txt` autorise l’indexation en production et la bloque dans les autres environnements.

## Déploiement Docker

L’image Docker est construite en deux étapes : Node compile les assets Vite, puis l’image finale contient Laravel avec Apache et PHP. MySQL reste un service externe : renseignez son hôte, son port, sa base, son utilisateur et son mot de passe via les variables `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME` et `DB_PASSWORD`.

```bash
docker build -t ikafacture .
docker run --rm -p 8080:80 --env-file .env ikafacture
```

Avant le démarrage, configurez au minimum `APP_KEY`, `APP_ENV=production`, `APP_DEBUG=false`, `DB_CONNECTION=mysql` et les paramètres de connexion MySQL. Exécutez les migrations depuis le conteneur ou votre pipeline de déploiement :

```bash
docker exec <nom-du-conteneur> php artisan migrate --force
```

Les fichiers persistants de `storage/` doivent être montés sur un volume en production si les logos ou les journaux doivent survivre au remplacement du conteneur.

## Tests et qualité

```bash
php artisan test
vendor/bin/pint --dirty --format agent
```

Les tests couvrent notamment :

- la validation (dont le refus des logos SVG) ;
- les calculs HT/remise/TVA au franc près ;
- le montant en lettres ;
- la numérotation séquentielle ;
- le rattachement d'une facture invitée à un compte ;
- le suivi des paiements, les filtres et l'isolation entre comptes ;
- la limitation des tentatives de connexion.

## Structure utile

- `app/Services/Facturation/` : calculs, numérotation, création et rendu PDF.
- `app/Http/Requests/StoreFactureRequest.php` : validation de l’éditeur.
- `resources/views/factures/create.blade.php` + `resources/js/facture-editor.js` : éditeur et aperçu interactif.
- `resources/css/app.css` : système de design (jetons clair/sombre, composants).
- `resources/views/factures/pdf.blade.php` : rendu PDF.
- `database/migrations/` : schéma des factures, clients, lignes et séquences.
- `tests/Feature/` : scénarios métier.
