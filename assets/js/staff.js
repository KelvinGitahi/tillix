/**
 * Viva Trends POS — Staff Management
 */
const Staff = {
    init() {
        this.load();
        document.getElementById('btnAddStaff')?.addEventListener('click', () => this.openForm());
        document.getElementById('btnSaveStaff')?.addEventListener('click', () => this.save());
    },

    async load() {
        const tbody = document.getElementById('staffTableBody');
        try {
            const resp = await App.api('staff', { action: 'list' }, 'GET');
            if (!resp.success) return;

            tbody.innerHTML = resp.staff.map(s => `
                <tr>
                    <td><strong>${s.name}</strong></td>
                    <td>${s.phone || '—'}</td>
                    <td><span class="badge-status badge-${s.role === 'admin' ? 'mpesa' : s.role === 'cashier' ? 'cash' : 'card'}">${s.role}</span></td>
                    <td><span class="badge-status ${s.is_active ? 'badge-completed' : 'badge-voided'}">${s.is_active ? 'Active' : 'Inactive'}</span></td>
                    <td><button class="btn btn-sm btn-dark-surface" onclick="Staff.edit(${s.id})"><i class="bi bi-pencil"></i></button></td>
                </tr>
            `).join('');
        } catch (e) {}
    },

    openForm() {
        document.getElementById('sfId').value = '';
        document.getElementById('sfName').value = '';
        document.getElementById('sfPhone').value = '';
        document.getElementById('sfRole').value = 'stylist';
        document.getElementById('sfPin').value = '';
        document.getElementById('sfPinLabel').textContent = 'PIN * (4-6 digits)';
        document.getElementById('sfActiveRow').classList.add('d-none');
        document.getElementById('staffModalTitle').textContent = 'Add Staff';
        new bootstrap.Modal(document.getElementById('staffModal')).show();
    },

    async edit(id) {
        try {
            const resp = await App.api('staff', { action: 'list' }, 'GET');
            const s = resp.staff.find(x => x.id === id);
            if (!s) return;

            document.getElementById('sfId').value = s.id;
            document.getElementById('sfName').value = s.name;
            document.getElementById('sfPhone').value = s.phone || '';
            document.getElementById('sfRole').value = s.role;
            document.getElementById('sfPin').value = '';
            document.getElementById('sfPinLabel').textContent = 'New PIN (leave blank to keep current)';
            document.getElementById('sfActive').value = s.is_active;
            document.getElementById('sfActiveRow').classList.remove('d-none');
            document.getElementById('staffModalTitle').textContent = 'Edit Staff';
            new bootstrap.Modal(document.getElementById('staffModal')).show();
        } catch (e) {}
    },

    async save() {
        const id = document.getElementById('sfId').value;
        const data = {
            action: id ? 'update' : 'create',
            id: id || undefined,
            name: document.getElementById('sfName').value.trim(),
            phone: document.getElementById('sfPhone').value.trim(),
            role: document.getElementById('sfRole').value,
            pin: document.getElementById('sfPin').value,
            is_active: document.getElementById('sfActive')?.value || '1',
        };

        if (!data.name) { App.toast('Name is required', 'error'); return; }
        if (!id && !data.pin) { App.toast('PIN is required', 'error'); return; }

        try {
            const resp = await App.api('staff', data, 'POST');
            if (resp.success) {
                bootstrap.Modal.getInstance(document.getElementById('staffModal'))?.hide();
                App.toast(id ? 'Staff updated' : 'Staff added', 'success');
                this.load();
            } else {
                App.toast(resp.error, 'error');
            }
        } catch (e) { App.toast('Connection error', 'error'); }
    }
};
