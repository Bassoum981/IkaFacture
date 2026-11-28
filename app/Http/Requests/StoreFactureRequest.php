<?php

namespace App\Http\Requests;

use App\Support\MontantEnLettres;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;

/**
 * L'éditeur envoie un FormData (pour le logo) où `emetteur`, `client` et `items`
 * sont des chaînes JSON. Elles sont décodées ici avant validation ; une chaîne
 * invalide reste une chaîne et échoue donc sur la règle `array`.
 */
class StoreFactureRequest extends FormRequest
{
    public const MAX_LIGNES = 50;

    public const MAX_PRIX_UNITAIRE = 999_999_999;

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $decodes = [];

        foreach (['emetteur', 'client', 'items'] as $champ) {
            $valeur = $this->input($champ);

            if (is_string($valeur)) {
                $decode = json_decode($valeur, true);
                $decodes[$champ] = is_array($decode) ? $decode : $valeur;
            }
        }

        $this->merge($decodes + [
            'tauxTva' => $this->input('tauxTva', 0),
            'remise' => $this->filled('remise') ? $this->input('remise') : 0,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'emetteur' => ['nullable', 'array'],
            'emetteur.nom' => ['nullable', 'string', 'max:255'],
            'emetteur.adresse' => ['nullable', 'string', 'max:1000'],
            'emetteur.contact' => ['nullable', 'string', 'max:255'],
            'emetteur.identifiant' => ['nullable', 'string', 'max:255'],

            'client' => ['required', 'array'],
            'client.nom' => ['required', 'string', 'max:255'],
            'client.email' => ['nullable', 'email', 'max:255'],
            'client.adresse' => ['nullable', 'string', 'max:1000'],

            'tauxTva' => ['required', 'numeric', 'min:0', 'max:100'],
            'remise' => ['nullable', 'integer', 'min:0', 'max:'.MontantEnLettres::MAXIMUM],
            'date_echeance' => ['nullable', 'date', 'after_or_equal:today'],
            'conditions_reglement' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'logo' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:2048'],

            'items' => ['required', 'array', 'min:1', 'max:'.self::MAX_LIGNES],
            'items.*.description' => ['required', 'string', 'max:500'],
            'items.*.quantite' => ['required', 'numeric', 'decimal:0,2', 'gt:0', 'max:1000000'],
            'items.*.prix_unitaire' => ['required', 'integer', 'min:0', 'max:'.self::MAX_PRIX_UNITAIRE],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'client.array' => 'Les données du client sont invalides.',
            'client.required' => 'Les données du client sont invalides.',
            'client.nom.required' => 'Indiquez le nom du client.',
            'items.array' => 'Les lignes de facture sont invalides.',
            'items.required' => 'Ajoutez au moins une prestation.',
            'items.min' => 'Ajoutez au moins une prestation.',
            'items.max' => 'Une facture est limitée à '.self::MAX_LIGNES.' lignes.',
            'items.*.description.required' => 'Décrivez la prestation.',
            'items.*.quantite.gt' => 'La quantité doit être supérieure à zéro.',
            'items.*.quantite.decimal' => 'La quantité accepte au plus deux décimales.',
            'items.*.prix_unitaire.integer' => 'Le prix s’exprime en francs entiers.',
            'remise.integer' => 'La remise s’exprime en francs entiers.',
            'date_echeance.after_or_equal' => 'L’échéance ne peut pas être antérieure à aujourd’hui.',
            'logo.image' => 'Le logo doit être une image PNG, JPG ou WebP.',
            'logo.mimes' => 'Le logo doit être une image PNG, JPG ou WebP.',
            'logo.max' => 'Le logo ne doit pas dépasser 2 Mo.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'client.nom' => 'nom du client',
            'client.email' => 'e-mail du client',
            'client.adresse' => 'adresse du client',
            'emetteur.nom' => 'nom de l’émetteur',
            'emetteur.adresse' => 'adresse de l’émetteur',
            'emetteur.contact' => 'contact de l’émetteur',
            'emetteur.identifiant' => 'identifiant fiscal',
            'tauxTva' => 'taux de TVA',
            'remise' => 'remise',
            'date_echeance' => 'date d’échéance',
            'conditions_reglement' => 'conditions de règlement',
            'notes' => 'notes',
            'items.*.description' => 'description',
            'items.*.quantite' => 'quantité',
            'items.*.prix_unitaire' => 'prix unitaire',
        ];
    }

    public function logo(): ?UploadedFile
    {
        $fichier = $this->file('logo');

        return $fichier instanceof UploadedFile ? $fichier : null;
    }
}
