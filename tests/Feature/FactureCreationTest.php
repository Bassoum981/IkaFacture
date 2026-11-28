<?php

namespace Tests\Feature;

use App\Enums\StatutFacture;
use App\Models\Facture;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class FactureCreationTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @param  array<string, mixed>  $surcharges
     * @return array<string, mixed>
     */
    private function payload(array $surcharges = []): array
    {
        return array_merge([
            'emetteur' => json_encode(['nom' => 'Studio Awa', 'adresse' => 'Cocody, Abidjan', 'contact' => '+225 07 00 00 00', 'identifiant' => 'RCCM CI-ABJ-2026']),
            'client' => json_encode(['nom' => '  Kouamé SARL ', 'email' => 'compta@kouame.test', 'adresse' => 'Plateau']),
            'items' => json_encode([
                ['description' => 'Atelier', 'quantite' => 1.5, 'prix_unitaire' => 100000],
            ]),
            'tauxTva' => 18,
            'remise' => 0,
            'conditions_reglement' => '30 jours',
        ], $surcharges);
    }

    public function test_les_coordonnees_emetteur_et_client_sont_enregistrees(): void
    {
        $response = $this->post(route('factures.store'), $this->payload());

        $response->assertOk()->assertHeader('content-type', 'application/pdf');
        $facture = Facture::query()->with('lignes')->sole();

        $this->assertSame('Studio Awa', $facture->emetteur_nom);
        $this->assertSame('RCCM CI-ABJ-2026', $facture->emetteur_identifiant);
        $this->assertSame('Kouamé SARL', $facture->client_nom);
        $this->assertSame('compta@kouame.test', $facture->client_email);
        $this->assertSame(1.5, $facture->lignes->first()->quantite);
        $this->assertSame(150000, $facture->total_ht);
        $this->assertSame(177000, $facture->total_ttc);
        $this->assertSame(StatutFacture::Generee, $facture->statut);
        $response->assertHeader('X-Numero-Facture', $facture->numero_facture);
        $this->assertStringContainsString($facture->numero_facture, (string) $response->headers->get('content-disposition'));
    }

    public function test_une_remise_superieure_au_sous_total_est_plafonnee(): void
    {
        $this->post(route('factures.store'), $this->payload(['remise' => 999999]))->assertOk();

        $facture = Facture::query()->sole();
        $this->assertSame(150000, $facture->remise);
        $this->assertSame(0, $facture->total_ttc);
    }

    public function test_les_erreurs_sont_renvoyees_en_json_par_champ(): void
    {
        $response = $this->postJson(route('factures.store'), $this->payload([
            'client' => json_encode(['nom' => '']),
            'items' => json_encode([['description' => '', 'quantite' => 0, 'prix_unitaire' => 12.5]]),
        ]));

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['client.nom', 'items.0.description', 'items.0.quantite', 'items.0.prix_unitaire']);
        $this->assertSame('Indiquez le nom du client.', $response->json('errors')['client.nom'][0]);

        $this->assertDatabaseCount('factures', 0);
    }

    public function test_une_echeance_passee_est_refusee(): void
    {
        $this->postJson(route('factures.store'), $this->payload(['date_echeance' => now()->subDay()->toDateString()]))
            ->assertJsonValidationErrors(['date_echeance']);
    }

    public function test_un_logo_svg_est_refuse(): void
    {
        Storage::fake('public');

        $svg = UploadedFile::fake()->createWithContent('logo.svg', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>');

        $this->postJson(route('factures.store'), $this->payload(['logo' => $svg]))
            ->assertJsonValidationErrors(['logo']);

        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_un_logo_png_est_stocke_et_embarque(): void
    {
        Storage::fake('public');

        $this->post(route('factures.store'), $this->payload(['logo' => UploadedFile::fake()->image('logo.png', 120, 40)]))
            ->assertOk();

        $facture = Facture::query()->sole();
        Storage::disk('public')->assertExists($facture->logo_path);
    }

    public function test_une_facture_creee_connecte_est_rattachee_au_compte(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('factures.store'), $this->payload())->assertOk();

        $this->assertSame($user->id, Facture::query()->sole()->user_id);
        $this->assertNull(session('last_facture_id'));
    }

    public function test_l_editeur_reprend_l_emetteur_de_la_derniere_facture(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->post(route('factures.store'), $this->payload())->assertOk();

        $this->get(route('facture.create'))
            ->assertOk()
            ->assertSee('Studio Awa')
            ->assertDontSee('Kouamé SARL');
    }

    public function test_la_duplication_preremplit_l_editeur(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->post(route('factures.store'), $this->payload())->assertOk();
        $facture = Facture::query()->sole();

        $this->get(route('facture.create', ['depuis' => $facture->id]))
            ->assertOk()
            ->assertSee('Copie de '.$facture->numero_facture)
            ->assertSee('Kouamé SARL')
            ->assertSee('Atelier');
    }

    public function test_on_ne_peut_pas_dupliquer_la_facture_d_un_autre_compte(): void
    {
        $proprietaire = User::factory()->create();
        $this->actingAs($proprietaire)->post(route('factures.store'), $this->payload())->assertOk();
        $facture = Facture::query()->sole();

        $this->actingAs(User::factory()->create())
            ->get(route('facture.create', ['depuis' => $facture->id]))
            ->assertOk()
            ->assertDontSee('Kouamé SARL')
            ->assertSee('Nouvelle facture');
    }
}
