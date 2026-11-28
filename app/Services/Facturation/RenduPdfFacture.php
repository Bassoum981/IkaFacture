<?php

namespace App\Services\Facturation;

use App\Models\Facture;
use App\Support\MontantEnLettres;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

final class RenduPdfFacture
{
    public function telecharger(Facture $facture): Response
    {
        $facture->loadMissing('lignes');

        $pdf = Pdf::loadView('factures.pdf', $this->donneesVue($facture))
            ->setPaper('a4');

        $response = $pdf->download($this->nomFichier($facture));
        $response->headers->set('X-Numero-Facture', $facture->numero_facture);

        return $response;
    }

    /**
     * @return array{facture: Facture, logoData: ?string, montantEnLettres: string}
     */
    public function donneesVue(Facture $facture): array
    {
        return [
            'facture' => $facture,
            'logoData' => $this->logoEnDataUri($facture),
            'montantEnLettres' => MontantEnLettres::enFrancsCfa(max(0, (int) $facture->total_ttc)),
        ];
    }

    public function nomFichier(Facture $facture): string
    {
        return "facture-{$facture->numero_facture}.pdf";
    }

    /**
     * DomPDF ne charge pas les URL distantes ni le disque public : le logo est embarqué en base64.
     */
    private function logoEnDataUri(Facture $facture): ?string
    {
        $disque = Storage::disk('public');

        if (! $facture->logo_path || ! $disque->exists($facture->logo_path)) {
            return null;
        }

        $mime = $disque->mimeType($facture->logo_path) ?: 'image/png';

        return 'data:'.$mime.';base64,'.base64_encode($disque->get($facture->logo_path));
    }
}
