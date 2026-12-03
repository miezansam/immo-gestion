import './bootstrap';

import Alpine from 'alpinejs';
import { initCounters, initReveal } from './motion';
import { exposeGlobals, initConfirmForms, initSubmitState, toast, alertWithSweetAlert } from './ui';
import { fileList, formModal, formatFcfa, photoDropzone } from './form-modal';
import { encaissement } from './encaissement';

exposeGlobals();

window.openModal = (name) => window.dispatchEvent(new CustomEvent('open-modal', { detail: name }));
window.formatFcfa = formatFcfa;

window.Alpine = Alpine;
Alpine.data('formModal', formModal);
Alpine.data('photoDropzone', photoDropzone);
Alpine.data('fileList', fileList);
Alpine.data('encaissement', encaissement);
Alpine.start();

document.addEventListener('DOMContentLoaded', () => {
    initReveal();
    initCounters();
    initConfirmForms();
    initSubmitState();

    // Messages flash injectés par le layout (voir layouts/partials/flash).
    const flash = window.__flash || {};
    if (flash.success) toast(flash.success, 'success');
    if (flash.error) toast(flash.error, 'error', 6000);
    if (flash.warning) toast(flash.warning, 'warning', 6000);
    if (flash.errors?.length) {
        const items = flash.errors.map((e) => `<li>${e}</li>`).join('');
        alertWithSweetAlert(`<ul class="swal-errors">${items}</ul>`, 'error');
    }
});
