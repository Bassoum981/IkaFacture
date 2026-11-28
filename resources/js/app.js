import Alpine from 'alpinejs';
import factureEditor from './facture-editor';

const CLE_THEME = 'ikafacture:theme';

/**
 * Bascule clair/sombre. Le thème initial est appliqué par un script en ligne dans <head>
 * (avant le rendu) pour éviter un flash ; ici on ne gère que le changement manuel.
 */
Alpine.data('themeToggle', () => ({
    sombre: document.documentElement.classList.contains('dark'),

    basculer() {
        this.sombre = !this.sombre;
        document.documentElement.classList.toggle('dark', this.sombre);
        localStorage.setItem(CLE_THEME, this.sombre ? 'dark' : 'light');
    },
}));

Alpine.data('factureEditor', factureEditor);

window.Alpine = Alpine;
Alpine.start();
