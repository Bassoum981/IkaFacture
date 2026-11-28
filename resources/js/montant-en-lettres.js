// Portage de App\Support\MontantEnLettres : les deux implémentations doivent rester identiques.

const UNITES = [
    'zéro', 'un', 'deux', 'trois', 'quatre', 'cinq', 'six', 'sept', 'huit', 'neuf',
    'dix', 'onze', 'douze', 'treize', 'quatorze', 'quinze', 'seize',
];

const DIZAINES = { 2: 'vingt', 3: 'trente', 4: 'quarante', 5: 'cinquante', 6: 'soixante' };

export const MAXIMUM = 999_999_999_999;

function dizaines(nombre, accordFinal) {
    if (nombre <= 16) return UNITES[nombre];
    if (nombre < 20) return `dix-${UNITES[nombre - 10]}`;

    const dizaine = Math.floor(nombre / 10);
    const unite = nombre % 10;

    if (dizaine === 7) {
        return unite === 1 ? 'soixante et onze' : `soixante-${dizaines(10 + unite, accordFinal)}`;
    }
    if (dizaine === 8) {
        return unite === 0 ? `quatre-vingt${accordFinal ? 's' : ''}` : `quatre-vingt-${UNITES[unite]}`;
    }
    if (dizaine === 9) {
        return `quatre-vingt-${dizaines(10 + unite, accordFinal)}`;
    }

    const mot = DIZAINES[dizaine];
    if (unite === 0) return mot;
    if (unite === 1) return `${mot} et un`;
    return `${mot}-${UNITES[unite]}`;
}

function centaines(nombre, accordFinal) {
    const c = Math.floor(nombre / 100);
    const reste = nombre % 100;
    const mots = [];

    if (c === 1) mots.push('cent');
    else if (c > 1) mots.push(`${UNITES[c]} cent${reste === 0 && accordFinal ? 's' : ''}`);

    if (reste > 0) mots.push(dizaines(reste, accordFinal));

    return mots.join(' ');
}

export function convertir(nombre) {
    const n = Math.trunc(Number(nombre) || 0);
    if (n < 0 || n > MAXIMUM) return '';
    if (n === 0) return UNITES[0];

    const milliards = Math.floor(n / 1_000_000_000);
    const millions = Math.floor((n % 1_000_000_000) / 1_000_000);
    const milliers = Math.floor((n % 1_000_000) / 1_000);
    const reste = n % 1_000;
    const parties = [];

    if (milliards > 0) parties.push(`${centaines(milliards, true)} milliard${milliards > 1 ? 's' : ''}`);
    if (millions > 0) parties.push(`${centaines(millions, true)} million${millions > 1 ? 's' : ''}`);
    if (milliers > 0) parties.push(milliers === 1 ? 'mille' : `${centaines(milliers, false)} mille`);
    if (reste > 0) parties.push(centaines(reste, true));

    return parties.join(' ');
}

export function enFrancsCfa(montant) {
    const lettres = convertir(montant);
    if (!lettres) return '';
    return `${lettres.charAt(0).toUpperCase()}${lettres.slice(1)} francs CFA`;
}
