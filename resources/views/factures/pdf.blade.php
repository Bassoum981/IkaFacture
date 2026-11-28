@php
    /** @var \App\Models\Facture $facture */
    $fcfa = static fn (int|float|null $montant): string => number_format((float) $montant, 0, ',', "\u{00A0}");
    $quantite = static fn (float $q): string => rtrim(rtrim(number_format($q, 2, ',', "\u{00A0}"), '0'), ',');
@endphp
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Facture {{ $facture->numero_facture }}</title>
    <style>
        @page { margin: 48px 52px 72px; }
        * { box-sizing: border-box; }
        body { font-family: 'DejaVu Sans', sans-serif; font-size: 9.5px; line-height: 1.5; color: #3a3a38; margin: 0; }
        table { border-collapse: collapse; width: 100%; }
        td, th { vertical-align: top; padding: 0; }
        .strong { color: #111110; font-weight: bold; }
        .muted { color: #8a8a86; }
        .right { text-align: right; }
        .pre { white-space: pre-line; }

        .logo { max-height: 52px; max-width: 170px; margin-bottom: 10px; }
        .titre { font-size: 22px; font-weight: bold; color: #111110; letter-spacing: -0.3px; line-height: 1; }
        .meta td { padding: 1px 0; }
        .meta .muted { padding-right: 12px; }

        .destinataire { margin-top: 34px; padding-top: 12px; border-top: 0.75px solid #d9d9d6; }
        .petit-titre { font-size: 8.5px; color: #8a8a86; margin-bottom: 3px; }

        .lignes { margin-top: 28px; }
        .lignes th { font-weight: normal; color: #6b6b68; text-align: left; padding: 0 0 6px; border-bottom: 1px solid #111110; }
        .lignes td { padding: 7px 0; border-bottom: 0.5px solid #e4e4e2; }
        .lignes th.right { text-align: right; }
        .lignes .col-qte { width: 9%; }
        .lignes .col-pu { width: 19%; }
        .lignes .col-montant { width: 20%; }
        .lignes td.designation { padding-right: 12px; color: #111110; }

        .totaux { width: 46%; margin-left: 54%; margin-top: 14px; }
        .totaux td { padding: 3px 0; }
        .totaux .total td { padding-top: 7px; border-top: 1px solid #111110; font-size: 11.5px; font-weight: bold; color: #111110; }

        .lettres { margin-top: 18px; font-style: italic; color: #6b6b68; }
        .paye { margin-top: 18px; display: inline-block; padding: 3px 8px; border: 1px solid #111110; color: #111110; font-size: 8.5px; font-weight: bold; letter-spacing: 0.5px; }

        .conditions { margin-top: 26px; padding-top: 10px; border-top: 0.75px solid #d9d9d6; }
        .conditions p { margin: 0 0 4px; }

        .pied { position: fixed; bottom: -44px; left: 0; right: 0; font-size: 7.5px; color: #a3a39f; }
    </style>
</head>
<body>

<table>
    <tr>
        <td style="width: 55%;">
            @if($logoData)
                <img src="{{ $logoData }}" alt="" class="logo"><br>
            @endif
            @if($facture->emetteur_nom)
                <div class="strong">{{ $facture->emetteur_nom }}</div>
            @endif
            @if($facture->emetteur_adresse)
                <div class="muted pre">{{ $facture->emetteur_adresse }}</div>
            @endif
            @if($facture->emetteur_contact)
                <div class="muted">{{ $facture->emetteur_contact }}</div>
            @endif
            @if($facture->emetteur_identifiant)
                <div class="muted">{{ $facture->emetteur_identifiant }}</div>
            @endif
        </td>
        <td class="right">
            <div class="titre">Facture</div>
            <table class="meta" style="width: auto; margin: 10px 0 0 auto;">
                <tr><td class="muted">Numéro</td><td class="right strong">{{ $facture->numero_facture }}</td></tr>
                <tr><td class="muted">Date d’émission</td><td class="right">{{ $facture->date_emission?->format('d/m/Y') }}</td></tr>
                @if($facture->date_echeance)
                    <tr><td class="muted">Échéance</td><td class="right">{{ $facture->date_echeance->format('d/m/Y') }}</td></tr>
                @endif
            </table>
        </td>
    </tr>
</table>

<div class="destinataire">
    <div class="petit-titre">Facturé à</div>
    <div class="strong">{{ $facture->client_nom }}</div>
    @if($facture->client_adresse)
        <div class="muted pre">{{ $facture->client_adresse }}</div>
    @endif
    @if($facture->client_email)
        <div class="muted">{{ $facture->client_email }}</div>
    @endif
</div>

<table class="lignes">
    <thead>
    <tr>
        <th>Désignation</th>
        <th class="col-qte right">Qté</th>
        <th class="col-pu right">Prix unitaire</th>
        <th class="col-montant right">Montant</th>
    </tr>
    </thead>
    <tbody>
    @foreach($facture->lignes as $ligne)
        <tr>
            <td class="designation">{{ $ligne->description }}</td>
            <td class="right">{{ $quantite((float) $ligne->quantite) }}</td>
            <td class="right">{{ $fcfa($ligne->prix_unitaire) }}</td>
            <td class="right strong" style="font-weight: normal;">{{ $fcfa($ligne->prix_total) }}</td>
        </tr>
    @endforeach
    </tbody>
</table>

<table class="totaux">
    <tr>
        <td class="muted">Sous-total HT</td>
        <td class="right">{{ $fcfa($facture->total_ht) }} FCFA</td>
    </tr>
    @if($facture->remise > 0)
        <tr>
            <td class="muted">Remise</td>
            <td class="right">−&nbsp;{{ $fcfa($facture->remise) }} FCFA</td>
        </tr>
        <tr>
            <td class="muted">Base HT après remise</td>
            <td class="right">{{ $fcfa($facture->baseHt()) }} FCFA</td>
        </tr>
    @endif
    <tr>
        <td class="muted">TVA {{ rtrim(rtrim(number_format((float) $facture->taux_tva, 2, ',', ''), '0'), ',') }}&nbsp;%</td>
        <td class="right">{{ $fcfa($facture->montant_tva) }} FCFA</td>
    </tr>
    <tr class="total">
        <td>Total TTC</td>
        <td class="right">{{ $fcfa($facture->total_ttc) }} FCFA</td>
    </tr>
</table>

<div class="lettres">
    Arrêtée la présente facture à la somme de : {{ mb_strtolower(mb_substr($montantEnLettres, 0, 1)).mb_substr($montantEnLettres, 1) }}.
</div>

@if($facture->statut?->estPayee())
    <div class="paye">PAYÉE{{ $facture->date_paiement ? ' LE '.$facture->date_paiement->format('d/m/Y') : '' }}</div>
@endif

<div class="conditions">
    <p><span class="strong">Conditions de règlement :</span> {{ $facture->conditions_reglement ?: 'Paiement comptant' }}</p>
    @if($facture->notes)
        <p class="pre"><span class="strong">Notes :</span> {{ $facture->notes }}</p>
    @endif
</div>

<div class="pied">
    {{ $facture->numero_facture }} · Document généré avec IkaFacture
</div>

</body>
</html>
