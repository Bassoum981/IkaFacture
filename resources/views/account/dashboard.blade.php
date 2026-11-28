@php
    $fcfa = static fn (int|float $montant): string => number_format((float) $montant, 0, ',', ' ');
    $onglets = [
        'toutes' => 'Toutes',
        'en_attente' => 'En attente',
        'en_retard' => 'En retard',
        'payees' => 'Payées',
    ];
@endphp

<x-layout title="Mes factures — IkaFacture" description="Votre historique de factures IkaFacture.">
    <div class="mx-auto max-w-6xl px-4 py-10 md:px-6">
        <div>
            <p class="text-sm text-fg-muted">{{ auth()->user()->name }}</p>
            <h1 class="display mt-1 text-4xl">Mes factures</h1>
        </div>

        @if($stats['nombre'] === 0)
            <section class="mt-10 rounded-lg border border-dashed border-line-strong px-6 py-16 text-center">
                <h2 class="display text-2xl">Aucune facture pour l’instant</h2>
                <p class="mx-auto mt-2 max-w-sm text-fg-muted">Les factures que vous générez en étant connecté apparaîtront ici, avec leur statut de paiement.</p>
                <a href="{{ route('facture.create') }}" class="btn btn-primary mt-6">Rédiger ma première facture</a>
            </section>
        @else
            <dl class="mt-10 grid grid-cols-2 gap-px overflow-hidden rounded-lg border border-line bg-line lg:grid-cols-4">
                <div class="bg-surface p-5">
                    <dt class="flex items-center gap-2 text-[13px] text-fg-muted"><span class="size-2 rounded-full bg-accent" aria-hidden="true"></span>Facturé</dt>
                    <dd class="num mt-1 text-xl font-semibold tracking-tight">{{ $fcfa($stats['facture']) }} <span class="text-sm font-normal text-fg-subtle">FCFA</span></dd>
                </div>
                <div class="bg-surface p-5">
                    <dt class="flex items-center gap-2 text-[13px] text-fg-muted"><span class="size-2 rounded-full bg-success" aria-hidden="true"></span>Encaissé</dt>
                    <dd class="num mt-1 text-xl font-semibold tracking-tight">{{ $fcfa($stats['encaisse']) }} <span class="text-sm font-normal text-fg-subtle">FCFA</span></dd>
                </div>
                <div class="bg-surface p-5">
                    <dt class="flex items-center gap-2 text-[13px] text-fg-muted"><span class="size-2 rounded-full bg-warning" aria-hidden="true"></span>Reste à encaisser</dt>
                    <dd class="num mt-1 text-xl font-semibold tracking-tight">{{ $fcfa($stats['en_attente']) }} <span class="text-sm font-normal text-fg-subtle">FCFA</span></dd>
                </div>
                <div class="bg-surface p-5">
                    <dt class="flex items-center gap-2 text-[13px] text-fg-muted"><span class="size-2 rounded-full bg-danger" aria-hidden="true"></span>En retard</dt>
                    <dd @class(['num mt-1 text-xl font-semibold tracking-tight', 'text-danger' => $stats['en_retard'] > 0])>{{ $stats['en_retard'] }} <span class="text-sm font-normal text-fg-subtle">{{ $stats['en_retard'] > 1 ? 'factures' : 'facture' }}</span></dd>
                </div>
            </dl>

            <div class="mt-10 flex flex-wrap items-center justify-between gap-3">
                <nav class="flex flex-wrap gap-1" aria-label="Filtrer les factures">
                    @foreach($onglets as $cle => $libelle)
                        <a href="{{ route('account.dashboard', array_filter(['filtre' => $cle === 'toutes' ? null : $cle, 'q' => $recherche ?: null])) }}"
                           @class(['btn btn-sm', 'btn-secondary' => $filtre === $cle, 'btn-ghost' => $filtre !== $cle])
                           @if($filtre === $cle) aria-current="page" @endif>{{ $libelle }}</a>
                    @endforeach
                </nav>
                <form method="GET" action="{{ route('account.dashboard') }}" role="search" class="w-full sm:w-72">
                    @if($filtre !== 'toutes')<input type="hidden" name="filtre" value="{{ $filtre }}">@endif
                    <label for="recherche" class="sr-only">Rechercher un client ou un numéro</label>
                    <input id="recherche" type="search" name="q" value="{{ $recherche }}" placeholder="Client ou numéro…" class="input py-1.5 text-sm">
                </form>
            </div>

            @if($factures->isEmpty())
                <p class="mt-6 rounded-lg border border-line px-5 py-10 text-center text-fg-muted">Aucune facture ne correspond à ce filtre.</p>
            @else
                <div class="mt-4 overflow-x-auto rounded-lg border border-line bg-surface">
                    <table class="w-full min-w-[720px] text-left text-sm">
                        <thead class="border-b border-line text-[13px] text-fg-muted">
                        <tr>
                            <th scope="col" class="px-4 py-3 font-normal">Numéro</th>
                            <th scope="col" class="px-4 py-3 font-normal">Client</th>
                            <th scope="col" class="px-4 py-3 font-normal">Émise le</th>
                            <th scope="col" class="px-4 py-3 font-normal">Échéance</th>
                            <th scope="col" class="px-4 py-3 text-right font-normal">Total TTC</th>
                            <th scope="col" class="px-4 py-3 font-normal">Statut</th>
                            <th scope="col" class="px-4 py-3"><span class="sr-only">Actions</span></th>
                        </tr>
                        </thead>
                        <tbody class="divide-y divide-line">
                        @foreach($factures as $facture)
                            @php $retard = $facture->estEnRetard(); @endphp
                            <tr class="transition-colors hover:bg-surface-muted/60">
                                <td class="num whitespace-nowrap px-4 py-3 font-medium">{{ $facture->numero_facture }}</td>
                                <td class="max-w-[16rem] truncate px-4 py-3">{{ $facture->client_nom }}</td>
                                <td class="num whitespace-nowrap px-4 py-3 text-fg-muted">{{ $facture->date_emission?->format('d/m/Y') }}</td>
                                <td @class(['num whitespace-nowrap px-4 py-3', 'text-fg-muted' => ! $retard, 'font-medium text-danger' => $retard])>{{ $facture->date_echeance?->format('d/m/Y') ?? '—' }}</td>
                                <td class="num whitespace-nowrap px-4 py-3 text-right">{{ $fcfa($facture->total_ttc) }}</td>
                                <td class="px-4 py-3">
                                    @if($facture->statut->estPayee())
                                        <span class="badge badge-success"><span class="size-1.5 rounded-full bg-success"></span>Payée</span>
                                    @elseif($retard)
                                        <span class="badge badge-danger"><span class="size-1.5 rounded-full bg-danger"></span>En retard</span>
                                    @else
                                        <span class="badge badge-warning"><span class="size-1.5 rounded-full bg-warning"></span>{{ $facture->statut->libelle() }}</span>
                                    @endif
                                </td>
                                <td class="px-4 py-2">
                                    <div class="flex items-center justify-end gap-1">
                                        <form method="POST" action="{{ route('factures.statut', $facture) }}">
                                            @csrf
                                            @method('PATCH')
                                            @if($facture->statut->estPayee())
                                                <input type="hidden" name="statut" value="{{ \App\Enums\StatutFacture::Generee->value }}">
                                                <button class="btn btn-ghost btn-sm" title="Remettre en attente">Annuler le paiement</button>
                                            @else
                                                <input type="hidden" name="statut" value="{{ \App\Enums\StatutFacture::Payee->value }}">
                                                <button class="btn btn-ghost btn-sm">Marquer payée</button>
                                            @endif
                                        </form>
                                        <a href="{{ route('facture.create', ['depuis' => $facture->id]) }}" class="btn btn-ghost btn-sm" title="Créer une nouvelle facture à partir de celle-ci">Dupliquer</a>
                                        <a href="{{ route('factures.download', $facture) }}" class="btn btn-secondary btn-sm">PDF</a>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>

                @if($factures->hasPages())
                    <div class="mt-4">{{ $factures->links('partials.pagination') }}</div>
                @endif
            @endif
        @endif
    </div>
</x-layout>
