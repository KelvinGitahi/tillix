<!-- Orders Page — Order History -->
<div class="page-scroll">
    <div class="page-header">
        <h1 class="page-title">Orders</h1>
    </div>

    <!-- Filters -->
    <div class="px-4 py-3 border-bottom" style="border-color:var(--vt-border) !important;">
        <div class="filter-bar">
            <div>
                <label class="form-label mb-1">From</label>
                <input type="date" class="form-control" id="ordersFrom">
            </div>
            <div>
                <label class="form-label mb-1">To</label>
                <input type="date" class="form-control" id="ordersTo">
            </div>
            <div>
                <label class="form-label mb-1">Status</label>
                <select class="form-select" id="ordersStatus">
                    <option value="">All</option>
                    <option value="completed">Completed</option>
                    <option value="parked">Parked</option>
                    <option value="voided">Voided</option>
                </select>
            </div>
            <div class="flex-grow-1">
                <label class="form-label mb-1">Search</label>
                <input type="text" class="form-control" id="ordersSearch" placeholder="Order #, client name...">
            </div>
            <div class="d-flex align-items-end">
                <button class="btn btn-gold btn-sm" id="btnSearchOrders">
                    <i class="bi bi-search me-1"></i> Search
                </button>
            </div>
        </div>
    </div>

    <!-- Orders Table -->
    <div class="page-body">
        <div class="table-responsive">
            <table class="table table-dark-custom table-hover">
                <thead>
                    <tr>
                        <th>Order #</th>
                        <th>Date</th>
                        <th>Client</th>
                        <th>Items</th>
                        <th>Total</th>
                        <th>Payment</th>
                        <th>Status</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody id="ordersTableBody">
                    <tr><td colspan="8" class="text-center text-muted-custom py-4">Loading...</td></tr>
                </tbody>
            </table>
        </div>
        <div id="ordersPagination" class="d-flex justify-content-between align-items-center mt-3"></div>
    </div>
</div>

<!-- Order Detail Modal -->
<div class="modal fade" id="orderDetailModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="orderDetailTitle">Order Details</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="orderDetailBody">
                Loading...
            </div>
            <div class="modal-footer" id="orderDetailFooter"></div>
        </div>
    </div>
</div>
