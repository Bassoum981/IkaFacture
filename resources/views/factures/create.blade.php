@php
    $config = [
        'routes' => [
            'store' => route('factures.store'),
            'register' => route('register.store'),
            'dashboard' => route('account.dashboard'),
        ],
        'csrf' => csrf_token(),
        'authentifie' => auth()->check(),
        'initial' => $initial,
        'duplication' => $duplication,
    ];
    $conditions = ['Paiement comptant', 'À réception de facture', '15 jours', '30 jours', '30 jours fin de mois', '50 % à la commande, 50 % à la livraison'];
@endphp

<x-layout
    title="Créer une facture — IkaFacture"
    description="Rédigez votre facture en FCFA avec aperçu en direct, TVA, remise et montant en lettres, puis téléchargez le PDF."
    width="max-w-[88rem]">

    <div x-data="factureEditor(@js($config))" class="mx-auto max-w-[88rem] px-4 md:px-6">

        {{-- Barre de titre --}}
        <div class="flex flex-wrap items-end justify-between gap-4 border-b border-line py-6">
            <div>
                <h1 class="display text-3xl">
                    @if($duplication)
                        Copie de {{ $duplication }}
                    @else
                        Nouvelle facture
                    @endif
                </h1>
                <p class="mt-1 text-sm text-fg-muted">
                    <span x-show="!brouillonRestaure">Brouillon enregistré automatiquement dans ce navigateur.</span>
                    <span x-show="brouillonRestaure" x-cloak>Votre brouillon précédent a été restauré. <button type="button" class="link" @click="recommencer()">Repartir de zéro</button></span>
                </p>
            </div>

            <div class="flex rounded-md border border-line p-0.5 lg:hidden" role="tablist" aria-label="Affichage">
                <button type="button" role="tab" :aria-selected="onglet === 'edition'" @click="onglet = 'edition'" :class="onglet === 'edition' ? 'bg-accent text-accent-fg' : 'text-fg-muted'" class="rounded px-3 py-1 text-sm font-medium">Saisie</button>
                <button type="button" role="tab" :aria-selected="onglet === 'apercu'" @click="onglet = 'apercu'" :class="onglet === 'apercu' ? 'bg-accent text-accent-fg' : 'text-fg-muted'" class="rounded px-3 py-1 text-sm font-medium">Aperçu</button>
            </div>
        </div>

        <div class="grid gap-10 py-8 lg:grid-cols-[minmax(0,1fr)_minmax(0,1.05fr)] lg:gap-14">

            {{-- ============================ SAISIE ============================ --}}
            <form :class="onglet === 'edition' ? '' : 'hidden lg:block'" @submit.prevent="generer()" novalidate class="min-w-0">

                {{-- Émetteur --}}
                <fieldset class="border-b border-line pb-8">
                    <legend class="contents">
                        <span class="flex items-baseline justify-between gap-4">
                            <span class="font-medium">De</span>
                            <span class="text-[13px] text-fg-subtle">Mémorisé pour vos prochaines factures</span>
                        </span>
                    </legend>

                    <div class="mt-5 grid gap-4 sm:grid-cols-2">
                        <div class="sm:col-span-2">
                            <label for="emetteur-nom" class="label">Votre nom ou raison sociale</label>
                            <input id="emetteur-nom" type="text" x-model="emetteur.nom" autocomplete="organization" class="input" placeholder="Studio Awa" :aria-invalid="!!erreur('emetteur.nom')">
                            <p class="field-error" x-show="erreur('emetteur.nom')" x-text="erreur('emetteur.nom')" x-cloak></p>
                        </div>
                        <div class="sm:col-span-2">
                            <label for="emetteur-adresse" class="label">Adresse</label>
                            <textarea id="emetteur-adresse" x-model="emetteur.adresse" rows="2" class="input resize-none" placeholder="Rue, quartier, ville"></textarea>
                        </div>
                        <div>
                            <label for="emetteur-contact" class="label">Téléphone ou e-mail</label>
                            <input id="emetteur-contact" type="text" x-model="emetteur.contact" class="input" placeholder="+225 07 00 00 00 00">
                        </div>
                        <div>
                            <label for="emetteur-identifiant" class="label">RCCM, NIF ou IFU <span class="text-fg-subtle">(facultatif)</span></label>
                            <input id="emetteur-identifiant" type="text" x-model="emetteur.identifiant" class="input">
                        </div>

                        <div class="sm:col-span-2">
                            <span class="label">Logo <span class="text-fg-subtle">(PNG, JPG ou WebP, 2 Mo max.)</span></span>
                            <div class="flex items-center gap-3">
                                <template x-if="logoUrl">
                                    <img :src="logoUrl" alt="" class="h-10 max-w-28 rounded border border-line bg-white object-contain p-1">
                                </template>
                                <label class="btn btn-secondary btn-sm cursor-pointer">
                                    <span x-text="logoUrl ? 'Changer' : 'Ajouter un logo'"></span>
                                    <input x-ref="logo" type="file" accept="image/png,image/jpeg,image/webp" class="sr-only" @change="choisirLogo($event)">
                                </label>
                                <button type="button" x-show="logoUrl" x-cloak @click="retirerLogo()" class="btn btn-ghost btn-sm">Retirer</button>
                            </div>
                            <p class="field-error" x-show="erreur('logo')" x-text="erreur('logo')" x-cloak></p>
                        </div>
                    </div>
                </fieldset>

                {{-- Client --}}
                <fieldset class="border-b border-line py-8">
                    <legend class="contents"><span class="font-medium">À</span></legend>
                    <div class="mt-5 grid gap-4 sm:grid-cols-2">
                        <div>
                            <label for="client-nom" class="label">Client <span aria-hidden="true">*</span></label>
                            <input id="client-nom" type="text" x-model="client.nom" @input="effacerErreur('client.nom')" required class="input" placeholder="Kouamé & Fils SARL" :aria-invalid="!!erreur('client.nom')" aria-describedby="client-nom-erreur">
                            <p id="client-nom-erreur" class="field-error" x-show="erreur('client.nom')" x-text="erreur('client.nom')" x-cloak></p>
                        </div>
                        <div>
                            <label for="client-email" class="label">E-mail <span class="text-fg-subtle">(facultatif)</span></label>
                            <input id="client-email" type="email" x-model="client.email" @input="effacerErreur('client.email')" class="input" :aria-invalid="!!erreur('client.email')">
                            <p class="field-error" x-show="erreur('client.email')" x-text="erreur('client.email')" x-cloak></p>
                        </div>
                        <div class="sm:col-span-2">
                            <label for="client-adresse" class="label">Adresse <span class="text-fg-subtle">(facultatif)</span></label>
                            <textarea id="client-adresse" x-model="client.adresse" rows="2" class="input resize-none" placeholder="Rue, quartier, ville"></textarea>
                        </div>
                    </div>
                </fieldset>

                {{-- Prestations --}}
                <fieldset class="border-b border-line py-8">
                    <legend class="contents"><span class="font-medium">Prestations</span></legend>

                    <div class="mt-5 hidden grid-cols-[minmax(0,1fr)_4.5rem_7.5rem_7rem_2rem] gap-2 px-px text-[13px] text-fg-subtle sm:grid" aria-hidden="true">
                        <span>Désignation</span><span>Qté</span><span>Prix unitaire</span><span class="text-right">Montant</span><span></span>
                    </div>

                    <ul class="mt-2 space-y-3 sm:space-y-2">
                        <template x-for="(ligne, index) in items" :key="ligne.id">
                            <li class="group grid grid-cols-[1fr_1fr_2rem] gap-2 rounded-md border border-line p-3 sm:grid-cols-[minmax(0,1fr)_4.5rem_7.5rem_7rem_2rem] sm:items-start sm:border-0 sm:p-0">
                                <div class="col-span-2 sm:col-span-1">
                                    <label :for="`ligne-${ligne.id}-description`" class="label sm:sr-only" x-text="`Désignation ${index + 1}`"></label>
                                    <input :id="`ligne-${ligne.id}-description`" data-ligne-description type="text" x-model="ligne.description" @input="effacerErreur(`items.${index}.description`)" class="input" placeholder="Prestation ou produit" :aria-invalid="!!erreur(`items.${index}.description`)">
                                    <p class="field-error" x-show="erreur(`items.${index}.description`)" x-text="erreur(`items.${index}.description`)"></p>
                                </div>
                                <div class="row-start-2 sm:row-start-auto">
                                    <label :for="`ligne-${ligne.id}-quantite`" class="label sm:sr-only">Quantité</label>
                                    <input :id="`ligne-${ligne.id}-quantite`" type="text" inputmode="decimal" x-model="ligne.quantite" @input="effacerErreur(`items.${index}.quantite`)" class="input num" :aria-invalid="!!erreur(`items.${index}.quantite`)">
                                    <p class="field-error" x-show="erreur(`items.${index}.quantite`)" x-text="erreur(`items.${index}.quantite`)"></p>
                                </div>
                                <div class="row-start-2 sm:row-start-auto">
                                    <label :for="`ligne-${ligne.id}-prix`" class="label sm:sr-only">Prix unitaire (FCFA)</label>
                                    <input :id="`ligne-${ligne.id}-prix`" type="text" inputmode="numeric" x-model="ligne.prix_unitaire" @input="effacerErreur(`items.${index}.prix_unitaire`)" class="input num" placeholder="0" :aria-invalid="!!erreur(`items.${index}.prix_unitaire`)">
                                    <p class="field-error" x-show="erreur(`items.${index}.prix_unitaire`)" x-text="erreur(`items.${index}.prix_unitaire`)"></p>
                                </div>
                                <p class="num col-span-2 row-start-3 text-sm text-fg-muted sm:col-span-1 sm:row-start-auto sm:py-2 sm:text-right sm:text-fg" x-text="montant(totalLigne(ligne))"></p>
                                <div class="col-start-3 row-start-1 flex flex-col items-center sm:col-start-auto sm:row-start-auto sm:py-1">
                                    <button type="button" @click="supprimerLigne(index)" class="btn btn-ghost btn-sm px-1.5" :aria-label="`Supprimer la ligne ${index + 1}`" title="Supprimer la ligne">
                                        <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg>
                                    </button>
                                </div>
                            </li>
                        </template>
                    </ul>

                    <button type="button" @click="ajouterLigne()" class="btn btn-secondary btn-sm mt-4">
                        <svg class="size-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
                        Ajouter une ligne
                    </button>
                    <p class="field-error" x-show="erreur('items')" x-text="erreur('items')" x-cloak></p>
                </fieldset>

                {{-- Montants --}}
                <fieldset class="border-b border-line py-8">
                    <legend class="contents"><span class="font-medium">TVA et remise</span></legend>
                    <div class="mt-5 grid gap-4 sm:grid-cols-2">
                        <div>
                            <label for="taux-tva" class="label">Taux de TVA (%)</label>
                            <div class="flex gap-2">
                                <input id="taux-tva" type="text" inputmode="decimal" x-model="tauxTva" @input="effacerErreur('tauxTva')" class="input num w-24" :aria-invalid="!!erreur('tauxTva')">
                                <div class="flex gap-1" role="group" aria-label="Taux courants">
                                    <template x-for="taux in [0, 18]" :key="taux">
                                        <button type="button" @click="tauxTva = taux" :class="Number(tauxTva) === taux ? 'border-accent bg-accent-soft text-accent' : 'border-line text-fg-muted'" class="btn btn-sm border num" x-text="`${taux} %`"></button>
                                    </template>
                                </div>
                            </div>
                            <p class="field-error" x-show="erreur('tauxTva')" x-text="erreur('tauxTva')" x-cloak></p>
                        </div>
                        <div>
                            <label for="remise" class="label">Remise (FCFA, hors taxe)</label>
                            <input id="remise" type="text" inputmode="numeric" x-model="remise" @input="effacerErreur('remise')" class="input num" placeholder="0" :aria-invalid="!!erreur('remise')">
                            <p class="mt-1.5 text-[13px] text-fg-muted" x-show="remisePlafonnee" x-cloak>La remise est limitée au sous-total.</p>
                            <p class="field-error" x-show="erreur('remise')" x-text="erreur('remise')" x-cloak></p>
                        </div>
                    </div>
                </fieldset>

                {{-- Conditions --}}
                <fieldset class="py-8">
                    <legend class="contents"><span class="font-medium">Règlement</span></legend>
                    <div class="mt-5 grid gap-4 sm:grid-cols-2">
                        <div>
                            <label for="date-echeance" class="label">Échéance <span class="text-fg-subtle">(facultatif)</span></label>
                            <input id="date-echeance" type="date" x-model="dateEcheance" @input="effacerErreur('date_echeance')" min="{{ today()->toDateString() }}" class="input num" :aria-invalid="!!erreur('date_echeance')">
                            <p class="field-error" x-show="erreur('date_echeance')" x-text="erreur('date_echeance')" x-cloak></p>
                        </div>
                        <div>
                            <label for="conditions" class="label">Conditions</label>
                            <input id="conditions" type="text" list="conditions-liste" x-model="conditionsReglement" class="input">
                            <datalist id="conditions-liste">
                                @foreach($conditions as $condition)
                                    <option value="{{ $condition }}"></option>
                                @endforeach
                            </datalist>
                        </div>
                        <div class="sm:col-span-2">
                            <label for="notes" class="label">Notes <span class="text-fg-subtle">(coordonnées bancaires, Mobile Money, remerciements…)</span></label>
                            <textarea id="notes" x-model="notes" rows="3" maxlength="2000" class="input resize-y"></textarea>
                        </div>
                    </div>
                </fieldset>

                {{-- Barre d'action --}}
                <div class="sticky bottom-0 -mx-4 border-t border-line bg-canvas/95 px-4 py-4 backdrop-blur md:-mx-6 md:px-6 lg:mx-0 lg:rounded-lg lg:border lg:px-5">
                    <p class="mb-3 text-sm text-danger" x-show="erreurGlobale" x-text="erreurGlobale" role="alert" x-cloak></p>
                    <div class="flex items-center justify-between gap-4">
                        <div>
                            <p class="text-[13px] text-fg-muted">Total TTC</p>
                            <p class="num text-xl font-semibold tracking-tight" :class="totalTtc > 0 && 'text-accent'" x-text="montant(totalTtc)"></p>
                        </div>
                        <button type="submit" class="btn btn-primary px-5 py-2.5 text-[15px]" :disabled="etat === 'envoi'">
                            <svg x-show="etat === 'envoi'" x-cloak class="size-4 animate-spin" viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="12" cy="12" r="9" stroke="currentColor" stroke-opacity=".25" stroke-width="2.5"/><path d="M21 12a9 9 0 0 0-9-9" stroke="currentColor" stroke-width="2.5"/></svg>
                            <span x-text="etat === 'envoi' ? 'Génération…' : 'Télécharger le PDF'"></span>
                        </button>
                    </div>
                </div>
            </form>

            {{-- ============================ APERÇU ============================ --}}
            <aside :class="onglet === 'apercu' ? '' : 'hidden lg:block'" class="min-w-0" aria-label="Aperçu de la facture">
                <div class="lg:sticky lg:top-6">
                    <div class="mx-auto flex aspect-[210/297] w-full max-w-[40rem] flex-col rounded-sm bg-white p-[7%] text-[11px] leading-snug text-neutral-700 shadow-[0_1px_2px_rgba(0,0,0,.06),0_16px_48px_-16px_rgba(0,0,0,.3)] ring-1 ring-black/5 sm:text-[12px]">
                        <div class="flex items-start justify-between gap-6">
                            <div class="min-w-0">
                                <template x-if="logoUrl"><img :src="logoUrl" alt="" class="mb-3 max-h-12 max-w-36 object-contain"></template>
                                <p class="font-semibold" x-text="emetteur.nom || 'Votre entreprise'" :class="emetteur.nom ? 'text-neutral-950' : 'text-neutral-300'"></p>
                                <p class="whitespace-pre-line text-neutral-500" x-text="emetteur.adresse"></p>
                                <p class="text-neutral-500" x-text="emetteur.contact"></p>
                                <p class="text-neutral-500" x-show="emetteur.identifiant" x-text="emetteur.identifiant"></p>
                            </div>
                            <div class="shrink-0 text-right">
                                <p class="text-[1.6em] font-semibold leading-none tracking-tight text-neutral-950">Facture</p>
                                <p class="mt-2 text-neutral-400">N° attribué au téléchargement</p>
                                <p class="num text-neutral-500">Émise le <span x-text="aujourdhui"></span></p>
                                <p class="num text-neutral-500" x-show="dateEcheance">Échéance le <span x-text="date(dateEcheance)"></span></p>
                            </div>
                        </div>

                        <div class="mt-[8%] border-t border-neutral-200 pt-3">
                            <p class="text-neutral-400">Facturé à</p>
                            <p class="font-medium" x-text="client.nom || 'Nom du client'" :class="client.nom ? 'text-neutral-950' : 'text-neutral-300'"></p>
                            <p class="whitespace-pre-line text-neutral-500" x-text="client.adresse"></p>
                            <p class="text-neutral-500" x-text="client.email"></p>
                        </div>

                        <table class="mt-[6%] w-full">
                            <thead>
                            <tr class="border-b border-neutral-900 text-neutral-500">
                                <th class="pb-1.5 text-left font-normal">Désignation</th>
                                <th class="w-[10%] pb-1.5 text-right font-normal">Qté</th>
                                <th class="w-[20%] pb-1.5 text-right font-normal">P.U.</th>
                                <th class="w-[22%] pb-1.5 text-right font-normal">Montant</th>
                            </tr>
                            </thead>
                            <tbody class="num">
                            <template x-for="ligne in items" :key="ligne.id">
                                <tr class="border-b border-neutral-100 align-top">
                                    <td class="py-1.5 pr-2 text-neutral-900" x-text="ligne.description || '—'"></td>
                                    <td class="py-1.5 text-right" x-text="quantite(ligne.quantite)"></td>
                                    <td class="py-1.5 text-right" x-text="chiffres(ligne.prix_unitaire)"></td>
                                    <td class="py-1.5 text-right text-neutral-900" x-text="chiffres(totalLigne(ligne))"></td>
                                </tr>
                            </template>
                            </tbody>
                        </table>

                        <div class="num ml-auto mt-4 w-[48%] space-y-1">
                            <div class="flex justify-between"><span>Sous-total HT</span><span x-text="montant(sousTotal)"></span></div>
                            <template x-if="remiseAppliquee > 0">
                                <div class="space-y-1">
                                    <div class="flex justify-between"><span>Remise</span><span x-text="`− ${montant(remiseAppliquee)}`"></span></div>
                                    <div class="flex justify-between"><span>Base HT</span><span x-text="montant(baseHt)"></span></div>
                                </div>
                            </template>
                            <div class="flex justify-between"><span x-text="`TVA ${quantite(tauxTva)} %`"></span><span x-text="montant(montantTva)"></span></div>
                            <div class="flex justify-between border-t border-neutral-900 pt-1.5 text-[1.1em] font-semibold text-neutral-950"><span>Total TTC</span><span x-text="montant(totalTtc)"></span></div>
                        </div>

                        <p class="mt-5 italic text-neutral-500" x-show="totalTtc > 0">Arrêtée la présente facture à la somme de : <span x-text="montantEnLettres.charAt(0).toLowerCase() + montantEnLettres.slice(1)"></span>.</p>

                        <div class="mt-auto space-y-1 border-t border-neutral-200 pt-3 text-neutral-500">
                            <p><span class="text-neutral-900">Conditions :</span> <span x-text="conditionsReglement || 'Paiement comptant'"></span></p>
                            <p class="whitespace-pre-line" x-show="notes" x-text="notes"></p>
                        </div>
                    </div>
                </div>
            </aside>
        </div>

        {{-- ============================ SUCCÈS ============================ --}}
        <div x-show="etat === 'termine'" x-cloak x-transition.opacity class="fixed inset-0 z-40 flex items-end justify-center bg-black/40 p-4 sm:items-center" @keydown.escape.window="etat === 'termine' && recommencer()">
            <div id="panneau-succes" tabindex="-1" role="dialog" aria-modal="true" aria-labelledby="succes-titre" class="card w-full max-w-md p-6 shadow-xl outline-none">
                <p class="text-[13px] text-fg-muted">Téléchargement lancé</p>
                <h2 id="succes-titre" class="display mt-1 text-3xl" x-text="numero ? `Facture ${numero}` : 'Facture générée'"></h2>

                @auth
                    <p class="mt-3 text-fg-muted">Elle est enregistrée dans votre espace. Vous pourrez la régénérer et suivre son paiement.</p>
                    <div class="mt-6 flex flex-wrap gap-2">
                        <a href="{{ route('account.dashboard') }}" class="btn btn-primary">Voir mes factures</a>
                        <button type="button" @click="recommencer()" class="btn btn-secondary">Nouvelle facture</button>
                    </div>
                @else
                    <p class="mt-3 text-fg-muted">Créez un compte pour la retrouver plus tard, la régénérer et suivre son paiement. Elle y sera rattachée automatiquement.</p>

                    <form @submit.prevent="creerCompte()" class="mt-5 space-y-3" novalidate>
                        <p class="text-sm text-danger" x-show="inscriptionErreurs.global" x-text="inscriptionErreurs.global" role="alert"></p>
                        <div>
                            <label for="inscription-nom" class="label">Nom</label>
                            <input id="inscription-nom" type="text" x-model="inscription.name" autocomplete="name" class="input" :aria-invalid="!!inscriptionErreurs.name">
                            <p class="field-error" x-show="inscriptionErreurs.name" x-text="inscriptionErreurs.name"></p>
                        </div>
                        <div>
                            <label for="inscription-email" class="label">Adresse e-mail</label>
                            <input id="inscription-email" type="email" x-model="inscription.email" autocomplete="email" class="input" :aria-invalid="!!inscriptionErreurs.email">
                            <p class="field-error" x-show="inscriptionErreurs.email" x-text="inscriptionErreurs.email"></p>
                        </div>
                        <div>
                            <label for="inscription-mdp" class="label">Mot de passe <span class="text-fg-subtle">(8 caractères min.)</span></label>
                            <input id="inscription-mdp" type="password" x-model="inscription.password" autocomplete="new-password" class="input" :aria-invalid="!!inscriptionErreurs.password">
                            <p class="field-error" x-show="inscriptionErreurs.password" x-text="inscriptionErreurs.password"></p>
                        </div>
                        <div class="flex flex-wrap gap-2 pt-2">
                            <button type="submit" class="btn btn-primary" :disabled="inscriptionEnvoi">Créer mon compte</button>
                            <button type="button" @click="recommencer()" class="btn btn-ghost">Plus tard</button>
                        </div>
                    </form>
                @endauth
            </div>
        </div>
    </div>
</x-layout>
