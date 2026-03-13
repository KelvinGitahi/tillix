/**
 * Viva Trends POS — Settings + Sync Management
 */
const Settings = {
    init() {
        this.load();
        document.getElementById('btnSaveSettings')?.addEventListener('click', () => this.save());
        document.getElementById('btnSyncNow')?.addEventListener('click', () => this.triggerSync());
    },

    async load() {
        try {
            const resp = await App.api('settings', { action: 'get' }, 'GET');
            if (!resp.success) return;

            const s = resp.settings;
            document.getElementById('setBizName').value    = s.business_name    || '';
            document.getElementById('setBizAddr').value    = s.business_address || '';
            document.getElementById('setBizPhone').value   = s.business_phone   || '';
            document.getElementById('setBizEmail').value   = s.business_email   || '';
            document.getElementById('setRcHeader').value   = s.receipt_header   || '';
            document.getElementById('setRcFooter').value   = s.receipt_footer   || '';
            document.getElementById('setTaxEnabled').value = s.tax_enabled      || '0';
            document.getElementById('setTaxRate').value    = s.tax_rate         || '16';

            // Sync settings
            const syncEnableEl = document.getElementById('setSyncEnabled');
            const syncFreqEl   = document.getElementById('setSyncFreq');
            const vpsUrlEl     = document.getElementById('setVpsUrl');
            if (syncEnableEl) syncEnableEl.value = s.sync_enabled  || '0';
            if (syncFreqEl)   syncFreqEl.value   = s.sync_frequency_minutes || '15';
            if (vpsUrlEl)     vpsUrlEl.value      = s.vps_url || '';
            // API key field intentionally left blank — it's write-only from UI

        } catch (e) {}

        // Load sync status separately
        this.loadSyncStatus();
    },

    async loadSyncStatus() {
        try {
            const resp = await App.api('sync', { action: 'status' }, 'GET');
            if (!resp.success) return;

            const badge  = document.getElementById('syncStatusBadge');
            const detail = document.getElementById('syncLastStatus');
            const btnNow = document.getElementById('btnSyncNow');

            if (!badge) return;

            if (resp.sync_enabled) {
                badge.className = 'badge-status badge-completed';
                badge.textContent = 'Sync ON';
                if (btnNow) btnNow.disabled = false;
            } else {
                badge.className = 'badge-status badge-voided';
                badge.textContent = 'Sync OFF';
                if (btnNow) btnNow.disabled = true;
            }

            if (detail) {
                if (resp.last_log) {
                    const log = resp.last_log;
                    const isOk = log.status === 'success';
                    const color = isOk ? 'var(--vt-success)' : 'var(--vt-danger)';
                    detail.innerHTML = `
                        <span style="color:${color}; font-weight:600;">${isOk ? '✓' : '✗'} ${log.status}</span>
                        &nbsp;·&nbsp; ${log.records_synced} records
                        &nbsp;·&nbsp; ${App.formatDateTime(log.synced_at)}
                        ${log.error_message ? `<br><span style="color:var(--vt-danger); font-size:11px;">${log.error_message}</span>` : ''}
                    `;
                } else {
                    detail.textContent = resp.last_sync_at
                        ? 'Last sync: ' + App.formatDateTime(resp.last_sync_at)
                        : 'Not yet synced';
                }
            }

            // (Re)start the app-wide background sync timer with updated settings
            App.startAutoSync(resp.frequency, resp.sync_enabled);

        } catch (e) {}
    },

    async triggerSync() {
        const btn = document.getElementById('btnSyncNow');
        if (btn) { btn.disabled = true; btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Syncing...'; }

        try {
            const resp = await App.api('sync', { action: 'run' }, 'POST');
            if (resp.success) {
                App.toast(resp.message || 'Sync complete', 'success');
            } else {
                App.toast(resp.error || 'Sync failed', 'error');
            }
        } catch (e) {
            App.toast('Sync request failed', 'error');
        } finally {
            if (btn) { btn.disabled = false; btn.innerHTML = '<i class="bi bi-arrow-repeat me-1"></i>Sync Now'; }
            this.loadSyncStatus();
        }
    },

    async save() {
        const apiKeyField = document.getElementById('setVpsApiKey');
        const newApiKey   = apiKeyField?.value.trim() || '';

        const data = {
            action: 'update',
            settings: {
                business_name:           document.getElementById('setBizName')?.value.trim() || '',
                business_address:        document.getElementById('setBizAddr')?.value.trim() || '',
                business_phone:          document.getElementById('setBizPhone')?.value.trim() || '',
                business_email:          document.getElementById('setBizEmail')?.value.trim() || '',
                receipt_header:          document.getElementById('setRcHeader')?.value.trim() || '',
                receipt_footer:          document.getElementById('setRcFooter')?.value.trim() || '',
                tax_enabled:             document.getElementById('setTaxEnabled')?.value || '0',
                tax_rate:                document.getElementById('setTaxRate')?.value || '16',
                // Sync
                sync_enabled:            document.getElementById('setSyncEnabled')?.value || '0',
                vps_url:                 document.getElementById('setVpsUrl')?.value.trim() || '',
                sync_frequency_minutes:  document.getElementById('setSyncFreq')?.value || '15',
            }
        };

        // Only update API key if field is not blank (avoids overwriting with empty)
        if (newApiKey) {
            data.settings.vps_api_key = newApiKey;
        }

        try {
            const resp = await App.api('settings', data, 'POST');
            if (resp.success) {
                App.toast('Settings saved', 'success');
                if (apiKeyField) apiKeyField.value = '';
                // Re-load sync status so timer adjusts to new frequency/enabled state
                this.loadSyncStatus();
            } else {
                App.toast(resp.error || 'Save failed', 'error');
            }
        } catch (e) {
            App.toast('Connection error', 'error');
        }
    }
};
