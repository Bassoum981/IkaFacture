<?php

namespace Tests\Feature;

use App\Models\Facture;
use App\Services\Facturation\NumeroteurFacture;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use LogicException;
use Tests\TestCase;

class NumeroteurFactureTest extends TestCase
{
    use RefreshDatabase;

    public function test_la_numerotation_exige_une_transaction(): void
    {
        // RefreshDatabase ouvre déjà une transaction : on la referme pour simuler un appel nu.
        DB::rollBack();

        try {
            $this->expectException(LogicException::class);
            app(NumeroteurFacture::class)->suivant();
        } finally {
            DB::beginTransaction();
        }
    }

    public function test_la_sequence_se_recale_sur_les_numeros_existants(): void
    {
        $annee = now()->year;
        Facture::create([
            'numero_facture' => "FAC-{$annee}-0041",
            'date_emission' => today(),
            'client_nom' => 'Historique',
            'statut' => 'generee',
        ]);

        $numero = DB::transaction(fn () => app(NumeroteurFacture::class)->suivant());

        $this->assertSame("FAC-{$annee}-0042", $numero);
    }
}
