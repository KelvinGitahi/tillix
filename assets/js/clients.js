/**
 * Viva Trends POS — Clients Page Logic
 */

const Clients = {
    init() {
        this.load();
        document.getElementById('btnAddClient')?.addEventListener('click', () => this.openForm());
        document.getElementById('btnSaveClient')?.addEventListener('click', () => this.save());
        document.getElementById('clientSearch')?.addEventListener('input', App.debounce(() => this.load(), 300));
    },

    async load() {
        const container = document.getElementById('clientsList');
        const search = document.getElementById('clientSearch')?.value || '';

        try {
            const resp = await App.api('clients', { action: 'list', search, limit: 100 }, 'GET');
            if (!resp.success) return;

            if (resp.clients.length === 0) {
                container.innerHTML = `
                    <div class="empty-state">
                        <i class="bi bi-people"></i>
                        <h5>No clients yet</h5>
                        <p>Add your first client to start tracking their visits.</p>
                    </div>`;
                return;
            }

            container.innerHTML = `
                <div class="table-responsive">
                    <table class="table table-dark-custom table-hover">
                        <thead><tr><th>Client</th><th>Phone</th><th>Email</th><th>Added</th><th></th></tr></thead>
                        <tbody>
                            ${resp.clients.map(c => `
                                <tr>
                                    <td>
                                        <div class="d-flex align-items-center gap-2 cursor-pointer" onclick="Clients.viewProfile(${c.id})">
                                            <div class="client-avatar sm">${App.initials(c.name)}</div>
                                            <strong>${c.name}</strong>
                                        </div>
                                    </td>
                                    <td>${c.phone || '—'}</td>
                                    <td>${c.email || '—'}</td>
                                    <td>${App.formatDate(c.created_at)}</td>
                                    <td>
                                        <button class="btn btn-sm btn-dark-surface" onclick="Clients.openForm(${c.id}, '${c.name.replace(/'/g, "\\'")}', '${c.phone || ''}', '${c.email || ''}', '${(c.notes || '').replace(/'/g, "\\'")}')">
                                            <i class="bi bi-pencil"></i>
                                        </button>
                                    </td>
                                </tr>
                            `).join('')}
                        </tbody>
                    </table>
                </div>`;
        } catch (e) {}
    },

    openForm(id = '', name = '', phone = '', email = '', notes = '') {
        document.getElementById('cfId').value = id;
        document.getElementById('cfName').value = name;
        document.getElementById('cfPhone').value = phone;
        document.getElementById('cfEmail').value = email;
        document.getElementById('cfNotes').value = notes;
        document.getElementById('clientModalTitle').textContent = id ? 'Edit Client' : 'Add Client';
        new bootstrap.Modal(document.getElementById('clientModal')).show();
    },

    async save() {
        const id = document.getElementById('cfId').value;
        const data = {
            action: id ? 'update' : 'create',
            id: id || undefined,
            name: document.getElementById('cfName').value.trim(),
            phone: document.getElementById('cfPhone').value.trim(),
            email: document.getElementById('cfEmail').value.trim(),
            notes: document.getElementById('cfNotes').value.trim(),
        };

        if (!data.name) { App.toast('Name is required', 'error'); return; }

        try {
            const resp = await App.api('clients', data, 'POST');
            if (resp.success) {
                bootstrap.Modal.getInstance(document.getElementById('clientModal'))?.hide();
                App.toast(id ? 'Client updated' : 'Client added', 'success');
                this.load();
            } else {
                App.toast(resp.error, 'error');
            }
        } catch (e) {
            App.toast('Connection error', 'error');
        }
    },

    async viewProfile(id) {
        const body = document.getElementById('profileBody');
        body.innerHTML = '<div class="text-center py-4"><div class="spinner-border text-gold"></div></div>';
        new bootstrap.Modal(document.getElementById('clientProfileModal')).show();

        try {
            const resp = await App.api('clients', { action: 'get', id }, 'GET');
            if (!resp.success) { body.innerHTML = '<p class="text-danger">Error</p>'; return; }

            const c = resp.client;
            const s = c.stats || {};

            body.innerHTML = `
                <div class="d-flex align-items-center gap-3 mb-4">
                    <div class="client-avatar">${App.initials(c.name)}</div>
                    <div>
                        <h5 class="mb-0">${c.name}</h5>
                        <div class="text-muted-custom" style="font-size:13px;">
                            ${c.phone || ''} ${c.email ? ' · ' + c.email : ''}
                        </div>
                    </div>
                </div>

                <div class="row g-3 mb-4">
                    <div class="col-3"><div class="stat-card text-center"><div class="stat-label">Visits</div><div class="stat-value" style="font-size:22px;">${s.total_visits || 0}</div></div></div>
                    <div class="col-3"><div class="stat-card text-center"><div class="stat-label">Total Spent</div><div class="stat-value" style="font-size:22px;">${App.money(s.total_spend || 0)}</div></div></div>
                    <div class="col-3"><div class="stat-card text-center"><div class="stat-label">Avg Spend</div><div class="stat-value" style="font-size:22px;">${App.money(s.avg_spend || 0)}</div></div></div>
                    <div class="col-3"><div class="stat-card text-center"><div class="stat-label">Favourite</div><div class="stat-value" style="font-size:14px; color:var(--vt-text);">${c.favourite_service}</div></div></div>
                </div>

                ${c.notes ? `<div class="mb-4"><strong class="text-muted-custom" style="font-size:12px;">NOTES</strong><p style="font-size:14px;">${c.notes}</p></div>` : ''}

                <strong class="text-muted-custom" style="font-size:12px;">RECENT ORDERS</strong>
                ${c.orders.length > 0 ? `
                    <table class="table table-dark-custom table-sm mt-2">
                        <thead><tr><th>Order</th><th>Date</th><th>Total</th></tr></thead>
                        <tbody>
                            ${c.orders.map(o => `
                                <tr><td>${o.order_number}</td><td>${App.formatDate(o.created_at)}</td><td>${App.money(o.total)}</td></tr>
                            `).join('')}
                        </tbody>
                    </table>
                ` : '<p class="text-dim mt-2">No orders yet</p>'}
            `;
        } catch (e) {
            body.innerHTML = '<p class="text-danger">Connection error</p>';
        }
    }
};
