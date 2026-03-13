<?php
/**
 * Viva Trends Salon POS — Main Entry Point / Router
 */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/database/connection.php';
require_once __DIR__ . '/database/migrate.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/auth.php';

// Run migration (creates tables if missing)
migrate();

// Check session timeout
checkSessionTimeout();

// Determine which page to load
$page = $_GET['page'] ?? '';

// API routes — return JSON
if (str_starts_with($page, 'api/')) {
    $apiFile = __DIR__ . '/api/' . str_replace('api/', '', $page) . '.php';
    if (file_exists($apiFile)) {
        require $apiFile;
    } else {
        jsonError('Endpoint not found', 404);
    }
    exit;
}

// Receipt page — standalone printable HTML (bypass shell)
if ($page === 'receipt') {
    $receiptFile = __DIR__ . '/pages/receipt.php';
    if (file_exists($receiptFile)) {
        require $receiptFile;
    } else {
        echo '<p>Receipt page not found</p>';
    }
    exit;
}

// Receipt page — always a standalone full HTML page (new tab)
if ($page === 'receipt') {
    $receiptFile = __DIR__ . '/pages/receipt.php';
    if (file_exists($receiptFile)) {
        require $receiptFile;
    } else {
        echo '<p>Receipt page not found</p>';
    }
    exit;
}

// Page fragment requests (AJAX) — return HTML fragment
if (
    !empty($_SERVER['HTTP_X_REQUESTED_WITH']) &&
    strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest'
) {

    if (!isAuthenticated() && $page !== 'login') {
        http_response_code(401);
        echo '<div class="text-center p-5"><p>Session expired. Please log in again.</p></div>';
        exit;
    }

    $pageFile = __DIR__ . '/pages/' . ($page ?: 'pos') . '.php';
    if (file_exists($pageFile)) {
        require $pageFile;
    } else {
        echo '<div class="text-center p-5"><h4>Page not found</h4></div>';
    }
    exit;
}

// Full page load — render the shell
$isLoggedIn = isAuthenticated();
$currentUser = getCurrentUser();
?>
<!DOCTYPE html>
<html lang="en" data-bs-theme="dark">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#D4A843">
    <meta name="description" content="Viva Trends Salon & Spa — Point of Sale">
    <title>Viva Trends POS</title>

    <!-- PWA Manifest -->
    <link rel="manifest" href="/manifest.json">
    <link rel="icon" type="image/svg+xml" href="/assets/img/logo.svg">

    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link
        href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Outfit:wght@400;500;600;700;800&display=swap"
        rel="stylesheet">

    <!-- Bootstrap 5.3 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <!-- Select2 (Searchable Dropdowns) -->
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <link href="https://cdn.jsdelivr.net/npm/select2-bootstrap-5-theme@1.3.0/dist/select2-bootstrap-5-theme.min.css" rel="stylesheet" />

    <!-- App Styles -->
    <link href="/assets/css/app.css" rel="stylesheet">
</head>

<body>

    <!-- App Shell -->
    <div id="app" class="d-flex vh-100">

        <!-- Sidebar Navigation (visible when logged in) -->
        <nav id="sidebar" class="sidebar <?php echo $isLoggedIn ? '' : 'd-none'; ?>">
            <div class="sidebar-brand">
                <div class="brand-icon">VT</div>
                <div class="brand-text">
                    <span class="brand-name">Viva Trends</span>
                    <span class="brand-sub">Salon & Spa</span>
                </div>
            </div>

            <ul class="sidebar-nav">
                <li>
                    <a href="#pos" class="nav-link active" data-page="pos">
                        <i class="bi bi-grid-3x3-gap-fill"></i>
                        <span>New Sale</span>
                    </a>
                </li>
                <li>
                    <a href="#orders" class="nav-link" data-page="orders">
                        <i class="bi bi-receipt"></i>
                        <span>Orders</span>
                    </a>
                </li>
                <li>
                    <a href="#clients" class="nav-link" data-page="clients">
                        <i class="bi bi-people"></i>
                        <span>Clients</span>
                    </a>
                </li>
                <li class="nav-divider"></li>
                <li>
                    <a href="#reports" class="nav-link" data-page="reports">
                        <i class="bi bi-bar-chart-line"></i>
                        <span>Reports</span>
                    </a>
                </li>
                <li>
                    <a href="#expenses" class="nav-link" data-page="expenses">
                        <i class="bi bi-wallet2"></i>
                        <span>Expenses</span>
                    </a>
                </li>
                <li class="nav-divider admin-only <?php echo isAdmin() ? '' : 'd-none'; ?>"></li>
                <li class="admin-only <?php echo isAdmin() ? '' : 'd-none'; ?>">
                    <a href="#services" class="nav-link" data-page="services">
                        <i class="bi bi-scissors"></i>
                        <span>Services</span>
                    </a>
                </li>
                <li class="admin-only <?php echo isAdmin() ? '' : 'd-none'; ?>">
                    <a href="#products" class="nav-link" data-page="products">
                        <i class="bi bi-box-seam"></i>
                        <span>Products</span>
                    </a>
                </li>
                <li class="admin-only <?php echo isAdmin() ? '' : 'd-none'; ?>">
                    <a href="#staff" class="nav-link" data-page="staff">
                        <i class="bi bi-person-badge"></i>
                        <span>Staff</span>
                    </a>
                </li>
                <li class="admin-only <?php echo isAdmin() ? '' : 'd-none'; ?>">
                    <a href="#suppliers" class="nav-link" data-page="suppliers">
                        <i class="bi bi-building"></i>
                        <span>Suppliers</span>
                    </a>
                </li>
                <li class="admin-only <?php echo isAdmin() ? '' : 'd-none'; ?>">
                    <a href="#appointments" class="nav-link" data-page="appointments">
                        <i class="bi bi-calendar-event"></i>
                        <span>Appointments</span>
                    </a>
                </li>
                <li class="admin-only <?php echo isAdmin() ? '' : 'd-none'; ?>">
                    <a href="#settings" class="nav-link" data-page="settings">
                        <i class="bi bi-gear"></i>
                        <span>Settings</span>
                    </a>
                </li>
            </ul>

            <!-- Current user / logout -->
            <div class="sidebar-footer">
                <div class="user-info" id="currentUserInfo">
                    <div class="user-avatar">
                        <i class="bi bi-person-circle"></i>
                    </div>
                    <div class="user-details">
                        <span class="user-name"><?php echo $currentUser ? clean($currentUser['name']) : ''; ?></span>
                        <span class="user-role"><?php echo $currentUser ? ucfirst($currentUser['role']) : ''; ?></span>
                    </div>
                </div>
                <button class="btn btn-sm btn-outline-gold" id="btnLock" title="Lock screen">
                    <i class="bi bi-lock"></i>
                </button>
            </div>
        </nav>

        <!-- Main Content Area -->
        <main id="mainContent" class="main-content flex-grow-1">
            <div id="pageContent" class="h-100">
                <!-- Page content loaded here via AJAX -->
                <div class="loading-screen">
                    <div class="spinner-border text-gold" role="status">
                        <span class="visually-hidden">Loading...</span>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <!-- Toast container for notifications -->
    <div id="toastContainer" class="toast-container position-fixed bottom-0 end-0 p-3" style="z-index:9999;"></div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <!-- jQuery (Required for Select2) -->
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <!-- Select2 JS -->
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
    <!-- Chart.js (for reports) -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js"></script>

    <!-- App state -->
    <script>
        window.APP = {
            isLoggedIn: <?php echo $isLoggedIn ? 'true' : 'false'; ?>,
            user: <?php echo $currentUser ? json_encode($currentUser) : 'null'; ?>,
            currency: '<?php echo VT_CURRENCY_SYMBOL; ?>',
        };
    </script>

    <!-- App JS -->
    <script src="/assets/js/app.js"></script>
    <script src="/assets/js/pos.js"></script>
    <script src="/assets/js/orders.js"></script>
    <script src="/assets/js/clients.js"></script>
    <script src="/assets/js/staff.js"></script>
    <script src="/assets/js/services.js"></script>
    <script src="/assets/js/products.js"></script>
    <script src="/assets/js/suppliers.js"></script>
    <script src="/assets/js/appointments.js"></script>
    <script src="/assets/js/expenses.js"></script>
    <script src="/assets/js/reports.js"></script>
    <script src="/assets/js/settings.js"></script>

    <!-- Service Worker -->
    <script>
        if ('serviceWorker' in navigator) {
            navigator.serviceWorker.register('/sw.js').catch(() => { });
        }
    </script>
</body>

</html>