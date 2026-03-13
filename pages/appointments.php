<!-- Appointments Management Page -->
<div class="page-scroll">
    <div class="page-header">
        <h1 class="page-title">Appointments</h1>
        <button class="btn btn-gold btn-sm" id="btnAddAppointment"><i class="bi bi-calendar-plus me-1"></i> New
            Appointment</button>
    </div>
    <div class="page-body">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <div class="btn-group" role="group">
                <button class="btn btn-outline-gold active" id="btnViewCalendar">Calendar</button>
                <button class="btn btn-outline-gold" id="btnViewList">List</button>
            </div>
            <div class="d-flex gap-2">
                <input type="date" class="form-control" id="appointmentDate" value="<?php echo date('Y-m-d'); ?>">
                <button class="btn btn-sm btn-gold" onclick="Appointments.load()"><i
                        class="bi bi-arrow-clockwise"></i></button>
            </div>
        </div>
        <div id="appointmentsContent">
            <div class="text-center py-5">
                <div class="spinner-border text-gold"></div>
            </div>
        </div>
    </div>
</div>

<!-- Appointment Form Modal -->
<div class="modal fade" id="appointmentModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="appointmentModalTitle">New Appointment</h5><button type="button"
                    class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" id="apptId">
                <div class="row">
                    <div class="col-md-6">
                        <div class="mb-3"><label class="form-label">Client *</label><select class="form-select"
                                id="apptClient"></select></div>
                        <div class="mb-3"><label class="form-label">Service *</label><select class="form-select"
                                id="apptService"></select></div>
                        <div class="mb-3"><label class="form-label">Stylist *</label><select class="form-select"
                                id="apptStylist"></select></div>
                    </div>
                    <div class="col-md-6">
                        <div class="mb-3"><label class="form-label">Date & Time *</label><input type="datetime-local"
                                class="form-control" id="apptScheduledAt"></div>
                        <div class="mb-3"><label class="form-label">Duration (minutes)</label><input type="number"
                                class="form-control" id="apptDuration" value="60" min="15"></div>
                        <div class="mb-3"><label class="form-label">Status</label><select class="form-select"
                                id="apptStatus">
                                <option value="scheduled">Scheduled</option>
                                <option value="completed">Completed</option>
                                <option value="cancelled">Cancelled</option>
                                <option value="no_show">No Show</option>
                            </select></div>
                    </div>
                </div>
                <div class="mb-3"><label class="form-label">Notes</label><textarea class="form-control" id="apptNotes"
                        rows="2"></textarea></div>
            </div>
            <div class="modal-footer"><button class="btn btn-dark-surface"
                    data-bs-dismiss="modal">Cancel</button><button class="btn btn-gold"
                    id="btnSaveAppointment">Save</button></div>
        </div>
    </div>
</div>