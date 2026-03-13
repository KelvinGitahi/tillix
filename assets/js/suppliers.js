/**
 * Viva Trends POS — Suppliers Management
 */
const Suppliers = {
    init() {
        this.load();
        document.getElementById('btnAddSupplier')?.addEventListener('click', () => this.openForm());
        document.getElementById('btnSaveSupplier')?.addEventListener('click', () => this.save());
    },

    async load() {
        const tbody = document.getElementById('suppliersTableBody');
        try {
            const resp = await App.api('suppliers', { action: 'list' }, 'GET');
            if (!resp.success) return;

            tbody.innerHTML = resp.suppliers.map(s => `
                <tr>
                    <td><strong>${s.name}</strong></td>
                    <td>${s.phone || '—'}</td>
                    <td>${s.email || '—'}</td>
                    <td><span class="badge-status ${s.is_active ? 'badge-completed' : 'badge-voided'}">${s.is_active ? 'Active' : 'Inactive'}</span></td>
                    <td><button class="btn btn-sm btn-dark-surface" onclick="Suppliers.edit(${s.id})"><i class="bi bi-pencil"></i></button></td>
                </tr>
            `).join('');
        } catch (e) { }
    },

    openForm() {
        document.getElementById('supId').value = '';
        document.getElementById('supName').value = '';
        document.getElementById('supPhone').value = '';
        document.getElementById('supEmail').value = '';
        document.getElementById('supAddress').value = '';
        document.getElementById('supNotes').value = '';
        document.getElementById('supActiveRow').classList.add('d-none');
        document.getElementById('supplierModalTitle').textContent = 'Add Supplier';
        new bootstrap.Modal(document.getElementById('supplierModal')).show();
    },

    async edit(id) {
        try {
            const resp = await App.api('suppliers', { action: 'list' }, 'GET');
            const s = resp.suppliers.find(x => x.id === id);
            if (!s) return;

            document.getElementById('supId').value = s.id;
            document.getElementById('supName').value = s.name;
            document.getElementById('supPhone').value = s.phone || '';
            document.getElementById('supEmail').value = s.email || '';
            document.getElementById('supAddress').value = s.address || '';
            document.getElementById('supNotes').value = s.notes || '';
            document.getElementById('supActive').value = s.is_active;
            document.getElementById('supActiveRow').classList.remove('d-none');
            document.getElementById('supplierModalTitle').textContent = 'Edit Supplier';
            new bootstrap.Modal(document.getElementById('supplierModal')).show();
        } catch (e) { }
    },

    async save() {
        const id = document.getElementById('supId').value;
        const data = {
            action: id ? 'update' : 'create',
            id: id || undefined,
            name: document.getElementById('supName').value.trim(),
            phone: document.getElementById('supPhone').value.trim(),
            email: document.getElementById('supEmail').value.trim(),
            address: document.getElementById('supAddress').value.trim(),
            notes: document.getElementById('supNotes').value.trim(),
            is_active: document.getElementById('supActive')?.value || '1',
        };

        if (!data.name) { App.toast('Name is required', 'error'); return; }

        try {
            const resp = await App.api('suppliers', data, 'POST');
            if (resp.success) {
                bootstrap.Modal.getInstance(document.getElementById('supplierModal'))?.hide();
                App.toast(id ? 'Supplier updated' : 'Supplier added', 'success');
                this.load();
            } else {
                App.toast(resp.error, 'error');
            }
        } catch (e) { App.toast('Connection error', 'error'); }
    }
};