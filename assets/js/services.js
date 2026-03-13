/**
 * Viva Trends POS — Services & Products Management
 */
const Services = {
    tab: 'services',
    categories: [],

    init() {
        this.loadCategories().then(() => this.loadTab());
        document.getElementById('btnAddItem')?.addEventListener('click', () => this.openAddForm());
        document.getElementById('btnSaveSvcForm')?.addEventListener('click', () => this.saveForm());
        document.getElementById('btnSaveStockAdj')?.addEventListener('click', () => this.saveStockAdjustment());

        // Show/hide qty hint based on type
        document.getElementById('saType')?.addEventListener('change', (e) => {
            const hint = document.getElementById('saQtyHint');
            if (hint) hint.style.display = e.target.value === 'adjustment' ? 'block' : 'none';
        });
    },

    async loadCategories() {
        try {
            const resp = await App.api('services', { action: 'categories' }, 'GET');
            if (resp.success) this.categories = resp.categories;
        } catch (e) { }
    },

    switchTab(tab) {
        this.tab = tab;
        document.querySelectorAll('#svcTabs .vt-tab').forEach(t => t.classList.toggle('active', t.dataset.tab === tab));
        const label = tab === 'services' ? 'Add Service' : tab === 'products' ? 'Add Product' : tab === 'categories' ? 'Add Category' : null;
        const btnAdd = document.getElementById('btnAddItem');
        if (btnAdd) {
            btnAdd.style.display = label ? '' : 'none';
            document.getElementById('addItemLabel').textContent = label || '';
        }
        this.loadTab();
    },

    async loadTab() {
        const content = document.getElementById('svcContent');
        if (this.tab === 'services') {
            try {
                const resp = await App.api('services', { action: 'list' }, 'GET');
                if (!resp.success) return;
                content.innerHTML = `<div class="table-responsive"><table class="table table-dark-custom table-hover"><thead><tr><th>Service</th><th>Category</th><th>Price</th><th>Status</th><th></th></tr></thead><tbody>
                    ${resp.services.map(s => `<tr>
                        <td><strong>${s.name}</strong></td>
                        <td>${s.category_name}</td>
                        <td>${App.money(s.price)}</td>
                        <td><span class="badge-status ${s.is_active ? 'badge-completed' : 'badge-voided'}">${s.is_active ? 'Active' : 'Hidden'}</span></td>
                        <td><button class="btn btn-sm btn-dark-surface" onclick="Services.editService(${s.id}, '${s.name.replace(/'/g, "\\'")}', ${s.price}, ${s.category_id}, ${s.is_active})"><i class="bi bi-pencil"></i></button></td>
                    </tr>`).join('')}
                </tbody></table></div>`;
            } catch (e) { }
        } else if (this.tab === 'products') {
            try {
                const [respProd, respSup] = await Promise.all([
                    App.api('services', { action: 'products' }, 'GET'),
                    App.api('suppliers', { action: 'list' }, 'GET')
                ]);
                this.suppliers = respSup.suppliers || [];
                if (!respProd.success) return;
                if (respProd.products.length === 0) {
                    content.innerHTML = '<div class="empty-state"><i class="bi bi-box-seam"></i><h5>No products yet</h5><p>Add products you sell at the salon.</p></div>';
                    return;
                }
                content.innerHTML = `<div class="table-responsive"><table class="table table-dark-custom table-hover"><thead><tr><th>Product</th><th>Cost</th><th>Sell Price</th><th>Stock</th><th>Status</th><th></th></tr></thead><tbody>
                    ${respProd.products.map(p => `<tr>
                        <td><strong>${p.name}</strong></td>
                        <td>${App.money(p.cost_price)}</td>
                        <td>${App.money(p.sell_price)}</td>
                        <td><span class="${p.stock_qty <= p.reorder_level && p.reorder_level > 0 ? 'text-danger fw-bold' : ''}">${p.stock_qty}</span></td>
                        <td><span class="badge-status ${p.is_active ? 'badge-completed' : 'badge-voided'}">${p.is_active ? 'Active' : 'Hidden'}</span></td>
                        <td class="d-flex gap-1">
                            <button class="btn btn-sm btn-dark-surface" title="Edit" onclick='Services.editProduct(${JSON.stringify(p).replace(/'/g, "&#39;")})'><i class="bi bi-pencil"></i></button>
                            <button class="btn btn-sm btn-outline-gold" title="Adjust Stock" onclick="Services.openStockAdjust(${p.id}, '${p.name.replace(/'/g, "\\'")}')" ><i class="bi bi-box-arrow-in-down"></i></button>
                        </td>
                    </tr>`).join('')}
                </tbody></table></div>`;
            } catch (e) { }
        } else if (this.tab === 'categories') {
            content.innerHTML = `<div class="table-responsive"><table class="table table-dark-custom"><thead><tr><th>Category</th><th>Type</th><th>Status</th><th></th></tr></thead><tbody>
                ${this.categories.map(c => `<tr>
                    <td><strong>${c.name}</strong></td>
                    <td>${c.type}</td>
                    <td><span class="badge-status ${c.is_active ? 'badge-completed' : 'badge-voided'}">${c.is_active ? 'Active' : 'Hidden'}</span></td>
                    <td><button class="btn btn-sm btn-dark-surface" onclick="Services.editCategory(${c.id}, '${c.name.replace(/'/g, "\\'")}', ${c.is_active})"><i class="bi bi-pencil"></i></button></td>
                </tr>`).join('')}
            </tbody></table></div>`;
        } else if (this.tab === 'stock') {
            await this.loadStockLog(content);
        }
    },

    async loadStockLog(content) {
        try {
            const today = new Date().toISOString().split('T')[0];
            const monthStart = today.substring(0, 8) + '01';

            // Build filter UI
            content.innerHTML = `
                <div class="filter-bar mb-3">
                    <div><label class="form-label mb-1">From</label><input type="date" class="form-control" id="slFrom" value="${monthStart}"></div>
                    <div><label class="form-label mb-1">To</label><input type="date" class="form-control" id="slTo" value="${today}"></div>
                    <div><label class="form-label mb-1">Type</label>
                        <select class="form-select" id="slType">
                            <option value="">All</option>
                            <option value="purchase">Purchase</option>
                            <option value="sale">Sale</option>
                            <option value="used">Used</option>
                            <option value="adjustment">Adjustment</option>
                        </select>
                    </div>
                    <div class="d-flex align-items-end">
                        <button class="btn btn-gold btn-sm" onclick="Services.refreshStockLog()"><i class="bi bi-arrow-clockwise me-1"></i>Filter</button>
                    </div>
                </div>
                <div id="stockLogTable">Loading...</div>`;

            await this.refreshStockLog();
        } catch (e) {
            content.innerHTML = '<div class="empty-state"><i class="bi bi-exclamation-circle"></i><p>Error loading stock log</p></div>';
        }
    },

    async refreshStockLog() {
        const tableEl = document.getElementById('stockLogTable');
        if (!tableEl) return;
        tableEl.innerHTML = '<div class="text-center py-3"><div class="spinner-border spinner-border-sm text-gold"></div></div>';

        try {
            const resp = await App.api('stock', {
                action: 'list',
                date_from: document.getElementById('slFrom')?.value,
                date_to: document.getElementById('slTo')?.value,
                type: document.getElementById('slType')?.value || '',
            }, 'GET');

            if (!resp.success || resp.movements.length === 0) {
                tableEl.innerHTML = '<div class="text-center text-muted-custom py-4">No stock movements found for this period.</div>';
                return;
            }

            tableEl.innerHTML = `
                <div class="table-responsive">
                    <table class="table table-dark-custom table-hover">
                        <thead><tr><th>Date</th><th>Product</th><th>Type</th><th>Qty</th><th>Reason</th><th>By</th></tr></thead>
                        <tbody>
                            ${resp.movements.map(m => {
                const qtyColor = m.qty > 0 ? 'var(--vt-success)' : 'var(--vt-danger)';
                const typeBadge = m.type === 'purchase' ? 'badge-completed' :
                    m.type === 'sale' ? 'badge-cash' :
                        m.type === 'used' ? 'badge-card' : 'badge-parked';
                return `<tr>
                                    <td>${App.formatDateTime(m.created_at)}</td>
                                    <td><strong>${m.product_name}</strong></td>
                                    <td><span class="badge-status ${typeBadge}">${m.type}</span></td>
                                    <td style="color:${qtyColor}; font-weight:700;">${m.qty > 0 ? '+' : ''}${m.qty}</td>
                                    <td>${m.reason || '—'}</td>
                                    <td>${m.user_name || '—'}</td>
                                </tr>`;
            }).join('')}
                        </tbody>
                    </table>
                </div>`;
        } catch (e) {
            tableEl.innerHTML = '<div class="text-center text-danger py-3">Error loading movements</div>';
        }
    },

    openStockAdjust(id, name) {
        document.getElementById('saProductId').value = id;
        document.getElementById('saProductName').textContent = name;
        document.getElementById('saType').value = 'purchase';
        document.getElementById('saQty').value = '';
        document.getElementById('saReason').value = '';
        document.getElementById('saQtyHint').style.display = 'none';
        new bootstrap.Modal(document.getElementById('stockAdjustModal')).show();
    },

    async saveStockAdjustment() {
        const productId = document.getElementById('saProductId').value;
        const type = document.getElementById('saType').value;
        const qty = parseInt(document.getElementById('saQty').value);
        const reason = document.getElementById('saReason').value.trim();

        if (!productId || !type || isNaN(qty) || qty === 0) {
            App.toast('Product, type, and a non-zero quantity are required', 'error');
            return;
        }

        try {
            const resp = await App.api('stock', { action: 'adjust', product_id: productId, type, qty, reason }, 'POST');
            if (resp.success) {
                bootstrap.Modal.getInstance(document.getElementById('stockAdjustModal'))?.hide();
                App.toast('Stock updated', 'success');
                this.loadTab(); // Refresh products list
            } else {
                App.toast(resp.error, 'error');
            }
        } catch (e) {
            App.toast('Connection error', 'error');
        }
    },

    openAddForm() {
        const body = document.getElementById('svcFormBody');
        const title = document.getElementById('svcFormTitle');
        const cats = this.categories.filter(c => this.tab === 'products' ? c.type === 'product' : c.type === 'service');

        if (this.tab === 'services') {
            title.textContent = 'Add Service';
            body.innerHTML = `<input type="hidden" id="formAction" value="create"><div class="mb-3"><label class="form-label">Name *</label><input type="text" class="form-control" id="fName"></div><div class="mb-3"><label class="form-label">Price (KSh) *</label><input type="number" class="form-control" id="fPrice" min="0"></div><div class="mb-2"><label class="form-label">Category *</label><select class="form-select" id="fCategory">${cats.map(c => `<option value="${c.id}">${c.name}</option>`).join('')}</select></div>`;
        } else if (this.tab === 'products') {
            title.textContent = 'Add Product';
            body.innerHTML = `<input type="hidden" id="formAction" value="create_product"><div class="mb-3"><label class="form-label">Name *</label><input type="text" class="form-control" id="fName"></div><div class="mb-3"><label class="form-label">Cost Price</label><input type="number" class="form-control" id="fCost" min="0"></div><div class="mb-3"><label class="form-label">Sell Price *</label><input type="number" class="form-control" id="fPrice" min="0"></div><div class="mb-3"><label class="form-label">Stock Qty</label><input type="number" class="form-control" id="fStock" min="0" value="0"></div><div class="mb-3"><label class="form-label">Reorder Level</label><input type="number" class="form-control" id="fReorder" min="0" value="0" placeholder="Alert when stock drops to this level"></div><div class="mb-2"><label class="form-label">Category</label><select class="form-select" id="fCategory"><option value="">None</option>${cats.map(c => `<option value="${c.id}">${c.name}</option>`).join('')}</select></div><div class="mb-2"><label class="form-label">Supplier</label><select class="form-select" id="fSupplier"><option value="">None</option>${this.suppliers.map(s => `<option value="${s.id}">${s.name}</option>`).join('')}</select></div>`;
        } else {
            title.textContent = 'Add Category';
            body.innerHTML = `<input type="hidden" id="formAction" value="create_category"><div class="mb-3"><label class="form-label">Name *</label><input type="text" class="form-control" id="fName"></div><div class="mb-2"><label class="form-label">Type</label><select class="form-select" id="fType"><option value="service">Service</option><option value="product">Product</option></select></div>`;
        }
        new bootstrap.Modal(document.getElementById('svcFormModal')).show();
    },

    editService(id, name, price, catId, isActive) {
        const body = document.getElementById('svcFormBody');
        const cats = this.categories.filter(c => c.type === 'service');
        document.getElementById('svcFormTitle').textContent = 'Edit Service';
        body.innerHTML = `<input type="hidden" id="formAction" value="update"><input type="hidden" id="fId" value="${id}"><div class="mb-3"><label class="form-label">Name *</label><input type="text" class="form-control" id="fName" value="${name}"></div><div class="mb-3"><label class="form-label">Price (KSh)</label><input type="number" class="form-control" id="fPrice" min="0" value="${price}"></div><div class="mb-3"><label class="form-label">Category</label><select class="form-select" id="fCategory">${cats.map(c => `<option value="${c.id}" ${c.id == catId ? 'selected' : ''}>${c.name}</option>`).join('')}</select></div><div class="mb-2"><label class="form-label">Status</label><select class="form-select" id="fActive"><option value="1" ${isActive ? 'selected' : ''}>Active</option><option value="0" ${!isActive ? 'selected' : ''}>Hidden</option></select></div>`;
        new bootstrap.Modal(document.getElementById('svcFormModal')).show();
    },

    editProduct(p) {
        const body = document.getElementById('svcFormBody');
        const cats = this.categories.filter(c => c.type === 'product');
        document.getElementById('svcFormTitle').textContent = 'Edit Product';
        body.innerHTML = `<input type="hidden" id="formAction" value="update_product"><input type="hidden" id="fId" value="${p.id}"><div class="mb-3"><label class="form-label">Name *</label><input type="text" class="form-control" id="fName" value="${p.name}"></div><div class="mb-3"><label class="form-label">Cost Price</label><input type="number" class="form-control" id="fCost" value="${p.cost_price}" min="0"></div><div class="mb-3"><label class="form-label">Sell Price *</label><input type="number" class="form-control" id="fPrice" value="${p.sell_price}" min="0"></div><div class="mb-3"><label class="form-label">Stock</label><input type="number" class="form-control" id="fStock" value="${p.stock_qty}" min="0"></div><div class="mb-3"><label class="form-label">Reorder Level</label><input type="number" class="form-control" id="fReorder" value="${p.reorder_level || 0}" min="0" placeholder="Alert when stock drops to this level"></div><div class="mb-3"><label class="form-label">Category</label><select class="form-select" id="fCategory"><option value="">None</option>${cats.map(c => `<option value="${c.id}" ${c.id == p.category_id ? 'selected' : ''}>${c.name}</option>`).join('')}</select></div><div class="mb-3"><label class="form-label">Supplier</label><select class="form-select" id="fSupplier"><option value="">None</option>${this.suppliers.map(s => `<option value="${s.id}" ${s.id == p.supplier_id ? 'selected' : ''}>${s.name}</option>`).join('')}</select></div><div class="mb-2"><label class="form-label">Status</label><select class="form-select" id="fActive"><option value="1" ${p.is_active ? 'selected' : ''}>Active</option><option value="0" ${!p.is_active ? 'selected' : ''}>Hidden</option></select></div>`;
        new bootstrap.Modal(document.getElementById('svcFormModal')).show();
    },

    editCategory(id, name, isActive) {
        const body = document.getElementById('svcFormBody');
        document.getElementById('svcFormTitle').textContent = 'Edit Category';
        body.innerHTML = `<input type="hidden" id="formAction" value="update_category"><input type="hidden" id="fId" value="${id}"><div class="mb-3"><label class="form-label">Name *</label><input type="text" class="form-control" id="fName" value="${name}"></div><div class="mb-2"><label class="form-label">Status</label><select class="form-select" id="fActive"><option value="1" ${isActive ? 'selected' : ''}>Active</option><option value="0" ${!isActive ? 'selected' : ''}>Hidden</option></select></div>`;
        new bootstrap.Modal(document.getElementById('svcFormModal')).show();
    },

    async saveForm() {
        const action = document.getElementById('formAction')?.value;
        const name = document.getElementById('fName')?.value.trim();
        if (!name) { App.toast('Name is required', 'error'); return; }

        const data = { action, name, id: document.getElementById('fId')?.value };

        if (action.includes('product')) {
            data.cost_price = document.getElementById('fCost')?.value || 0;
            data.sell_price = document.getElementById('fPrice')?.value || 0;
            data.stock_qty = document.getElementById('fStock')?.value || 0;
            data.reorder_level = document.getElementById('fReorder')?.value || 0;
            data.supplier_id = document.getElementById('fSupplier')?.value || null;
            data.category_id = document.getElementById('fCategory')?.value || null;
            data.is_active = document.getElementById('fActive')?.value || 1;
        } else if (action.includes('category')) {
            data.type = document.getElementById('fType')?.value || 'service';
            data.is_active = document.getElementById('fActive')?.value || 1;
        } else {
            data.price = document.getElementById('fPrice')?.value || 0;
            data.category_id = document.getElementById('fCategory')?.value;
            data.is_active = document.getElementById('fActive')?.value || 1;
        }

        try {
            const resp = await App.api('services', data, 'POST');
            if (resp.success) {
                bootstrap.Modal.getInstance(document.getElementById('svcFormModal'))?.hide();
                App.toast('Saved', 'success');
                await this.loadCategories();
                this.loadTab();
            } else {
                App.toast(resp.error, 'error');
            }
        } catch (e) { App.toast('Connection error', 'error'); }
    }
};
