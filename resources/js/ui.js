import Swal from 'sweetalert2';

/**
 * Boîtes de dialogue et notifications aux couleurs de la charte.
 * Les fonctions sont exposées sur window car les vues Blade les appellent directement.
 */
const palette = {
    ink: '#1d1b18',
    brand: '#30694d',
    danger: '#b42318',
    muted: '#ffffff',
};

const base = Swal.mixin({
    buttonsStyling: true,
    reverseButtons: true,
    focusCancel: true,
    showClass: { popup: 'swal-in' },
    hideClass: { popup: 'swal-out' },
    confirmButtonColor: palette.ink,
    cancelButtonColor: palette.muted,
    customClass: { cancelButton: 'swal-cancel' },
});

const toastMixin = Swal.mixin({
    toast: true,
    position: 'top-end',
    showConfirmButton: false,
    timer: 4000,
    timerProgressBar: true,
    didOpen: (toast) => {
        toast.addEventListener('mouseenter', Swal.stopTimer);
        toast.addEventListener('mouseleave', Swal.resumeTimer);
    },
});

export async function confirmAction({ title, html, confirmText = 'Confirmer', danger = false }) {
    const result = await base.fire({
        title,
        html,
        icon: danger ? 'warning' : 'question',
        showCancelButton: true,
        confirmButtonText: confirmText,
        cancelButtonText: 'Annuler',
        confirmButtonColor: danger ? palette.danger : palette.ink,
    });
    return result.isConfirmed;
}

export function confirmDelete(message = 'Cette action est définitive.') {
    return confirmAction({ title: 'Confirmer la suppression', html: message, confirmText: 'Supprimer', danger: true });
}

export function confirmLogout() {
    return confirmAction({ title: 'Se déconnecter ?', html: 'Votre session sera fermée sur cet appareil.', confirmText: 'Se déconnecter' });
}

export async function confirmToggle(action, userName, form) {
    const desactiver = action === 'desactiver';
    const ok = await confirmAction({
        title: desactiver ? 'Désactiver le compte' : 'Réactiver le compte',
        html: `${desactiver ? 'Désactiver' : 'Réactiver'} le compte de <strong>${userName}</strong> ?`,
        confirmText: desactiver ? 'Désactiver' : 'Réactiver',
        danger: desactiver,
    });
    if (ok && form) form.submit();
    return ok;
}

export function toast(message, type = 'success', timer = 4000) {
    return toastMixin.fire({ icon: type, title: message, timer });
}

export function alertWithSweetAlert(message, type = 'info') {
    return base.fire({ html: message, icon: type, confirmButtonText: 'Compris' });
}

/**
 * Formulaires de suppression déclaratifs :
 * <form data-confirm="Supprimer ce bien ?" data-confirm-title="…">
 */
export function initConfirmForms() {
    document.addEventListener('submit', async (event) => {
        const form = event.target;
        if (!(form instanceof HTMLFormElement) || !form.dataset.confirm || form.dataset.confirmed) return;

        event.preventDefault();
        const ok = await confirmAction({
            title: form.dataset.confirmTitle || 'Confirmer',
            html: form.dataset.confirm,
            confirmText: form.dataset.confirmButton || 'Confirmer',
            danger: form.dataset.confirmDanger !== undefined,
        });
        if (ok) {
            form.dataset.confirmed = '1';
            form.requestSubmit ? form.requestSubmit() : form.submit();
        }
    });
}

/**
 * Empêche les doubles soumissions et affiche un état de chargement sur le bouton.
 */
export function initSubmitState() {
    document.addEventListener('submit', (event) => {
        const form = event.target;
        if (!(form instanceof HTMLFormElement) || event.defaultPrevented) return;
        if (form.method.toLowerCase() === 'get') return;

        const button = event.submitter || form.querySelector('[type="submit"]');
        if (!button || button.dataset.loading) return;

        button.dataset.loading = '1';
        button.setAttribute('aria-busy', 'true');
        button.classList.add('opacity-70', 'pointer-events-none');
    });
}

export function exposeGlobals() {
    Object.assign(window, {
        Swal,
        confirmDelete,
        confirmLogout,
        confirmToggle,
        confirmAction,
        alertWithSweetAlert,
        toastWithSweetAlert: toast,
        toast,
    });
}
