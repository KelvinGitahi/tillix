<!-- Staff Management Page (Admin Only) -->
<div class="page-scroll">
    <div class="page-header">
        <h1 class="page-title">Staff</h1>
        <button class="btn btn-gold btn-sm" id="btnAddStaff"><i class="bi bi-person-plus me-1"></i> Add Staff</button>
    </div>
    <div class="page-body">
        <div class="table-responsive">
            <table class="table table-dark-custom table-hover">
                <thead><tr><th>Name</th><th>Phone</th><th>Role</th><th>Status</th><th></th></tr></thead>
                <tbody id="staffTableBody"><tr><td colspan="5" class="text-center py-4">Loading...</td></tr></tbody>
            </table>
        </div>
    </div>
</div>

<!-- Staff Form Modal -->
<div class="modal fade" id="staffModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content">
            <div class="modal-header"><h5 class="modal-title" id="staffModalTitle">Add Staff</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <input type="hidden" id="sfId">
                <div class="mb-3"><label class="form-label">Name *</label><input type="text" class="form-control" id="sfName"></div>
                <div class="mb-3"><label class="form-label">Phone</label><input type="tel" class="form-control" id="sfPhone"></div>
                <div class="mb-3"><label class="form-label">Role *</label>
                    <select class="form-select" id="sfRole"><option value="stylist">Stylist</option><option value="cashier">Cashier</option><option value="admin">Admin</option></select>
                </div>
                <div class="mb-3"><label class="form-label" id="sfPinLabel">PIN * (4-6 digits)</label><input type="password" class="form-control" id="sfPin" maxlength="6" placeholder="Enter PIN"></div>
                <div class="mb-2 d-none" id="sfActiveRow">
                    <label class="form-label">Status</label>
                    <select class="form-select" id="sfActive"><option value="1">Active</option><option value="0">Inactive</option></select>
                </div>
            </div>
            <div class="modal-footer"><button class="btn btn-dark-surface" data-bs-dismiss="modal">Cancel</button><button class="btn btn-gold" id="btnSaveStaff">Save</button></div>
        </div>
    </div>
</div>
