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
        return this.collapsed ? '-translate-x-full' : '-translate-x-full lg:translate-x-0';
    },
    get contentClass() {
        return this.collapsed ? 'lg:pl-0' : 'lg:pl-64';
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
    hideSidebar() {
        this.collapsed = true;
        this.open = false;
        this.remember();
    },
    showSidebar() {
        this.collapsed = false;
        this.open = window.innerWidth < 1024;
        this.remember();
    },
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
