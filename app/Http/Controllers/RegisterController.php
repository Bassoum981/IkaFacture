<?php

namespace App\Http\Controllers;

use App\Actions\CreerCompte;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class RegisterController extends Controller
{
    public function create(Request $request): View
    {
        return view('account.register', [
            'factureEnAttente' => $request->session()->has('last_facture_id'),
        ]);
    }

    /**
     * Sert à la fois le formulaire de la page (redirection) et le panneau
     * affiché après un téléchargement dans l'éditeur (JSON).
     */
    public function store(Request $request, CreerCompte $creerCompte): JsonResponse|RedirectResponse
    {
        $donnees = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', Password::min(8)],
        ], [
            'email.unique' => 'Un compte existe déjà avec cette adresse. Connectez-vous.',
        ], [
            'name' => 'nom',
            'email' => 'adresse e-mail',
            'password' => 'mot de passe',
        ]);

        $user = $creerCompte->executer($donnees, $request->session());

        Auth::login($user);
        $request->session()->regenerate();

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'redirect' => route('account.dashboard'),
            ]);
        }

        return redirect()->route('account.dashboard')->with('status', 'Votre compte est prêt.');
    }
}
