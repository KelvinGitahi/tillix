/**
 * Viva Trends POS — Settings
 */
const Settings = {
    init() {
        this.load();
        document.getElementById('btnSaveSettings')?.addEventListener('click', () => this.save());
    },

    async load() {
        try {
            const resp = await App.api('settings', { action: 'get' }, 'GET');
            if (!resp.success) return;

            const s = resp.settings;
            document.getElementById('setBizName').value = s.business_name || '';
            document.getElementById('setBizAddr').value = s.business_address || '';
            document.getElementById('setBizPhone').value = s.business_phone || '';
            document.getElementById('setBizEmail').value = s.business_email || '';
            document.getElementById('setRcHeader').value = s.receipt_header || '';
            document.getElementById('setRcFooter').value = s.receipt_footer || '';
            document.getElementById('setTaxEnabled').value = s.tax_enabled || '0';
            document.getElementById('setTaxRate').value = s.tax_rate || '16';
        } catch (e) {}
    },

    async save() {
        const data = {
            action: 'update',
            settings: {
                business_name: document.getElementById('setBizName').value.trim(),
                business_address: document.getElementById('setBizAddr').value.trim(),
                business_phone: document.getElementById('setBizPhone').value.trim(),
                business_email: document.getElementById('setBizEmail').value.trim(),
                receipt_header: document.getElementById('setRcHeader').value.trim(),
                receipt_footer: document.getElementById('setRcFooter').value.trim(),
                tax_enabled: document.getElementById('setTaxEnabled').value,
                tax_rate: document.getElementById('setTaxRate').value,
            }
        };

        try {
            const resp = await App.api('settings', data, 'POST');
            if (resp.success) {
                App.toast('Settings saved', 'success');
            } else {
                App.toast(resp.error, 'error');
            }
        } catch (e) {
            App.toast('Connection error', 'error');
        }
    }
};
