# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Projet

IkaFacture : application Laravel 13 (PHP ^8.3, image Docker en PHP 8.5) de génération de factures PDF en FCFA. Une facture se crée **sans compte** ; l'utilisateur peut ensuite créer un compte pour la rattacher à son espace et suivre les paiements. Code métier, routes, colonnes et messages sont en français ; la locale est forcée à `fr` dans `config/app.php` (traductions dans `lang/fr/`).

## Commandes

```bash
composer setup                 # install complet (deps, .env, key, migrate, npm build)
composer dev                   # environnement de dev (php artisan dev)
npm run build                  # assets Vite (Tailwind v4 + Alpine) → public/build

php artisan test                                        # toute la suite
php artisan test --filter=FactureCreationTest           # une classe
php artisan test --filter=test_un_logo_svg_est_refuse   # un test

vendor/bin/pint --dirty --format agent                  # formatage (Pint)
```

Tests PHPUnit (pas Pest) sur SQLite `:memory:` avec `RefreshDatabase`. `Tests\TestCase` appelle `withoutVite()` : pas besoin de build front pour tester.

## Architecture

Contrôleurs minces ; la logique est dans `app/Services/Facturation/` :

- `CalculateurFacture` : **source de vérité des montants**, en francs entiers (le FCFA n'a pas de subdivision). Total ligne = arrondi(qté × PU), remise HT plafonnée au sous-total, TVA arrondie au franc. `resources/js/facture-editor.js` reproduit ces règles pour l'aperçu : toute modification doit être faite des deux côtés.
- `NumeroteurFacture` : `FAC-AAAA-NNNN`, séquence annuelle `invoice_sequences` verrouillée (`lockForUpdate`) + contrainte unique ; lève une `LogicException` hors transaction.
- `CreationFacture` : transaction facture + lignes, stockage du logo (supprimé si échec).
- `RenduPdfFacture` : DomPDF (`factures/pdf.blade.php`, CSS 2.1 et tableaux uniquement), logo embarqué en base64, montant en lettres, en-tête `X-Numero-Facture`.

`App\Support\MontantEnLettres` a un jumeau JS (`resources/js/montant-en-lettres.js`) qui doit rester identique.

Flux principaux :

- **Création** (`POST /factures`) : l'éditeur envoie un `FormData` où `emetteur`, `client` et `items` sont des **chaînes JSON**, décodées dans `StoreFactureRequest::prepareForValidation`. La réponse est directement le PDF ; avec `Accept: application/json`, les erreurs reviennent en 422 avec des clés du type `client.nom` ou `items.0.quantite`, affichées sous les champs. Pour un invité, l'id est gardé en session (`last_facture_id`).
- **Inscription** (`POST /inscription`, `RegisterController` + `App\Actions\CreerCompte`) : sert à la fois la page et le panneau post-téléchargement (JSON si `wantsJson`). Rattache la facture de session si elle n'a pas encore de propriétaire.
- **Espace** (`AccountController::dashboard`) : indicateurs, filtres `toutes|en_attente|en_retard|payees`, recherche. Statut via `PATCH /factures/{facture}/statut` ; duplication via `/creer-facture?depuis={id}`.
- **Autorisation** : `FacturePolicy` (propriétaire uniquement, `denyAsNotFound` → 404). Limiteurs `connexion`, `inscription`, `factures` dans `AppServiceProvider`.
- **Données** : la facture **copie** les coordonnées de l'émetteur et du client (document figé). Statut = enum `StatutFacture` ; « en retard » est calculé (non payée et échéance passée), jamais stocké. Le modèle `Client` / `client_id` existe mais n'est pas utilisé.

## Front

Blade + Alpine.js compilés par Vite (pas de CDN). Toutes les pages utilisent `<x-layout>` (`resources/views/components/layout.blade.php`). Système de design dans `resources/css/app.css` : base neutre, un accent terracotta unique (`accent`, `accent-soft`, `accent-fg`) pour l'action et l'identité, et des couleurs de statut (`success` = payée, `warning` = en attente, `danger` = en retard/erreur). Classes : `.btn .btn-primary|secondary|ghost`, `.input`, `.label`, `.field-error`, `.badge .badge-success|warning|danger`, `.display` (titres en serif). L'aperçu A4 et le PDF restent en noir et blanc. Le thème sombre utilise la classe `.dark` sur `<html>` (système par défaut, choix mémorisé dans `localStorage`). L'éditeur est le composant `factureEditor` (`resources/js/facture-editor.js`) ; brouillon et émetteur sont persistés dans `localStorage`.

## Déploiement

Dockerfile multi-étapes : `node:22-alpine` compile les assets, puis image Apache + PHP. MySQL est externe (`DB_*`). Les migrations ne se lancent pas au démarrage : `php artisan migrate --force` dans le conteneur. `storage/` doit être monté en volume (logos, journaux). `SeoController::sitemap` liste les routes publiques en dur.
