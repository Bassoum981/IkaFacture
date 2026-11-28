<?php

namespace Tests\Unit;

use App\Services\Facturation\CalculateurFacture;
use PHPUnit\Framework\TestCase;

class CalculateurFactureTest extends TestCase
{
    public function test_calcul_complet_avec_remise_et_tva(): void
    {
        $totaux = (new CalculateurFacture)->calculer([
            ['quantite' => 2, 'prix_unitaire' => 1500],
            ['quantite' => 1, 'prix_unitaire' => 1000],
        ], 18, 500);

        $this->assertSame([3000, 1000], $totaux->totauxLignes);
        $this->assertSame(4000, $totaux->sousTotal);
        $this->assertSame(500, $totaux->remise);
        $this->assertSame(3500, $totaux->baseHt);
        $this->assertSame(630, $totaux->montantTva);
        $this->assertSame(4130, $totaux->totalTtc);
    }

    public function test_la_remise_est_plafonnee_au_sous_total(): void
    {
        $totaux = (new CalculateurFacture)->calculer([['quantite' => 1, 'prix_unitaire' => 1000]], 18, 5000);

        $this->assertSame(1000, $totaux->remise);
        $this->assertSame(0, $totaux->baseHt);
        $this->assertSame(0, $totaux->totalTtc);
    }

    public function test_quantites_fractionnees_et_arrondi_au_franc(): void
    {
        $totaux = (new CalculateurFacture)->calculer([['quantite' => 1.5, 'prix_unitaire' => 333]], 18);

        // 1,5 × 333 = 499,5 → 500 ; TVA 18 % de 500 = 90.
        $this->assertSame(500, $totaux->sousTotal);
        $this->assertSame(90, $totaux->montantTva);
        $this->assertSame(590, $totaux->totalTtc);
    }

    public function test_tva_arrondie_au_franc_superieur_a_partir_de_cinquante_centimes(): void
    {
        $totaux = (new CalculateurFacture)->calculer([['quantite' => 1, 'prix_unitaire' => 25]], 18);

        // 25 × 18 % = 4,5 → 5.
        $this->assertSame(5, $totaux->montantTva);
    }
}
