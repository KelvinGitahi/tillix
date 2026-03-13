/**
 * Viva Trends POS — Orders Page Logic
 */

const Orders = {
    page: 0,
    limit: 30,

    init() {
        // Set default dates (last 7 days)
        const today = new Date().toISOString().split('T')[0];
        const weekAgo = new Date(Date.now() - 7 * 86400000).toISOString().split('T')[0];
        const fromEl = document.getElementById('ordersFrom');
        const toEl = document.getElementById('ordersTo');
        if (fromEl) fromEl.value = weekAgo;
        if (toEl) toEl.value = today;

        document.getElementById('btnSearchOrders')?.addEventListener('click', () => {
            this.page = 0;
            this.load();
        });

        // Enter key in search
        document.getElementById('ordersSearch')?.addEventListener('keyup', (e) => {
            if (e.key === 'Enter') { this.page = 0; this.load(); }
        });

        // Checkout handlers
        document.querySelectorAll('#paymentMethods .payment-method-btn').forEach(btn => {
            btn.addEventListener('click', (e) => {
                document.querySelectorAll('#paymentMethods .payment-method-btn').forEach(b => b.classList.remove('selected'));
                e.currentTarget.classList.add('selected');
                this.toggleMpesaRef();
            });
        });

        document.getElementById('splitPayment')?.addEventListener('change', (e) => {
            const inputs = document.getElementById('splitPaymentInputs');
            if (e.target.checked) inputs.classList.remove('d-none');
            else inputs.classList.add('d-none');
            this.toggleMpesaRef();
        });

        const splitInputs = ['splitMpesa', 'splitCash', 'splitCard'];
        splitInputs.forEach(id => {
            document.getElementById(id)?.addEventListener('input', () => {
                this.updateSplitRemaining();
                if(id === 'splitMpesa') this.toggleMpesaRef();
            });
        });

        document.getElementById('btnCompleteSale')?.addEventListener('click', () => this.completeSale());

        this.load();
    },

    async load() {
        const tbody = document.getElementById('ordersTableBody');
        tbody.innerHTML = '<tr><td colspan="8" class="text-center py-4"><div class="spinner-border spinner-border-sm text-gold"></div></td></tr>';

        try {
            const params = {
                action: 'list',
                date_from: document.getElementById('ordersFrom')?.value,
                date_to: document.getElementById('ordersTo')?.value,
                status: document.getElementById('ordersStatus')?.value || '',
                search: document.getElementById('ordersSearch')?.value || '',
                limit: this.limit,
                offset: this.page * this.limit,
            };

            const resp = await App.api('orders', params, 'GET');
            if (!resp.success) { tbody.innerHTML = '<tr><td colspan="8" class="text-center text-muted-custom py-4">Error loading orders</td></tr>'; return; }

            if (resp.orders.length === 0) {
                tbody.innerHTML = '<tr><td colspan="8" class="text-center text-muted-custom py-4">No orders found</td></tr>';
                return;
            }

            tbody.innerHTML = resp.orders.map(o => {
                const statusBadge = o.status === 'completed' ? 'badge-completed' :
                                    o.status === 'parked' ? 'badge-parked' : 'badge-voided';
                return `
                    <tr class="cursor-pointer" onclick="Orders.viewDetail(${o.id})">
                        <td><strong>${o.order_number}</strong></td>
                        <td>${App.formatDateTime(o.created_at)}</td>
                        <td>${o.client_name || '<span class="text-dim">Walk-in</span>'}</td>
                        <td>—</td>
                        <td><strong>${App.money(o.total)}</strong></td>
                        <td>—</td>
                        <td><span class="badge-status ${statusBadge}">${o.status}</span></td>
                        <td><i class="bi bi-chevron-right text-dim"></i></td>
                    </tr>`;
            }).join('');

            // Pagination
            const pag = document.getElementById('ordersPagination');
            const totalPages = Math.ceil(resp.total / this.limit);
            pag.innerHTML = `
                <span class="text-muted-custom" style="font-size:13px;">${resp.total} orders</span>
                <div class="d-flex gap-2">
                    <button class="btn btn-sm btn-dark-surface" ${this.page === 0 ? 'disabled' : ''} onclick="Orders.page--; Orders.load();">Previous</button>
                    <span class="text-muted-custom align-self-center" style="font-size:13px;">Page ${this.page + 1} of ${totalPages || 1}</span>
                    <button class="btn btn-sm btn-dark-surface" ${this.page >= totalPages - 1 ? 'disabled' : ''} onclick="Orders.page++; Orders.load();">Next</button>
                </div>`;

        } catch (e) {
            tbody.innerHTML = '<tr><td colspan="8" class="text-center text-muted-custom py-4">Connection error</td></tr>';
        }
    },

    async viewDetail(id) {
        const body = document.getElementById('orderDetailBody');
        const footer = document.getElementById('orderDetailFooter');
        const title = document.getElementById('orderDetailTitle');
        body.innerHTML = '<div class="text-center py-4"><div class="spinner-border text-gold"></div></div>';
        footer.innerHTML = '';
        new bootstrap.Modal(document.getElementById('orderDetailModal')).show();

        try {
            const resp = await App.api('orders', { action: 'get', id }, 'GET');
            if (!resp.success) { body.innerHTML = '<p class="text-danger">Error loading order</p>'; return; }

            const o = resp.order;
            title.textContent = 'Order ' + o.order_number;

            body.innerHTML = `
                <div class="row mb-3">
                    <div class="col-6">
                        <small class="text-muted-custom">Date</small>
                        <div>${App.formatDateTime(o.created_at)}</div>
                    </div>
                    <div class="col-3">
                        <small class="text-muted-custom">Client</small>
                        <div>${o.client_name || 'Walk-in'}</div>
                    </div>
                    <div class="col-3">
                        <small class="text-muted-custom">Status</small>
                        <div><span class="badge-status badge-${o.status}">${o.status}</span></div>
                    </div>
                </div>
                <table class="table table-dark-custom table-sm">
                    <thead><tr><th>Item</th><th>Stylist</th><th>Qty</th><th>Price</th><th>Total</th></tr></thead>
                    <tbody>
                        ${o.items.map(i => `
                            <tr>
                                <td>${i.item_name}</td>
                                <td>${i.stylist_name || '—'}</td>
                                <td>${i.qty}</td>
                                <td>${App.money(i.unit_price)}</td>
                                <td>${App.money(i.line_total)}</td>
                            </tr>
                        `).join('')}
                    </tbody>
                </table>
                <div class="d-flex justify-content-end">
                    <div style="min-width:200px;">
                        <div class="total-row"><span class="total-label">Subtotal</span><span>${App.money(o.subtotal)}</span></div>
                        ${o.discount_value > 0 ? `<div class="total-row"><span class="total-label">Discount</span><span class="text-success">-${App.money(o.discount_value)}${o.discount_type === 'percent' ? '%' : ''}</span></div>` : ''}
                        ${o.tip_amount > 0 ? `<div class="total-row"><span class="total-label">Tip</span><span>${App.money(o.tip_amount)}</span></div>` : ''}
                        <div class="total-row grand-total"><span class="total-label">Total</span><span class="total-amount">${App.money(o.total)}</span></div>
                    </div>
                </div>
                ${o.payments.length > 0 ? `
                    <div class="mt-3">
                        <small class="text-muted-custom">Payments</small>
                        <div class="d-flex gap-2 mt-1">
                            ${o.payments.map(p => `<span class="badge-status badge-${p.method}">${p.method}: ${App.money(p.amount)}</span>`).join('')}
                        </div>
                    </div>
                ` : ''}
                ${o.notes ? `<div class="mt-3"><small class="text-muted-custom">Notes</small><div>${o.notes}</div></div>` : ''}
                ${o.void_reason ? `<div class="mt-3"><small class="text-danger">Void reason</small><div>${o.void_reason}</div></div>` : ''}
            `;

            // Footer actions
            if (o.status === 'completed') {
                footer.innerHTML = `
                    <button class="btn btn-sm btn-outline-gold" onclick="Orders.printReceipt(${o.id})"><i class="bi bi-printer me-1"></i>Print</button>
                    <button class="btn btn-sm btn-dark-surface text-danger" onclick="Orders.voidOrder(${o.id})"><i class="bi bi-x-circle me-1"></i>Void</button>
                `;
            } else if (o.status === 'parked') {
                footer.innerHTML = `
                    <button class="btn btn-sm btn-gold" onclick="Orders.openCheckout(${o.id}, ${o.total})"><i class="bi bi-wallet2 me-1"></i>Checkout</button>
                    <button class="btn btn-sm btn-outline-gold" onclick="Orders.resumeParkedFromOrders(${o.id})"><i class="bi bi-play-fill me-1"></i>Resume in POS</button>
                    <button class="btn btn-sm btn-dark-surface text-danger" onclick="Orders.deleteParked(${o.id})"><i class="bi bi-trash3 me-1"></i>Delete</button>
                `;
            }

        } catch (e) {
            body.innerHTML = '<p class="text-danger">Connection error</p>';
        }
    },

    async voidOrder(id) {
        const ok = await App.confirm('Void this order? This cannot be undone.');
        if (!ok) return;

        const reason = prompt('Reason for voiding (optional):') || '';
        try {
            const resp = await App.api('orders', { action: 'void', id, reason }, 'POST');
            if (resp.success) {
                bootstrap.Modal.getInstance(document.getElementById('orderDetailModal'))?.hide();
                App.toast('Order voided', 'success');
                this.load();
            } else {
                App.toast(resp.error, 'error');
            }
        } catch (e) {
            App.toast('Failed to void order', 'error');
        }
    },

    async resumeParkedFromOrders(id) {
        // Navigate to POS, then resume the order there
        bootstrap.Modal.getInstance(document.getElementById('orderDetailModal'))?.hide();
        await App.loadPage('pos');
        // Small delay to let POS init, then trigger resume
        setTimeout(() => POS.resumeParked(id), 500);
    },

    async deleteParked(id) {
        const ok = await App.confirm('Delete this parked order? This cannot be undone.');
        if (!ok) return;
        try {
            const resp = await App.api('orders', { action: 'delete_parked', id }, 'POST');
            if (resp.success) {
                bootstrap.Modal.getInstance(document.getElementById('orderDetailModal'))?.hide();
                App.toast('Parked order deleted', 'success');
                this.load();
            } else {
                App.toast(resp.error || 'Failed to delete', 'error');
            }
        } catch (e) {
            App.toast('Connection error', 'error');
        }
    },

    printReceipt(id) {
        window.open(`/?page=receipt&id=${id}`, '_blank');
    },

    // ===== Checkout Native logic =====
    openCheckout(orderId, total) {
        bootstrap.Modal.getInstance(document.getElementById('orderDetailModal'))?.hide();

        document.getElementById('checkoutOrderId').value = orderId;
        document.getElementById('checkoutTotal').textContent = App.money(total);
        document.getElementById('checkoutTotal').dataset.rawTotal = total;

        document.getElementById('splitPayment').checked = false;
        document.getElementById('splitPaymentInputs').classList.add('d-none');
        document.getElementById('splitMpesa').value = '';
        document.getElementById('splitCash').value = '';
        document.getElementById('splitCard').value = '';
        document.getElementById('mpesaReference').value = '';

        document.querySelectorAll('#paymentMethods .payment-method-btn').forEach(b => b.classList.remove('selected'));
        const mpesaBtn = document.querySelector('#paymentMethods [data-method="mpesa"]');
        if (mpesaBtn) mpesaBtn.classList.add('selected');

        this.toggleMpesaRef();

        new bootstrap.Modal(document.getElementById('checkoutModal')).show();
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

    updateSplitRemaining() {
        const total = parseFloat(document.getElementById('checkoutTotal').dataset.rawTotal) || 0;
        const m = parseFloat(document.getElementById('splitMpesa').value) || 0;
        const c = parseFloat(document.getElementById('splitCash').value) || 0;
        const cd = parseFloat(document.getElementById('splitCard').value) || 0;
        const rem = total - (m + c + cd);

        const el = document.getElementById('splitRemaining');
        el.textContent = App.money(Math.abs(rem));
        el.style.color = rem === 0 ? 'var(--vt-success)' : (rem < 0 ? 'var(--vt-danger)' : 'var(--vt-text-muted)');
    },

    getSelectedPaymentMethod() {
        return document.querySelector('#paymentMethods .payment-method-btn.selected')?.dataset.method || 'cash';
    },

    async completeSale() {
        const orderId = document.getElementById('checkoutOrderId').value;
        const total = parseFloat(document.getElementById('checkoutTotal').dataset.rawTotal) || 0;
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

        const btn = document.getElementById('btnCompleteSale');
        btn.disabled = true;
        btn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Processing...';

        try {
            const resp = await App.api('orders', { action: 'complete', id: orderId, payments: payments }, 'POST');
            if (resp.success) {
                bootstrap.Modal.getInstance(document.getElementById('checkoutModal'))?.hide();
                App.toast('Order checkout successful!', 'success');
                this.load();
            } else {
                App.toast(resp.error || 'Failed to finish checkout', 'error');
            }
        } catch (e) {
            App.toast('Connection error', 'error');
        } finally {
            btn.disabled = false;
            btn.innerHTML = '<i class="bi bi-check-circle me-2"></i>Complete Sale';
        }
    }
};
