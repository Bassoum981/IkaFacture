@props([
    'title' => 'IkaFacture',
    'description' => null,
    'width' => 'max-w-6xl',
    'nav' => true,
])
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }}</title>
    <script>
        (() => {
            const choix = localStorage.getItem('ikafacture:theme');
            const sombre = choix ? choix === 'dark' : matchMedia('(prefers-color-scheme: dark)').matches;
            document.documentElement.classList.toggle('dark', sombre);
        })();
    </script>
    @include('partials.seo', ['title' => $title, 'description' => $description])
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    {{ $head ?? '' }}
</head>
<body {{ $attributes->class('flex min-h-screen flex-col') }}>
<a href="#contenu" class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-50 focus:rounded-md focus:bg-accent focus:px-3 focus:py-2 focus:text-accent-fg">Aller au contenu</a>

<header class="border-b border-line">
    <div class="mx-auto flex h-14 {{ $width }} items-center justify-between gap-4 px-4 md:px-6">
        <a href="{{ route('home') }}" class="flex items-center gap-2.5 text-[15px] font-semibold tracking-tight" aria-label="IkaFacture, accueil">
            <x-logo class="size-6" />
            <span>IkaFacture</span>
        </a>

        <div class="flex items-center gap-1">
            @if($nav)
                <nav class="flex items-center gap-1" aria-label="Navigation principale">
                    @auth
                        <a href="{{ route('account.dashboard') }}" @class(['btn btn-ghost btn-sm', 'text-fg' => request()->routeIs('account.dashboard')])>Mes factures</a>
                        @unless(request()->routeIs('facture.create'))
                            <a href="{{ route('facture.create') }}" class="btn btn-primary btn-sm">Nouvelle facture</a>
                        @endunless
                    @else
                        <a href="{{ route('login') }}" class="btn btn-ghost btn-sm">Connexion</a>
                        @unless(request()->routeIs('facture.create'))
                            <a href="{{ route('facture.create') }}" class="btn btn-primary btn-sm">Créer une facture</a>
                        @endunless
                    @endauth
                </nav>
            @endif

            <button type="button" x-data="themeToggle" @click="basculer" class="btn btn-ghost btn-sm ml-1 px-2" :aria-label="sombre ? 'Passer en thème clair' : 'Passer en thème sombre'" title="Changer de thème">
                <svg x-show="!sombre" class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><path d="M21 12.8A9 9 0 1 1 11.2 3a7 7 0 0 0 9.8 9.8Z"/></svg>
                <svg x-show="sombre" x-cloak class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/></svg>
            </button>

            @auth
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button class="btn btn-ghost btn-sm px-2" title="Se déconnecter" aria-label="Se déconnecter">
                        <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><path d="M15 4h3a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2h-3M10 17l5-5-5-5M15 12H3"/></svg>
                    </button>
                </form>
            @endauth
        </div>
    </div>
</header>

@if(session('status'))
    <div class="border-b border-line bg-surface" role="status">
        <p class="mx-auto {{ $width }} px-4 py-2.5 text-sm md:px-6">{{ session('status') }}</p>
    </div>
@endif

<main id="contenu" class="flex-1">
    {{ $slot }}
</main>

<footer class="border-t border-line">
    <div class="mx-auto flex {{ $width }} flex-wrap items-center justify-between gap-2 px-4 py-5 text-[13px] text-fg-subtle md:px-6">
        <p>IkaFacture — par <a href="https://ibassoum.dev" target="_blank" rel="noopener noreferrer" class="link text-fg-muted">Ibrahim Bassoum</a></p>
        <a href="{{ route('legal.notice') }}" class="link">Mentions légales</a>
    </div>
</footer>
</body>
</html>
