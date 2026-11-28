import { enFrancsCfa } from './montant-en-lettres';

const CLE_BROUILLON = 'ikafacture:brouillon:v1';
const CLE_EMETTEUR = 'ikafacture:emetteur:v1';
const TAILLE_MAX_LOGO = 2 * 1024 * 1024;
const TYPES_LOGO = ['image/png', 'image/jpeg', 'image/webp'];

const formatMontant = new Intl.NumberFormat('fr-FR', { maximumFractionDigits: 0 });
const formatQuantite = new Intl.NumberFormat('fr-FR', { maximumFractionDigits: 2 });
const formatDate = new Intl.DateTimeFormat('fr-FR', { day: '2-digit', month: '2-digit', year: 'numeric' });

let compteurLignes = 0;

function nouvelleLigne(ligne = {}) {
    compteurLignes += 1;

    return {
        id: compteurLignes,
        description: ligne.description ?? '',
        quantite: ligne.quantite ?? 1,
        prix_unitaire: ligne.prix_unitaire ?? '',
    };
}

function lire(cle) {
    try {
        return JSON.parse(localStorage.getItem(cle) ?? 'null');
    } catch {
        return null;
    }
}

function ecrire(cle, valeur) {
    try {
        localStorage.setItem(cle, JSON.stringify(valeur));
    } catch {
        // Stockage indisponible (navigation privée, quota) : l'éditeur reste utilisable.
    }
}

function nombre(valeur) {
    const n = Number(String(valeur ?? '').replace(/[\s\u00a0\u202f]/g, '').replace(',', '.'));
    return Number.isFinite(n) ? n : 0;
}

function etatVide() {
    return {
        emetteur: { nom: '', adresse: '', contact: '', identifiant: '' },
        client: { nom: '', email: '', adresse: '' },
        tauxTva: 18,
        remise: '',
        dateEcheance: '',
        conditionsReglement: 'Paiement comptant',
        notes: '',
        items: [nouvelleLigne()],
    };
}

/**
 * Éditeur de facture. Les règles de calcul reproduisent App\Services\Facturation\CalculateurFacture.
 *
 * @param {{routes: {store: string, register: string, dashboard: string}, csrf: string, authentifie: boolean, initial: object, duplication: ?string}} config
 */
export default function factureEditor(config) {
    return {
        ...etatVide(),

        onglet: 'edition',
        logoFichier: null,
        logoUrl: null,
        erreurs: {},
        erreurGlobale: '',
        etat: 'saisie', // saisie | envoi | termine
        numero: null,
        brouillonRestaure: false,
        inscription: { name: '', email: '', password: '' },
        inscriptionErreurs: {},
        inscriptionEnvoi: false,
        aujourdhui: formatDate.format(new Date()),

        init() {
            this.hydrater();

            this.$watch(
                () => JSON.stringify(this.instantane()),
                () => ecrire(CLE_BROUILLON, this.instantane()),
            );
        },

        hydrater() {
            const initial = config.initial ?? {};
            const brouillon = config.duplication ? null : lire(CLE_BROUILLON);
            const emetteurMemorise = lire(CLE_EMETTEUR);

            const source = config.duplication ? initial : (brouillon ?? {});

            this.emetteur = {
                ...this.emetteur,
                ...(initial.emetteur ?? {}),
                ...(emetteurMemorise ?? {}),
                ...(source.emetteur ?? {}),
            };

            if (source.client) this.client = { ...this.client, ...source.client };
            if (source.tauxTva !== undefined) this.tauxTva = source.tauxTva;
            if (source.remise !== undefined) this.remise = source.remise || '';
            if (source.dateEcheance) this.dateEcheance = source.dateEcheance;
            if (source.conditionsReglement) this.conditionsReglement = source.conditionsReglement;
            if (source.notes) this.notes = source.notes;
            if (Array.isArray(source.items) && source.items.length > 0) {
                this.items = source.items.map((ligne) => nouvelleLigne(ligne));
            }

            this.brouillonRestaure = Boolean(brouillon && brouillon.client?.nom);
        },

        instantane() {
            return {
                emetteur: this.emetteur,
                client: this.client,
                tauxTva: this.tauxTva,
                remise: this.remise,
                dateEcheance: this.dateEcheance,
                conditionsReglement: this.conditionsReglement,
                notes: this.notes,
                items: this.items.map(({ description, quantite, prix_unitaire }) => ({ description, quantite, prix_unitaire })),
            };
        },

        recommencer() {
            const emetteur = { ...this.emetteur };
            Object.assign(this, etatVide());
            this.emetteur = emetteur;
            this.erreurs = {};
            this.erreurGlobale = '';
            this.etat = 'saisie';
            this.numero = null;
            this.brouillonRestaure = false;
            localStorage.removeItem(CLE_BROUILLON);
            this.$nextTick(() => document.getElementById('client-nom')?.focus());
        },

        // Lignes ---------------------------------------------------------------

        ajouterLigne() {
            this.items.push(nouvelleLigne());
            this.$nextTick(() => {
                const champs = document.querySelectorAll('[data-ligne-description]');
                champs[champs.length - 1]?.focus();
            });
        },

        supprimerLigne(index) {
            if (this.items.length === 1) {
                this.items = [nouvelleLigne()];
                return;
            }
            this.items.splice(index, 1);
        },

        deplacerLigne(index, sens) {
            const cible = index + sens;
            if (cible < 0 || cible >= this.items.length) return;
            const [ligne] = this.items.splice(index, 1);
            this.items.splice(cible, 0, ligne);
        },

        // Calculs --------------------------------------------------------------

        totalLigne(ligne) {
            return Math.round(nombre(ligne.quantite) * Math.trunc(nombre(ligne.prix_unitaire)));
        },

        get sousTotal() {
            return this.items.reduce((somme, ligne) => somme + this.totalLigne(ligne), 0);
        },

        get remiseAppliquee() {
            return Math.min(Math.max(0, Math.trunc(nombre(this.remise))), this.sousTotal);
        },

        get remisePlafonnee() {
            return Math.trunc(nombre(this.remise)) > this.sousTotal;
        },

        get baseHt() {
            return this.sousTotal - this.remiseAppliquee;
        },

        get montantTva() {
            return Math.round((this.baseHt * nombre(this.tauxTva)) / 100);
        },

        get totalTtc() {
            return this.baseHt + this.montantTva;
        },

        get montantEnLettres() {
            return enFrancsCfa(this.totalTtc);
        },

        get lignesRemplies() {
            return this.items.filter((ligne) => ligne.description.trim() !== '');
        },

        montant(valeur) {
            return `${formatMontant.format(valeur || 0)} FCFA`;
        },

        chiffres(valeur) {
            return formatMontant.format(Math.trunc(nombre(valeur)));
        },

        quantite(valeur) {
            return formatQuantite.format(nombre(valeur));
        },

        date(valeur) {
            if (!valeur) return '';
            const [annee, mois, jour] = valeur.split('-').map(Number);
            return formatDate.format(new Date(annee, mois - 1, jour));
        },

        // Logo -----------------------------------------------------------------

        choisirLogo(evenement) {
            const fichier = evenement.target.files?.[0];
            delete this.erreurs.logo;

            if (!fichier) return;

            if (!TYPES_LOGO.includes(fichier.type)) {
                this.erreurs.logo = 'Le logo doit être une image PNG, JPG ou WebP.';
                evenement.target.value = '';
                return;
            }

            if (fichier.size > TAILLE_MAX_LOGO) {
                this.erreurs.logo = 'Le logo ne doit pas dépasser 2 Mo.';
                evenement.target.value = '';
                return;
            }

            this.logoFichier = fichier;
            const lecteur = new FileReader();
            lecteur.onload = (e) => {
                this.logoUrl = e.target.result;
            };
            lecteur.readAsDataURL(fichier);
        },

        retirerLogo() {
            this.logoFichier = null;
            this.logoUrl = null;
            if (this.$refs.logo) this.$refs.logo.value = '';
        },

        // Erreurs --------------------------------------------------------------

        erreur(cle) {
            return this.erreurs[cle] ?? '';
        },

        effacerErreur(cle) {
            if (this.erreurs[cle]) delete this.erreurs[cle];
        },

        validerLocalement() {
            const erreurs = {};

            if (!this.client.nom.trim()) erreurs['client.nom'] = 'Indiquez le nom du client.';

            this.items.forEach((ligne, index) => {
                if (!ligne.description.trim()) erreurs[`items.${index}.description`] = 'Décrivez la prestation.';
                if (nombre(ligne.quantite) <= 0) erreurs[`items.${index}.quantite`] = 'Quantité supérieure à zéro.';
                if (String(ligne.prix_unitaire).trim() === '' || nombre(ligne.prix_unitaire) < 0) {
                    erreurs[`items.${index}.prix_unitaire`] = 'Prix requis.';
                }
            });

            this.erreurs = { ...erreurs, ...(this.erreurs.logo ? { logo: this.erreurs.logo } : {}) };

            return Object.keys(erreurs).length === 0;
        },

        afficherPremiereErreur() {
            this.onglet = 'edition';
            this.$nextTick(() => {
                const champ = document.querySelector('[aria-invalid="true"]');
                champ?.focus({ preventScroll: true });
                champ?.scrollIntoView({ block: 'center', behavior: 'smooth' });
            });
        },

        // Envoi ----------------------------------------------------------------

        async generer() {
            this.erreurGlobale = '';

            if (!this.validerLocalement()) {
                this.afficherPremiereErreur();
                return;
            }

            this.etat = 'envoi';

            const donnees = new FormData();
            donnees.append('emetteur', JSON.stringify(this.emetteur));
            donnees.append('client', JSON.stringify(this.client));
            donnees.append('items', JSON.stringify(this.instantane().items.map((ligne) => ({
                ...ligne,
                quantite: nombre(ligne.quantite),
                prix_unitaire: Math.trunc(nombre(ligne.prix_unitaire)),
            }))));
            donnees.append('tauxTva', nombre(this.tauxTva));
            donnees.append('remise', Math.trunc(nombre(this.remise)));
            donnees.append('date_echeance', this.dateEcheance);
            donnees.append('conditions_reglement', this.conditionsReglement);
            donnees.append('notes', this.notes);
            if (this.logoFichier) donnees.append('logo', this.logoFichier);

            try {
                const reponse = await fetch(config.routes.store, {
                    method: 'POST',
                    headers: { Accept: 'application/json', 'X-CSRF-TOKEN': config.csrf },
                    body: donnees,
                });

                if (reponse.status === 422) {
                    const corps = await reponse.json();
                    this.erreurs = Object.fromEntries(
                        Object.entries(corps.errors ?? {}).map(([cle, messages]) => [cle, messages[0]]),
                    );
                    this.erreurGlobale = 'Certains champs sont à corriger.';
                    this.etat = 'saisie';
                    this.afficherPremiereErreur();
                    return;
                }

                if (reponse.status === 419) {
                    throw new Error('Votre session a expiré. Rechargez la page : votre saisie est conservée.');
                }

                if (reponse.status === 429) {
                    throw new Error('Trop de factures générées en peu de temps. Patientez une minute.');
                }

                if (!reponse.ok) {
                    throw new Error('La génération a échoué. Réessayez dans un instant.');
                }

                this.numero = reponse.headers.get('X-Numero-Facture');
                this.telecharger(await reponse.blob(), this.numero);

                ecrire(CLE_EMETTEUR, this.emetteur);
                localStorage.removeItem(CLE_BROUILLON);
                this.etat = 'termine';
                this.$nextTick(() => document.getElementById('panneau-succes')?.focus());
            } catch (erreur) {
                this.erreurGlobale = erreur instanceof TypeError
                    ? 'Connexion impossible. Vérifiez votre réseau.'
                    : erreur.message;
                this.etat = 'saisie';
            }
        },

        telecharger(blob, numero) {
            const url = URL.createObjectURL(new Blob([blob], { type: 'application/pdf' }));
            const lien = document.createElement('a');
            lien.href = url;
            lien.download = numero ? `facture-${numero}.pdf` : 'facture.pdf';
            document.body.appendChild(lien);
            lien.click();
            lien.remove();
            setTimeout(() => URL.revokeObjectURL(url), 1000);
        },

        async creerCompte() {
            this.inscriptionErreurs = {};
            this.inscriptionEnvoi = true;

            try {
                const reponse = await fetch(config.routes.register, {
                    method: 'POST',
                    headers: {
                        Accept: 'application/json',
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': config.csrf,
                    },
                    body: JSON.stringify(this.inscription),
                });

                const corps = await reponse.json().catch(() => ({}));

                if (reponse.status === 422) {
                    this.inscriptionErreurs = Object.fromEntries(
                        Object.entries(corps.errors ?? {}).map(([cle, messages]) => [cle, messages[0]]),
                    );
                    return;
                }

                if (!reponse.ok) {
                    this.inscriptionErreurs = { global: corps.message || 'Inscription impossible pour le moment.' };
                    return;
                }

                window.location.href = corps.redirect ?? config.routes.dashboard;
            } catch {
                this.inscriptionErreurs = { global: 'Connexion impossible. Vérifiez votre réseau.' };
            } finally {
                this.inscriptionEnvoi = false;
            }
        },
    };
}
