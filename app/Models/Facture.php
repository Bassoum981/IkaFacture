<?php

namespace App\Models;

use App\Enums\StatutFacture;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Les coordonnées du client et de l'émetteur sont copiées sur la facture :
 * un document émis ne doit pas changer si un profil est modifié ensuite.
 *
 * @property StatutFacture $statut
 */
class Facture extends Model
{
    protected $fillable = [
        'user_id',
        'client_id',
        'numero_facture',
        'date_emission',
        'date_echeance',
        'conditions_reglement',
        'emetteur_nom',
        'emetteur_adresse',
        'emetteur_contact',
        'emetteur_identifiant',
        'client_nom',
        'client_email',
        'client_adresse',
        'taux_tva',
        'total_ht',
        'remise',
        'montant_tva',
        'total_ttc',
        'notes',
        'logo_path',
        'statut',
        'date_paiement',
    ];

    protected function casts(): array
    {
        return [
            'date_emission' => 'date',
            'date_echeance' => 'date',
            'date_paiement' => 'date',
            'taux_tva' => 'float',
            'total_ht' => 'integer',
            'remise' => 'integer',
            'montant_tva' => 'integer',
            'total_ttc' => 'integer',
            'statut' => StatutFacture::class,
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Relation conservée pour le schéma existant ; le flux actuel n'utilise pas de carnet de clients.
     */
    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function lignes(): HasMany
    {
        return $this->hasMany(LigneFacture::class, 'facture_id');
    }

    public function baseHt(): int
    {
        return max(0, $this->total_ht - $this->remise);
    }

    public function estEnRetard(): bool
    {
        return ! $this->statut->estPayee()
            && $this->date_echeance !== null
            && $this->date_echeance->isBefore(today());
    }

    /**
     * @param  Builder<Facture>  $query
     */
    public function scopeNonPayees(Builder $query): void
    {
        $query->where('statut', '!=', StatutFacture::Payee->value);
    }

    /**
     * @param  Builder<Facture>  $query
     */
    public function scopeEnRetard(Builder $query): void
    {
        $query->nonPayees()
            ->whereNotNull('date_echeance')
            ->whereDate('date_echeance', '<', today());
    }
}
