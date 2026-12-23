import Alpine from '@alpinejs/csp';
import leadForm from './components/leadForm';
import voiceAttach from './components/voiceAttach';
import templatePreview from './components/templatePreview';
import passwordField from './components/passwordField';
import { initCharts } from './components/charts';

window.Alpine = Alpine;

Alpine.data('leadForm', leadForm);
Alpine.data('voiceAttach', voiceAttach);
Alpine.data('templatePreview', templatePreview);
Alpine.data('passwordField', passwordField);
Alpine.data('toggle', (initial = false) => ({
    open: initial,
    toggle() { this.open = !this.open; },
    close() { this.open = false; },
}));
Alpine.data('adminSidebar', () => ({
    open: false,
    collapsed: false,
    get asideClass() {
        if (this.open) return 'translate-x-0';
        return this.collapsed
            ? '-translate-x-full lg:translate-x-0 lg:w-20'
            : '-translate-x-full lg:translate-x-0 lg:w-64';
    },
    get contentClass() {
        return this.collapsed ? 'lg:pl-20' : 'lg:pl-64';
    },
    toggle() {
        this.collapsed = false;
        this.open = ! this.open;
    },
    close() {
        this.open = false;
    },
    init() {
        try { this.collapsed = window.localStorage.getItem('adminSidebarCollapsed') === '1'; } catch (e) { /* storage blocked */ }
    },
    remember() {
        try { window.localStorage.setItem('adminSidebarCollapsed', this.collapsed ? '1' : '0'); } catch (e) { /* storage blocked */ }
    },
    toggleCollapse() {
        this.collapsed = !this.collapsed;
        this.open = false;
        this.remember();
    },
}));

Alpine.start();

const validationAnchor = (field) => {
    if (field instanceof HTMLInputElement && ['checkbox', 'radio'].includes(field.type)) {
        return field.closest('label') || field;
    }

    return field;
};

const inlineValidationError = (anchor) => {
    let sibling = anchor.nextElementSibling;
    while (sibling && sibling.classList.contains('field-hint')) sibling = sibling.nextElementSibling;

    return sibling?.classList.contains('field-error') ? sibling : null;
};

let nextValidationErrorId = 0;
const showInlineValidationError = (field, message) => {
    field.classList.add('input-error');
    field.setAttribute('aria-invalid', 'true');

    const anchor = validationAnchor(field);
    let error = inlineValidationError(anchor);
    if (!error) {
        error = document.createElement('p');
        error.className = 'field-error js-validation-error';
        anchor.insertAdjacentElement('afterend', error);
    }
    if (error.classList.contains('js-validation-error')) error.textContent = message;
    if (!error.id) error.id = `field-validation-error-${++nextValidationErrorId}`;

    const describedBy = new Set((field.getAttribute('aria-describedby') || '').split(/\s+/).filter(Boolean));
    describedBy.add(error.id);
    field.setAttribute('aria-describedby', [...describedBy].join(' '));
};

const clearInlineValidationError = (field) => {
    const anchor = validationAnchor(field);
    const errorIds = new Set((field.getAttribute('aria-describedby') || '').split(/\s+/).filter(Boolean));
    const directError = inlineValidationError(anchor);
    if (directError?.id) errorIds.add(directError.id);

    field.classList.remove('input-error');
    field.removeAttribute('aria-invalid');

    for (const id of errorIds) {
        const error = document.getElementById(id);
        if (!error?.classList.contains('field-error')) continue;

        document.querySelectorAll('[aria-describedby]').forEach((relatedField) => {
            const describedBy = (relatedField.getAttribute('aria-describedby') || '').split(/\s+/).filter(Boolean);
            if (!describedBy.includes(id)) return;

            relatedField.classList.remove('input-error');
            relatedField.removeAttribute('aria-invalid');
            const remaining = describedBy.filter((describedId) => describedId !== id);
            if (remaining.length) relatedField.setAttribute('aria-describedby', remaining.join(' '));
            else relatedField.removeAttribute('aria-describedby');
        });

        error.remove();
    }
};

document.querySelectorAll('.field-error').forEach((error) => {
    let anchor = error.previousElementSibling;
    while (anchor && anchor.classList.contains('field-hint')) anchor = anchor.previousElementSibling;

    const fields = anchor?.matches('input, select, textarea')
        ? [anchor]
        : Array.from(anchor?.querySelectorAll('input, select, textarea') || []);
    const visibleFields = fields.filter((field) => field.type !== 'hidden');
    if (visibleFields.length && !error.id) error.id = `field-validation-error-${++nextValidationErrorId}`;
    visibleFields.forEach((field) => {
        field.classList.add('input-error');
        field.setAttribute('aria-invalid', 'true');
        const describedBy = new Set((field.getAttribute('aria-describedby') || '').split(/\s+/).filter(Boolean));
        describedBy.add(error.id);
        field.setAttribute('aria-describedby', [...describedBy].join(' '));
    });
});

document.querySelectorAll('form').forEach((form) => { form.noValidate = true; });

document.addEventListener('submit', (event) => {
    const form = event.target;
    if (!(form instanceof HTMLFormElement)) return;

    const invalidFields = Array.from(form.elements).filter((field) => (
        field.willValidate && field.validity && !field.validity.valid
    ));
    if (!invalidFields.length) return;

    invalidFields.forEach((field) => showInlineValidationError(field, field.validationMessage || 'Check this field.'));
    event.preventDefault();
    event.stopImmediatePropagation();
    invalidFields[0].focus();
    invalidFields[0].scrollIntoView({ behavior: 'smooth', block: 'center' });
}, true);

const clearResolvedValidationError = (event) => {
    const field = event.target;
    if (!field?.matches?.('input, select, textarea')) return;

    if (field.validity.valid) clearInlineValidationError(field);
    else {
        const error = inlineValidationError(validationAnchor(field));
        if (error?.classList.contains('js-validation-error')) {
            error.textContent = field.validationMessage || 'Check this field.';
        }
    }
};

document.addEventListener('input', clearResolvedValidationError);
document.addEventListener('change', clearResolvedValidationError);

// Confirm destructive actions: <form data-confirm="Are you sure?">
document.addEventListener('submit', (e) => {
    const msg = e.target?.dataset?.confirm;
    if (msg && !window.confirm(msg)) {
        e.preventDefault();
        e.stopImmediatePropagation();
    }
}, true);

// <select data-autosubmit> submits its form on change (event switcher, filters).
document.addEventListener('change', (e) => {
    if (e.target?.matches?.('[data-autosubmit]')) {
        e.target.form?.requestSubmit();
    }
});

// Copy-to-clipboard buttons: <button data-copy="text">
document.addEventListener('click', async (e) => {
    const btn = e.target.closest?.('[data-copy]');
    if (!btn) return;
    const text = btn.dataset.copy;
    let ok = false;
    try {
        await navigator.clipboard.writeText(text);
        ok = true;
    } catch {
        // Fallback for plain-HTTP pages, where the clipboard API is unavailable.
        const ta = document.createElement('textarea');
        ta.value = text;
        ta.setAttribute('readonly', '');
        ta.style.position = 'fixed';
        ta.style.opacity = '0';
        document.body.appendChild(ta);
        ta.select();
        try { ok = document.execCommand('copy'); } catch { ok = false; }
        ta.remove();
    }
    if (ok) {
        const old = btn.textContent;
        btn.textContent = 'Copied ✓';
        setTimeout(() => { btn.textContent = old; }, 1500);
    }
});

initCharts();
