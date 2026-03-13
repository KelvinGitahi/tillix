<?php
/**
 * Orders API — create, list, void, refund
 */

require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../database/connection.php';
requireAuth();

$method = $_SERVER['REQUEST_METHOD'];
$input = getJsonInput();
$action = $input['action'] ?? $_GET['action'] ?? '';

$db = getDB();

switch ($action) {
    // ========= Create a new order =========
    case 'create':
        if ($method !== 'POST') jsonError('POST required');
        
        $items = $input['items'] ?? [];
        if (empty($items)) jsonError('No items in order');
        
        $clientId = $input['client_id'] ?? null;
        $discountType = $input['discount_type'] ?? null;
        $discountValue = floatval($input['discount_value'] ?? 0);
        $tipAmount = floatval($input['tip_amount'] ?? 0);
        $tipStylistId = $input['tip_stylist_id'] ?? null;
        $payments = $input['payments'] ?? [];
        $notes = $input['notes'] ?? '';
        $status = $input['status'] ?? 'completed';
        
        // Calculate subtotal
        $subtotal = 0;
        foreach ($items as $item) {
            $subtotal += floatval($item['unit_price']) * intval($item['qty']);
        }
        
        // Calculate discount
        $discountAmount = 0;
        if ($discountType === 'percent' && $discountValue > 0) {
            $discountAmount = $subtotal * ($discountValue / 100);
        } elseif ($discountType === 'fixed' && $discountValue > 0) {
            $discountAmount = $discountValue;
        }
        
        // Tax
        $taxAmount = 0;
        if (defined('TAX_ENABLED') && TAX_ENABLED) {
            $taxAmount = ($subtotal - $discountAmount) * (TAX_RATE / 100);
        }
        
        $total = $subtotal - $discountAmount + $taxAmount;
        
        $db->beginTransaction();
        try {
            $orderNumber = generateOrderNumber($db);
            $user = getCurrentUser();
            
            // Insert order
            $stmt = $db->prepare("INSERT INTO orders (order_number, client_id, user_id, subtotal, discount_type, discount_value, tax_amount, total, tip_amount, tip_stylist_id, status, notes) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([
                $orderNumber,
                $clientId ?: null,
                $user['id'],
                $subtotal,
                $discountType,
                $discountValue,
                $taxAmount,
                $total,
                $tipAmount,
                $tipStylistId ?: null,
                $status,
                $notes
            ]);
            $orderId = $db->lastInsertId();
            
            // Insert items
            $itemStmt = $db->prepare("INSERT INTO order_items (order_id, item_type, item_id, item_name, stylist_id, qty, unit_price, line_total, notes) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
            foreach ($items as $item) {
                $qty = intval($item['qty']);
                $price = floatval($item['unit_price']);
                $itemStmt->execute([
                    $orderId,
                    $item['item_type'],
                    $item['item_id'],
                    $item['item_name'],
                    $item['stylist_id'] ?? null,
                    $qty,
                    $price,
                    $qty * $price,
                    $item['notes'] ?? null
                ]);
                
                // Deduct stock for products
                if ($item['item_type'] === 'product') {
                    $db->prepare("UPDATE products SET stock_qty = stock_qty - ? WHERE id = ?")->execute([$qty, $item['item_id']]);
                    $db->prepare("INSERT INTO stock_movements (product_id, type, qty, reason, user_id) VALUES (?, 'sale', ?, 'Order ' || ?, ?)")->execute([$item['item_id'], -$qty, $orderNumber, $user['id']]);
                }
            }
            
            // Insert payments (if completed)
            if ($status === 'completed' && !empty($payments)) {
                $payStmt = $db->prepare("INSERT INTO payments (order_id, method, amount, reference) VALUES (?, ?, ?, ?)");
                foreach ($payments as $pay) {
                    $payStmt->execute([
                        $orderId,
                        $pay['method'],
                        floatval($pay['amount']),
                        $pay['reference'] ?? null
                    ]);
                }
            }
            
            $db->commit();
            jsonSuccess([
                'order_id' => $orderId,
                'order_number' => $orderNumber,
                'total' => $total
            ], 'Order created');
            
        } catch (Exception $e) {
            $db->rollBack();
            jsonError('Failed to create order: ' . $e->getMessage());
        }
        break;

    // ========= List orders =========
    case 'list':
        $dateFrom = $_GET['date_from'] ?? date('Y-m-d');
        $dateTo = $_GET['date_to'] ?? date('Y-m-d');
        $status = $_GET['status'] ?? '';
        $search = $_GET['search'] ?? '';
        $limit = intval($_GET['limit'] ?? 50);
        $offset = intval($_GET['offset'] ?? 0);
        
        $where = ["DATE(o.created_at) BETWEEN ? AND ?"];
        $params = [$dateFrom, $dateTo];
        
        if ($status) {
            $where[] = "o.status = ?";
            $params[] = $status;
        }
        
        // Restrict list matching for plain stylists
        if (!isAdmin() && getCurrentUser()['role'] !== 'cashier') {
            $myId = getCurrentUser()['id'];
            $where[] = "(o.user_id = ? OR o.id IN (SELECT order_id FROM order_items WHERE stylist_id = ?))";
            $params[] = $myId;
            $params[] = $myId;
        }

        if ($search) {
            $where[] = "(o.order_number LIKE ? OR c.name LIKE ? OR c.phone LIKE ?)";
            $params[] = "%$search%";
            $params[] = "%$search%";
            $params[] = "%$search%";
        }
        
        $whereSQL = implode(' AND ', $where);
        
        // Count
        $countStmt = $db->prepare("SELECT COUNT(*) FROM orders o LEFT JOIN clients c ON o.client_id = c.id WHERE $whereSQL");
        $countStmt->execute($params);
        $total = $countStmt->fetchColumn();
        
        // Fetch orders
        $params[] = $limit;
        $params[] = $offset;
        $stmt = $db->prepare("
            SELECT o.*, c.name as client_name, c.phone as client_phone, u.name as cashier_name
            FROM orders o
            LEFT JOIN clients c ON o.client_id = c.id
            LEFT JOIN users u ON o.user_id = u.id
            WHERE $whereSQL
            ORDER BY o.created_at DESC
            LIMIT ? OFFSET ?
        ");
        $stmt->execute($params);
        $orders = $stmt->fetchAll();
        
        jsonSuccess(['orders' => $orders, 'total' => $total]);
        break;

    // ========= Get single order with items & payments =========
    case 'get':
        $id = intval($_GET['id'] ?? $input['id'] ?? 0);
        if (!$id) jsonError('Order ID required');
        
        $order = $db->prepare("
            SELECT o.*, c.name as client_name, c.phone as client_phone, c.email as client_email, u.name as cashier_name
            FROM orders o
            LEFT JOIN clients c ON o.client_id = c.id
            LEFT JOIN users u ON o.user_id = u.id
            WHERE o.id = ?
        ");
        $order->execute([$id]);
        $order = $order->fetch();
        if (!$order) jsonError('Order not found', 404);
        
        // Items
        $items = $db->prepare("SELECT oi.*, u.name as stylist_name FROM order_items oi LEFT JOIN users u ON oi.stylist_id = u.id WHERE oi.order_id = ?");
        $items->execute([$id]);
        $order['items'] = $items->fetchAll();
        
        // Payments
        $pays = $db->prepare("SELECT * FROM payments WHERE order_id = ?");
        $pays->execute([$id]);
        $order['payments'] = $pays->fetchAll();
        
        jsonSuccess(['order' => $order]);
        break;

    // ========= Void an order (completed → voided, admin only) =========
    case 'void':
        if ($method !== 'POST') jsonError('POST required');
        requireAdmin();
        
        $id = intval($input['id'] ?? 0);
        $reason = $input['reason'] ?? '';
        if (!$id) jsonError('Order ID required');
        
        $stmt = $db->prepare("UPDATE orders SET status = 'voided', void_reason = ? WHERE id = ? AND status = 'completed'");
        $stmt->execute([$reason, $id]);
        
        if ($stmt->rowCount() === 0) {
            jsonError('Order not found or already voided');
        }
        
        jsonSuccess([], 'Order voided');
        break;

    // ========= Delete a parked order (any authenticated user) =========
    case 'delete_parked':
        if ($method !== 'POST') jsonError('POST required');
        
        $id = intval($input['id'] ?? 0);
        if (!$id) jsonError('Order ID required');
        
        // Only allow deleting parked orders — never completed/voided ones
        $check = $db->prepare("SELECT id, user_id FROM orders WHERE id = ? AND status = 'parked'");
        $check->execute([$id]);
        $order = $check->fetch();
        if (!$order) {
            jsonError('Parked order not found');
        }

        // Ownership check for stylists
        if (!isAdmin() && getCurrentUser()['role'] !== 'cashier' && $order['user_id'] != getCurrentUser()['id']) {
            jsonError('You can only delete your own parked orders');
        }
        
        // Cascade delete handled by ON DELETE CASCADE on order_items / payments
        $db->prepare("DELETE FROM orders WHERE id = ? AND status = 'parked'")->execute([$id]);
        
        jsonSuccess([], 'Parked order deleted');
        break;

    // ========= Complete a parked order =========
    case 'complete':
        if ($method !== 'POST') jsonError('POST required');
        
        $id = intval($input['id'] ?? 0);
        $payments = $input['payments'] ?? [];
        if (!$id || empty($payments)) jsonError('Order ID and payments required');
        
        // Ownership check for stylists
        $check = $db->prepare("SELECT user_id FROM orders WHERE id = ? AND status = 'parked'");
        $check->execute([$id]);
        $order = $check->fetch();
        if (!$order) jsonError('Parked order not found');

        if (!isAdmin() && getCurrentUser()['role'] !== 'cashier' && $order['user_id'] != getCurrentUser()['id']) {
            jsonError('You can only complete your own parked orders');
        }

        $db->beginTransaction();
        try {
            $db->prepare("UPDATE orders SET status = 'completed' WHERE id = ? AND status = 'parked'")->execute([$id]);
            
            $payStmt = $db->prepare("INSERT INTO payments (order_id, method, amount, reference) VALUES (?, ?, ?, ?)");
            foreach ($payments as $pay) {
                $payStmt->execute([$id, $pay['method'], floatval($pay['amount']), $pay['reference'] ?? null]);
            }
            
            $db->commit();
            jsonSuccess([], 'Order completed');
        } catch (Exception $e) {
            $db->rollBack();
            jsonError('Failed: ' . $e->getMessage());
        }
        break;

    // ========= Get parked orders =========
    case 'parked':
        $where = "WHERE o.status = 'parked'";
        $params = [];
        if (!isAdmin() && getCurrentUser()['role'] !== 'cashier') {
            $where .= " AND o.user_id = ?";
            $params[] = getCurrentUser()['id'];
        }

        $stmt = $db->prepare("
            SELECT o.*, c.name as client_name, u.name as cashier_name
            FROM orders o
            LEFT JOIN clients c ON o.client_id = c.id
            LEFT JOIN users u ON o.user_id = u.id
            $where
            ORDER BY o.created_at DESC
        ");
        $stmt->execute($params);
        jsonSuccess(['orders' => $stmt->fetchAll()]);
        break;

    // ========= Today's summary =========
    case 'today':
        $today = date('Y-m-d');
        $where = "WHERE DATE(created_at) = ? AND status = 'completed'";
        $params = [$today];
        if (!isAdmin() && getCurrentUser()['role'] !== 'cashier') {
            $where .= " AND user_id = ?";
            $params[] = getCurrentUser()['id'];
        }

        $sales = $db->prepare("SELECT COALESCE(SUM(total), 0) as revenue, COUNT(*) as count FROM orders $where");
        $sales->execute($params);
        $summary = $sales->fetch();
        
        jsonSuccess(['summary' => $summary]);
        break;

    default:
        jsonError('Unknown action');
}
