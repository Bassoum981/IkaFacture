<?php

namespace Tests\Feature;

use App\Models\Facture;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InscriptionTest extends TestCase
{
    use RefreshDatabase;

    public function test_la_page_d_inscription_rattache_la_facture_de_la_session(): void
    {
        $facture = Facture::create([
            'numero_facture' => 'FAC-2026-0001',
            'date_emission' => today(),
            'client_nom' => 'Client invité',
            'statut' => 'generee',
        ]);

        $this->withSession(['last_facture_id' => $facture->id])
            ->get(route('register'))
            ->assertOk()
            ->assertSee('sera rattachée à votre compte');

        $this->withSession(['last_facture_id' => $facture->id])
            ->post(route('register.store'), [
                'name' => 'Awa',
                'email' => 'Awa@Example.test',
                'password' => 'motdepasse',
            ])
            ->assertRedirect(route('account.dashboard'));

        $user = User::query()->sole();
        $this->assertSame('awa@example.test', $user->email);
        $this->assertSame($user->id, $facture->fresh()->user_id);
        $this->assertAuthenticatedAs($user);
    }

    public function test_une_facture_deja_rattachee_n_est_pas_volee(): void
    {
        $proprietaire = User::factory()->create();
        $facture = Facture::create([
            'user_id' => $proprietaire->id,
            'numero_facture' => 'FAC-2026-0001',
            'date_emission' => today(),
            'client_nom' => 'Client',
            'statut' => 'generee',
        ]);

        $this->withSession(['last_facture_id' => $facture->id])
            ->postJson(route('register.store'), [
                'name' => 'Intrus',
                'email' => 'intrus@example.test',
                'password' => 'motdepasse',
            ])
            ->assertOk();

        $this->assertSame($proprietaire->id, $facture->fresh()->user_id);
    }

    public function test_un_utilisateur_connecte_ne_peut_pas_se_reinscrire(): void
    {
        $this->actingAs(User::factory()->create())
            ->postJson(route('register.store'), [
                'name' => 'Doublon',
                'email' => 'doublon@example.test',
                'password' => 'motdepasse',
            ])
            ->assertRedirect();

        $this->assertDatabaseMissing('users', ['email' => 'doublon@example.test']);
    }

    public function test_les_messages_d_erreur_sont_en_francais(): void
    {
        User::factory()->create(['email' => 'pris@example.test']);

        $this->postJson(route('register.store'), [
            'name' => '',
            'email' => 'pris@example.test',
            'password' => 'court',
        ])
            ->assertUnprocessable()
            ->assertJsonPath('errors.name.0', 'Le champ nom est obligatoire.')
            ->assertJsonPath('errors.email.0', 'Un compte existe déjà avec cette adresse. Connectez-vous.')
            ->assertJsonPath('errors.password.0', 'Le champ mot de passe doit contenir au moins 8 caractères.');
    }

    public function test_la_connexion_est_limitee_apres_plusieurs_echecs(): void
    {
        User::factory()->create(['email' => 'cible@example.test']);

        foreach (range(1, 5) as $tentative) {
            $this->post(route('login.store'), ['email' => 'cible@example.test', 'password' => 'faux'])
                ->assertSessionHasErrors('email');
        }

        $this->post(route('login.store'), ['email' => 'cible@example.test', 'password' => 'faux'])
            ->assertTooManyRequests();
    }
}
