<!-- Reports & Dashboard Page -->
<div class="page-scroll">
    <div class="page-header">
        <h1 class="page-title">Reports</h1>
    </div>

    <!-- Report tabs -->
    <div class="px-4 py-2 border-bottom" style="border-color:var(--tx-border) !important;">
        <div class="d-flex justify-content-between align-items-center">
            <ul class="vt-tabs" id="reportTabs">
                <li class="vt-tab active" data-tab="dashboard" onclick="Reports.switchTab('dashboard')">Dashboard</li>
                <li class="vt-tab" data-tab="sales" onclick="Reports.switchTab('sales')">Sales</li>
                <?php if (isAdmin() || getCurrentUser()['role'] === 'cashier'): ?>
                    <li class="vt-tab" data-tab="staff_performance" onclick="Reports.switchTab('staff_performance')">Staff Performance</li>
                <?php endif; ?>
                <li class="vt-tab" data-tab="items" onclick="Reports.switchTab('items')">Items / Services</li>
                <?php if (isAdmin() || getCurrentUser()['role'] === 'cashier'): ?>
                    <li class="vt-tab" data-tab="clients" onclick="Reports.switchTab('clients')">Clients</li>
                    <li class="vt-tab" data-tab="pnl" onclick="Reports.switchTab('pnl')">Profit & Loss</li>
                <?php endif; ?>
            </ul>
            <div class="filter-bar d-none" id="reportDateFilter">
                <input type="date" class="form-control" id="reportFrom">
                <input type="date" class="form-control" id="reportTo">
                <button class="btn btn-sm btn-gold" onclick="Reports.loadTab()"><i class="bi bi-arrow-clockwise"></i></button>
            </div>
        </div>
    </div>

    <div class="page-body" id="reportContent">
        <div class="text-center py-5"><div class="spinner-border text-gold"></div></div>
    </div>
</div>
