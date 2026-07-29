<!-- Clients Page -->
<div class="page-scroll">
    <div class="page-header">
        <h1 class="page-title">Clients</h1>
        <button class="btn btn-gold btn-sm" id="btnAddClient"><i class="bi bi-person-plus me-1"></i> Add Client</button>
    </div>

    <div class="px-4 py-3 border-bottom" style="border-color:var(--tx-border) !important;">
        <div class="search-wrapper" style="max-width:400px;">
            <i class="bi bi-search"></i>
            <input type="text" class="form-control" id="clientSearch" placeholder="Search by name, phone, or email..." style="padding-left:40px; border-radius:50px;">
        </div>
    </div>

    <div class="page-body">
        <div id="clientsList"></div>
        <div id="clientsPagination" class="mt-3"></div>
    </div>
</div>

<!-- Client Form Modal -->
<div class="modal fade" id="clientModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header"><h5 class="modal-title" id="clientModalTitle">Add Client</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <input type="hidden" id="cfId">
                <div class="mb-3"><label class="form-label">Name *</label><input type="text" class="form-control" id="cfName"></div>
                <div class="mb-3"><label class="form-label">Phone</label><input type="tel" class="form-control" id="cfPhone" placeholder="07XX XXX XXX"></div>
                <div class="mb-3"><label class="form-label">Email</label><input type="email" class="form-control" id="cfEmail"></div>
                <div class="mb-2"><label class="form-label">Notes</label><textarea class="form-control" id="cfNotes" rows="3" placeholder="Preferences, allergies, birthday..."></textarea></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-dark-surface" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-gold" id="btnSaveClient">Save</button>
            </div>
        </div>
    </div>
</div>

<!-- Client Profile Modal -->
<div class="modal fade" id="clientProfileModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content">
            <div class="modal-header"><h5 class="modal-title" id="profileTitle">Client Profile</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body" id="profileBody">Loading...</div>
        </div>
    </div>
</div>
