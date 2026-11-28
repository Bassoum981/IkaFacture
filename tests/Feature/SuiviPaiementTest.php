<?php

namespace Tests\Feature;

use App\Enums\StatutFacture;
use App\Models\Facture;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SuiviPaiementTest extends TestCase
{
    use RefreshDatabase;

    private function facture(User $user, string $numero, array $attributs = []): Facture
    {
        return Facture::create(array_merge([
            'user_id' => $user->id,
            'numero_facture' => $numero,
            'date_emission' => today(),
            'client_nom' => 'Client '.$numero,
            'total_ttc' => 10000,
            'statut' => StatutFacture::Generee,
        ], $attributs));
    }

    public function test_marquer_une_facture_payee_puis_annuler(): void
    {
        $user = User::factory()->create();
        $facture = $this->facture($user, 'FAC-2026-0001');

        $this->actingAs($user)
            ->patch(route('factures.statut', $facture), ['statut' => 'payee'])
            ->assertRedirect()
            ->assertSessionHas('status');

        $facture->refresh();
        $this->assertSame(StatutFacture::Payee, $facture->statut);
        $this->assertTrue($facture->date_paiement->isToday());

        $this->actingAs($user)->patch(route('factures.statut', $facture), ['statut' => 'generee']);

        $facture->refresh();
        $this->assertSame(StatutFacture::Generee, $facture->statut);
        $this->assertNull($facture->date_paiement);
    }

    public function test_statut_invalide_refuse(): void
    {
        $user = User::factory()->create();
        $facture = $this->facture($user, 'FAC-2026-0001');

        $this->actingAs($user)
            ->patch(route('factures.statut', $facture), ['statut' => 'brouillon'])
            ->assertSessionHasErrors('statut');
    }

    public function test_impossible_de_modifier_la_facture_d_un_autre_compte(): void
    {
        $facture = $this->facture(User::factory()->create(), 'FAC-2026-0001');

        $this->actingAs(User::factory()->create())
            ->patch(route('factures.statut', $facture), ['statut' => 'payee'])
            ->assertNotFound();

        $this->assertSame(StatutFacture::Generee, $facture->fresh()->statut);
    }

    public function test_indicateurs_et_filtres_du_tableau_de_bord(): void
    {
        $user = User::factory()->create();
        $this->facture($user, 'FAC-2026-0001', ['statut' => StatutFacture::Payee, 'total_ttc' => 50000]);
        $this->facture($user, 'FAC-2026-0002', ['date_echeance' => today()->subDays(3), 'client_nom' => 'Retardataire']);
        $this->facture($user, 'FAC-2026-0003', ['date_echeance' => today()->addDays(10), 'client_nom' => 'Ponctuel']);
        $this->facture(User::factory()->create(), 'FAC-2026-0004', ['total_ttc' => 999999]);

        $this->actingAs($user)->get(route('account.dashboard'))
            ->assertOk()
            ->assertViewHas('stats', fn (array $stats) => $stats['facture'] === 70000
                && $stats['encaisse'] === 50000
                && $stats['en_attente'] === 20000
                && $stats['en_retard'] === 1
                && $stats['nombre'] === 3)
            ->assertDontSee('FAC-2026-0004');

        $this->actingAs($user)->get(route('account.dashboard', ['filtre' => 'en_retard']))
            ->assertSee('Retardataire')
            ->assertDontSee('Ponctuel');

        $this->actingAs($user)->get(route('account.dashboard', ['filtre' => 'payees']))
            ->assertSee('FAC-2026-0001')
            ->assertDontSee('FAC-2026-0002');

        $this->actingAs($user)->get(route('account.dashboard', ['q' => 'ponct']))
            ->assertSee('Ponctuel')
            ->assertDontSee('Retardataire');

        $this->actingAs($user)->get(route('account.dashboard', ['filtre' => 'inconnu']))
            ->assertOk()
            ->assertViewHas('filtre', 'toutes');
    }
}
