<?php
/**
 * Expenses API — CRUD + categories
 */

require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../database/connection.php';
// Require auth for API access
requireAuth();
// Restrict viewing and logging to admins/cashiers according to the request. We will strictly use requireAdmin for bird's-eye global data.
requireAdmin();

$db = getDB();
$method = $_SERVER['REQUEST_METHOD'];
$input = getJsonInput();
$action = $input['action'] ?? $_GET['action'] ?? '';

switch ($action) {
    case 'list':
        $dateFrom = $_GET['date_from'] ?? date('Y-m-01');
        $dateTo = $_GET['date_to'] ?? date('Y-m-d');
        $category = $_GET['category'] ?? '';
        
        $where = "expense_date BETWEEN ? AND ?";
        $params = [$dateFrom, $dateTo];
        
        if ($category) {
            $where .= " AND category = ?";
            $params[] = $category;
        }
        
        $stmt = $db->prepare("SELECT * FROM expenses WHERE $where ORDER BY expense_date DESC, id DESC");
        $stmt->execute($params);
        
        // Total
        $totalStmt = $db->prepare("SELECT COALESCE(SUM(amount), 0) FROM expenses WHERE $where");
        $totalStmt->execute($params);
        
        jsonSuccess([
            'expenses' => $stmt->fetchAll(),
            'total' => $totalStmt->fetchColumn()
        ]);
        break;

    case 'create':
        if ($method !== 'POST') jsonError('POST required');
        
        $category = trim($input['category'] ?? '');
        $description = trim($input['description'] ?? '');
        $amount = floatval($input['amount'] ?? 0);
        $paymentMethod = $input['payment_method'] ?? '';
        $date = $input['expense_date'] ?? date('Y-m-d');
        
        if (!$category || !$amount) jsonError('Category and amount are required');
        
        $stmt = $db->prepare("INSERT INTO expenses (category, description, amount, payment_method, expense_date) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$category, $description, $amount, $paymentMethod, $date]);
        jsonSuccess(['id' => $db->lastInsertId()], 'Expense recorded');
        break;

    case 'update':
        if ($method !== 'POST') jsonError('POST required');
        
        $id = intval($input['id'] ?? 0);
        $category = trim($input['category'] ?? '');
        $description = trim($input['description'] ?? '');
        $amount = floatval($input['amount'] ?? 0);
        $paymentMethod = $input['payment_method'] ?? '';
        $date = $input['expense_date'] ?? date('Y-m-d');
        
        if (!$id || !$category || !$amount) jsonError('Required fields missing');
        
        $stmt = $db->prepare("UPDATE expenses SET category = ?, description = ?, amount = ?, payment_method = ?, expense_date = ? WHERE id = ?");
        $stmt->execute([$category, $description, $amount, $paymentMethod, $date, $id]);
        jsonSuccess([], 'Expense updated');
        break;

    case 'delete':
        if ($method !== 'POST') jsonError('POST required');
        
        $id = intval($input['id'] ?? 0);
        $db->prepare("DELETE FROM expenses WHERE id = ?")->execute([$id]);
        jsonSuccess([], 'Expense deleted');
        break;

    case 'categories':
        $stmt = $db->query("SELECT * FROM expense_categories ORDER BY sort_order, name");
        jsonSuccess(['categories' => $stmt->fetchAll()]);
        break;

    default:
        jsonError('Unknown action');
}
