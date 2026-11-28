<?php

namespace App\Http\Controllers;

use App\Enums\StatutFacture;
use App\Models\Facture;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AccountController extends Controller
{
    public const FILTRES = ['toutes', 'en_attente', 'en_retard', 'payees'];

    public function dashboard(Request $request): View
    {
        // Paramètres d'URL tolérants : une valeur inconnue revient au filtre par défaut.
        $filtre = in_array($request->query('filtre'), self::FILTRES, true) ? $request->query('filtre') : 'toutes';
        $recherche = mb_substr(trim((string) $request->query('q', '')), 0, 100);
        $factures = Facture::query()->whereBelongsTo($request->user());

        $stats = [
            'facture' => (clone $factures)->sum('total_ttc'),
            'encaisse' => (clone $factures)->where('statut', StatutFacture::Payee->value)->sum('total_ttc'),
            'en_attente' => (clone $factures)->nonPayees()->sum('total_ttc'),
            'en_retard' => (clone $factures)->enRetard()->count(),
            'nombre' => (clone $factures)->count(),
        ];

        $liste = $factures
            ->when($filtre === 'en_attente', fn (Builder $q) => $q->nonPayees())
            ->when($filtre === 'en_retard', fn (Builder $q) => $q->enRetard())
            ->when($filtre === 'payees', fn (Builder $q) => $q->where('statut', StatutFacture::Payee->value))
            ->when($recherche !== '', function (Builder $q) use ($recherche): void {
                $motif = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $recherche).'%';
                $q->where(fn (Builder $sous) => $sous
                    ->where('client_nom', 'like', $motif)
                    ->orWhere('numero_facture', 'like', $motif));
            })
            ->latest('date_emission')
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        return view('account.dashboard', [
            'factures' => $liste,
            'stats' => $stats,
            'filtre' => $filtre,
            'recherche' => $recherche,
        ]);
    }

    public function loginForm(): View
    {
        return view('account.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ], [], [
            'email' => 'adresse e-mail',
            'password' => 'mot de passe',
        ]);

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            return back()
                ->withErrors(['email' => 'Adresse e-mail ou mot de passe incorrect.'])
                ->onlyInput('email');
        }

        $request->session()->regenerate();

        return redirect()->intended(route('account.dashboard'));
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }
}
