<?php
/**
 * Reports API — dashboard + analytics
 */

require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../database/connection.php';
requireAuth();

$db = getDB();
$action = $_GET['action'] ?? (getJsonInput()['action'] ?? '');

switch ($action) {
    // ========= Dashboard overview =========
    case 'dashboard':
        $today = date('Y-m-d');
        $weekStart = date('Y-m-d', strtotime('monday this week'));
        $monthStart = date('Y-m-01');
        
        // Today's sales
        $todaySales = $db->prepare("SELECT COALESCE(SUM(total), 0) as revenue, COUNT(*) as count FROM orders WHERE DATE(created_at) = ? AND status = 'completed'");
        $todaySales->execute([$today]);
        $todayData = $todaySales->fetch();
        
        // This week
        $weekSales = $db->prepare("SELECT COALESCE(SUM(total), 0) as revenue, COUNT(*) as count FROM orders WHERE DATE(created_at) >= ? AND status = 'completed'");
        $weekSales->execute([$weekStart]);
        $weekData = $weekSales->fetch();
        
        // This month
        $monthSales = $db->prepare("SELECT COALESCE(SUM(total), 0) as revenue, COUNT(*) as count FROM orders WHERE DATE(created_at) >= ? AND status = 'completed'");
        $monthSales->execute([$monthStart]);
        $monthData = $monthSales->fetch();
        
        // Month expenses
        $monthExp = $db->prepare("SELECT COALESCE(SUM(amount), 0) FROM expenses WHERE expense_date >= ?");
        $monthExp->execute([$monthStart]);
        $monthExpenses = $monthExp->fetchColumn();
        
        // Top 5 services this month
        $topServices = $db->prepare("
            SELECT oi.item_name, COUNT(*) as count, SUM(oi.line_total) as revenue
            FROM order_items oi
            JOIN orders o ON oi.order_id = o.id
            WHERE DATE(o.created_at) >= ? AND o.status = 'completed'
            GROUP BY oi.item_name
            ORDER BY count DESC
            LIMIT 5
        ");
        $topServices->execute([$monthStart]);
        
        // Revenue trend (last 7 days)
        $trend = $db->prepare("
            SELECT DATE(created_at) as date, COALESCE(SUM(total), 0) as revenue
            FROM orders
            WHERE DATE(created_at) >= DATE('now', '-6 days') AND status = 'completed'
            GROUP BY DATE(created_at)
            ORDER BY date
        ");
        $trend->execute();
        
        // Client count
        $clientCount = $db->query("SELECT COUNT(*) FROM clients")->fetchColumn();
        
        // Low stock alerts
        $lowStock = $db->query("SELECT name, stock_qty, low_stock_threshold FROM products WHERE is_active = 1 AND stock_qty <= low_stock_threshold")->fetchAll();
        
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
        
        // By day
        $daily = $db->prepare("
            SELECT DATE(created_at) as date, 
                   COUNT(*) as orders, 
                   COALESCE(SUM(total), 0) as revenue
            FROM orders 
            WHERE DATE(created_at) BETWEEN ? AND ? AND status = 'completed'
            GROUP BY DATE(created_at)
            ORDER BY date
        ");
        $daily->execute([$dateFrom, $dateTo]);
        
        // By payment method
        $byMethod = $db->prepare("
            SELECT p.method, COUNT(DISTINCT p.order_id) as orders, COALESCE(SUM(p.amount), 0) as total
            FROM payments p
            JOIN orders o ON p.order_id = o.id
            WHERE DATE(o.created_at) BETWEEN ? AND ? AND o.status = 'completed'
            GROUP BY p.method
        ");
        $byMethod->execute([$dateFrom, $dateTo]);
        
        // Totals
        $totals = $db->prepare("
            SELECT COUNT(*) as orders, COALESCE(SUM(total), 0) as revenue, COALESCE(SUM(discount_value), 0) as discounts
            FROM orders
            WHERE DATE(created_at) BETWEEN ? AND ? AND status = 'completed'
        ");
        $totals->execute([$dateFrom, $dateTo]);
        
        jsonSuccess([
            'daily' => $daily->fetchAll(),
            'by_method' => $byMethod->fetchAll(),
            'totals' => $totals->fetch(),
        ]);
        break;

    // ========= Stylist performance =========
    case 'stylists':
        $dateFrom = $_GET['date_from'] ?? date('Y-m-01');
        $dateTo = $_GET['date_to'] ?? date('Y-m-d');
        
        $stmt = $db->prepare("
            SELECT u.name, 
                   COUNT(DISTINCT oi.order_id) as orders,
                   COUNT(oi.id) as services,
                   COALESCE(SUM(oi.line_total), 0) as revenue
            FROM order_items oi
            JOIN orders o ON oi.order_id = o.id
            JOIN users u ON oi.stylist_id = u.id
            WHERE DATE(o.created_at) BETWEEN ? AND ? AND o.status = 'completed'
            GROUP BY u.id, u.name
            ORDER BY revenue DESC
        ");
        $stmt->execute([$dateFrom, $dateTo]);
        
        jsonSuccess(['stylists' => $stmt->fetchAll()]);
        break;

    // ========= Service popularity =========
    case 'popular_services':
        $dateFrom = $_GET['date_from'] ?? date('Y-m-01');
        $dateTo = $_GET['date_to'] ?? date('Y-m-d');
        
        $stmt = $db->prepare("
            SELECT oi.item_name as name, 
                   SUM(oi.qty) as count, 
                   COALESCE(SUM(oi.line_total), 0) as revenue
            FROM order_items oi
            JOIN orders o ON oi.order_id = o.id
            WHERE DATE(o.created_at) BETWEEN ? AND ? AND o.status = 'completed'
            GROUP BY oi.item_name
            ORDER BY count DESC
        ");
        $stmt->execute([$dateFrom, $dateTo]);
        
        jsonSuccess(['services' => $stmt->fetchAll()]);
        break;

    // ========= Client report =========
    case 'client_report':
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
