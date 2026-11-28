<?php

namespace App\Actions;

use App\Models\Facture;
use App\Models\User;
use Illuminate\Contracts\Session\Session;
use Illuminate\Support\Facades\DB;

/**
 * Crée un compte et lui rattache la facture générée en invité pendant la session.
 */
final class CreerCompte
{
    /**
     * @param  array{name: string, email: string, password: string}  $donnees
     */
    public function executer(array $donnees, Session $session): User
    {
        return DB::transaction(function () use ($donnees, $session): User {
            $user = User::create([
                'name' => $donnees['name'],
                'email' => mb_strtolower($donnees['email']),
                'password' => $donnees['password'],
            ]);

            if ($factureId = $session->pull('last_facture_id')) {
                Facture::whereKey($factureId)
                    ->whereNull('user_id')
                    ->update(['user_id' => $user->id]);
            }

            return $user;
        });
    }
}
