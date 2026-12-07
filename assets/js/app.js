(() => {
    'use strict';

    const root = document.documentElement;
    const storageKey = 'oce-theme';
    const body = document.body;

    // Theme -----------------------------------------------------------------
    const storedTheme = (() => {
        try {
            return localStorage.getItem(storageKey);
        } catch (error) {
            return null;
        }
    })();
    if (storedTheme === 'dark' || storedTheme === 'light') {
        root.setAttribute('data-theme', storedTheme);
    }

    const applyTheme = (theme) => {
        root.setAttribute('data-theme', theme);
        try {
            localStorage.setItem(storageKey, theme);
        } catch (error) {
            /* ignore */
        }
        document.querySelectorAll('[data-theme-toggle]').forEach((button) => {
            button.setAttribute('aria-label', theme === 'dark' ? 'Cambiar a tema claro' : 'Cambiar a tema oscuro');
        });
    };

    document.querySelectorAll('[data-theme-toggle]').forEach((button) => {
        button.addEventListener('click', () => {
            const current = root.getAttribute('data-theme') === 'light' ? 'light' : 'dark';
            applyTheme(current === 'dark' ? 'light' : 'dark');
        });
    });

    // Sidebar ---------------------------------------------------------------
    const openSidebar = () => body.classList.add('sidebar-open');
    const closeSidebar = () => body.classList.remove('sidebar-open');

    document.querySelectorAll('[data-sidebar-toggle]').forEach((button) => {
        button.addEventListener('click', () => {
            body.classList.toggle('sidebar-open');
        });
    });
    document.querySelectorAll('[data-sidebar-close]').forEach((element) => {
        element.addEventListener('click', closeSidebar);
    });
    document.querySelectorAll('.sidebar .nav-link').forEach((link) => {
        link.addEventListener('click', () => {
            if (window.innerWidth <= 1024) {
                closeSidebar();
            }
        });
    });

    // Dialogs ---------------------------------------------------------------
    document.querySelectorAll('[data-dialog-open]').forEach((button) => {
        button.addEventListener('click', () => {
            const id = button.getAttribute('data-dialog-open');
            const dialog = document.getElementById(id);
            if (dialog && typeof dialog.showModal === 'function') {
                dialog.showModal();
            }
        });
    });
    document.querySelectorAll('dialog.modal').forEach((dialog) => {
        dialog.querySelectorAll('[data-dialog-close]').forEach((button) => {
            button.addEventListener('click', () => dialog.close());
        });
        dialog.addEventListener('click', (event) => {
            if (event.target === dialog) {
                dialog.close();
            }
        });
    });

    // Confirm destructive forms --------------------------------------------
    document.querySelectorAll('form[data-confirm]').forEach((form) => {
        form.addEventListener('submit', (event) => {
            const message = form.getAttribute('data-confirm') || '¿Confirmas esta operación?';
            if (!window.confirm(message)) {
                event.preventDefault();
            }
        });
    });

    // Flash auto-dismiss ----------------------------------------------------
    document.querySelectorAll('[data-autohide]').forEach((element) => {
        window.setTimeout(() => {
            element.style.transition = 'opacity .25s ease, transform .25s ease';
            element.style.opacity = '0';
            element.style.transform = 'translateY(-4px)';
            window.setTimeout(() => element.remove(), 260);
        }, 6500);
    });
    document.querySelectorAll('[data-dismiss]').forEach((button) => {
        button.addEventListener('click', () => {
            const target = button.closest('.alert, .toast');
            if (target) {
                target.remove();
            }
        });
    });

    // Global search shortcut ------------------------------------------------
    const searchInput = document.querySelector('[data-global-search]');
    document.addEventListener('keydown', (event) => {
        const tag = (event.target && event.target.tagName ? event.target.tagName : '').toLowerCase();
        const typing = tag === 'input' || tag === 'textarea' || tag === 'select' || (event.target && event.target.isContentEditable);
        if ((event.key === '/' && !typing) || ((event.ctrlKey || event.metaKey) && event.key.toLowerCase() === 'k')) {
            if (searchInput) {
                event.preventDefault();
                searchInput.focus();
                searchInput.select();
            }
        }
        if (event.key === 'Escape') {
            closeSidebar();
        }
    });

    // Form loading state ----------------------------------------------------
    document.querySelectorAll('form[data-loading]').forEach((form) => {
        form.addEventListener('submit', () => {
            if (form.dataset.submitting === '1') {
                return;
            }
            form.dataset.submitting = '1';
            const button = form.querySelector('button[type="submit"]');
            if (button) {
                button.classList.add('is-loading');
                button.setAttribute('disabled', 'disabled');
                const label = button.getAttribute('data-loading-label');
                if (label) {
                    button.textContent = label;
                }
            }
        });
    });

    // Password visibility ---------------------------------------------------
    document.querySelectorAll('[data-toggle-password]').forEach((button) => {
        button.addEventListener('click', () => {
            const target = document.getElementById(button.getAttribute('data-toggle-password'));
            if (!target) {
                return;
            }
            const type = target.getAttribute('type') === 'password' ? 'text' : 'password';
            target.setAttribute('type', type);
            button.setAttribute('aria-pressed', type === 'text' ? 'true' : 'false');
        });
    });

    // Copy to clipboard -----------------------------------------------------
    document.querySelectorAll('[data-copy]').forEach((button) => {
        button.addEventListener('click', async () => {
            const selector = button.getAttribute('data-copy');
            const target = document.querySelector(selector);
            if (!target) {
                return;
            }
            const text = target.textContent || '';
            try {
                await navigator.clipboard.writeText(text);
                const original = button.textContent;
                button.textContent = 'Copiado';
                window.setTimeout(() => {
                    button.textContent = original;
                }, 1600);
            } catch (error) {
                /* clipboard unavailable */
            }
        });
    });

    // Close dropdowns when clicking outside --------------------------------
    document.querySelectorAll('details.dropdown').forEach((details) => {
        document.addEventListener('click', (event) => {
            if (!details.contains(event.target)) {
                details.removeAttribute('open');
            }
        });
    });
})();
