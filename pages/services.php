<!-- Services & Products Management Page (Admin) -->
<div class="page-scroll">
    <div class="page-header">
        <h1 class="page-title">Services & Products</h1>
    </div>

    <!-- Sub-tabs -->
    <div class="px-4 py-2 border-bottom d-flex justify-content-between align-items-center"
        style="border-color:var(--vt-border) !important;">
        <ul class="vt-tabs" id="svcTabs">
            <li class="vt-tab active" data-tab="services" onclick="Services.switchTab('services')">Services</li>
            <li class="vt-tab" data-tab="categories" onclick="Services.switchTab('categories')">Categories</li>
            <li class="vt-tab" data-tab="products" onclick="Services.switchTab('products')">Products</li>
            <li class="vt-tab" data-tab="stock" onclick="Services.switchTab('stock')"><i
                    class="bi bi-boxes me-1"></i>Stock Log</li>
        </ul>
        <button class="btn btn-gold btn-sm" id="btnAddItem"><i class="bi bi-plus-lg me-1"></i><span
                id="addItemLabel">Add Service</span></button>
    </div>

    <div class="page-body" id="svcContent">Loading...</div>
</div>

<!-- Stock Adjustment Modal -->
<div class="modal fade" id="stockAdjustModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Adjust Stock</h5><button type="button" class="btn-close"
                    data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" id="saProductId">
                <div class="mb-2" style="font-size:13px; color:var(--vt-text-muted);">Product: <strong
                        id="saProductName" style="color:var(--vt-text);"></strong></div>
                <div class="mb-3">
                    <label class="form-label">Movement Type *</label>
                    <select class="form-select" id="saType">
                        <option value="purchase">Purchase (add stock)</option>
                        <option value="used">Used in service (deduct)</option>
                        <option value="adjustment">Manual adjustment</option>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label" id="saQtyLabel">Quantity *</label>
                    <input type="number" class="form-control" id="saQty" placeholder="e.g. 10" min="1">
                    <div class="form-text" id="saQtyHint">For adjustments, use negative numbers to deduct.</div>
                </div>
                <div class="mb-2">
                    <label class="form-label">Reason / Note</label>
                    <input type="text" class="form-control" id="saReason" placeholder="Optional description">
                </div>
            </div>
            <div class="modal-footer">
                <button class="btn btn-dark-surface" data-bs-dismiss="modal">Cancel</button>
                <button class="btn btn-gold" id="btnSaveStockAdj">Save</button>
            </div>
        </div>
    </div>
</div>

<!-- Service Form Modal -->
<div class="modal fade" id="svcFormModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="svcFormTitle">Add Service</h5><button type="button" class="btn-close"
                    data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="svcFormBody"></div>
            <div class="modal-footer"><button class="btn btn-dark-surface"
                    data-bs-dismiss="modal">Cancel</button><button class="btn btn-gold"
                    id="btnSaveSvcForm">Save</button></div>
        </div>
    </div>
</div>