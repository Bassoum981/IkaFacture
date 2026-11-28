<x-layout
    title="IkaFacture — Créez vos factures en FCFA, en PDF"
    description="Rédigez une facture en FCFA avec TVA, remise et montant en lettres, téléchargez-la en PDF. Sans compte, gratuitement.">

    <section class="mx-auto grid max-w-6xl gap-14 px-4 pb-20 pt-16 md:grid-cols-[1fr_minmax(0,25rem)] md:px-6 md:pt-24">
        <div class="max-w-xl">
            <h1 class="display text-[2.75rem] leading-[1.05] md:text-[4rem]">
                Une facture propre,<br><em class="text-accent">en deux minutes.</em>
            </h1>
            <p class="mt-6 text-lg text-fg-muted">
                Saisissez vos prestations, IkaFacture calcule la TVA, applique la remise, écrit le montant en lettres et vous rend un PDF prêt à envoyer. Pas de compte à créer pour commencer.
            </p>
            <div class="mt-9 flex flex-wrap items-center gap-3">
                <a href="{{ route('facture.create') }}" class="btn btn-primary px-5 py-2.5 text-[15px]">Rédiger une facture</a>
                @guest
                    <a href="{{ route('login') }}" class="btn btn-ghost px-4 py-2.5 text-[15px]">J’ai déjà un compte</a>
                @endguest
            </div>
            <p class="mt-5 text-[13px] text-fg-subtle">Gratuit · Montants en FCFA · Données conservées uniquement si vous créez un compte</p>
        </div>

        {{-- Spécimen : reprend la mise en page réelle du PDF. --}}
        <figure class="relative" aria-label="Exemple de facture générée">
            <div class="rounded-sm bg-white p-7 text-[11px] leading-snug text-neutral-800 shadow-[0_1px_2px_rgba(0,0,0,.06),0_12px_40px_-12px_rgba(0,0,0,.25)] ring-1 ring-black/5">
                <div class="flex items-start justify-between">
                    <div>
                        <p class="font-semibold text-neutral-950">Studio Awa</p>
                        <p class="text-neutral-500">Cocody, Abidjan</p>
                    </div>
                    <div class="text-right">
                        <p class="text-[15px] font-semibold tracking-tight text-neutral-950">Facture</p>
                        <p class="text-neutral-500">FAC-{{ now()->year }}-0042</p>
                    </div>
                </div>
                <div class="mt-6 border-t border-neutral-200 pt-3">
                    <p class="text-neutral-400">Facturé à</p>
                    <p class="font-medium text-neutral-950">Kouamé & Fils SARL</p>
                </div>
                <table class="mt-5 w-full">
                    <thead class="text-neutral-400">
                    <tr class="border-b border-neutral-200"><th class="pb-1.5 text-left font-normal">Désignation</th><th class="pb-1.5 text-right font-normal">Montant</th></tr>
                    </thead>
                    <tbody class="num">
                    <tr class="border-b border-neutral-100"><td class="py-1.5">Identité visuelle</td><td class="py-1.5 text-right">350 000</td></tr>
                    <tr class="border-b border-neutral-100"><td class="py-1.5">Site vitrine — 5 pages</td><td class="py-1.5 text-right">600 000</td></tr>
                    </tbody>
                </table>
                <div class="num mt-4 ml-auto w-44 space-y-1">
                    <div class="flex justify-between text-neutral-500"><span>Total HT</span><span>950 000</span></div>
                    <div class="flex justify-between text-neutral-500"><span>TVA 18 %</span><span>171 000</span></div>
                    <div class="flex justify-between border-t border-neutral-900 pt-1 font-semibold text-neutral-950"><span>Total TTC</span><span>1 121 000</span></div>
                </div>
                <p class="mt-5 text-[10px] italic text-neutral-500">Arrêtée la présente facture à la somme de : un million cent vingt et un mille francs CFA.</p>
            </div>
        </figure>
    </section>

    <section class="border-t border-line">
        <div class="mx-auto max-w-6xl px-4 py-16 md:px-6">
            <h2 class="display text-3xl">Comment ça marche</h2>
            <ol class="mt-8 grid gap-px overflow-hidden rounded-lg border border-line bg-line md:grid-cols-3">
                @foreach([
                    ['Vous saisissez', 'Vos coordonnées, celles du client et les lignes de prestation. L’aperçu se met à jour à chaque frappe.'],
                    ['IkaFacture calcule', 'Sous-total, remise, TVA et total TTC, au franc près, avec le numéro FAC-AAAA-NNNN attribué au téléchargement.'],
                    ['Vous envoyez', 'Le PDF part chez votre client. Avec un compte, vous gardez l’historique et suivez ce qui est payé.'],
                ] as $i => [$titre, $texte])
                    <li class="bg-surface p-6">
                        <p class="display text-3xl text-accent">0{{ $i + 1 }}</p>
                        <h3 class="mt-3 font-medium">{{ $titre }}</h3>
                        <p class="mt-2 text-[15px] text-fg-muted">{{ $texte }}</p>
                    </li>
                @endforeach
            </ol>
        </div>
    </section>

    <section class="border-t border-line">
        <div class="mx-auto grid max-w-6xl gap-10 px-4 py-16 md:grid-cols-[18rem_1fr] md:px-6">
            <h2 class="display text-3xl">Questions fréquentes</h2>
            <div class="divide-y divide-line border-y border-line">
                @foreach([
                    ['Faut-il un compte ?', 'Non. Vous générez et téléchargez votre facture sans inscription. Le compte sert uniquement à retrouver vos factures, les régénérer et suivre les paiements.'],
                    ['Mes informations sont-elles conservées ?', 'Votre brouillon et vos coordonnées d’émetteur restent dans votre navigateur. Une facture générée est enregistrée pour garantir une numérotation unique ; elle n’est rattachée à vous que si vous créez un compte.'],
                    ['Quelle TVA appliquer ?', 'Le taux est libre. 18 % est proposé par défaut, comme dans la plupart des pays de l’UEMOA. Vérifiez le régime applicable à votre activité.'],
                    ['Puis-je modifier une facture déjà émise ?', 'Une facture émise ne se modifie pas. Depuis votre espace, vous pouvez la dupliquer pour en créer une nouvelle à partir de son contenu.'],
                ] as [$question, $reponse])
                    <details class="group py-4">
                        <summary class="flex cursor-pointer list-none items-center justify-between gap-4 font-medium">
                            {{ $question }}
                            <span class="text-lg text-accent transition-transform group-open:rotate-45" aria-hidden="true">+</span>
                        </summary>
                        <p class="mt-2 max-w-2xl text-fg-muted">{{ $reponse }}</p>
                    </details>
                @endforeach
            </div>
        </div>
    </section>
</x-layout>
