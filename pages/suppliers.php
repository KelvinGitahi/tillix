<!-- Suppliers Management Page (Admin Only) -->
<div class="page-scroll">
    <div class="page-header">
        <h1 class="page-title">Suppliers</h1>
        <button class="btn btn-gold btn-sm" id="btnAddSupplier"><i class="bi bi-building-plus me-1"></i> Add
            Supplier</button>
    </div>
    <div class="page-body">
        <div class="table-responsive">
            <table class="table table-dark-custom table-hover">
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Phone</th>
                        <th>Email</th>
                        <th>Status</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody id="suppliersTableBody">
                    <tr>
                        <td colspan="5" class="text-center py-4">Loading...</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Supplier Form Modal -->
<div class="modal fade" id="supplierModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="supplierModalTitle">Add Supplier</h5><button type="button" class="btn-close"
                    data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" id="supId">
                <div class="mb-3"><label class="form-label">Name *</label><input type="text" class="form-control"
                        id="supName"></div>
                <div class="mb-3"><label class="form-label">Phone</label><input type="tel" class="form-control"
                        id="supPhone"></div>
                <div class="mb-3"><label class="form-label">Email</label><input type="email" class="form-control"
                        id="supEmail"></div>
                <div class="mb-3"><label class="form-label">Address</label><textarea class="form-control"
                        id="supAddress" rows="2"></textarea></div>
                <div class="mb-3"><label class="form-label">Notes</label><textarea class="form-control" id="supNotes"
                        rows="2"></textarea></div>
                <div class="mb-2 d-none" id="supActiveRow">
                    <label class="form-label">Status</label>
                    <select class="form-select" id="supActive">
                        <option value="1">Active</option>
                        <option value="0">Inactive</option>
                    </select>
                </div>
            </div>
            <div class="modal-footer"><button class="btn btn-dark-surface"
                    data-bs-dismiss="modal">Cancel</button><button class="btn btn-gold"
                    id="btnSaveSupplier">Save</button></div>
        </div>
    </div>
</div>