/**
 * Viva Trends POS — Mobile UI Controller
 *
 * Bug fixes in this version:
 *  1. Bottom nav was showing on the login screen — now hidden until onLogin fires.
 *  2. Bottom nav was disappearing after login — App.onLogin is now patched to call showNav().
 *  3. Tapping bottom nav while order panel is open was collapsing panel without navigating —
 *     fixed by (a) closing panel explicitly in nav click handler before navigating, and
 *     (b) replacing backdrop 'click' with 'pointerdown' + target check so nav buttons
 *     are never swallowed by the backdrop listener.
 */

const MobileUI = {

  // Viewport helpers
  isPhone()  { return window.innerWidth < 768;  },
  isMobile() { return window.innerWidth < 992;  },

  // Primary bottom-nav destinations
  primaryNav: [
    { page: 'pos',      icon: 'bi-grid-3x3-gap-fill', label: 'Sale'    },
    { page: 'orders',   icon: 'bi-receipt',            label: 'Orders'  },
    { page: 'clients',  icon: 'bi-people',             label: 'Clients' },
    { page: 'reports',  icon: 'bi-bar-chart-line',     label: 'Reports' },
    { page: '__more__', icon: 'bi-grid',               label: 'More'    },
  ],

  // ── Boot ──────────────────────────────────────────────────
  init() {
    this.injectBottomNav();
    this.injectSidebarBackdrop();
    this.injectOrderPanelBackdrop();
    this.injectViewOrderBtn();
    this.bindWindowResize();
    this.patchAppHooks();
    // Handle hard-reload while already logged in (session cookie present)
    this.syncNavVisibility();
  },

  // ── Auth-aware nav visibility ─────────────────────────────
  syncNavVisibility() {
    const nav = document.getElementById('bottomNav');
    if (!nav) return;
    const loggedIn = !!(window.APP && window.APP.isLoggedIn);
    nav.style.display = (loggedIn && this.isMobile()) ? 'flex' : 'none';
  },

  showNav() {
    const nav = document.getElementById('bottomNav');
    if (nav && this.isMobile()) nav.style.display = 'flex';
  },

  hideNav() {
    const nav = document.getElementById('bottomNav');
    if (nav) nav.style.display = 'none';
  },

  // ── Bottom Navigation Bar ─────────────────────────────────
  injectBottomNav() {
    if (document.getElementById('bottomNav')) return;

    const nav = document.createElement('nav');
    nav.id = 'bottomNav';
    nav.className = 'bottom-nav';
    nav.style.display = 'none'; // hidden until login confirmed — fixes bug 1
    nav.setAttribute('aria-label', 'Primary navigation');

    nav.innerHTML = this.primaryNav.map(item => `
      <button
        class="bottom-nav-item${item.page === '__more__' ? ' bottom-nav-more' : ''}"
        data-page="${item.page}"
        aria-label="${item.label}"
      >
        <i class="bi ${item.icon}"></i>
        <span>${item.label}</span>
      </button>
    `).join('');

    document.body.appendChild(nav);

    nav.querySelectorAll('.bottom-nav-item').forEach(btn => {
      btn.addEventListener('click', () => {
        const page = btn.dataset.page;
        if (page === '__more__') {
          this.openSidebar();
        } else {
          // FIX bug 3: explicitly close panel first, THEN navigate.
          // This way the panel closes AND the page loads — both actions complete.
          this.closeOrderPanel();
          App.loadPage(page);
        }
      });
    });
  },

  setActiveBottomNav(page) {
    const nav = document.getElementById('bottomNav');
    if (!nav) return;
    nav.querySelectorAll('.bottom-nav-item').forEach(btn => {
      btn.classList.toggle('active',
        btn.dataset.page !== '__more__' && btn.dataset.page === page
      );
    });
  },

  // ── Sidebar Drawer ────────────────────────────────────────
  injectSidebarBackdrop() {
    if (document.getElementById('sidebarBackdrop')) return;
    const bd = document.createElement('div');
    bd.id = 'sidebarBackdrop';
    bd.className = 'sidebar-backdrop';
    bd.addEventListener('click', () => this.closeSidebar());
    document.body.appendChild(bd);
  },

  openSidebar() {
    document.getElementById('sidebar')?.classList.add('drawer-open');
    document.getElementById('sidebarBackdrop')?.classList.add('active');
    document.body.style.overflow = 'hidden';
  },

  closeSidebar() {
    document.getElementById('sidebar')?.classList.remove('drawer-open');
    document.getElementById('sidebarBackdrop')?.classList.remove('active');
    document.body.style.overflow = '';
  },

  bindSidebarNavClose() {
    document.querySelectorAll('.sidebar-nav .nav-link').forEach(link => {
      link.removeEventListener('click', link._mobileCloseHandler);
      link._mobileCloseHandler = () => { if (this.isMobile()) this.closeSidebar(); };
      link.addEventListener('click', link._mobileCloseHandler);
    });
  },

  // ── POS Order Panel Slide-up ──────────────────────────────
  injectOrderPanelBackdrop() {
    if (document.getElementById('orderPanelBackdrop')) return;
    const bd = document.createElement('div');
    bd.id = 'orderPanelBackdrop';
    bd.className = 'order-panel-backdrop';

    // FIX bug 3 (part 2): use pointerdown instead of click, and bail out if
    // the tap target is inside the bottom nav — that lets the nav button's own
    // click handler fire normally without the backdrop stealing it.
    bd.addEventListener('pointerdown', (e) => {
      const bottomNav = document.getElementById('bottomNav');
      if (bottomNav && bottomNav.contains(e.target)) return;
      setTimeout(() => this.closeOrderPanel(), 10);
    });

    document.body.appendChild(bd);
  },

  injectDragHandle(panel) {
    if (panel.querySelector('.order-panel-handle')) return;
    const handle = document.createElement('div');
    handle.className = 'order-panel-handle';
    handle.setAttribute('role', 'button');
    handle.setAttribute('aria-label', 'Close order panel');
    handle.addEventListener('click', () => this.closeOrderPanel());
    panel.prepend(handle);
  },

  openOrderPanel() {
    const panel = document.querySelector('.pos-order-panel');
    if (!panel) return;
    this.injectDragHandle(panel);
    panel.classList.add('panel-open');
    document.getElementById('orderPanelBackdrop')?.classList.add('active');
    document.body.style.overflow = 'hidden';
  },

  closeOrderPanel() {
    const panel = document.querySelector('.pos-order-panel');
    if (!panel) return;
    panel.classList.remove('panel-open');
    document.getElementById('orderPanelBackdrop')?.classList.remove('active');
    document.body.style.overflow = '';
  },

  // ── Floating "View Order" Button ──────────────────────────
  injectViewOrderBtn() {
    if (document.getElementById('btnViewOrder')) return;
    const btn = document.createElement('button');
    btn.id = 'btnViewOrder';
    btn.className = 'btn-view-order';
    btn.style.display = 'none';
    btn.innerHTML = `
      <i class="bi bi-cart3"></i>
      <span>View Order</span>
      <span class="order-badge" id="mobileOrderCount">0</span>
    `;
    btn.addEventListener('click', () => this.openOrderPanel());
    document.body.appendChild(btn);
  },

  // Called from pos.js renderOrder() on every order change
  updateOrderCount(count) {
    const badge = document.getElementById('mobileOrderCount');
    const btn   = document.getElementById('btnViewOrder');
    if (!badge || !btn) return;
    badge.textContent = count;
    const onPOS = App.currentPage === 'pos';
    btn.style.display = (this.isPhone() && onPOS) ? 'flex' : 'none';
  },

  // ── Page-change handler ───────────────────────────────────
  onPageChanged(page) {
    this.syncNavVisibility();
    this.setActiveBottomNav(page);
    const fab = document.getElementById('btnViewOrder');
    if (fab) fab.style.display = (this.isPhone() && page === 'pos') ? 'flex' : 'none';
    if (page !== 'pos') this.closeOrderPanel();
    this.bindSidebarNavClose();
  },

  // ── Patch App hooks ───────────────────────────────────────
  patchAppHooks() {
    const self = this;

    // 1. loadPage — every page navigation
    const _loadPage = App.loadPage.bind(App);
    App.loadPage = async function(page) {
      await _loadPage(page);
      setTimeout(() => self.onPageChanged(page), 50);
    };

    // 2. onLogin — PIN accepted — FIX bug 2: call showNav() here
    const _onLogin = App.onLogin.bind(App);
    App.onLogin = function(user) {
      _onLogin(user);
      setTimeout(() => {
        window.APP.isLoggedIn = true;
        self.showNav();
        self.onPageChanged('pos');
      }, 80);
    };

    // 3. showLogin — lock / session expiry — hide all mobile chrome
    const _showLogin = App.showLogin.bind(App);
    App.showLogin = function() {
      _showLogin();
      self.hideNav();
      self.closeOrderPanel();
      self.closeSidebar();
    };
  },

  // ── Window resize ─────────────────────────────────────────
  bindWindowResize() {
    let lastWidth = window.innerWidth;
    window.addEventListener('resize', () => {
      const w = window.innerWidth;
      if (w === lastWidth) return;
      lastWidth = w;
      if (w >= 992) {
        this.closeSidebar();
        this.closeOrderPanel();
        this.hideNav();
        const fab = document.getElementById('btnViewOrder');
        if (fab) fab.style.display = 'none';
      } else {
        this.syncNavVisibility();
        this.updateOrderCount(
          parseInt(document.getElementById('mobileOrderCount')?.textContent || '0')
        );
      }
    });
  },

};

document.addEventListener('DOMContentLoaded', () => MobileUI.init());
