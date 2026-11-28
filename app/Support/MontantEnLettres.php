<?php

namespace App\Support;

use InvalidArgumentException;

/**
 * Convertit un montant entier en toutes lettres (orthographe traditionnelle),
 * pour la mention « Arrêtée la présente facture à la somme de … ».
 *
 * Règles appliquées : « et » pour 21, 31… 71, accord de « vingt » et « cent »
 * en fin de nombre ou devant million/milliard, « mille » invariable.
 *
 * La version JavaScript de l'aperçu (resources/js/montant-en-lettres.js) doit rester alignée.
 */
final class MontantEnLettres
{
    private const UNITES = [
        'zéro', 'un', 'deux', 'trois', 'quatre', 'cinq', 'six', 'sept', 'huit', 'neuf',
        'dix', 'onze', 'douze', 'treize', 'quatorze', 'quinze', 'seize',
    ];

    private const DIZAINES = [
        2 => 'vingt', 3 => 'trente', 4 => 'quarante', 5 => 'cinquante', 6 => 'soixante',
    ];

    public const MAXIMUM = 999_999_999_999;

    public static function convertir(int $nombre): string
    {
        if ($nombre < 0 || $nombre > self::MAXIMUM) {
            throw new InvalidArgumentException("Montant hors limites : {$nombre}.");
        }

        if ($nombre === 0) {
            return self::UNITES[0];
        }

        $parties = [];
        $milliards = intdiv($nombre, 1_000_000_000);
        $millions = intdiv($nombre % 1_000_000_000, 1_000_000);
        $milliers = intdiv($nombre % 1_000_000, 1_000);
        $reste = $nombre % 1_000;

        if ($milliards > 0) {
            $parties[] = self::centaines($milliards, true).' milliard'.($milliards > 1 ? 's' : '');
        }

        if ($millions > 0) {
            $parties[] = self::centaines($millions, true).' million'.($millions > 1 ? 's' : '');
        }

        if ($milliers > 0) {
            $parties[] = $milliers === 1 ? 'mille' : self::centaines($milliers, false).' mille';
        }

        if ($reste > 0) {
            $parties[] = self::centaines($reste, true);
        }

        return implode(' ', $parties);
    }

    public static function enFrancsCfa(int $montant): string
    {
        $lettres = self::convertir($montant);

        return mb_strtoupper(mb_substr($lettres, 0, 1)).mb_substr($lettres, 1).' francs CFA';
    }

    /**
     * @param  bool  $accordFinal  vrai si « cents » / « quatre-vingts » peuvent prendre un « s »
     */
    private static function centaines(int $nombre, bool $accordFinal): string
    {
        $centaines = intdiv($nombre, 100);
        $reste = $nombre % 100;
        $mots = [];

        if ($centaines === 1) {
            $mots[] = 'cent';
        } elseif ($centaines > 1) {
            $mots[] = self::UNITES[$centaines].' cent'.($reste === 0 && $accordFinal ? 's' : '');
        }

        if ($reste > 0) {
            $mots[] = self::dizaines($reste, $accordFinal);
        }

        return implode(' ', $mots);
    }

    private static function dizaines(int $nombre, bool $accordFinal): string
    {
        if ($nombre <= 16) {
            return self::UNITES[$nombre];
        }

        if ($nombre < 20) {
            return 'dix-'.self::UNITES[$nombre - 10];
        }

        $dizaine = intdiv($nombre, 10);
        $unite = $nombre % 10;

        if ($dizaine === 7) {
            return $unite === 1 ? 'soixante et onze' : 'soixante-'.self::dizaines(10 + $unite, $accordFinal);
        }

        if ($dizaine === 8) {
            return $unite === 0 ? 'quatre-vingt'.($accordFinal ? 's' : '') : 'quatre-vingt-'.self::UNITES[$unite];
        }

        if ($dizaine === 9) {
            return 'quatre-vingt-'.self::dizaines(10 + $unite, $accordFinal);
        }

        $mot = self::DIZAINES[$dizaine];

        return match ($unite) {
            0 => $mot,
            1 => $mot.' et un',
            default => $mot.'-'.self::UNITES[$unite],
        };
    }
}
