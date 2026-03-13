<!-- Orders Page — Order History -->
<div class="page-scroll">
    <div class="page-header d-flex justify-content-between align-items-center">
        <h1 class="page-title mb-0">Orders</h1>
        <button class="btn btn-gold btn-sm px-3" onclick="App.loadPage('pos')">
            <i class="bi bi-cart-plus me-1"></i> New Sale
        </button>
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

<!-- Checkout Modal -->
<div class="modal fade" id="checkoutModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Complete Sale</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <span style="font-size:18px;">Total to Pay</span>
                    <span style="font-size:24px; font-weight:700; color:var(--vt-gold);" id="checkoutTotal">KSh 0</span>
                </div>

                <!-- Payment Method -->
                <div class="mb-4">
                    <label class="form-label mb-2">Payment Method *</label>
                    <div class="d-flex gap-2 payment-methods" id="paymentMethods">
                        <button class="btn payment-method-btn flex-fill selected" data-method="mpesa">
                            <i class="bi bi-phone mb-1 d-block" style="font-size:1.2rem;"></i>M-Pesa
                        </button>
                        <button class="btn payment-method-btn flex-fill" data-method="cash">
                            <i class="bi bi-cash-stack mb-1 d-block" style="font-size:1.2rem;"></i>Cash
                        </button>
                        <button class="btn payment-method-btn flex-fill" data-method="card">
                            <i class="bi bi-credit-card mb-1 d-block" style="font-size:1.2rem;"></i>Card
                        </button>
                    </div>
                </div>

                <!-- M-Pesa Reference -->
                <div class="mb-3" id="mpesaRefContainer">
                    <label class="form-label text-success">M-Pesa Reference Code *</label>
                    <input type="text" class="form-control form-control-sm text-uppercase" id="mpesaReference" placeholder="e.g. QFE2KJ9P">
                </div>

                <!-- Split payment toggle -->
                <div class="form-check mb-3">
                    <input class="form-check-input" type="checkbox" id="splitPayment">
                    <label class="form-check-label" for="splitPayment" style="font-size:13px;">Split payment (multiple methods)</label>
                </div>

                <!-- Split payment inputs (hidden by default) -->
                <div class="d-none" id="splitPaymentInputs">
                    <div class="split-payment-row">
                        <label>M-Pesa</label>
                        <input type="number" class="form-control form-control-sm" id="splitMpesa" placeholder="0" min="0">
                    </div>
                    <div class="split-payment-row">
                        <label>Cash</label>
                        <input type="number" class="form-control form-control-sm" id="splitCash" placeholder="0" min="0">
                    </div>
                    <div class="split-payment-row">
                        <label>Card</label>
                        <input type="number" class="form-control form-control-sm" id="splitCard" placeholder="0" min="0">
                    </div>
                    <div class="text-end mt-1">
                        <small class="text-muted-custom">Remaining: <strong id="splitRemaining">KSh 0</strong></small>
                    </div>
                </div>

                <!-- Hidden order ID cache for direct checkouts -->
                <input type="hidden" id="checkoutOrderId">
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-dark-surface" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-gold btn-lg px-4" id="btnCompleteSale">
                    <i class="bi bi-check-circle me-2"></i>Complete Sale
                </button>
            </div>
        </div>
    </div>
</div>
