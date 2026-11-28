<?php

namespace App\Services\Facturation;

/**
 * Source de vérité des calculs. L'aperçu JavaScript (resources/js/facture-editor.js)
 * applique les mêmes règles pour rester identique au PDF :
 *  - total de ligne = arrondi(quantité × prix unitaire) ;
 *  - la remise est un montant HT, plafonné au sous-total ;
 *  - TVA = arrondi(base après remise × taux / 100), arrondi au franc supérieur à partir de 0,5.
 */
final class CalculateurFacture
{
    /**
     * @param  iterable<array{quantite: int|float|string, prix_unitaire: int|float|string}>  $lignes
     */
    public function calculer(iterable $lignes, float $tauxTva, int $remise = 0): TotauxFacture
    {
        $totauxLignes = [];

        foreach ($lignes as $ligne) {
            $totauxLignes[] = $this->totalLigne((float) $ligne['quantite'], (int) $ligne['prix_unitaire']);
        }

        $sousTotal = array_sum($totauxLignes);
        $remiseAppliquee = min(max(0, $remise), $sousTotal);
        $baseHt = $sousTotal - $remiseAppliquee;
        $montantTva = (int) round($baseHt * $tauxTva / 100, 0, PHP_ROUND_HALF_UP);

        return new TotauxFacture(
            totauxLignes: $totauxLignes,
            sousTotal: $sousTotal,
            remise: $remiseAppliquee,
            baseHt: $baseHt,
            tauxTva: $tauxTva,
            montantTva: $montantTva,
            totalTtc: $baseHt + $montantTva,
        );
    }

    public function totalLigne(float $quantite, int $prixUnitaire): int
    {
        return (int) round($quantite * $prixUnitaire, 0, PHP_ROUND_HALF_UP);
    }
}
