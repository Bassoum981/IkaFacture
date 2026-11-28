<?php

namespace App\Http\Controllers;

use App\Enums\StatutFacture;
use App\Http\Requests\StoreFactureRequest;
use App\Models\Facture;
use App\Models\User;
use App\Services\Facturation\CreationFacture;
use App\Services\Facturation\RenduPdfFacture;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class FactureController extends Controller
{
    public function __construct(
        private readonly RenduPdfFacture $rendu,
    ) {}

    public function create(Request $request): View
    {
        /** @var User|null $user */
        $user = $request->user();
        $modele = null;

        if ($user && $request->filled('depuis')) {
            $modele = $user->factures()->with('lignes')->find($request->integer('depuis'));
        }

        return view('factures.create', [
            'initial' => $this->etatInitialEditeur($user, $modele),
            'duplication' => $modele?->numero_facture,
        ]);
    }

    public function store(StoreFactureRequest $request, CreationFacture $creation): Response
    {
        $facture = $creation->creer($request->validated(), $request->user()?->id, $request->logo());

        // Une facture créée sans compte pourra être rattachée à l'inscription.
        if (! $request->user()) {
            $request->session()->put('last_facture_id', $facture->id);
        }

        return $this->rendu->telecharger($facture);
    }

    public function download(Facture $facture): Response
    {
        Gate::authorize('view', $facture);

        return $this->rendu->telecharger($facture);
    }

    public function updateStatut(Request $request, Facture $facture): RedirectResponse
    {
        Gate::authorize('update', $facture);

        $validated = $request->validate([
            'statut' => ['required', Rule::in([StatutFacture::Generee->value, StatutFacture::Payee->value])],
        ]);

        $statut = StatutFacture::from($validated['statut']);

        $facture->update([
            'statut' => $statut,
            'date_paiement' => $statut->estPayee() ? today() : null,
        ]);

        return back()->with('status', $statut->estPayee()
            ? "Facture {$facture->numero_facture} marquée comme payée."
            : "Facture {$facture->numero_facture} remise en attente.");
    }

    /**
     * État de départ de l'éditeur Alpine : émetteur repris de la dernière facture du compte,
     * et contenu complet en cas de duplication.
     *
     * @return array<string, mixed>
     */
    private function etatInitialEditeur(?User $user, ?Facture $modele): array
    {
        $source = $modele ?? $user?->factures()->latest('id')->first();

        $etat = [
            'emetteur' => [
                'nom' => $source?->emetteur_nom ?? '',
                'adresse' => $source?->emetteur_adresse ?? '',
                'contact' => $source?->emetteur_contact ?? '',
                'identifiant' => $source?->emetteur_identifiant ?? '',
            ],
        ];

        if ($modele === null) {
            return $etat;
        }

        return $etat + [
            'client' => [
                'nom' => $modele->client_nom,
                'email' => $modele->client_email ?? '',
                'adresse' => $modele->client_adresse ?? '',
            ],
            'tauxTva' => $modele->taux_tva,
            'remise' => $modele->remise,
            'conditionsReglement' => $modele->conditions_reglement,
            'notes' => $modele->notes ?? '',
            'items' => $modele->lignes->map(fn ($ligne): array => [
                'description' => $ligne->description,
                'quantite' => $ligne->quantite,
                'prix_unitaire' => $ligne->prix_unitaire,
            ])->values()->all(),
        ];
    }
}
