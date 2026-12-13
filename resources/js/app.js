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

/*
 * Grafik pemasukan vs pengeluaran pada dashboard.
 * Chart.js dimuat terpisah agar tidak membebani halaman lain.
 */
const financeChartData = document.getElementById('finance-chart-data');
const financeChartCanvas = document.querySelector('[data-finance-chart]');

if (financeChartData && financeChartCanvas instanceof HTMLCanvasElement) {
    const data = JSON.parse(financeChartData.textContent ?? '{}');

    const compactNumber = (value) => {
        if (value >= 1_000_000_000) {
            return `${value / 1_000_000_000} M`;
        }

        if (value >= 1_000_000) {
            return `${value / 1_000_000} jt`;
        }

        if (value >= 1_000) {
            return `${value / 1_000} rb`;
        }

        return value;
    };

    const rupiah = new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        maximumFractionDigits: 0,
    });

    import('chart.js/auto')
        .then(({ default: Chart }) => {
            Chart.defaults.font.family = "'Inter', ui-sans-serif, system-ui, sans-serif";
            Chart.defaults.color = '#64748b';

            new Chart(financeChartCanvas, {
                type: 'line',
                data: {
                    labels: data.labels,
                    datasets: [
                        {
                            label: 'Pemasukan',
                            data: data.income,
                            borderColor: '#059669',
                            backgroundColor: 'rgba(5, 150, 105, 0.12)',
                            fill: true,
                            tension: 0.35,
                            borderWidth: 2,
                            pointRadius: 2.5,
                            pointHoverRadius: 5,
                        },
                        {
                            label: 'Pengeluaran',
                            data: data.expense,
                            borderColor: '#dc2626',
                            backgroundColor: 'rgba(220, 38, 38, 0.1)',
                            fill: true,
                            tension: 0.35,
                            borderWidth: 2,
                            pointRadius: 2.5,
                            pointHoverRadius: 5,
                        },
                    ],
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    interaction: {
                        mode: 'index',
                        intersect: false,
                    },
                    plugins: {
                        legend: {
                            position: 'bottom',
                            labels: {
                                usePointStyle: true,
                                boxWidth: 8,
                                padding: 16,
                            },
                        },
                        tooltip: {
                            callbacks: {
                                label: (context) => `${context.dataset.label}: ${rupiah.format(context.parsed.y)}`,
                            },
                        },
                    },
                    scales: {
                        x: {
                            grid: {
                                display: false,
                            },
                        },
                        y: {
                            beginAtZero: true,
                            ticks: {
                                callback: compactNumber,
                            },
                            grid: {
                                color: '#e2e8f0',
                            },
                        },
                    },
                },
            });
        })
        .catch(() => {
            financeChartCanvas.closest('[data-chart-wrapper]')?.classList.add('hidden');
            document.querySelector('[data-chart-fallback]')?.classList.remove('hidden');
        });
}

/*
 * Background 3D halaman login. Hanya dimuat jika canvas tersedia.
 */
const loginSceneCanvas = document.querySelector('[data-login-scene]');

if (loginSceneCanvas) {
    import('./login-3d')
        .then(({ initLoginScene }) => {
            const destroy = initLoginScene(loginSceneCanvas);

            if (typeof destroy === 'function') {
                window.addEventListener('pagehide', destroy, { once: true });
            }
        })
        .catch(() => {
            loginSceneCanvas.classList.add('hidden');
        });
}
