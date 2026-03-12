<!-- Services & Products Management Page (Admin) -->
<div class="page-scroll">
    <div class="page-header">
        <h1 class="page-title">Services & Products</h1>
    </div>

    <!-- Sub-tabs -->
    <div class="px-4 py-2 border-bottom d-flex justify-content-between align-items-center" style="border-color:var(--vt-border) !important;">
        <ul class="vt-tabs" id="svcTabs">
            <li class="vt-tab active" data-tab="services" onclick="Services.switchTab('services')">Services</li>
            <li class="vt-tab" data-tab="products" onclick="Services.switchTab('products')">Products</li>
            <li class="vt-tab" data-tab="categories" onclick="Services.switchTab('categories')">Categories</li>
        </ul>
        <button class="btn btn-gold btn-sm" id="btnAddItem"><i class="bi bi-plus-lg me-1"></i><span id="addItemLabel">Add Service</span></button>
    </div>

    <div class="page-body" id="svcContent">Loading...</div>
</div>

<!-- Service Form Modal -->
<div class="modal fade" id="svcFormModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content">
            <div class="modal-header"><h5 class="modal-title" id="svcFormTitle">Add Service</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body" id="svcFormBody"></div>
            <div class="modal-footer"><button class="btn btn-dark-surface" data-bs-dismiss="modal">Cancel</button><button class="btn btn-gold" id="btnSaveSvcForm">Save</button></div>
        </div>
    </div>
</div>
