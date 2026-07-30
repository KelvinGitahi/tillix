<?php
/**
 * Reports API — dashboard + analytics
 */

require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../database/connection.php';
requireAuth();

$db = getDB();
$user = getCurrentUser();
$isAdmin = isAdmin() || $user['role'] === 'cashier';
$myId = $user['id'];

$action = $_GET['action'] ?? (getJsonInput()['action'] ?? '');

switch ($action) {
    // ========= Dashboard overview =========
    case 'dashboard':
        $today = date('Y-m-d');
        $weekStart = date('Y-m-d', strtotime('monday this week'));
        $monthStart = date('Y-m-01');

        $whereClause = $isAdmin ? "" : " AND id IN (SELECT order_id FROM order_items WHERE staff_id = ?)";
        $whereClauseItem = $isAdmin ? "" : " AND oi.staff_id = ?";

        // Today's sales
        $todaySales = $db->prepare("SELECT COALESCE(SUM(total), 0) as revenue, COUNT(*) as count FROM orders WHERE DATE(created_at) = ? AND status = 'completed'" . $whereClause);
        $todaySales->execute([$today]);
        $todayData = $todaySales->fetch();

        // This week
        $weekSales = $db->prepare("SELECT COALESCE(SUM(total), 0) as revenue, COUNT(*) as count FROM orders WHERE DATE(created_at) >= ? AND status = 'completed'" . $whereClause);
        $paramsWeek = $isAdmin ? [$weekStart] : [$weekStart, $myId];
        $weekSales->execute($paramsWeek);
        $weekData = $weekSales->fetch();

        // This month
        $monthSales = $db->prepare("SELECT COALESCE(SUM(total), 0) as revenue, COUNT(*) as count FROM orders WHERE DATE(created_at) >= ? AND status = 'completed'" . $whereClause);
        $paramsMonth = $isAdmin ? [$monthStart] : [$monthStart, $myId];
        $monthSales->execute($paramsMonth);
        $monthData = $monthSales->fetch();

        // Month expenses (Admin only)
        $monthExpenses = 0;
        if ($isAdmin) {
            $monthExp = $db->prepare("SELECT COALESCE(SUM(amount), 0) FROM expenses WHERE expense_date >= ?");
            $monthExp->execute([$monthStart]);
            $monthExpenses = $monthExp->fetchColumn();
        }

        // Top 5 services this month
        $topServices = $db->prepare("
            SELECT oi.item_name, COUNT(*) as count, SUM(oi.line_total) as revenue
            FROM order_items oi
            JOIN orders o ON oi.order_id = o.id
            WHERE DATE(o.created_at) >= ? AND o.status = 'completed' $whereClauseItem
            GROUP BY oi.item_name
            ORDER BY count DESC
            LIMIT 5
        ");
        $paramsTop = $isAdmin ? [$monthStart] : [$monthStart, $myId];
        $topServices->execute($paramsTop);

        // Revenue trend (last 7 days)
        $trend = $db->prepare("
            SELECT DATE(created_at) as date, COALESCE(SUM(total), 0) as revenue
            FROM orders
            WHERE DATE(created_at) >= ' . dbDateOffset(6) . ' AND status = 'completed' $whereClause
            GROUP BY DATE(created_at)
            ORDER BY date
        ");
        $paramsTrend = $isAdmin ? [] : [$myId];
        $trend->execute($paramsTrend);

        // Client count (Admin only context or global? Usually global for biz)
        $clientCount = $isAdmin ? $db->query("SELECT COUNT(*) FROM clients")->fetchColumn() : 0;

        // Low stock alerts (Admin only)
        $lowStock = $isAdmin ? $db->query("SELECT name, stock_qty, reorder_level FROM products WHERE is_active = 1 AND stock_qty <= reorder_level AND reorder_level > 0")->fetchAll() : [];

        jsonSuccess([
            'today' => $todayData,
            'week' => $weekData,
            'month' => $monthData,
            'month_expenses' => $monthExpenses,
            'top_services' => $topServices->fetchAll(),
            'trend' => $trend->fetchAll(),
            'client_count' => $clientCount,
            'low_stock' => $lowStock,
        ]);
        break;

    // ========= Sales report =========
    case 'sales':
        $dateFrom = $_GET['date_from'] ?? date('Y-m-01');
        $dateTo = $_GET['date_to'] ?? date('Y-m-d');
        $whereClause = $isAdmin ? "" : " AND o.id IN (SELECT order_id FROM order_items WHERE staff_id = ?)";
        $whereClauseP = $isAdmin ? "" : " AND p.order_id IN (SELECT order_id FROM order_items WHERE staff_id = ?)";

        // By day
        $daily = $db->prepare("
            SELECT DATE(created_at) as date, 
                   COUNT(*) as orders, 
                   COALESCE(SUM(total), 0) as revenue
            FROM orders o
            WHERE DATE(created_at) BETWEEN ? AND ? AND status = 'completed' $whereClause
            GROUP BY DATE(created_at)
            ORDER BY date
        ");
        $paramsDaily = $isAdmin ? [$dateFrom, $dateTo] : [$dateFrom, $dateTo, $myId];
        $daily->execute($paramsDaily);

        // By payment method
        $byMethod = $db->prepare("
            SELECT p.method, COUNT(DISTINCT p.order_id) as orders, COALESCE(SUM(p.amount), 0) as total
            FROM payments p
            JOIN orders o ON p.order_id = o.id
            WHERE DATE(o.created_at) BETWEEN ? AND ? AND o.status = 'completed' $whereClauseP
            GROUP BY p.method
        ");
        $paramsMethod = $isAdmin ? [$dateFrom, $dateTo] : [$dateFrom, $dateTo, $myId];
        $byMethod->execute($paramsMethod);

        // Totals
        $totals = $db->prepare("
            SELECT COUNT(*) as orders, COALESCE(SUM(total), 0) as revenue, COALESCE(SUM(discount_value), 0) as discounts
            FROM orders o
            WHERE DATE(created_at) BETWEEN ? AND ? AND status = 'completed' $whereClause
        ");
        $paramsTotals = $isAdmin ? [$dateFrom, $dateTo] : [$dateFrom, $dateTo, $myId];
        $totals->execute($paramsTotals);

        jsonSuccess([
            'daily' => $daily->fetchAll(),
            'by_method' => $byMethod->fetchAll(),
            'totals' => $totals->fetch(),
        ]);
        break;

    // ========= Staff performance =========
    case 'staff_performance':
        requireAdmin();
        $dateFrom = $_GET['date_from'] ?? date('Y-m-01');
        $dateTo = $_GET['date_to'] ?? date('Y-m-d');

        $stmt = $db->prepare("
            SELECT u.name, 
                   COUNT(DISTINCT oi.order_id) as orders,
                   COUNT(oi.id) as services,
                   COALESCE(SUM(oi.line_total), 0) as revenue
            FROM order_items oi
            JOIN orders o ON oi.order_id = o.id
            JOIN users u ON oi.staff_id = u.id
            WHERE DATE(o.created_at) BETWEEN ? AND ? AND o.status = 'completed'
            GROUP BY u.id, u.name
            ORDER BY revenue DESC
        ");
        $stmt->execute([$dateFrom, $dateTo]);

        jsonSuccess(['staff' => $stmt->fetchAll()]);
        break;

    // ========= Item popularity =========
    case 'popular_items':
        $dateFrom = $_GET['date_from'] ?? date('Y-m-01');
        $dateTo = $_GET['date_to'] ?? date('Y-m-d');
        $whereClauseItem = $isAdmin ? "" : " AND oi.staff_id = ?";

        $stmt = $db->prepare("
            SELECT oi.item_name as name, 
                   SUM(oi.qty) as count, 
                   COALESCE(SUM(oi.line_total), 0) as revenue
            FROM order_items oi
            JOIN orders o ON oi.order_id = o.id
            WHERE DATE(o.created_at) BETWEEN ? AND ? AND o.status = 'completed' $whereClauseItem
            GROUP BY oi.item_name
            ORDER BY count DESC
        ");
        $paramsItem = $isAdmin ? [$dateFrom, $dateTo] : [$dateFrom, $dateTo, $myId];
        $stmt->execute($paramsItem);

        jsonSuccess(['items' => $stmt->fetchAll()]);
        break;

    // ========= Client report =========
    case 'client_report':
        requireAdmin();
        $dateFrom = $_GET['date_from'] ?? date('Y-m-01');
        $dateTo = $_GET['date_to'] ?? date('Y-m-d');

        // New clients
        $newClients = $db->prepare("SELECT COUNT(*) FROM clients WHERE DATE(created_at) BETWEEN ? AND ?");
        $newClients->execute([$dateFrom, $dateTo]);

        // Top clients
        $topClients = $db->prepare("
            SELECT c.name, c.phone, COUNT(o.id) as visits, COALESCE(SUM(o.total), 0) as spend
            FROM clients c
            JOIN orders o ON c.id = o.client_id
            WHERE DATE(o.created_at) BETWEEN ? AND ? AND o.status = 'completed'
            GROUP BY c.id, c.name, c.phone
            ORDER BY spend DESC
            LIMIT 10
        ");
        $topClients->execute([$dateFrom, $dateTo]);

        // Walk-ins vs registered
        $walkIns = $db->prepare("SELECT COUNT(*) FROM orders WHERE DATE(created_at) BETWEEN ? AND ? AND status = 'completed' AND client_id IS NULL");
        $walkIns->execute([$dateFrom, $dateTo]);
        $registered = $db->prepare("SELECT COUNT(*) FROM orders WHERE DATE(created_at) BETWEEN ? AND ? AND status = 'completed' AND client_id IS NOT NULL");
        $registered->execute([$dateFrom, $dateTo]);

        jsonSuccess([
            'new_clients' => $newClients->fetchColumn(),
            'top_clients' => $topClients->fetchAll(),
            'walk_ins' => $walkIns->fetchColumn(),
            'registered' => $registered->fetchColumn(),
        ]);
        break;

    // ========= Profit & Loss =========
    case 'pnl':
        requireAdmin();
        $dateFrom = $_GET['date_from'] ?? date('Y-m-01');
        $dateTo = $_GET['date_to'] ?? date('Y-m-d');

        // Revenue
        $rev = $db->prepare("SELECT COALESCE(SUM(total), 0) FROM orders WHERE DATE(created_at) BETWEEN ? AND ? AND status = 'completed'");
        $rev->execute([$dateFrom, $dateTo]);
        $revenue = $rev->fetchColumn();

        // Expenses by category
        $exp = $db->prepare("
            SELECT category, COALESCE(SUM(amount), 0) as total
            FROM expenses
            WHERE expense_date BETWEEN ? AND ?
            GROUP BY category
            ORDER BY total DESC
        ");
        $exp->execute([$dateFrom, $dateTo]);
        $expensesByCategory = $exp->fetchAll();

        $totalExpenses = array_sum(array_column($expensesByCategory, 'total'));

        jsonSuccess([
            'revenue' => $revenue,
            'expenses_by_category' => $expensesByCategory,
            'total_expenses' => $totalExpenses,
            'profit' => $revenue - $totalExpenses,
        ]);
        break;

    default:
        jsonError('Unknown report type');
}
