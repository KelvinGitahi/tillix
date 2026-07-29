/**
 * Tillix POS — Reports & Dashboard
 */
const Reports = {
    tab: 'dashboard',
    chart: null,

    init() {
        const today = new Date().toISOString().split('T')[0];
        const monthStart = today.substring(0, 8) + '01';
        document.getElementById('reportFrom').value = monthStart;
        document.getElementById('reportTo').value = today;
        this.loadTab();
    },

    switchTab(tab) {
        this.tab = tab;
        document.querySelectorAll('#reportTabs .vt-tab').forEach(t => t.classList.toggle('active', t.dataset.tab === tab));
        document.getElementById('reportDateFilter').classList.toggle('d-none', tab === 'dashboard');
        this.loadTab();
    },

    async loadTab() {
        const content = document.getElementById('reportContent');
        content.innerHTML = '<div class="text-center py-5"><div class="spinner-border text-gold"></div></div>';

        switch (this.tab) {
            case 'dashboard': await this.loadDashboard(content); break;
            case 'sales': await this.loadSales(content); break;
            case 'staff_performance': await this.loadStaffPerformance(content); break;
            case 'services': await this.loadPopularServices(content); break;
            case 'clients': await this.loadClientReport(content); break;
            case 'pnl': await this.loadPnL(content); break;
        }
    },

    async loadDashboard(el) {
        try {
            const resp = await App.api('reports', { action: 'dashboard' }, 'GET');
            if (!resp.success) return;

            const d = resp;
            el.innerHTML = `
                <div class="row g-3 mb-4">
                    <div class="col-md-3"><div class="stat-card"><div class="stat-label">Today's Sales</div><div class="stat-value">${App.money(d.today.revenue)}</div><div class="stat-sub">${d.today.count} orders</div></div></div>
                    <div class="col-md-3"><div class="stat-card"><div class="stat-label">This Week</div><div class="stat-value">${App.money(d.week.revenue)}</div><div class="stat-sub">${d.week.count} orders</div></div></div>
                    <div class="col-md-3"><div class="stat-card"><div class="stat-label">This Month</div><div class="stat-value">${App.money(d.month.revenue)}</div><div class="stat-sub">${d.month.count} orders</div></div></div>
                    <div class="col-md-3"><div class="stat-card"><div class="stat-label">Month Expenses</div><div class="stat-value" style="color:var(--tx-danger);">${App.money(d.month_expenses)}</div><div class="stat-sub">Net: ${App.money(d.month.revenue - d.month_expenses)}</div></div></div>
                </div>

                <div class="row g-3 mb-4">
                    <div class="col-md-8">
                        <div class="vt-card">
                            <div class="vt-card-header"><h6 class="vt-card-title">Revenue (Last 7 Days)</h6></div>
                            <div style="position: relative; height: 220px;">
                                <canvas id="trendChart"></canvas>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="vt-card h-100">
                            <div class="vt-card-header"><h6 class="vt-card-title">Top Services</h6></div>
                            ${d.top_services.length > 0 ? d.top_services.map((s, i) => `
                                <div class="d-flex justify-content-between align-items-center mb-2" style="font-size:14px;">
                                    <span><span class="text-gold fw-bold me-2">${i + 1}</span>${s.item_name}</span>
                                    <span class="text-muted-custom">${s.count}x</span>
                                </div>
                            `).join('') : '<p class="text-dim">No data yet</p>'}
                        </div>
                    </div>
                </div>

                <div class="row g-3">
                    <div class="col-md-4">
                        <div class="stat-card text-center"><div class="stat-label">Total Clients</div><div class="stat-value" style="font-size:22px;">${d.client_count}</div></div>
                    </div>
                    <div class="col-md-8">
                        ${d.low_stock.length > 0 ? `
                        <div class="vt-card">
                            <div class="vt-card-header"><h6 class="vt-card-title text-danger"><i class="bi bi-exclamation-triangle me-1"></i>Low Stock Alerts</h6></div>
                            ${d.low_stock.map(p => `<div class="d-flex justify-content-between mb-1" style="font-size:14px;"><span>${p.name}</span><span class="text-danger fw-bold">${p.stock_qty} left</span></div>`).join('')}
                        </div>` : '<div class="stat-card text-center"><div class="stat-label">Stock</div><div class="stat-value" style="font-size:16px; color:var(--tx-success);"><i class="bi bi-check-circle me-1"></i>All OK</div></div>'}
                    </div>
                </div>
            `;

            // Render chart
            if (d.trend.length > 0) {
                this.renderTrendChart(d.trend);
            }
        } catch (e) {
            el.innerHTML = '<div class="empty-state"><i class="bi bi-wifi-off"></i><h5>Error loading dashboard</h5></div>';
        }
    },

    renderTrendChart(data) {
        const ctx = document.getElementById('trendChart')?.getContext('2d');
        if (!ctx) return;
        if (this.chart) this.chart.destroy();

        const labels = data.map(d => {
            const dt = new Date(d.date);
            return dt.toLocaleDateString('en-GB', { day: '2-digit', month: 'short' });
        });

        this.chart = new Chart(ctx, {
            type: 'bar',
            data: {
                labels,
                datasets: [{
                    label: 'Revenue',
                    data: data.map(d => d.revenue),
                    backgroundColor: 'rgba(212, 168, 67, 0.3)',
                    borderColor: '#D4A843',
                    borderWidth: 2,
                    borderRadius: 6,
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: {
                    y: {
                        beginAtZero: true,
                        grid: { color: 'rgba(255,255,255,0.05)' },
                        ticks: { color: '#9CA3AF', callback: v => 'KSh ' + v.toLocaleString() }
                    },
                    x: {
                        grid: { display: false },
                        ticks: { color: '#9CA3AF' }
                    }
                }
            }
        });
    },

    async loadSales(el) {
        try {
            const resp = await App.api('reports', {
                action: 'sales',
                date_from: document.getElementById('reportFrom')?.value,
                date_to: document.getElementById('reportTo')?.value,
            }, 'GET');
            if (!resp.success) return;

            const t = resp.totals;
            el.innerHTML = `
                <div class="row g-3 mb-4">
                    <div class="col-4"><div class="stat-card text-center"><div class="stat-label">Orders</div><div class="stat-value" style="font-size:22px;">${t.orders}</div></div></div>
                    <div class="col-4"><div class="stat-card text-center"><div class="stat-label">Revenue</div><div class="stat-value" style="font-size:22px;">${App.money(t.revenue)}</div></div></div>
                    <div class="col-4"><div class="stat-card text-center"><div class="stat-label">Discounts</div><div class="stat-value" style="font-size:22px; color:var(--tx-pink);">${App.money(t.discounts)}</div></div></div>
                </div>
                <div class="row g-3 mb-4">
                    <div class="col-md-8">
                        <div class="vt-card"><h6 class="vt-card-title mb-3">Daily Sales</h6>
                        <div class="table-responsive"><table class="table table-dark-custom table-sm"><thead><tr><th>Date</th><th>Orders</th><th>Revenue</th></tr></thead><tbody>
                            ${resp.daily.map(d => `<tr><td>${App.formatDate(d.date)}</td><td>${d.orders}</td><td>${App.money(d.revenue)}</td></tr>`).join('')}
                        </tbody></table></div></div>
                    </div>
                    <div class="col-md-4">
                        <div class="vt-card"><h6 class="vt-card-title mb-3">By Payment Method</h6>
                            ${resp.by_method.map(m => `
                                <div class="d-flex justify-content-between mb-2"><span><span class="badge-status badge-${m.method}">${m.method}</span></span><span>${App.money(m.total)}</span></div>
                            `).join('')}
                        </div>
                    </div>
                </div>
            `;
        } catch (e) {}
    },

    async loadStaffPerformance(el) {
        try {
            const resp = await App.api('reports', {
                action: 'staff_performance',
                date_from: document.getElementById('reportFrom')?.value,
                date_to: document.getElementById('reportTo')?.value,
            }, 'GET');
            if (!resp.success) return;

            el.innerHTML = `
                <div class="vt-card"><h6 class="vt-card-title mb-3">Staff Performance</h6>
                <div class="table-responsive"><table class="table table-dark-custom"><thead><tr><th>Staff Member</th><th>Orders</th><th>Services Done</th><th>Revenue</th></tr></thead><tbody>
                    ${resp.staff && resp.staff.length > 0 ? resp.staff.map(s => `<tr><td><strong>${s.name}</strong></td><td>${s.orders}</td><td>${s.services}</td><td><strong class="text-gold">${App.money(s.revenue)}</strong></td></tr>`).join('') : '<tr><td colspan="4" class="text-center text-muted-custom py-3">No data for this period</td></tr>'}
                </tbody></table></div></div>`;
        } catch (e) {}
    },

    async loadPopularServices(el) {
        try {
            const resp = await App.api('reports', {
                action: 'popular_services',
                date_from: document.getElementById('reportFrom')?.value,
                date_to: document.getElementById('reportTo')?.value,
            }, 'GET');
            if (!resp.success) return;

            el.innerHTML = `
                <div class="vt-card"><h6 class="vt-card-title mb-3">Service Popularity</h6>
                <div class="table-responsive"><table class="table table-dark-custom"><thead><tr><th>#</th><th>Service</th><th>Times Booked</th><th>Revenue</th></tr></thead><tbody>
                    ${resp.services.map((s, i) => `<tr><td class="text-gold fw-bold">${i + 1}</td><td>${s.name}</td><td>${s.count}</td><td>${App.money(s.revenue)}</td></tr>`).join('')}
                </tbody></table></div></div>`;
        } catch (e) {}
    },

    async loadClientReport(el) {
        try {
            const resp = await App.api('reports', {
                action: 'client_report',
                date_from: document.getElementById('reportFrom')?.value,
                date_to: document.getElementById('reportTo')?.value,
            }, 'GET');
            if (!resp.success) return;

            el.innerHTML = `
                <div class="row g-3 mb-4">
                    <div class="col-4"><div class="stat-card text-center"><div class="stat-label">New Clients</div><div class="stat-value" style="font-size:22px;">${resp.new_clients}</div></div></div>
                    <div class="col-4"><div class="stat-card text-center"><div class="stat-label">Walk-in Orders</div><div class="stat-value" style="font-size:22px;">${resp.walk_ins}</div></div></div>
                    <div class="col-4"><div class="stat-card text-center"><div class="stat-label">Registered Client Orders</div><div class="stat-value" style="font-size:22px;">${resp.registered}</div></div></div>
                </div>
                <div class="vt-card"><h6 class="vt-card-title mb-3">Top Clients by Spend</h6>
                <div class="table-responsive"><table class="table table-dark-custom"><thead><tr><th>Client</th><th>Phone</th><th>Visits</th><th>Spend</th></tr></thead><tbody>
                    ${resp.top_clients.map(c => `<tr><td><strong>${c.name}</strong></td><td>${c.phone || '—'}</td><td>${c.visits}</td><td class="text-gold fw-bold">${App.money(c.spend)}</td></tr>`).join('')}
                </tbody></table></div></div>`;
        } catch (e) {}
    },

    async loadPnL(el) {
        try {
            const resp = await App.api('reports', {
                action: 'pnl',
                date_from: document.getElementById('reportFrom')?.value,
                date_to: document.getElementById('reportTo')?.value,
            }, 'GET');
            if (!resp.success) return;

            const profitColor = resp.profit >= 0 ? 'var(--tx-success)' : 'var(--tx-danger)';
            el.innerHTML = `
                <div class="row g-3 mb-4">
                    <div class="col-4"><div class="stat-card text-center"><div class="stat-label">Revenue</div><div class="stat-value" style="font-size:22px; color:var(--tx-success);">${App.money(resp.revenue)}</div></div></div>
                    <div class="col-4"><div class="stat-card text-center"><div class="stat-label">Expenses</div><div class="stat-value" style="font-size:22px; color:var(--tx-danger);">${App.money(resp.total_expenses)}</div></div></div>
                    <div class="col-4"><div class="stat-card text-center"><div class="stat-label">Net Profit</div><div class="stat-value" style="font-size:22px; color:${profitColor};">${App.money(resp.profit)}</div></div></div>
                </div>
                ${resp.expenses_by_category.length > 0 ? `
                <div class="vt-card"><h6 class="vt-card-title mb-3">Expenses Breakdown</h6>
                <div class="table-responsive"><table class="table table-dark-custom"><thead><tr><th>Category</th><th>Amount</th><th>% of Total</th></tr></thead><tbody>
                    ${resp.expenses_by_category.map(e => `<tr><td>${e.category}</td><td class="text-danger">${App.money(e.total)}</td><td>${resp.total_expenses > 0 ? Math.round(e.total / resp.total_expenses * 100) : 0}%</td></tr>`).join('')}
                </tbody></table></div></div>` : ''}
            `;
        } catch (e) {}
    }
};
