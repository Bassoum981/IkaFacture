<?php

namespace App\Services\Facturation;

use App\Enums\StatutFacture;
use App\Models\Facture;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Throwable;

final class CreationFacture
{
    public function __construct(
        private readonly CalculateurFacture $calculateur,
        private readonly NumeroteurFacture $numeroteur,
    ) {}

    /**
     * @param  array<string, mixed>  $donnees  données validées par StoreFactureRequest
     */
    public function creer(array $donnees, ?int $userId, ?UploadedFile $logo = null): Facture
    {
        $lignes = array_values($donnees['items']);
        $totaux = $this->calculateur->calculer(
            $lignes,
            (float) $donnees['tauxTva'],
            (int) ($donnees['remise'] ?? 0),
        );

        $logoPath = $logo?->store('logos', 'public');

        try {
            return DB::transaction(function () use ($donnees, $userId, $lignes, $totaux, $logoPath): Facture {
                $emetteur = $donnees['emetteur'] ?? [];
                $client = $donnees['client'];

                $facture = Facture::create([
                    'user_id' => $userId,
                    'numero_facture' => $this->numeroteur->suivant(),
                    'date_emission' => today(),
                    'date_echeance' => $donnees['date_echeance'] ?? null,
                    'conditions_reglement' => $this->texte($donnees['conditions_reglement'] ?? null) ?? 'Paiement comptant',
                    'emetteur_nom' => $this->texte($emetteur['nom'] ?? null),
                    'emetteur_adresse' => $this->texte($emetteur['adresse'] ?? null),
                    'emetteur_contact' => $this->texte($emetteur['contact'] ?? null),
                    'emetteur_identifiant' => $this->texte($emetteur['identifiant'] ?? null),
                    'client_nom' => trim($client['nom']),
                    'client_email' => $this->texte($client['email'] ?? null),
                    'client_adresse' => $this->texte($client['adresse'] ?? null),
                    'taux_tva' => $totaux->tauxTva,
                    'total_ht' => $totaux->sousTotal,
                    'remise' => $totaux->remise,
                    'montant_tva' => $totaux->montantTva,
                    'total_ttc' => $totaux->totalTtc,
                    'notes' => $this->texte($donnees['notes'] ?? null),
                    'logo_path' => $logoPath,
                    'statut' => StatutFacture::Generee,
                ]);

                foreach ($lignes as $index => $ligne) {
                    $facture->lignes()->create([
                        'description' => trim($ligne['description']),
                        'quantite' => (float) $ligne['quantite'],
                        'prix_unitaire' => (int) $ligne['prix_unitaire'],
                        'prix_total' => $totaux->totauxLignes[$index],
                    ]);
                }

                return $facture;
            });
        } catch (Throwable $exception) {
            // Pas de logo orphelin si la facture n'a pas pu être enregistrée.
            if ($logoPath !== null) {
                Storage::disk('public')->delete($logoPath);
            }

            throw $exception;
        }
    }

    private function texte(mixed $valeur): ?string
    {
        if (! is_string($valeur)) {
            return null;
        }

        $valeur = trim($valeur);

        return $valeur === '' ? null : $valeur;
    }
}
