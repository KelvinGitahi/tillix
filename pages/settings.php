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
                    <div class="mb-3"><label class="form-label">Business Name</label><input type="text" class="form-control" id="setBizName"></div>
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
                    <p style="font-size:14px; color:var(--tx-text-muted);">Download a copy of the database for safekeeping.</p>
                    <a href="/?page=api/settings&action=backup" class="btn btn-outline-gold" download><i class="bi bi-download me-1"></i> Download Backup</a>
                </div>
            </div>

            <!-- Modules -->
            <div class="col-md-6">
                <div class="vt-card">
                    <h6 class="vt-card-title mb-3"><i class="bi bi-grid me-2"></i>Modules</h6>
                    <div class="mb-3">
                        <label class="form-label">Enable Services Module</label>
                        <select class="form-select" id="setServicesEnabled">
                            <option value="0">Disabled</option>
                            <option value="1">Enabled</option>
                        </select>
                        <small style="color:var(--tx-text-muted);">Toggle services separately from products.</small>
                    </div>
                </div>
            </div>

            <!-- Remote Sync (Phase 2) -->
            <div class="col-12">
                <div class="vt-card">
                    <div class="d-flex align-items-center justify-content-between mb-3">
                        <h6 class="vt-card-title mb-0"><i class="bi bi-cloud-arrow-up me-2"></i>Remote Sync <span class="badge badge-status badge-parked ms-2" style="font-size:10px;">Phase 2</span></h6>
                        <div class="d-flex align-items-center gap-2">
                            <div id="syncStatusBadge" class="badge-status badge-voided" style="font-size:11px;">Checking...</div>
                            <button class="btn btn-sm btn-outline-gold" id="btnSyncNow" disabled>
                                <i class="bi bi-arrow-repeat me-1"></i>Sync Now
                            </button>
                        </div>
                    </div>

                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label">Enable Sync</label>
                            <select class="form-select" id="setSyncEnabled">
                                <option value="0">Disabled</option>
                                <option value="1">Enabled</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">VPS URL</label>
                            <input type="url" class="form-control" id="setVpsUrl" placeholder="https://yourserver.com/tillix-vps">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">API Key (shared secret)</label>
                            <input type="password" class="form-control" id="setVpsApiKey" placeholder="Leave blank to keep current">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Auto-sync every (minutes)</label>
                            <select class="form-select" id="setSyncFreq">
                                <option value="5">5 min</option>
                                <option value="15" selected>15 min</option>
                                <option value="30">30 min</option>
                                <option value="60">60 min</option>
                            </select>
                        </div>
                        <div class="col-md-8">
                            <label class="form-label">Last Sync Status</label>
                            <div id="syncLastStatus" style="font-size:13px; color:var(--tx-text-muted); padding-top:8px;">Not yet synced</div>
                        </div>
                    </div>

                    <div class="mt-3 p-3 rounded" style="background:rgba(212,168,67,0.06); border:1px solid rgba(212,168,67,0.15); font-size:12px; color:var(--tx-text-muted);">
                        <i class="bi bi-info-circle me-1 text-gold"></i>
                        The local POS pushes changes to your VPS every N minutes when online.
                        The VPS must have <code style="color:var(--tx-gold);">api/receive.php</code> deployed and the MySQL schema imported.
                        See <code style="color:var(--tx-gold);">database/schema_mysql_vps.sql</code> for the VPS schema.
                    </div>
                </div>
            </div>
        </div>

        <div class="mt-4">
            <button class="btn btn-gold px-4" id="btnSaveSettings"><i class="bi bi-check-lg me-1"></i> Save Settings</button>
        </div>
    </div>
</div>
