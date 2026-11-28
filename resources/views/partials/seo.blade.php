@php
    $seoTitle = $title ?? 'IkaFacture — Créez vos factures simplement';
    $seoDescription = $description ?? 'Créez une facture claire en FCFA, téléchargez-la en PDF et retrouvez votre historique.';
    $seoUrl = $canonical ?? url()->current();
    $seoImage = $image ?? asset('favicon.svg');
@endphp
<meta name="description" content="{{ $seoDescription }}">
<meta name="robots" content="{{ app()->environment('production') ? 'index, follow' : 'noindex, nofollow' }}">
<meta name="theme-color" content="#f7f7f6" media="(prefers-color-scheme: light)">
<meta name="theme-color" content="#0b0b0b" media="(prefers-color-scheme: dark)">
<link rel="canonical" href="{{ $seoUrl }}">
<link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
<meta property="og:type" content="website">
<meta property="og:locale" content="fr_FR">
<meta property="og:site_name" content="IkaFacture">
<meta property="og:title" content="{{ $seoTitle }}">
<meta property="og:description" content="{{ $seoDescription }}">
<meta property="og:image" content="{{ $seoImage }}">
<meta property="og:url" content="{{ $seoUrl }}">
<meta name="twitter:card" content="summary">
<meta name="twitter:title" content="{{ $seoTitle }}">
<meta name="twitter:description" content="{{ $seoDescription }}">
<meta name="twitter:image" content="{{ $seoImage }}">
