<?php

namespace App\Policies;

use App\Models\Facture;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class FacturePolicy
{
    /**
     * Une facture d'un autre compte répond 404 : on ne révèle pas son existence.
     */
    public function view(User $user, Facture $facture): Response
    {
        return $this->proprietaire($user, $facture);
    }

    public function update(User $user, Facture $facture): Response
    {
        return $this->proprietaire($user, $facture);
    }

    private function proprietaire(User $user, Facture $facture): Response
    {
        return $facture->user_id === $user->id
            ? Response::allow()
            : Response::denyAsNotFound();
    }
}
