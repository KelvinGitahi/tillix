/**
 * Viva Trends POS — Expenses
 */
const Expenses = {
    categories: [],

    init() {
        const today = new Date().toISOString().split('T')[0];
        const monthStart = today.substring(0, 8) + '01';
        document.getElementById('expFrom').value = monthStart;
        document.getElementById('expTo').value = today;

        this.loadCategories().then(() => this.load());
        document.getElementById('btnFilterExp')?.addEventListener('click', () => this.load());
        document.getElementById('btnAddExpense')?.addEventListener('click', () => this.openForm());
        document.getElementById('btnSaveExpense')?.addEventListener('click', () => this.save());
    },

    async loadCategories() {
        try {
            const resp = await App.api('expenses', { action: 'categories' }, 'GET');
            if (resp.success) {
                this.categories = resp.categories;
                const sel = document.getElementById('expCat');
                const formSel = document.getElementById('efCategory');
                this.categories.forEach(c => {
                    sel.innerHTML += `<option value="${c.name}">${c.name}</option>`;
                    formSel.innerHTML += `<option value="${c.name}">${c.name}</option>`;
                });
            }
        } catch (e) {}
    },

    async load() {
        const tbody = document.getElementById('expTableBody');
        try {
            const resp = await App.api('expenses', {
                action: 'list',
                date_from: document.getElementById('expFrom')?.value,
                date_to: document.getElementById('expTo')?.value,
                category: document.getElementById('expCat')?.value || '',
            }, 'GET');

            if (!resp.success) return;
            document.getElementById('expTotal').textContent = App.money(resp.total);

            if (resp.expenses.length === 0) {
                tbody.innerHTML = '<tr><td colspan="6" class="text-center text-muted-custom py-4">No expenses found</td></tr>';
                return;
            }

            tbody.innerHTML = resp.expenses.map(e => `
                <tr>
                    <td>${App.formatDate(e.expense_date)}</td>
                    <td><span class="badge-status badge-card">${e.category}</span></td>
                    <td>${e.description || '—'}</td>
                    <td>${e.payment_method || '—'}</td>
                    <td><strong class="text-danger">${App.money(e.amount)}</strong></td>
                    <td>
                        <button class="btn btn-sm btn-dark-surface" onclick="Expenses.edit(${e.id}, '${e.expense_date}', '${e.category}', '${(e.description || '').replace(/'/g, "\\'")}', ${e.amount}, '${e.payment_method || 'cash'}')"><i class="bi bi-pencil"></i></button>
                        <button class="btn btn-sm btn-dark-surface text-danger" onclick="Expenses.del(${e.id})"><i class="bi bi-trash3"></i></button>
                    </td>
                </tr>
            `).join('');
        } catch (e) {}
    },

    openForm() {
        document.getElementById('efId').value = '';
        document.getElementById('efDate').value = new Date().toISOString().split('T')[0];
        document.getElementById('efCategory').value = this.categories[0]?.name || '';
        document.getElementById('efDesc').value = '';
        document.getElementById('efAmount').value = '';
        document.getElementById('efPay').value = 'cash';
        document.getElementById('expModalTitle').textContent = 'Add Expense';
        new bootstrap.Modal(document.getElementById('expModal')).show();
    },

    edit(id, date, category, desc, amount, method) {
        document.getElementById('efId').value = id;
        document.getElementById('efDate').value = date;
        document.getElementById('efCategory').value = category;
        document.getElementById('efDesc').value = desc;
        document.getElementById('efAmount').value = amount;
        document.getElementById('efPay').value = method;
        document.getElementById('expModalTitle').textContent = 'Edit Expense';
        new bootstrap.Modal(document.getElementById('expModal')).show();
    },

    async save() {
        const id = document.getElementById('efId').value;
        const data = {
            action: id ? 'update' : 'create',
            id: id || undefined,
            expense_date: document.getElementById('efDate').value,
            category: document.getElementById('efCategory').value,
            description: document.getElementById('efDesc').value.trim(),
            amount: document.getElementById('efAmount').value,
            payment_method: document.getElementById('efPay').value,
        };

        if (!data.category || !data.amount) { App.toast('Category and amount required', 'error'); return; }

        try {
            const resp = await App.api('expenses', data, 'POST');
            if (resp.success) {
                bootstrap.Modal.getInstance(document.getElementById('expModal'))?.hide();
                App.toast('Expense saved', 'success');
                this.load();
            } else { App.toast(resp.error, 'error'); }
        } catch (e) { App.toast('Connection error', 'error'); }
    },

    async del(id) {
        const ok = await App.confirm('Delete this expense?');
        if (!ok) return;
        try {
            const resp = await App.api('expenses', { action: 'delete', id }, 'POST');
            if (resp.success) { App.toast('Expense deleted', 'success'); this.load(); }
        } catch (e) {}
    }
};
