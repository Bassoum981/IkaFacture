<x-layout title="Créer un compte — IkaFacture" description="Créez un compte IkaFacture pour conserver l’historique de vos factures.">
    <div class="mx-auto max-w-sm px-4 py-16 md:py-24">
        <h1 class="display text-4xl">Créer un compte</h1>
        <p class="mt-2 text-fg-muted">
            @if($factureEnAttente)
                La facture que vous venez de générer sera rattachée à votre compte.
            @else
                Gardez l’historique de vos factures et suivez leur paiement.
            @endif
        </p>

        <form method="POST" action="{{ route('register.store') }}" class="mt-8 space-y-4">
            @csrf
            <div>
                <label for="name" class="label">Nom</label>
                <input id="name" name="name" type="text" value="{{ old('name') }}" required autofocus autocomplete="name" class="input" @error('name') aria-invalid="true" @enderror>
                @error('name')<p class="field-error">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="email" class="label">Adresse e-mail</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" required autocomplete="email" class="input" @error('email') aria-invalid="true" @enderror>
                @error('email')<p class="field-error">{{ $message }}</p>@enderror
            </div>
            <div x-data="{ visible: false }">
                <label for="password" class="label">Mot de passe <span class="text-fg-subtle">(8 caractères min.)</span></label>
                <div class="relative">
                    <input id="password" name="password" :type="visible ? 'text' : 'password'" type="password" required minlength="8" autocomplete="new-password" class="input pr-20" @error('password') aria-invalid="true" @enderror>
                    <button type="button" @click="visible = !visible" class="btn btn-ghost btn-sm absolute right-1 top-1/2 -translate-y-1/2" x-text="visible ? 'Masquer' : 'Afficher'">Afficher</button>
                </div>
                @error('password')<p class="field-error">{{ $message }}</p>@enderror
            </div>
            <button class="btn btn-primary w-full py-2.5">Créer mon compte</button>
        </form>

        <p class="mt-8 border-t border-line pt-6 text-sm text-fg-muted">
            Déjà inscrit ? <a href="{{ route('login') }}" class="link text-fg">Se connecter</a>
        </p>
    </div>
</x-layout>
