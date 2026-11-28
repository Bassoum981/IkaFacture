<?php

namespace App\Services\Facturation;

use App\Models\Facture;
use Illuminate\Support\Facades\DB;
use LogicException;

/**
 * Attribue les numéros FAC-AAAA-NNNN. Doit être appelé dans une transaction :
 * la ligne de séquence de l'année est verrouillée (lockForUpdate) jusqu'au commit,
 * et la contrainte unique sur numero_facture reste le dernier garde-fou.
 */
final class NumeroteurFacture
{
    public function suivant(): string
    {
        if (DB::transactionLevel() === 0) {
            throw new LogicException('La numérotation des factures doit être appelée dans une transaction.');
        }

        $annee = (int) now()->format('Y');

        DB::table('invoice_sequences')->insertOrIgnore([
            'year' => $annee,
            'current_number' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $sequence = DB::table('invoice_sequences')
            ->where('year', $annee)
            ->lockForUpdate()
            ->first();

        // Recalage si des factures ont été créées hors séquence (import, données historiques).
        $plusGrandExistant = Facture::query()
            ->where('numero_facture', 'like', "FAC-{$annee}-%")
            ->pluck('numero_facture')
            ->map(static fn (string $numero): int => (int) substr($numero, strrpos($numero, '-') + 1))
            ->max() ?? 0;

        $suivant = max((int) $sequence->current_number, $plusGrandExistant) + 1;

        DB::table('invoice_sequences')
            ->where('year', $annee)
            ->update([
                'current_number' => $suivant,
                'updated_at' => now(),
            ]);

        return sprintf('FAC-%d-%04d', $annee, $suivant);
    }
}
