import Alpine from '@alpinejs/csp';
import leadForm from './components/leadForm';
import voiceAttach from './components/voiceAttach';
import templatePreview from './components/templatePreview';
import { initCharts } from './components/charts';

window.Alpine = Alpine;

Alpine.data('leadForm', leadForm);
Alpine.data('voiceAttach', voiceAttach);
Alpine.data('templatePreview', templatePreview);
Alpine.data('toggle', (initial = false) => ({
    open: initial,
    toggle() { this.open = !this.open; },
    close() { this.open = false; },
}));

Alpine.start();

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
    try {
        await navigator.clipboard.writeText(btn.dataset.copy);
        const old = btn.textContent;
        btn.textContent = 'Copied';
        setTimeout(() => { btn.textContent = old; }, 1500);
    } catch { /* clipboard unavailable */ }
});

initCharts();
