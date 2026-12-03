/**
 * Modale de formulaire (composant Alpine « formModal »), utilisée par <x-ui.form-modal>.
 *
 * - ouverture : window.openModal('nom') ou $dispatch('open-modal', 'nom')
 * - formulaires en plusieurs étapes : chaque panneau porte [data-step]
 * - validation native étape par étape, retour automatique sur l'étape en erreur
 * - confirmation avant d'abandonner une saisie, Échap, piège du focus, scroll verrouillé
 */
const FOCUSABLE = 'a[href], button:not([disabled]), input:not([disabled]):not([type="hidden"]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])';

const isVisible = (el) => !!(el.offsetWidth || el.offsetHeight || el.getClientRects().length);

export function formModal({ name, show = false, steps = 0, errors = false }) {
    return {
        name,
        steps,
        isOpen: false,
        step: 0,
        maxStep: 0,
        dirty: false,

        init() {
            if (show) {
                this.$nextTick(() => {
                    this.open();
                    if (errors) this.jumpToFirstError();
                });
            }
        },

        open() {
            this.isOpen = true;
            document.documentElement.classList.add('overflow-hidden');
            this.$nextTick(() => setTimeout(() => this.focusFirst(), 80));
        },

        async close(force = false) {
            if (!this.isOpen) return;
            if (!force && this.dirty) {
                const ok = await window.confirmAction({
                    title: 'Abandonner la saisie ?',
                    html: 'Les informations saisies dans ce formulaire ne seront pas enregistrées.',
                    confirmText: 'Abandonner',
                    danger: true,
                });
                if (!ok) return;
            }
            this.isOpen = false;
            document.documentElement.classList.remove('overflow-hidden');
        },

        // Le formulaire est téléporté dans <body> : on le retrouve par son identifiant.
        get dialog() {
            return document.getElementById(`modal-${this.name}`);
        },

        get body() {
            return this.dialog?.querySelector('.modal-body');
        },

        panels() {
            return this.body ? [...this.body.querySelectorAll('[data-step]')] : [];
        },

        currentPanel() {
            return this.steps ? this.panels()[this.step] : this.body;
        },

        focusFirst() {
            const field = this.currentPanel()?.querySelector('input:not([type="hidden"]):not([disabled]):not([readonly]), select:not([disabled]), textarea:not([disabled])');
            field?.focus({ preventScroll: true });
        },

        firstInvalid(panel) {
            return [...panel.querySelectorAll('input, select, textarea')]
                .find((f) => !f.disabled && f.type !== 'hidden' && !f.checkValidity());
        },

        report(field) {
            field.reportValidity();
            field.focus({ preventScroll: false });
        },

        validateStep() {
            const panel = this.currentPanel();
            const invalid = panel && this.firstInvalid(panel);
            if (invalid) {
                this.report(invalid);
                return false;
            }
            return true;
        },

        scrollTop() {
            this.body?.scrollTo({ top: 0, behavior: 'smooth' });
        },

        next() {
            if (!this.validateStep()) return;
            if (this.step < this.steps - 1) {
                this.step++;
                this.maxStep = Math.max(this.maxStep, this.step);
                this.scrollTop();
                this.$nextTick(() => this.focusFirst());
            }
        },

        prev() {
            if (this.step > 0) {
                this.step--;
                this.scrollTop();
            }
        },

        goTo(index) {
            if (index === this.step) return;
            if (index > this.step && (index > this.maxStep || !this.validateStep())) return;
            this.step = index;
            this.scrollTop();
        },

        get isLast() {
            return !this.steps || this.step === this.steps - 1;
        },

        get progress() {
            return this.steps ? ((this.step + 1) / this.steps) * 100 : 100;
        },

        submit(event) {
            if (!this.isLast) {
                event.preventDefault();
                this.next();
                return;
            }

            // Validation globale : on ramène l'utilisateur sur la première étape incomplète.
            const panels = this.steps ? this.panels() : [this.body];
            for (let i = 0; i < panels.length; i++) {
                const invalid = this.firstInvalid(panels[i]);
                if (invalid) {
                    event.preventDefault();
                    if (this.steps) this.step = i;
                    this.$nextTick(() => this.report(invalid));
                    return;
                }
            }

            this.dirty = false;
        },

        jumpToFirstError() {
            if (!this.steps) return;
            this.maxStep = this.steps - 1;
            const index = this.panels().findIndex((p) => p.querySelector('.field-error[role="alert"]'));
            if (index >= 0) this.step = index;
        },

        trap(event) {
            const nodes = [...this.dialog.querySelectorAll(FOCUSABLE)].filter(isVisible);
            if (!nodes.length) return;
            const first = nodes[0];
            const last = nodes[nodes.length - 1];
            if (event.shiftKey && document.activeElement === first) {
                event.preventDefault();
                last.focus();
            } else if (!event.shiftKey && document.activeElement === last) {
                event.preventDefault();
                first.focus();
            }
        },
    };
}

/**
 * Zone de dépôt de photos avec aperçu. Le champ <input type="file"> reste la source de vérité :
 * retirer une photo la retire réellement de l'envoi.
 */
export function photoDropzone({ max = 5, maxSizeMb = 2 } = {}) {
    return {
        files: [],
        previews: [],
        over: false,
        error: '',

        add(fileList) {
            this.error = '';
            for (const file of fileList) {
                if (!file.type.startsWith('image/')) {
                    this.error = `« ${file.name} » n'est pas une image.`;
                    continue;
                }
                if (file.size > maxSizeMb * 1024 * 1024) {
                    this.error = `« ${file.name} » dépasse ${maxSizeMb} Mo.`;
                    continue;
                }
                if (this.files.length >= max) {
                    this.error = `${max} photos maximum.`;
                    break;
                }
                this.files.push(file);
                this.previews.push(URL.createObjectURL(file));
            }
            this.sync();
        },

        remove(index) {
            URL.revokeObjectURL(this.previews[index]);
            this.files.splice(index, 1);
            this.previews.splice(index, 1);
            this.sync();
        },

        makeCover(index) {
            if (index === 0) return;
            this.files.unshift(...this.files.splice(index, 1));
            this.previews.unshift(...this.previews.splice(index, 1));
            this.sync();
        },

        drop(event) {
            this.over = false;
            this.add(event.dataTransfer.files);
        },

        sync() {
            const transfer = new DataTransfer();
            this.files.forEach((f) => transfer.items.add(f));
            this.$refs.input.files = transfer.files;
            this.$refs.input.dispatchEvent(new Event('input', { bubbles: true }));
        },
    };
}

/**
 * Liste de pièces jointes : affiche les fichiers choisis et permet d'en retirer.
 */
export function fileList({ max = 10, maxSizeMb = 5 } = {}) {
    return {
        files: [],
        error: '',

        add(fileList) {
            this.error = '';
            for (const file of fileList) {
                if (file.size > maxSizeMb * 1024 * 1024) {
                    this.error = `« ${file.name} » dépasse ${maxSizeMb} Mo.`;
                    continue;
                }
                if (this.files.length >= max) {
                    this.error = `${max} fichiers maximum.`;
                    break;
                }
                this.files.push(file);
            }
            this.sync();
        },

        remove(index) {
            this.files.splice(index, 1);
            this.sync();
        },

        size(bytes) {
            return bytes > 1024 * 1024 ? (bytes / 1024 / 1024).toFixed(1) + ' Mo' : Math.ceil(bytes / 1024) + ' Ko';
        },

        icon(file) {
            if (file.type.includes('pdf')) return 'fa-file-pdf text-red-500';
            if (file.type.startsWith('image/')) return 'fa-file-image text-brand-600';
            return 'fa-file-lines text-gray-500';
        },

        sync() {
            const transfer = new DataTransfer();
            this.files.forEach((f) => transfer.items.add(f));
            this.$refs.input.files = transfer.files;
        },
    };
}

/**
 * Montant en FCFA : affiche la valeur formatée sous le champ.
 */
export function formatFcfa(value) {
    const n = Number(value) || 0;
    return new Intl.NumberFormat('fr-FR').format(Math.round(n)).replace(/[  ]/g, ' ') + ' FCFA';
}
