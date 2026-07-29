<!-- Expenses Page -->
<div class="page-scroll">
    <div class="page-header">
        <h1 class="page-title">Expenses</h1>
        <button class="btn btn-gold btn-sm" id="btnAddExpense"><i class="bi bi-plus-lg me-1"></i> Add Expense</button>
    </div>

    <div class="px-4 py-3 border-bottom" style="border-color:var(--tx-border) !important;">
        <div class="filter-bar">
            <div><label class="form-label mb-1">From</label><input type="date" class="form-control" id="expFrom"></div>
            <div><label class="form-label mb-1">To</label><input type="date" class="form-control" id="expTo"></div>
            <div><label class="form-label mb-1">Category</label><select class="form-select" id="expCat"><option value="">All</option></select></div>
            <div class="d-flex align-items-end"><button class="btn btn-gold btn-sm" id="btnFilterExp"><i class="bi bi-funnel me-1"></i>Filter</button></div>
            <div class="ms-auto d-flex align-items-end">
                <div class="stat-card py-2 px-3"><span class="stat-label">Total</span><span class="stat-value" style="font-size:18px;" id="expTotal">KSh 0</span></div>
            </div>
        </div>
    </div>

    <div class="page-body">
        <div class="table-responsive">
            <table class="table table-dark-custom table-hover">
                <thead><tr><th>Date</th><th>Category</th><th>Description</th><th>Payment</th><th>Amount</th><th></th></tr></thead>
                <tbody id="expTableBody"><tr><td colspan="6" class="text-center py-4">Loading...</td></tr></tbody>
            </table>
        </div>
    </div>
</div>

<!-- Expense Form Modal -->
<div class="modal fade" id="expModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content">
            <div class="modal-header"><h5 class="modal-title" id="expModalTitle">Add Expense</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <input type="hidden" id="efId">
                <div class="mb-3"><label class="form-label">Date *</label><input type="date" class="form-control" id="efDate"></div>
                <div class="mb-3"><label class="form-label">Category *</label><select class="form-select" id="efCategory"></select></div>
                <div class="mb-3"><label class="form-label">Description</label><input type="text" class="form-control" id="efDesc" placeholder="What was the expense for?"></div>
                <div class="mb-3"><label class="form-label">Amount (KSh) *</label><input type="number" class="form-control" id="efAmount" min="0"></div>
                <div class="mb-2"><label class="form-label">Payment Method</label><select class="form-select" id="efPay"><option value="cash">Cash</option><option value="mpesa">M-Pesa</option><option value="card">Card</option></select></div>
            </div>
            <div class="modal-footer"><button class="btn btn-dark-surface" data-bs-dismiss="modal">Cancel</button><button class="btn btn-gold" id="btnSaveExpense">Save</button></div>
        </div>
    </div>
</div>
