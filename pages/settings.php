<!-- Settings Page (Admin Only) -->
<div class="page-scroll">
    <div class="page-header">
        <h1 class="page-title">Settings</h1>
    </div>
    <div class="page-body">
        <div class="row g-4">
            <!-- Business Info -->
            <div class="col-md-6">
                <div class="vt-card">
                    <h6 class="vt-card-title mb-3"><i class="bi bi-building me-2"></i>Business Info</h6>
                    <div class="mb-3"><label class="form-label">Salon Name</label><input type="text" class="form-control" id="setBizName"></div>
                    <div class="mb-3"><label class="form-label">Address</label><input type="text" class="form-control" id="setBizAddr"></div>
                    <div class="mb-3"><label class="form-label">Phone</label><input type="tel" class="form-control" id="setBizPhone"></div>
                    <div class="mb-3"><label class="form-label">Email</label><input type="email" class="form-control" id="setBizEmail"></div>
                </div>
            </div>

            <!-- Receipt -->
            <div class="col-md-6">
                <div class="vt-card">
                    <h6 class="vt-card-title mb-3"><i class="bi bi-receipt me-2"></i>Receipt</h6>
                    <div class="mb-3"><label class="form-label">Header Text</label><input type="text" class="form-control" id="setRcHeader"></div>
                    <div class="mb-3"><label class="form-label">Footer Text</label><input type="text" class="form-control" id="setRcFooter"></div>
                </div>
            </div>

            <!-- Tax -->
            <div class="col-md-6">
                <div class="vt-card">
                    <h6 class="vt-card-title mb-3"><i class="bi bi-percent me-2"></i>Tax (VAT)</h6>
                    <div class="mb-3">
                        <label class="form-label">Enable Tax</label>
                        <select class="form-select" id="setTaxEnabled"><option value="0">Disabled</option><option value="1">Enabled</option></select>
                    </div>
                    <div class="mb-3"><label class="form-label">Tax Rate (%)</label><input type="number" class="form-control" id="setTaxRate" min="0" max="100"></div>
                </div>
            </div>

            <!-- Backup -->
            <div class="col-md-6">
                <div class="vt-card">
                    <h6 class="vt-card-title mb-3"><i class="bi bi-cloud-download me-2"></i>Backup</h6>
                    <p style="font-size:14px; color:var(--vt-text-muted);">Download a copy of the database for safekeeping.</p>
                    <a href="/?page=api/settings&action=backup" class="btn btn-outline-gold" download><i class="bi bi-download me-1"></i> Download Backup</a>
                </div>
            </div>
        </div>

        <div class="mt-4">
            <button class="btn btn-gold px-4" id="btnSaveSettings"><i class="bi bi-check-lg me-1"></i> Save Settings</button>
        </div>
    </div>
</div>
