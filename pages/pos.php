<?php
/**
 * POS Page — Main sales screen
 * Split layout: Order panel (left) + Service catalog (right)
 */
require_once __DIR__ . '/../database/connection.php';
$db = getDB();

// Fetch active categories
$categories = $db->query("SELECT * FROM categories WHERE is_active = 1 ORDER BY sort_order, name")->fetchAll();

// Fetch active stylists for assignment dropdown
$stylists = $db->query("SELECT id, name FROM users WHERE is_active = 1 AND role IN ('stylist', 'admin', 'cashier') ORDER BY name")->fetchAll();
?>

<div class="pos-layout">
    <!-- Left: Order Panel -->
    <div class="pos-order-panel">
        <div class="order-header">
            <h5><i class="bi bi-cart3 me-2"></i>Current Order</h5>
            <div class="d-flex gap-1">
                <button class="btn btn-sm btn-dark-surface" id="btnParkedOrders" title="Parked orders">
                    <i class="bi bi-bookmark"></i>
                    <span class="badge bg-warning text-dark ms-1 d-none" id="parkedCount">0</span>
                </button>
                <button class="btn btn-sm btn-dark-surface" id="btnClearOrder" title="Clear order">
                    <i class="bi bi-trash3"></i>
                </button>
            </div>
        </div>

        <!-- Order Items -->
        <div class="order-items-list" id="orderItemsList">
            <div class="order-empty" id="orderEmpty">
                <i class="bi bi-bag-plus"></i>
                <p>Tap a service to start an order</p>
            </div>
        </div>

        <!-- Client selector -->
        <div class="px-3 py-2 border-top border-secondary" style="border-color: var(--vt-border) !important;">
            <div class="d-flex align-items-center gap-2">
                <i class="bi bi-person text-muted-custom"></i>
                <select class="form-select form-select-sm stylist-select flex-grow-1" id="orderClient" style="max-width:none; font-size:13px;">
                    <option value="">Walk-in (no client)</option>
                </select>
                <button class="btn btn-sm btn-outline-gold" id="btnQuickAddClient" title="Add new client">
                    <i class="bi bi-person-plus"></i>
                </button>
            </div>
        </div>

        <!-- Discount row -->
        <div class="px-3 py-2 border-top" style="border-color: var(--vt-border) !important;" id="discountRow">
            <div class="d-flex align-items-center gap-2">
                <i class="bi bi-tag text-muted-custom"></i>
                <select class="form-select form-select-sm stylist-select" id="discountType" style="width:80px;">
                    <option value="">None</option>
                    <option value="percent">%</option>
                    <option value="fixed">KSh</option>
                </select>
                <input type="number" class="form-control form-control-sm" id="discountValue" placeholder="0" style="width:80px; font-size:13px;" min="0">
            </div>
        </div>

        <!-- Totals -->
        <div class="order-totals" id="orderTotals">
            <div class="total-row">
                <span class="total-label">Subtotal</span>
                <span class="total-amount" id="orderSubtotal">KSh 0</span>
            </div>
            <div class="total-row d-none" id="discountDisplay">
                <span class="total-label">Discount</span>
                <span class="total-amount text-success" id="orderDiscount">- KSh 0</span>
            </div>
            <div class="total-row grand-total">
                <span class="total-label">Total</span>
                <span class="total-amount" id="orderTotal">KSh 0</span>
            </div>
        </div>

        <!-- Action buttons -->
        <div class="order-actions">
            <button class="btn btn-dark-surface" id="btnParkOrder" disabled>
                <i class="bi bi-bookmark me-1"></i> Park
            </button>
            <button class="btn btn-gold" id="btnCheckout" disabled>
                <i class="bi bi-credit-card me-1"></i> Checkout
            </button>
        </div>
    </div>

    <!-- Right: Service Catalog -->
    <div class="pos-catalog">
        <!-- Search -->
        <div class="catalog-header">
            <div class="catalog-search flex-grow-1">
                <div class="search-wrapper">
                    <i class="bi bi-search"></i>
                    <input type="text" class="form-control" id="catalogSearch" placeholder="Search services or products...">
                </div>
            </div>
        </div>

        <!-- Category Tabs -->
        <div class="category-tabs" id="categoryTabs">
            <button class="category-tab active" data-category="all">All</button>
            <?php foreach ($categories as $cat): ?>
                <button class="category-tab" data-category="<?php echo $cat['id']; ?>">
                    <?php echo clean($cat['name']); ?>
                </button>
            <?php endforeach; ?>
        </div>

        <!-- Items Grid -->
        <div class="catalog-grid" id="catalogGrid">
            <!-- Loaded via JS -->
        </div>
    </div>
</div>

<!-- Checkout Modal -->
<div class="modal fade" id="checkoutModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-credit-card me-2"></i>Checkout</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="checkout-total" id="checkoutTotal">KSh 0</div>

                <!-- Payment method selection -->
                <label class="form-label">Payment Method</label>
                <div class="payment-methods-grid" id="paymentMethods">
                    <button class="payment-method-btn selected" data-method="mpesa">
                        <i class="bi bi-phone"></i>
                        <span>M-Pesa</span>
                    </button>
                    <button class="payment-method-btn" data-method="cash">
                        <i class="bi bi-cash-stack"></i>
                        <span>Cash</span>
                    </button>
                    <button class="payment-method-btn" data-method="card">
                        <i class="bi bi-credit-card-2-front"></i>
                        <span>Card</span>
                    </button>
                </div>

                <!-- M-Pesa Reference -->
                <div class="mt-3" id="mpesaRefContainer">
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

                <!-- Tip (optional) -->
                <div class="mt-3">
                    <label class="form-label">Tip (optional)</label>
                    <div class="d-flex gap-2">
                        <input type="number" class="form-control form-control-sm" id="tipAmount" placeholder="0" min="0" style="width:120px;">
                        <select class="form-select form-select-sm stylist-select" id="tipStylist" style="max-width:none; flex:1;" <?php echo (getCurrentUser()['role'] === 'stylist') ? 'disabled' : ''; ?>>
                            <option value="">Tip for...</option>
                            <?php foreach ($stylists as $s): ?>
                                <option value="<?php echo $s['id']; ?>" <?php echo ((getCurrentUser()['role'] === 'stylist') && ($s['id'] === getCurrentUser()['id'])) ? 'selected' : ''; ?>><?php echo clean($s['name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <!-- Order note -->
                <div class="mt-3">
                    <label class="form-label">Note (optional)</label>
                    <input type="text" class="form-control form-control-sm" id="orderNote" placeholder="Any special notes for this order...">
                </div>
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

<!-- Quick Add Client Modal -->
<div class="modal fade" id="quickClientModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content">
            <div class="modal-header">
                <h6 class="modal-title">Add Client</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label">Name *</label>
                    <input type="text" class="form-control form-control-sm" id="qcName" placeholder="Client name">
                </div>
                <div class="mb-2">
                    <label class="form-label">Phone</label>
                    <input type="tel" class="form-control form-control-sm" id="qcPhone" placeholder="07XX XXX XXX">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-sm btn-gold" id="btnSaveQuickClient">Save</button>
            </div>
        </div>
    </div>
</div>

<!-- Parked Orders Modal -->
<div class="modal fade" id="parkedModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-bookmark me-2"></i>Parked Orders</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="parkedList">
                <div class="text-center text-muted-custom py-4">No parked orders</div>
            </div>
        </div>
    </div>
</div>

<!-- Hidden data for JS -->
<script>
    window._posData = {
        stylists: <?php echo json_encode($stylists); ?>,
        categories: <?php echo json_encode($categories); ?>
    };
</script>
