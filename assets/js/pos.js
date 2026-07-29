/**
 * Tillix POS — Point of Sale Screen Logic
 */

const POS = {
    items: [],          // Current order items
    catalog: [],        // All services/products
    clients: [],        // Client list for dropdown
    selectedCategory: 'all',

    init() {
        this.items = [];
        this.loadCatalog();
        this.loadClients();
        this.loadParkedCount();
        this.bindEvents();
        this.renderOrder();
    },

    // ===== Data Loading =====

    async loadCatalog() {
        try {
            const resp = await App.api('services', { action: 'catalog' }, 'GET');
            if (resp.success) {
                this.catalog = resp.items;
                this.renderCatalog();
            }
        } catch (e) {
            console.error('Failed to load catalog', e);
        }
    },

    async loadClients() {
        try {
            const resp = await App.api('clients', { action: 'list', limit: 500 }, 'GET');
            if (resp.success) {
                this.clients = resp.clients;
                this.populateClientDropdown();
            }
        } catch (e) {}
    },

    async loadParkedCount() {
        try {
            const resp = await App.api('orders', { action: 'parked' }, 'GET');
            if (resp.success) {
                const count = resp.orders.length;
                const badge = document.getElementById('parkedCount');
                if (badge) {
                    badge.textContent = count;
                    badge.classList.toggle('d-none', count === 0);
                }
            }
        } catch (e) {}
    },

    populateClientDropdown() {
        const sel = document.getElementById('orderClient');
        if (!sel) return;
        const current = sel.value;
        sel.innerHTML = '<option value="">Walk-in (no client)</option>';
        this.clients.forEach(c => {
            sel.innerHTML += `<option value="${c.id}">${c.name}${c.phone ? ' (' + c.phone + ')' : ''}</option>`;
        });
        sel.value = current;
    },

    // ===== Rendering =====

    // Returns the display icon for a catalog item based on category or type
    itemIcon(item) {
        if (item.type === 'service') return '🛠️';
        const name = (item.name || '').toLowerCase();
        if (name.includes('iphone') || name.includes('galaxy') || name.includes('redmi')) return '📱';
        if (name.includes('airpods') || name.includes('headphone') || name.includes('speaker') || name.includes('jbl')) return '🎧';
        if (name.includes('macbook') || name.includes('thinkpad') || name.includes('laptop')) return '💻';
        if (name.includes('power bank') || name.includes('charger') || name.includes('cable')) return '🔌';
        if (name.includes('ssd') || name.includes('microsd') || name.includes('card')) return '💾';
        return '📦';
    },

    // Renders a single service/product card HTML string
    renderCard(item) {
        const stockBadge = item.type === 'product' && item.stock_qty !== undefined 
            ? `<span class="badge ${item.stock_qty <= 5 ? 'bg-danger' : 'bg-secondary'} style="font-size:10px; position:absolute; top:8px; right:8px;">${item.stock_qty} in stock</span>`
            : '';
        const skuTag = item.sku ? `<div style="font-size:10px; color:var(--tx-text-dim); margin-top:2px;">SKU: ${item.sku}</div>` : '';

        return `<div class="service-card" style="position:relative;" data-id="${item.id}" data-type="${item.type}" onclick="POS.addItem(${item.id})">
            ${stockBadge}
            <span class="card-icon">${this.itemIcon(item)}</span>
            <div class="card-name">${item.name}</div>
            ${skuTag}
            <div class="card-price">${App.money(item.price)}</div>
        </div>`;
    },

    renderCatalog() {
        const grid = document.getElementById('catalogGrid');
        if (!grid) return;

        const search = (document.getElementById('catalogSearch')?.value || '').toLowerCase();
        const catId  = this.selectedCategory;

        const filtered = this.catalog.filter(item => {
            const matchSearch = !search || item.name.toLowerCase().includes(search);
            const matchCat    = catId === 'all' || String(item.category_id) === String(catId);
            return matchSearch && matchCat;
        });

        if (filtered.length === 0) {
            grid.innerHTML = `<div class="empty-state" style="grid-column:1/-1;"><i class="bi bi-search"></i><p>No items found</p></div>`;
            return;
        }

        // When "All" tab is active and no search is typed → group by category
        const groupByCategory = catId === 'all' && !search;

        if (!groupByCategory) {
            // Flat grid for a specific category or search results
            grid.innerHTML = filtered.map(item => this.renderCard(item)).join('');
            return;
        }

        // Build ordered category groups preserving catalog sort order
        const seen   = new Set();
        const groups = []; // [{ id, name, items[] }]
        filtered.forEach(item => {
            const key = String(item.category_id);
            if (!seen.has(key)) {
                seen.add(key);
                groups.push({ id: key, name: item.category_name || 'Other', items: [] });
            }
            groups.find(g => g.id === key).items.push(item);
        });

        grid.innerHTML = groups.map(group => `
            <div class="catalog-group">
                <div class="catalog-group-header">${group.name}</div>
                <div class="catalog-group-grid">
                    ${group.items.map(item => this.renderCard(item)).join('')}
                </div>
            </div>
        `).join('');
    },

    renderOrder() {
        const list = document.getElementById('orderItemsList');
        const empty = document.getElementById('orderEmpty');
        const btnCheckout = document.getElementById('btnCheckout');
        const btnPark = document.getElementById('btnParkOrder');

        if (!list) return;

        if (this.items.length === 0) {
            list.innerHTML = '';
            if (empty) {
                empty.style.display = 'flex';
                list.appendChild(empty);
            }
            if (btnCheckout) btnCheckout.disabled = true;
            if (btnPark) btnPark.disabled = true;
            this.updateTotals();
            // Mobile: reset the floating order-count badge and hide the button
            if (typeof MobileUI !== 'undefined') MobileUI.updateOrderCount(0);
            return;
        }

        if (empty) empty.style.display = 'none';
        if (btnCheckout) btnCheckout.disabled = false;
        if (btnPark) btnPark.disabled = false;

        const staffMembers = window._posData?.staff || [];

        list.innerHTML = this.items.map((item, idx) => {
            const staffOptions = staffMembers.map(s =>
                `<option value="${s.id}" ${item.staff_id == s.id ? 'selected' : ''}>${s.name}</option>`
            ).join('');

            return `
                <div class="order-item">
                    <div class="order-item-info">
                        <div class="order-item-name">${item.name}</div>
                        <div class="order-item-meta">
                            <select class="staff-select" onchange="POS.setStaff(${idx}, this.value)" ${window.APP.user.role === 'staff' ? 'disabled' : ''}>
                                <option value="">Assign staff</option>
                                ${staffOptions}
                            </select>
                        </div>
                    </div>
                    <div class="order-item-price">${App.money(item.unit_price * item.qty)}</div>
                    <div class="order-item-actions">
                        <div class="qty-control">
                            <button onclick="POS.changeQty(${idx}, -1)"><i class="bi bi-dash"></i></button>
                            <span class="qty-value">${item.qty}</span>
                            <button onclick="POS.changeQty(${idx}, 1)"><i class="bi bi-plus"></i></button>
                        </div>
                        <button class="btn-remove-item" onclick="POS.removeItem(${idx})">
                            <i class="bi bi-x"></i>
                        </button>
                    </div>
                </div>`;
        }).join('');

        // Mobile: keep the floating "View Order" badge in sync with item count
        if (typeof MobileUI !== 'undefined') MobileUI.updateOrderCount(this.items.length);
        this.updateTotals();
    },

    updateTotals() {
        const subtotal = this.items.reduce((sum, i) => sum + (i.unit_price * i.qty), 0);
        const discType = document.getElementById('discountType')?.value || '';
        const discVal = parseFloat(document.getElementById('discountValue')?.value) || 0;

        let discount = 0;
        if (discType === 'percent' && discVal > 0) {
            discount = subtotal * (discVal / 100);
        } else if (discType === 'fixed' && discVal > 0) {
            discount = discVal;
        }

        const total = Math.max(0, subtotal - discount);

        const elSub = document.getElementById('orderSubtotal');
        const elDisc = document.getElementById('orderDiscount');
        const elDiscRow = document.getElementById('discountDisplay');
        const elTotal = document.getElementById('orderTotal');

        if (elSub) elSub.textContent = App.money(subtotal);
        if (elTotal) elTotal.textContent = App.money(total);

        if (discount > 0) {
            if (elDisc) elDisc.textContent = '- ' + App.money(discount);
            if (elDiscRow) elDiscRow.classList.remove('d-none');
        } else {
            if (elDiscRow) elDiscRow.classList.add('d-none');
        }
    },

    // ===== Item Actions =====

    addItem(catalogId) {
        const item = this.catalog.find(c => c.id === catalogId);
        if (!item) return;

        // Check if already in order → increment qty
        const existing = this.items.find(i => i.item_id === item.id && i.item_type === item.type);
        if (existing) {
            existing.qty++;
        } else {
            this.items.push({
                item_id: item.id,
                item_type: item.type,
                item_name: item.name,
                name: item.name,
                unit_price: item.price,
                qty: 1,
                staff_id: window.APP.user.role === 'staff' ? window.APP.user.id : null,
                notes: ''
            });
        }

        // Tap animation
        const card = document.querySelector(`.service-card[data-id="${catalogId}"]`);
        if (card) {
            card.classList.add('tapped');
            setTimeout(() => card.classList.remove('tapped'), 300);
        }

        this.renderOrder();
    },

    removeItem(idx) {
        this.items.splice(idx, 1);
        this.renderOrder();
    },

    changeQty(idx, delta) {
        const item = this.items[idx];
        if (!item) return;

        item.qty += delta;
        if (item.qty <= 0) {
            this.items.splice(idx, 1);
        }

        this.renderOrder();
    },

    setStaff(idx, staffId) {
        if (this.items[idx]) {
            this.items[idx].staff_id = staffId || null;
        }
    },

    clearOrder() {
        this.items = [];
        document.getElementById('discountType').value = '';
        document.getElementById('discountValue').value = '';
        document.getElementById('orderClient').value = '';
        this.renderOrder();
    },

    // ===== Checkout =====

    openCheckout() {
        if (this.items.length === 0) return;

        const subtotal = this.items.reduce((sum, i) => sum + (i.unit_price * i.qty), 0);
        const discType = document.getElementById('discountType')?.value || '';
        const discVal = parseFloat(document.getElementById('discountValue')?.value) || 0;
        let discount = 0;
        if (discType === 'percent') discount = subtotal * (discVal / 100);
        else if (discType === 'fixed') discount = discVal;
        const total = Math.max(0, subtotal - discount);

        document.getElementById('checkoutTotal').textContent = App.money(total);
        document.getElementById('splitPayment').checked = false;
        document.getElementById('splitPaymentInputs').classList.add('d-none');
        document.getElementById('orderNote').value = '';
        document.getElementById('splitMpesa').value = '';
        document.getElementById('splitCash').value = '';
        document.getElementById('splitCard').value = '';
        document.getElementById('mpesaReference').value = '';

        // Reset payment method selection
        document.querySelectorAll('#paymentMethods .payment-method-btn').forEach(b => b.classList.remove('selected'));
        const mpesaBtn = document.querySelector('#paymentMethods [data-method="mpesa"]');
        if (mpesaBtn) mpesaBtn.classList.add('selected');

        POS.toggleMpesaRef();

        const modal = new bootstrap.Modal(document.getElementById('checkoutModal'));
        modal.show();
    },

    toggleMpesaRef() {
        const isSplit = document.getElementById('splitPayment')?.checked;
        const method = document.querySelector('#paymentMethods .payment-method-btn.selected')?.dataset.method;
        const mpesaAmount = parseFloat(document.getElementById('splitMpesa')?.value) || 0;
        
        const showRef = (isSplit && mpesaAmount > 0) || (!isSplit && method === 'mpesa');
        const refContainer = document.getElementById('mpesaRefContainer');
        if (refContainer) {
            refContainer.style.display = showRef ? 'block' : 'none';
        }
    },

    getSelectedPaymentMethod() {
        return document.querySelector('#paymentMethods .payment-method-btn.selected')?.dataset.method || 'cash';
    },

    async completeSale() {
        const subtotal = this.items.reduce((sum, i) => sum + (i.unit_price * i.qty), 0);
        const discType = document.getElementById('discountType')?.value || '';
        const discVal = parseFloat(document.getElementById('discountValue')?.value) || 0;
        let discount = 0;
        if (discType === 'percent') discount = subtotal * (discVal / 100);
        else if (discType === 'fixed') discount = discVal;
        const total = Math.max(0, subtotal - discount);

        const isSplit = document.getElementById('splitPayment')?.checked;
        const mpesaRef = document.getElementById('mpesaReference')?.value?.trim() || '';
        let payments = [];

        if (isSplit) {
            const mpesa = parseFloat(document.getElementById('splitMpesa')?.value) || 0;
            const cash = parseFloat(document.getElementById('splitCash')?.value) || 0;
            const card = parseFloat(document.getElementById('splitCard')?.value) || 0;
            const sum = mpesa + cash + card;

            if (Math.abs(sum - total) > 1) {
                App.toast('Split amounts must equal the total (' + App.money(total) + ')', 'error');
                return;
            }

            if (mpesa > 0 && !mpesaRef) {
                App.toast('M-Pesa Reference Code is required', 'error');
                return;
            }

            if (mpesa > 0) payments.push({ method: 'mpesa', amount: mpesa, reference: mpesaRef });
            if (cash > 0)  payments.push({ method: 'cash', amount: cash });
            if (card > 0)  payments.push({ method: 'card', amount: card });
        } else {
            const method = this.getSelectedPaymentMethod();
            if (method === 'mpesa' && !mpesaRef) {
                App.toast('M-Pesa Reference Code is required', 'error');
                return;
            }
            payments = [{ method: method, amount: total, reference: method === 'mpesa' ? mpesaRef : null }];
        }

        const orderData = {
            action: 'create',
            items: this.items,
            client_id: document.getElementById('orderClient')?.value || null,
            discount_type: discType || null,
            discount_value: discVal,
            payments: payments,
            notes: document.getElementById('orderNote')?.value || '',
            status: 'completed'
        };

        const btn = document.getElementById('btnCompleteSale');
        btn.disabled = true;
        btn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Processing...';

        try {
            const resp = await App.api('orders', orderData, 'POST');
            if (resp.success) {
                bootstrap.Modal.getInstance(document.getElementById('checkoutModal'))?.hide();
                const printLink = `<a href="/?page=receipt&id=${resp.order_id}" target="_blank" style="color:var(--tx-gold); text-decoration:underline; font-size:12px; margin-left:8px;"><i class="bi bi-printer"></i> Print</a>`;
                App.toast(`Sale complete! ${resp.order_number} ${printLink}`, 'success');
                this.clearOrder();
            } else {
                App.toast(resp.error || 'Failed to complete sale', 'error');
            }
        } catch (e) {
            App.toast('Connection error', 'error');
        } finally {
            btn.disabled = false;
            btn.innerHTML = '<i class="bi bi-check-circle me-2"></i>Complete Sale';
        }
    },

    // ===== Park Order =====

    async parkOrder() {
        if (this.items.length === 0) return;

        const discType = document.getElementById('discountType')?.value || '';
        const discVal = parseFloat(document.getElementById('discountValue')?.value) || 0;

        const orderData = {
            action: 'create',
            items: this.items,
            client_id: document.getElementById('orderClient')?.value || null,
            discount_type: discType || null,
            discount_value: discVal,
            payments: [],
            notes: '',
            status: 'parked'
        };

        try {
            const resp = await App.api('orders', orderData, 'POST');
            if (resp.success) {
                App.toast('Order parked', 'info');
                this.clearOrder();
                this.loadParkedCount();
            } else {
                App.toast(resp.error || 'Failed to park order', 'error');
            }
        } catch (e) {
            App.toast('Connection error', 'error');
        }
    },

    // ===== Parked Orders (POS modal) =====

    async showParkedOrders() {
        try {
            const resp = await App.api('orders', { action: 'parked' }, 'GET');
            const list = document.getElementById('parkedList');
            if (!resp.success || resp.orders.length === 0) {
                list.innerHTML = '<div class="text-center text-muted-custom py-4">No parked orders</div>';
            } else {
                list.innerHTML = resp.orders.map(o => `
                    <div class="d-flex align-items-center justify-content-between p-2 mb-2 rounded" style="background:var(--tx-surface);">
                        <div>
                            <div class="fw-semibold" style="font-size:14px;">${o.order_number}</div>
                            <div style="font-size:12px; color:var(--tx-text-muted);">
                                ${o.client_name || 'Walk-in'} &middot; ${App.money(o.total)}
                                &middot; <span style="color:var(--tx-text-dim);">${App.formatDateTime(o.created_at)}</span>
                            </div>
                        </div>
                        <div class="d-flex gap-1">
                            <button class="btn btn-sm btn-gold" onclick="POS.resumeParked(${o.id})">
                                <i class="bi bi-play-fill me-1"></i>Resume
                            </button>
                            <button class="btn btn-sm btn-dark-surface text-danger" title="Delete parked order" onclick="POS.deleteParked(${o.id})">
                                <i class="bi bi-trash3"></i>
                            </button>
                        </div>
                    </div>
                `).join('');
            }
            new bootstrap.Modal(document.getElementById('parkedModal')).show();
        } catch (e) {}
    },

    async resumeParked(orderId) {
        try {
            const resp = await App.api('orders', { action: 'get', id: orderId }, 'GET');
            if (resp.success) {
                const order = resp.order;
                this.items = order.items.map(i => ({
                    item_id: i.item_id,
                    item_type: i.item_type,
                    item_name: i.item_name,
                    name: i.item_name,
                    unit_price: i.unit_price,
                    qty: i.qty,
                    staff_id: i.staff_id,
                    notes: i.notes || ''
                }));

                // Restore client selection
                if (order.client_id) {
                    document.getElementById('orderClient').value = order.client_id;
                }

                // Delete the parked record — it will be re-saved when the user
                // parks or completes the order, so no duplicate exists.
                await App.api('orders', { action: 'delete_parked', id: orderId }, 'POST');

                bootstrap.Modal.getInstance(document.getElementById('parkedModal'))?.hide();
                this.renderOrder();
                this.loadParkedCount();
                App.toast('Order resumed', 'info');
            }
        } catch (e) {
            App.toast('Failed to resume order', 'error');
        }
    },

    async deleteParked(orderId) {
        const ok = await App.confirm('Delete this parked order? This cannot be undone.');
        if (!ok) return;
        try {
            const resp = await App.api('orders', { action: 'delete_parked', id: orderId }, 'POST');
            if (resp.success) {
                App.toast('Parked order deleted', 'success');
                // Refresh the parked list in the modal
                this.showParkedOrders();
                this.loadParkedCount();
            } else {
                App.toast(resp.error || 'Failed to delete', 'error');
            }
        } catch (e) {
            App.toast('Connection error', 'error');
        }
    },

    // ===== Quick Add Client =====

    async quickAddClient() {
        const name = document.getElementById('qcName')?.value.trim();
        const phone = document.getElementById('qcPhone')?.value.trim();

        if (!name) {
            App.toast('Client name is required', 'error');
            return;
        }

        try {
            const resp = await App.api('clients', { action: 'create', name, phone }, 'POST');
            if (resp.success) {
                bootstrap.Modal.getInstance(document.getElementById('quickClientModal'))?.hide();
                await this.loadClients();
                document.getElementById('orderClient').value = resp.client_id;
                document.getElementById('qcName').value = '';
                document.getElementById('qcPhone').value = '';
                App.toast('Client added', 'success');
            } else {
                App.toast(resp.error || 'Failed to add client', 'error');
            }
        } catch (e) {
            App.toast('Connection error', 'error');
        }
    },

    // ===== Event Binding =====

    bindEvents() {
        // Category tabs
        document.getElementById('categoryTabs')?.addEventListener('click', (e) => {
            const tab = e.target.closest('.category-tab');
            if (!tab) return;
            document.querySelectorAll('.category-tab').forEach(t => t.classList.remove('active'));
            tab.classList.add('active');
            this.selectedCategory = tab.dataset.category;
            this.renderCatalog();
        });

        // Search
        document.getElementById('catalogSearch')?.addEventListener('input',
            App.debounce(() => this.renderCatalog(), 200)
        );

        // Checkout button
        document.getElementById('btnCheckout')?.addEventListener('click', () => this.openCheckout());

        // Complete sale
        document.getElementById('btnCompleteSale')?.addEventListener('click', () => this.completeSale());

        // Park order
        document.getElementById('btnParkOrder')?.addEventListener('click', () => this.parkOrder());

        // Clear order
        document.getElementById('btnClearOrder')?.addEventListener('click', async () => {
            if (this.items.length === 0) return;
            const ok = await App.confirm('Clear all items from the current order?');
            if (ok) this.clearOrder();
        });

        // Payment method toggle
        document.getElementById('paymentMethods')?.addEventListener('click', (e) => {
            const btn = e.target.closest('.payment-method-btn');
            if (!btn) return;
            document.querySelectorAll('#paymentMethods .payment-method-btn').forEach(b => b.classList.remove('selected'));
            btn.classList.add('selected');
        });

        // Split payment toggle
        document.getElementById('splitPayment')?.addEventListener('change', (e) => {
            document.getElementById('splitPaymentInputs').classList.toggle('d-none', !e.target.checked);
            document.getElementById('paymentMethods').classList.toggle('d-none', e.target.checked);
        });

        // Split payment remaining calculation
        ['splitMpesa', 'splitCash', 'splitCard'].forEach(id => {
            document.getElementById(id)?.addEventListener('input', () => {
                const total = this.items.reduce((s, i) => s + (i.unit_price * i.qty), 0);
                const discType = document.getElementById('discountType')?.value || '';
                const discVal = parseFloat(document.getElementById('discountValue')?.value) || 0;
                let discount = 0;
                if (discType === 'percent') discount = total * (discVal / 100);
                else if (discType === 'fixed') discount = discVal;
                const orderTotal = total - discount;

                const paid = (parseFloat(document.getElementById('splitMpesa')?.value) || 0) +
                             (parseFloat(document.getElementById('splitCash')?.value) || 0) +
                             (parseFloat(document.getElementById('splitCard')?.value) || 0);
                const remaining = Math.max(0, orderTotal - paid);
                document.getElementById('splitRemaining').textContent = App.money(remaining);
            });
        });

        // Discount changes
        document.getElementById('discountType')?.addEventListener('change', () => this.updateTotals());
        document.getElementById('discountValue')?.addEventListener('input', () => this.updateTotals());

        // Parked orders
        document.getElementById('btnParkedOrders')?.addEventListener('click', () => this.showParkedOrders());

        // Quick add client
        document.getElementById('btnQuickAddClient')?.addEventListener('click', () => {
            new bootstrap.Modal(document.getElementById('quickClientModal')).show();
        });
        document.getElementById('btnSaveQuickClient')?.addEventListener('click', () => this.quickAddClient());
    }
};
