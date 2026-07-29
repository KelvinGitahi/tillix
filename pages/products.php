<!-- Services & Products Management Page (Admin) -->
<div class="page-scroll">
    <div class="page-header">
        <h1 class="page-title">Products</h1>
    </div>

    <!-- Sub-tabs -->
    <div class="px-4 py-2 border-bottom d-flex justify-content-between align-items-center"
        style="border-color:var(--tx-border) !important;">
        <ul class="vt-tabs" id="prodTabs">
            <li class="vt-tab active" data-tab="products" onclick="Products.switchTab('products')">Products</li>
            <li class="vt-tab" data-tab="categories" onclick="Products.switchTab('categories')">Categories</li>
            <li class="vt-tab" data-tab="stock" onclick="Products.switchTab('stock')"><i
                    class="bi bi-boxes me-1"></i>Stock Log</li>
        </ul>
        <button class="btn btn-gold btn-sm" id="btnAddProdItem"><i class="bi bi-plus-lg me-1"></i><span
                id="addProdItemLabel">Add Product</span></button>
    </div>

    <div class="page-body" id="prodContent">Loading...</div>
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
                <div class="mb-2" style="font-size:13px; color:var(--tx-text-muted);">Product: <strong
                        id="saProductName" style="color:var(--tx-text);"></strong></div>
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

<!-- Product Form Modal -->
<div class="modal fade" id="prodFormModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="prodFormTitle">Add Product</h5><button type="button" class="btn-close"
                    data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="prodFormBody"></div>
            <div class="modal-footer"><button class="btn btn-dark-surface"
                    data-bs-dismiss="modal">Cancel</button><button class="btn btn-gold"
                    id="btnSaveProdForm">Save</button></div>
        </div>
    </div>
</div>