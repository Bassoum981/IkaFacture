# Refonte IkaFacture — branche `refonte/ui-ux-logique`

Travail fait en autonomie le 28/11/2026. Rien n'a été poussé : la branche n'existe qu'en local, avec un commit par étape.
Pour voir le résultat :

```bash
git checkout refonte/ui-ux-logique
composer install && npm install && npm run build
php artisan migrate          # 1 nouvelle migration
php artisan serve
```

## Points à vérifier en premier

1. **Nouvelle migration** `2026_11_28_000001_add_emetteur_and_paiement_to_factures_table` :
   - ajoute les colonnes `emetteur_*` et `date_paiement` ;
   - passe `client_adresse` en `text` et `lignes_facture.quantite` en `decimal(10,2)` ;
   - ajoute un index `(user_id, statut)`.

   Testée sur SQLite uniquement. À tester sur une copie de la base MySQL avant le déploiement.
2. **Locale forcée à `fr`** dans `config/app.php`, sans lecture de `APP_LOCALE`. Le `.env` hérité du squelette Laravel contient `APP_LOCALE=en`, ce qui affichait les erreurs de validation en anglais.
3. **Montants entiers** : les prix et la remise sont validés comme des entiers, puisque le FCFA n'a pas de centimes. Une ancienne facture avec des décimales s'affiche quand même, car les montants sont convertis en entiers à la lecture (cast `integer`).
4. **Route renommée** : `POST /factures/register` (`factures.register`) devient `POST /inscription` (`register.store`). Cette route sert à la fois à la page d'inscription et au panneau affiché après le téléchargement.
5. **Docker** : le build compile maintenant les assets dans une étape Node (`node:22-alpine`). Tailwind et Alpine ne sont plus chargés depuis un CDN.

## Interface (UI/UX)

Objectif : sortir du look « généré par IA » (indigo, dégradés, cartes arrondies, petits libellés en majuscules, textes marketing) pour un rendu sobre et éditorial.

- **Système de design** dans `resources/css/app.css` :
  - jetons sémantiques (`canvas`, `surface`, `line`, `fg`, `fg-muted`…) en clair et en sombre ;
  - palette strictement monochrome, le rouge est réservé aux erreurs et aux retards ;
  - composants `.btn`, `.input`, `.label`, `.card`, `.badge`.
- **Typographie** : Instrument Sans pour l'interface, Instrument Serif pour les titres, chiffres tabulaires pour les montants. Les polices sont auto-hébergées via `@fontsource`, sans appel à un service tiers.
- **Thème sombre** : suit le système par défaut, avec une bascule manuelle mémorisée. Un script dans `<head>` applique le thème avant l'affichage pour éviter le flash.
- **Layout commun** `<x-layout>` : en-tête, navigation selon l'état de connexion, message flash, pied de page, lien d'évitement « Aller au contenu ». Les six pages répétaient auparavant leur `<head>` et leur CDN.
- **Accueil** : texte réécrit plus concret, spécimen de facture identique au PDF, section « Comment ça marche » et FAQ.
- **Éditeur** :
  - sections De / À / Prestations / TVA et remise / Règlement ;
  - lignes de prestation sous forme de tableau sur ordinateur et de cartes sur mobile ;
  - erreurs affichées sous chaque champ (validation locale puis retour 422 du serveur), sans `alert()` et sans fenêtre qui affiche le HTML d'erreur ;
  - barre d'action fixe en bas avec le total TTC ;
  - boutons rapides pour la TVA (0 % / 18 %) et suggestions pour les conditions de règlement ;
  - brouillon enregistré automatiquement dans `localStorage` et restauré au retour ;
  - coordonnées de l'émetteur mémorisées pour les factures suivantes ;
  - aperçu A4 fidèle au PDF : numéro « attribué au téléchargement » au lieu d'un faux `FAC-2026-0001`, date d'émission, montant en lettres ;
  - après le téléchargement, panneau de succès qui affiche le vrai numéro ; inscription en ligne pour un invité, liens vers l'espace pour un utilisateur connecté.
- **Tableau de bord** :
  - indicateurs Facturé / Encaissé / Reste à encaisser / En retard ;
  - filtres Toutes / En attente / En retard / Payées et recherche par client ou numéro ;
  - actions Marquer payée / Annuler le paiement, Dupliquer, PDF ;
  - pagination en français.
- **Connexion / inscription** : nouvelle page `/inscription`, qui était auparavant uniquement accessible après une facture, avec bouton pour afficher le mot de passe.
- **PDF** :
  - mise en page monochrome avec bloc émetteur (nom, adresse, contact, RCCM/NIF/IFU) ;
  - e-mail du client, quantités décimales, échéance ;
  - mention « Arrêtée la présente facture à la somme de … » et tampon « PAYÉE LE … » ;
  - pied de page neutre (numéro + « Document généré avec IkaFacture »).

### Couleur (ajoutée après la première version)

- **Un seul accent, terracotta** : `#c2461d` en clair, `#ef8a5f` en sombre. Volontairement éloigné de l'indigo « IA ». Utilisé pour :
  - le logo et le favicon ;
  - les boutons principaux et le focus clavier ;
  - le titre de l'accueil et la numérotation des étapes ;
  - le total TTC de l'éditeur ;
  - les onglets et les boutons de TVA sélectionnés.
- **Couleurs de statut** : vert = payée, ambre = en attente, rouge = en retard. On les retrouve sur les badges et les indicateurs du tableau de bord.
- Tout passe par des jetons de `resources/css/app.css` (`accent`, `success`, `warning`, `danger`). Changer l'accent ne demande de modifier que 2 valeurs, plus celles du favicon.
- **L'aperçu A4 et le PDF restent en noir et blanc** : un document envoyé au client doit rester neutre et s'imprimer correctement.

## Logique métier

- **Services** dans `app/Services/Facturation/` : le contrôleur ne fait plus que déléguer.
  - `CalculateurFacture` est la source de vérité des calculs, en francs entiers. Total de ligne = arrondi(qté × PU). La remise est **plafonnée au sous-total**, ce qui corrige l'incohérence où le PDF enregistrait une remise supérieure au total. TVA arrondie au franc.
  - `NumeroteurFacture` reprend la numérotation et refuse désormais d'être appelé hors d'une transaction (`LogicException`).
  - `CreationFacture` crée la facture et ses lignes dans une transaction et supprime le logo si l'enregistrement échoue.
  - `RenduPdfFacture` gère le PDF, le logo en base64, le montant en lettres et l'en-tête `X-Numero-Facture`.
- **`StoreFactureRequest`** :
  - décode le JSON envoyé par l'éditeur ;
  - impose des limites (50 lignes, longueurs, TVA ≤ 100 %, échéance ≥ aujourd'hui) ;
  - accepte les quantités avec 2 décimales maximum ;
  - accepte les logos PNG/JPG/WebP de 2 Mo maximum. **Les SVG sont refusés**, car ils peuvent contenir du script.
  - Les messages d'erreur sont en français.
- **`App\Support\MontantEnLettres`** : conversion d'un nombre en toutes lettres selon les règles du français (et un, quatre-vingts, deux cents, mille invariable…). Elle existe aussi en JS dans `resources/js/montant-en-lettres.js`, dont la **parité avec le PHP a été vérifiée sur 20 000 montants**.
- **Statuts** : enum `StatutFacture` (brouillon / generee / payee). Le suivi de paiement passe par `PATCH /factures/{facture}/statut` et la date de paiement est enregistrée.
- **Duplication** : `/creer-facture?depuis={id}` pré-remplit l'éditeur, uniquement pour les factures du compte connecté.
- **Sécurité** :
  - `FacturePolicy` vérifie que la facture appartient au compte et répond 404 sinon ;
  - l'inscription est réservée aux invités (le bug signalé plus tôt est corrigé) ;
  - session régénérée après l'inscription ;
  - limitation de débit : connexion 5/min par e-mail+IP, inscription 5/min, génération 20/min ;
  - `$fillable` explicites à la place de `$guarded = []` ;
  - recherche du tableau de bord avec `LIKE` échappé.
- **Traductions** : ajout de `lang/fr/` (validation, auth, pagination).

## Tests

64 tests, 190 assertions, tous verts (`php artisan test`). Fichiers ajoutés :

- `Unit/MontantEnLettresTest` (26 cas) ;
- `Unit/CalculateurFactureTest` ;
- `Feature/FactureCreationTest` : émetteur, JSON 422, SVG refusé, logo, duplication ;
- `Feature/SuiviPaiementTest` : statut, indicateurs, filtres, recherche, accès d'un autre compte ;
- `Feature/InscriptionTest` : rattachement, pas de vol de facture, messages en français, limite de connexion ;
- `Feature/NumeroteurFactureTest`.

Les deux `ExampleTest` générés par Laravel ont été supprimés. `TestCase` appelle `withoutVite()`, donc aucun build front n'est nécessaire pour les tests.

J'ai aussi vérifié le parcours dans Chrome headless : saisie, aperçu, génération, panneau de succès, tableau de bord en clair et en sombre, mobile, PDF. Aucune erreur dans la console.

## Pistes non traitées

- Le modèle `Client` et la colonne `factures.client_id` ne servent toujours à rien. Un carnet de clients avec autocomplétion dans l'éditeur serait la suite logique.
- Il n'y a ni réinitialisation de mot de passe ni vérification d'e-mail : il faudrait configurer l'envoi de mails.
- Les logos sont stockés sur le disque `public` alors qu'ils ne sont jamais servis publiquement. Le disque `local` suffirait.
- Le numéro de facture est attribué même aux invités qui ne créent pas de compte, ce qui fait des « trous » dans la séquence visible par l'utilisateur. C'est un choix métier à arbitrer.
- Envoi de la facture par e-mail au client directement depuis le tableau de bord.
