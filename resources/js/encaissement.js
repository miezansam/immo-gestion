import { formatFcfa } from './form-modal';

const MOIS = ['Janvier', 'Février', 'Mars', 'Avril', 'Mai', 'Juin', 'Juillet', 'Août', 'Septembre', 'Octobre', 'Novembre', 'Décembre'];
const COURT = ['Janv.', 'Févr.', 'Mars', 'Avr.', 'Mai', 'Juin', 'Juil.', 'Août', 'Sept.', 'Oct.', 'Nov.', 'Déc.'];

const ym = (annee, mois) => `${annee}-${String(mois).padStart(2, '0')}`;

/**
 * Formulaire d'encaissement des loyers.
 *
 * contrats : [{ id, locataire, bien, loyer, debut: 'YYYY-MM', fin: 'YYYY-MM' }]
 * existants : { [contratId]: { 'YYYY-MM': { statut, reste } } }
 */
export function encaissement({ contrats = [], existants = {}, old = {} }) {
    const today = new Date();

    return {
        contrats,
        existants,
        contratId: old.contrat_id ? String(old.contrat_id) : (contrats.length === 1 ? String(contrats[0].id) : ''),
        mode: old.type_selection === 'multiple' ? 'multiple' : 'simple',
        annee: today.getFullYear(),
        simple: old.mois_annee || '',
        multiples: Array.isArray(old.mois_multiples) ? [...old.mois_multiples] : [],
        montant: old.montant_paye || '',
        montantManuel: !!old.montant_paye,
        moisCourt: COURT,

        init() {
            if (this.contrat) this.cadrerAnnee();
            this.$watch('contratId', () => {
                this.simple = '';
                this.multiples = [];
                this.montantManuel = false;
                this.cadrerAnnee();
                // On propose d'emblée le premier mois restant à régler.
                const prochain = this.premierMoisDu();
                if (prochain) this.mode === 'simple' ? (this.simple = prochain) : this.multiples.push(prochain);
                this.recalculer();
            });
            this.$watch('mode', (mode) => {
                // La sélection suit le changement de mode.
                if (mode === 'multiple' && this.simple && !this.multiples.length) this.multiples = [this.simple];
                if (mode === 'simple' && !this.simple && this.multiples.length) this.simple = this.multiples[0];
                this.montantManuel = false;
                this.recalculer();
            });
            if (!this.montantManuel) this.recalculer();
        },

        get contrat() {
            return this.contrats.find((c) => String(c.id) === String(this.contratId)) || null;
        },

        get bornes() {
            if (!this.contrat) return null;
            const [ad, md] = this.contrat.debut.split('-').map(Number);
            const [af, mf] = this.contrat.fin.split('-').map(Number);
            return { ad, md, af, mf };
        },

        cadrerAnnee() {
            const b = this.bornes;
            if (!b) return;
            // On se place sur la première année contenant un mois à régler.
            const cible = this.premierMoisDu() || this.contrat.debut;
            this.annee = Math.min(b.af, Math.max(b.ad, Number(cible.split('-')[0])));
        },

        premierMoisDu() {
            const b = this.bornes;
            if (!b) return null;
            for (let a = b.ad; a <= b.af; a++) {
                for (let m = 1; m <= 12; m++) {
                    const etat = this.etat(a, m);
                    if (!etat.hors && etat.statut !== 'paye') return ym(a, m);
                }
            }
            return null;
        },

        changerAnnee(delta) {
            const b = this.bornes;
            if (!b) return;
            this.annee = Math.min(b.af, Math.max(b.ad, this.annee + delta));
        },

        get peutReculer() {
            return this.bornes && this.annee > this.bornes.ad;
        },

        get peutAvancer() {
            return this.bornes && this.annee < this.bornes.af;
        },

        etat(annee, mois) {
            const cle = ym(annee, mois);
            const b = this.bornes;
            const hors = !b || annee < b.ad || (annee === b.ad && mois < b.md) || annee > b.af || (annee === b.af && mois > b.mf);
            const existant = this.existants[this.contratId]?.[cle] || null;
            return {
                cle,
                hors,
                statut: existant?.statut || null,
                reste: existant ? Number(existant.reste) : null,
                selectionne: this.mode === 'simple' ? this.simple === cle : this.multiples.includes(cle),
                courant: cle === ym(today.getFullYear(), today.getMonth() + 1),
            };
        },

        get grille() {
            return Array.from({ length: 12 }, (_, i) => ({ ...this.etat(this.annee, i + 1), index: i }));
        },

        choisir(mois) {
            if (mois.hors || mois.statut === 'paye') return;
            if (this.mode === 'simple') {
                this.simple = this.simple === mois.cle ? '' : mois.cle;
            } else {
                const i = this.multiples.indexOf(mois.cle);
                i >= 0 ? this.multiples.splice(i, 1) : this.multiples.push(mois.cle);
                this.multiples.sort();
            }
            this.montantManuel = false;
            this.recalculer();
        },

        retirer(cle) {
            this.multiples = this.multiples.filter((m) => m !== cle);
            this.recalculer();
        },

        du(cle) {
            if (!this.contrat || !cle) return 0;
            const [a, m] = cle.split('-').map(Number);
            const e = this.etat(a, m);
            if (e.statut === 'paye') return 0;
            if (e.statut === 'partiel') return e.reste;
            return Number(this.contrat.loyer);
        },

        get totalDu() {
            return this.mode === 'simple' ? this.du(this.simple) : this.multiples.reduce((s, c) => s + this.du(c), 0);
        },

        get nbMois() {
            return this.mode === 'simple' ? (this.simple ? 1 : 0) : this.multiples.length;
        },

        recalculer() {
            if (!this.montantManuel) this.montant = this.totalDu || '';
        },

        get estAcompte() {
            return this.mode === 'simple' && this.simple && Number(this.montant) > 0 && Number(this.montant) < this.totalDu;
        },

        get reste() {
            return Math.max(0, this.totalDu - (Number(this.montant) || 0));
        },

        get pret() {
            return this.contrat && this.nbMois > 0 && Number(this.montant) > 0 && Number(this.montant) <= this.totalDu;
        },

        libelle(cle) {
            if (!cle) return '';
            const [a, m] = cle.split('-').map(Number);
            return `${MOIS[m - 1]} ${a}`;
        },

        infoMoisSimple() {
            if (!this.simple) return null;
            const [a, m] = this.simple.split('-').map(Number);
            const e = this.etat(a, m);
            if (e.statut === 'partiel') return { ton: 'warning', texte: `Acompte déjà versé : reste ${formatFcfa(e.reste)} à régler.` };
            return { ton: 'ok', texte: `${this.libelle(this.simple)} : aucun versement enregistré.` };
        },

        fcfa: formatFcfa,
    };
}
