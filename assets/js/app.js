/**
 * Viva Trends POS — Core Application JS
 * Navigation, utilities, and shared functions
 */

const App = {
    currentPage: null,
    pageCache: {},
    _syncTimer: null,    // background auto-sync interval (Phase 2)

    /**
     * Initialise the app
     */
    init() {
        if (!window.APP.isLoggedIn) {
            this.loadPage('login');
        } else {
            // Load page from hash or default to POS
            const hash = window.location.hash.replace('#', '') || 'pos';
            this.loadPage(hash);
            // Re-arm background sync timer on page reload
            this.initSync();
        }

        // Handle hash changes (back/forward)
        window.addEventListener('hashchange', () => {
            const page = window.location.hash.replace('#', '') || 'pos';
            if (page !== this.currentPage) {
                this.loadPage(page);
            }
        });

        // Sidebar nav clicks
        document.querySelectorAll('[data-page]').forEach(link => {
            link.addEventListener('click', (e) => {
                e.preventDefault();
                this.loadPage(link.dataset.page);
            });
        });

        // Lock button
        const btnLock = document.getElementById('btnLock');
        if (btnLock) {
            btnLock.addEventListener('click', () => this.lock());
        }
    },

    /**
     * Load a page fragment via AJAX
     */
    async loadPage(page) {
        const container = document.getElementById('pageContent');
        if (!container) return;

        // Show brief loading state
        container.innerHTML = '<div class="loading-screen"><div class="spinner-border text-gold" role="status"><span class="visually-hidden">Loading...</span></div></div>';

        try {
            const resp = await fetch(`/?page=${page}`, {
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            });

            if (resp.status === 401) {
                this.showLogin();
                return;
            }

            const html = await resp.text();
            container.innerHTML = html;
            container.scrollTop = 0;

            // Re-execute any <script> tags injected via innerHTML
            // (browsers deliberately skip them when using innerHTML)
            this.execScripts(container);

            // Update sidebar active state
            this.setActiveNav(page);
            this.currentPage = page;

            // Update URL hash (except login)
            if (page !== 'login') {
                window.location.hash = page;
            }

            // Trigger page-specific init
            this.initPage(page);

        } catch (err) {
            container.innerHTML = `
                <div class="empty-state">
                    <i class="bi bi-wifi-off"></i>
                    <h5>Connection Error</h5>
                    <p>Could not load the page. Please check the server.</p>
                    <button class="btn btn-gold mt-3" onclick="App.loadPage('${page}')">Retry</button>
                </div>`;
        }
    },

    /**
     * Trigger page-specific initialisation after content loads
     */
    initPage(page) {
        switch (page) {
            case 'pos': if (typeof POS !== 'undefined') POS.init(); break;
            case 'orders': if (typeof Orders !== 'undefined') Orders.init(); break;
            case 'clients': if (typeof Clients !== 'undefined') Clients.init(); break;
            case 'staff': if (typeof Staff !== 'undefined') Staff.init(); break;
            case 'services': if (typeof Services !== 'undefined') Services.init(); break;
            case 'products': if (typeof Products !== 'undefined') Products.init(); break;
            case 'suppliers': if (typeof Suppliers !== 'undefined') Suppliers.init(); break;
            case 'appointments': if (typeof Appointments !== 'undefined') Appointments.init(); break;
            case 'expenses': if (typeof Expenses !== 'undefined') Expenses.init(); break;
            case 'reports': if (typeof Reports !== 'undefined') Reports.init(); break;
            case 'settings': if (typeof Settings !== 'undefined') Settings.init(); break;
        }

        // Initialize Select2 if jQuery and select2 are available
        if (typeof jQuery !== 'undefined' && typeof jQuery().select2 !== 'undefined') {
            jQuery('select.form-select').not('.no-select2').select2({
                theme: 'bootstrap-5',
                width: '100%',
                dropdownParent: jQuery('#pageContent') // Fix z-index issues in modals/fragments
            });
        }
    },

    /**
     * Update sidebar active link
     */
    setActiveNav(page) {
        document.querySelectorAll('.sidebar-nav .nav-link').forEach(link => {
            link.classList.toggle('active', link.dataset.page === page);
        });
    },

    /**
     * Show login screen (hide sidebar)
     */
    showLogin() {
        window.APP.isLoggedIn = false;
        window.APP.user = null;
        document.getElementById('sidebar')?.classList.add('d-none');
        this.loadPage('login');
    },

    /**
     * Start (or restart) the background auto-sync timer.
     * Called after login and whenever sync settings are saved.
     * frequencyMinutes=0 or enabled=false stops the timer.
     */
    startAutoSync(frequencyMinutes, enabled) {
        if (this._syncTimer) {
            clearInterval(this._syncTimer);
            this._syncTimer = null;
        }
        if (!enabled || !frequencyMinutes) return;

        const ms = frequencyMinutes * 60 * 1000;
        this._syncTimer = setInterval(async () => {
            try {
                await this.api('sync', { action: 'run' }, 'POST');
            } catch (e) {
                // Non-fatal — network may be down
            }
        }, ms);
    },

    /**
     * Fetch sync settings from the server and (re)start the timer.
     * Called after login so the timer runs even if Settings page is never opened.
     */
    async initSync() {
        try {
            const resp = await this.api('sync', { action: 'status' }, 'GET');
            if (resp && resp.success) {
                this.startAutoSync(resp.frequency, resp.sync_enabled);
            }
        } catch (e) { }
    },

    /**
     * Handle successful login
     */
    onLogin(user) {
        window.APP.isLoggedIn = true;
        window.APP.user = user;

        // Show sidebar
        const sidebar = document.getElementById('sidebar');
        if (sidebar) {
            sidebar.classList.remove('d-none');

            // Update user info
            const nameEl = sidebar.querySelector('.user-name');
            const roleEl = sidebar.querySelector('.user-role');
            if (nameEl) nameEl.textContent = user.name;
            if (roleEl) roleEl.textContent = user.role;

            // Show/hide admin links
            sidebar.querySelectorAll('.admin-only').forEach(el => {
                el.classList.toggle('d-none', user.role !== 'admin');
            });
        }

        // Start background sync timer after login
        this.initSync();

        this.loadPage('pos');
    },

    /**
     * Lock screen — go back to login
     */
    async lock() {
        // Stop background sync timer before logging out
        if (this._syncTimer) {
            clearInterval(this._syncTimer);
            this._syncTimer = null;
        }
        try {
            await fetch('/?page=api/auth', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ action: 'logout' })
            });
        } catch (e) { }
        this.showLogin();
    },

    // ===== Utility Functions =====

    /**
     * Show a toast notification
     */
    toast(message, type = 'info') {
        const container = document.getElementById('toastContainer');
        if (!container) return;

        const id = 'toast-' + Date.now();
        const icon = type === 'success' ? 'check-circle-fill' :
            type === 'error' ? 'exclamation-circle-fill' :
                'info-circle-fill';

        const html = `
            <div id="${id}" class="toast toast-${type}" role="alert" aria-live="assertive">
                <div class="toast-body d-flex align-items-center gap-2">
                    <i class="bi bi-${icon} text-${type === 'error' ? 'danger' : type === 'success' ? 'success' : 'info'}"></i>
                    <span>${message}</span>
                    <button type="button" class="btn-close btn-close-white ms-auto" data-bs-dismiss="toast" style="font-size:10px;"></button>
                </div>
            </div>`;

        container.insertAdjacentHTML('beforeend', html);
        const toastEl = document.getElementById(id);
        const bsToast = new bootstrap.Toast(toastEl, { delay: 3500 });
        bsToast.show();

        toastEl.addEventListener('hidden.bs.toast', () => toastEl.remove());
    },

    /**
     * Format currency
     */
    money(amount) {
        const num = parseFloat(amount) || 0;
        return window.APP.currency + ' ' + num.toLocaleString('en-KE', { maximumFractionDigits: 0 });
    },

    /**
     * API call helper
     */
    async api(endpoint, data = null, method = 'GET') {
        const opts = {
            method,
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Content-Type': 'application/json',
            },
        };

        let url = `/?page=api/${endpoint}`;

        if (data && method !== 'GET') {
            opts.body = JSON.stringify(data);
        } else if (data && method === 'GET') {
            const params = new URLSearchParams(data);
            url += '&' + params.toString();
        }

        const resp = await fetch(url, opts);
        const json = await resp.json();

        if (resp.status === 401) {
            if (method !== 'GET') {
                return { success: false, error: 'Session expired. Please log in again.' };
            } else {
                this.showLogin();
                throw new Error('Session expired');
            }
        }

        return json;
    },

    /**
     * Confirm dialog (uses Bootstrap modal)
     */
    confirm(message, title = 'Confirm') {
        return new Promise((resolve) => {
            const id = 'confirmModal';
            let modal = document.getElementById(id);
            if (modal) modal.remove();

            document.body.insertAdjacentHTML('beforeend', `
                <div class="modal fade" id="${id}" tabindex="-1">
                    <div class="modal-dialog modal-dialog-centered modal-sm">
                        <div class="modal-content">
                            <div class="modal-header">
                                <h6 class="modal-title">${title}</h6>
                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                            </div>
                            <div class="modal-body">
                                <p class="mb-0" style="font-size:14px;">${message}</p>
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-sm btn-dark-surface" data-bs-dismiss="modal">Cancel</button>
                                <button type="button" class="btn btn-sm btn-gold" id="confirmYes">Yes</button>
                            </div>
                        </div>
                    </div>
                </div>`);

            modal = document.getElementById(id);
            const bsModal = new bootstrap.Modal(modal);

            document.getElementById('confirmYes').addEventListener('click', () => {
                bsModal.hide();
                resolve(true);
            });

            modal.addEventListener('hidden.bs.modal', () => {
                resolve(false);
                modal.remove();
            });

            bsModal.show();
        });
    },

    /**
     * Re-execute <script> tags that were injected via innerHTML.
     * Browsers intentionally skip them; we clone each into a live <script>
     * element and append it so the JS engine picks it up.
     */
    execScripts(container) {
        const scripts = container.querySelectorAll('script');
        scripts.forEach(orig => {
            const live = document.createElement('script');
            // Copy all attributes (e.g. src, type, defer)
            Array.from(orig.attributes).forEach(attr =>
                live.setAttribute(attr.name, attr.value)
            );
            // Copy inline source
            if (!orig.src) {
                live.textContent = orig.textContent;
            }
            orig.replaceWith(live);
        });
    },

    /**
     * Get initials from a name
     */
    initials(name) {
        if (!name) return '?';
        return name.split(' ').map(w => w[0]).join('').toUpperCase().substring(0, 2);
    },

    /**
     * Debounce function
     */
    debounce(fn, delay = 300) {
        let timer;
        return (...args) => {
            clearTimeout(timer);
            timer = setTimeout(() => fn(...args), delay);
        };
    },

    /**
     * Format a date string for display
     */
    formatDate(dateStr) {
        if (!dateStr) return '';
        const d = new Date(dateStr);
        return d.toLocaleDateString('en-GB', { day: '2-digit', month: 'short', year: 'numeric' });
    },

    /**
     * Format a datetime string
     */
    formatDateTime(dateStr) {
        if (!dateStr) return '';
        const d = new Date(dateStr);
        return d.toLocaleDateString('en-GB', { day: '2-digit', month: 'short', year: 'numeric' }) +
            ', ' + d.toLocaleTimeString('en-GB', { hour: '2-digit', minute: '2-digit', hour12: true });
    },
};

// Boot the app
document.addEventListener('DOMContentLoaded', () => App.init());
