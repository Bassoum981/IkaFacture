<x-layout title="Connexion — IkaFacture" description="Connectez-vous pour retrouver vos factures IkaFacture.">
    <div class="mx-auto max-w-sm px-4 py-16 md:py-24">
        <h1 class="display text-4xl">Connexion</h1>
        <p class="mt-2 text-fg-muted">Retrouvez vos factures et leur suivi de paiement.</p>

        <form method="POST" action="{{ route('login.store') }}" class="mt-8 space-y-4">
            @csrf
            <div>
                <label for="email" class="label">Adresse e-mail</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus autocomplete="email" class="input" @error('email') aria-invalid="true" aria-describedby="email-erreur" @enderror>
                @error('email')<p id="email-erreur" class="field-error">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="password" class="label">Mot de passe</label>
                <input id="password" name="password" type="password" required autocomplete="current-password" class="input" @error('password') aria-invalid="true" @enderror>
                @error('password')<p class="field-error">{{ $message }}</p>@enderror
            </div>
            <label class="flex items-center gap-2 text-sm text-fg-muted">
                <input type="checkbox" name="remember" value="1" class="size-4 rounded border-line-strong accent-fg"> Rester connecté
            </label>
            <button class="btn btn-primary w-full py-2.5">Se connecter</button>
        </form>

        <p class="mt-8 border-t border-line pt-6 text-sm text-fg-muted">
            Pas encore de compte ? <a href="{{ route('register') }}" class="link text-fg">Créer un compte</a>
        </p>
    </div>
</x-layout>
