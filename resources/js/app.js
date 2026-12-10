const sidebar = document.querySelector('[data-sidebar]');
const sidebarOverlay = document.querySelector('[data-sidebar-overlay]');
const sidebarToggles = document.querySelectorAll('[data-sidebar-toggle]');
const sidebarClosers = document.querySelectorAll('[data-sidebar-close]');

const setSidebarOpen = (isOpen) => {
    if (!sidebar) {
        return;
    }

    sidebar.classList.toggle('-translate-x-full', !isOpen);
    sidebarOverlay?.classList.toggle('hidden', !isOpen);
    document.body.classList.toggle('overflow-hidden', isOpen);

    sidebarToggles.forEach((toggle) => {
        toggle.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
    });
};

sidebarToggles.forEach((toggle) => {
    toggle.addEventListener('click', () => {
        setSidebarOpen(sidebar?.classList.contains('-translate-x-full') ?? false);
    });
});

sidebarClosers.forEach((closer) => {
    closer.addEventListener('click', () => setSidebarOpen(false));
});

sidebarOverlay?.addEventListener('click', () => setSidebarOpen(false));

sidebar?.querySelectorAll('a').forEach((link) => {
    link.addEventListener('click', () => setSidebarOpen(false));
});

window.matchMedia('(min-width: 1024px)').addEventListener('change', (event) => {
    if (event.matches) {
        setSidebarOpen(false);
    }
});

document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape') {
        setSidebarOpen(false);
    }
});

/*
 * Modal helper: <button data-modal-open="modal-id"> and
 * <button data-modal-close> inside a dialog.
 */
document.querySelectorAll('[data-modal-open]').forEach((trigger) => {
    trigger.addEventListener('click', () => {
        const dialog = document.getElementById(trigger.dataset.modalOpen);

        if (dialog instanceof HTMLDialogElement) {
            dialog.showModal();
        }
    });
});

document.querySelectorAll('[data-modal-close]').forEach((trigger) => {
    trigger.addEventListener('click', () => {
        const dialog = trigger.closest('dialog');

        if (dialog instanceof HTMLDialogElement) {
            dialog.close();
        }
    });
});

document.querySelectorAll('dialog[data-modal]').forEach((dialog) => {
    dialog.addEventListener('click', (event) => {
        if (event.target === dialog) {
            dialog.close();
        }
    });
});

/*
 * Toast/flash messages auto-dismiss after a few seconds unless hovered.
 */
document.querySelectorAll('[data-toast]').forEach((toast) => {
    let timeout = window.setTimeout(() => toast.remove(), 6000);

    toast.addEventListener('mouseenter', () => window.clearTimeout(timeout));
    toast.addEventListener('mouseleave', () => {
        timeout = window.setTimeout(() => toast.remove(), 3000);
    });
});

/*
 * Inline alerts can be closed manually.
 */
document.querySelectorAll('[data-alert-close]').forEach((button) => {
    button.addEventListener('click', () => button.closest('[data-alert]')?.remove());
});

/*
 * Destructive forms ask for confirmation before submitting.
 */
document.querySelectorAll('form[data-confirm]').forEach((form) => {
    form.addEventListener('submit', (event) => {
        if (!window.confirm(form.dataset.confirm)) {
            event.preventDefault();
        }
    });
});

/*
 * Optional submit loading state. Add data-loading to a form to enable it.
 */
document.querySelectorAll('form[data-loading]').forEach((form) => {
    form.addEventListener('submit', () => {
        const submitButton = form.querySelector('button[type="submit"]');

        if (submitButton instanceof HTMLButtonElement) {
            submitButton.disabled = true;
            submitButton.dataset.originalText = submitButton.textContent;
            submitButton.textContent = 'Memproses...';
        }
    });
});
