<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LigneFacture extends Model
{
    protected $table = 'lignes_facture';

    protected $fillable = [
        'description',
        'quantite',
        'prix_unitaire',
        'prix_total',
    ];

    protected function casts(): array
    {
        return [
            'quantite' => 'float',
            'prix_unitaire' => 'integer',
            'prix_total' => 'integer',
        ];
    }

    public function facture(): BelongsTo
    {
        return $this->belongsTo(Facture::class);
    }

    /**
     * Quantité lisible : « 2 », « 1,5 ».
     */
    public function quantiteAffichee(): string
    {
        return rtrim(rtrim(number_format($this->quantite, 2, ',', ' '), '0'), ',');
    }
}
