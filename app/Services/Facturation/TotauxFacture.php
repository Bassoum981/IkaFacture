<?php

namespace App\Services\Facturation;

/**
 * Montants d'une facture, exprimés en francs CFA entiers (le FCFA n'a pas de subdivision).
 */
final readonly class TotauxFacture
{
    /**
     * @param  list<int>  $totauxLignes
     */
    public function __construct(
        public array $totauxLignes,
        public int $sousTotal,
        public int $remise,
        public int $baseHt,
        public float $tauxTva,
        public int $montantTva,
        public int $totalTtc,
    ) {}
}
