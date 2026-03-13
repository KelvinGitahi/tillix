/**
 * Viva Trends POS — Appointments Management
 */
const Appointments = {
    view: 'calendar',
    currentDate: new Date().toISOString().split('T')[0],

    init() {
        this.load();
        document.getElementById('btnAddAppointment')?.addEventListener('click', () => this.openForm());
        document.getElementById('btnSaveAppointment')?.addEventListener('click', () => this.save());
        document.getElementById('btnViewCalendar')?.addEventListener('click', () => this.setView('calendar'));
        document.getElementById('btnViewList')?.addEventListener('click', () => this.setView('list'));
        document.getElementById('appointmentDate')?.addEventListener('change', (e) => {
            this.currentDate = e.target.value;
            this.load();
        });
    },

    setView(view) {
        this.view = view;
        document.getElementById('btnViewCalendar').classList.toggle('active', view === 'calendar');
        document.getElementById('btnViewList').classList.toggle('active', view === 'list');
        this.load();
    },

    async load() {
        const content = document.getElementById('appointmentsContent');
        try {
            const [respAppts, respClients, respServices, respStylists] = await Promise.all([
                App.api('appointments', { action: 'list' }, 'GET'),
                App.api('clients', { action: 'list' }, 'GET'),
                App.api('services', { action: 'list' }, 'GET'),
                App.api('staff', { action: 'list' }, 'GET')
            ]);
            this.clients = respClients.clients || [];
            this.services = respServices.services || [];
            this.stylists = respStylists.staff || [];
            this.appointments = respAppts.appointments || [];

            if (this.view === 'calendar') {
                this.renderCalendar(content);
            } else {
                this.renderList(content);
            }
        } catch (e) { }
    },

    renderCalendar(content) {
        const date = new Date(this.currentDate);
        const startOfWeek = new Date(date);
        startOfWeek.setDate(date.getDate() - date.getDay());
        const endOfWeek = new Date(startOfWeek);
        endOfWeek.setDate(startOfWeek.getDate() + 6);

        const weekAppointments = this.appointments.filter(a => {
            const apptDate = new Date(a.scheduled_at.split(' ')[0]);
            return apptDate >= startOfWeek && apptDate <= endOfWeek;
        });

        content.innerHTML = `
            <div class="calendar-week">
                ${['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'].map((day, i) => {
            const dayDate = new Date(startOfWeek);
            dayDate.setDate(startOfWeek.getDate() + i);
            const dayAppts = weekAppointments.filter(a => new Date(a.scheduled_at.split(' ')[0]).toDateString() === dayDate.toDateString());
            return `
                        <div class="calendar-day">
                            <div class="calendar-day-header">${day} ${dayDate.getDate()}</div>
                            <div class="calendar-day-body">
                                ${dayAppts.map(a => `
                                    <div class="calendar-event" onclick="Appointments.edit(${a.id})">
                                        <div class="event-time">${a.scheduled_at.split(' ')[1].substring(0, 5)}</div>
                                        <div class="event-client">${a.client_name}</div>
                                        <div class="event-service">${a.service_name}</div>
                                    </div>
                                `).join('')}
                            </div>
                        </div>
                    `;
        }).join('')}
            </div>
        `;
    },

    renderList(content) {
        content.innerHTML = `
            <div class="table-responsive">
                <table class="table table-dark-custom table-hover">
                    <thead><tr><th>Client</th><th>Service</th><th>Stylist</th><th>Date & Time</th><th>Status</th><th></th></tr></thead>
                    <tbody>
                        ${this.appointments.map(a => `
                            <tr>
                                <td>${a.client_name}</td>
                                <td>${a.service_name}</td>
                                <td>${a.stylist_name}</td>
                                <td>${App.formatDateTime(a.scheduled_at)}</td>
                                <td><span class="badge-status badge-${a.status === 'completed' ? 'completed' : a.status === 'cancelled' ? 'voided' : 'mpesa'}">${a.status}</span></td>
                                <td><button class="btn btn-sm btn-dark-surface" onclick="Appointments.edit(${a.id})"><i class="bi bi-pencil"></i></button></td>
                            </tr>
                        `).join('')}
                    </tbody>
                </table>
            </div>
        `;
    },

    openForm() {
        document.getElementById('apptId').value = '';
        document.getElementById('apptClient').innerHTML = '<option value="">Select Client</option>' + this.clients.map(c => `<option value="${c.id}">${c.name}</option>`).join('');
        document.getElementById('apptService').innerHTML = '<option value="">Select Service</option>' + this.services.filter(s => s.is_active).map(s => `<option value="${s.id}">${s.name}</option>`).join('');
        document.getElementById('apptStylist').innerHTML = '<option value="">Select Stylist</option>' + this.stylists.filter(s => s.is_active && s.role !== 'admin').map(s => `<option value="${s.id}">${s.name}</option>`).join('');
        document.getElementById('apptScheduledAt').value = '';
        document.getElementById('apptDuration').value = '60';
        document.getElementById('apptStatus').value = 'scheduled';
        document.getElementById('apptNotes').value = '';
        document.getElementById('appointmentModalTitle').textContent = 'New Appointment';
        new bootstrap.Modal(document.getElementById('appointmentModal')).show();
    },

    async edit(id) {
        const a = this.appointments.find(x => x.id === id);
        if (!a) return;

        document.getElementById('apptId').value = a.id;
        document.getElementById('apptClient').innerHTML = this.clients.map(c => `<option value="${c.id}" ${c.id == a.client_id ? 'selected' : ''}>${c.name}</option>`).join('');
        document.getElementById('apptService').innerHTML = this.services.filter(s => s.is_active).map(s => `<option value="${s.id}" ${s.id == a.service_id ? 'selected' : ''}>${s.name}</option>`).join('');
        document.getElementById('apptStylist').innerHTML = this.stylists.filter(s => s.is_active && s.role !== 'admin').map(s => `<option value="${s.id}" ${s.id == a.stylist_id ? 'selected' : ''}>${s.name}</option>`).join('');
        document.getElementById('apptScheduledAt').value = a.scheduled_at.replace(' ', 'T');
        document.getElementById('apptDuration').value = a.duration_minutes;
        document.getElementById('apptStatus').value = a.status;
        document.getElementById('apptNotes').value = a.notes || '';
        document.getElementById('appointmentModalTitle').textContent = 'Edit Appointment';
        new bootstrap.Modal(document.getElementById('appointmentModal')).show();
    },

    async save() {
        const id = document.getElementById('apptId').value;
        const data = {
            action: id ? 'update' : 'create',
            id: id || undefined,
            client_id: document.getElementById('apptClient').value,
            service_id: document.getElementById('apptService').value,
            stylist_id: document.getElementById('apptStylist').value,
            scheduled_at: document.getElementById('apptScheduledAt').value.replace('T', ' '),
            duration_minutes: document.getElementById('apptDuration').value,
            status: document.getElementById('apptStatus').value,
            notes: document.getElementById('apptNotes').value.trim(),
        };

        if (!data.client_id || !data.service_id || !data.stylist_id || !data.scheduled_at) {
            App.toast('All required fields must be filled', 'error');
            return;
        }

        try {
            const resp = await App.api('appointments', data, 'POST');
            if (resp.success) {
                bootstrap.Modal.getInstance(document.getElementById('appointmentModal'))?.hide();
                App.toast(id ? 'Appointment updated' : 'Appointment created', 'success');
                this.load();
            } else {
                App.toast(resp.error, 'error');
            }
        } catch (e) { App.toast('Connection error', 'error'); }
    }
};