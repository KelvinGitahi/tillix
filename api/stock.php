<?php
/**
 * Stock Movements API — log and list
 */

require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../database/connection.php';
requireAuth();

$db = getDB();
$method = $_SERVER['REQUEST_METHOD'];
$input = getJsonInput();
$action = $input['action'] ?? $_GET['action'] ?? '';

switch ($action) {

    // ========= List movements =========
    case 'list':
        $productId = intval($_GET['product_id'] ?? 0);
        $dateFrom  = $_GET['date_from'] ?? date('Y-m-01');
        $dateTo    = $_GET['date_to'] ?? date('Y-m-d');
        $type      = $_GET['type'] ?? '';

        $where  = ["DATE(sm.created_at) BETWEEN ? AND ?"];
        $params = [$dateFrom, $dateTo];

        if ($productId) {
            $where[] = "sm.product_id = ?";
            $params[] = $productId;
        }

        if ($type) {
            $where[] = "sm.type = ?";
            $params[] = $type;
        }

        $whereSQL = implode(' AND ', $where);

        $stmt = $db->prepare("
            SELECT sm.*, p.name as product_name, u.name as user_name
            FROM stock_movements sm
            JOIN products p ON sm.product_id = p.id
            LEFT JOIN users u ON sm.user_id = u.id
            WHERE $whereSQL
            ORDER BY sm.created_at DESC
            LIMIT 200
        ");
        $stmt->execute($params);

        jsonSuccess(['movements' => $stmt->fetchAll()]);
        break;

    // ========= Adjust stock manually =========
    case 'adjust':
        if ($method !== 'POST') jsonError('POST required');
        requireAdmin();

        $productId = intval($input['product_id'] ?? 0);
        $type      = $input['type'] ?? '';         // purchase, adjustment, used
        $qty       = intval($input['qty'] ?? 0);
        $reason    = trim($input['reason'] ?? '');

        if (!$productId || !$type || $qty === 0) jsonError('Product, type, and quantity are required');
        if (!in_array($type, ['purchase', 'adjustment', 'used'])) jsonError('Invalid movement type');

        $user = getCurrentUser();

        // Determine sign: purchase = positive, used/adjustment can be + or -
        // We trust the caller to send signed qty for adjustment, and positive for purchase/used
        $signedQty = ($type === 'purchase') ? abs($qty) : $qty;

        $db->beginTransaction();
        try {
            // Insert movement
            $db->prepare("
                INSERT INTO stock_movements (product_id, type, qty, reason, user_id)
                VALUES (?, ?, ?, ?, ?)
            ")->execute([$productId, $type, $signedQty, $reason ?: null, $user['id']]);

            // Update product stock
            $db->prepare("
                UPDATE products SET stock_qty = stock_qty + ? WHERE id = ?
            ")->execute([$signedQty, $productId]);

            $db->commit();
            jsonSuccess([], 'Stock adjusted');
        } catch (Exception $e) {
            $db->rollBack();
            jsonError('Failed: ' . $e->getMessage());
        }
        break;

    default:
        jsonError('Unknown action');
}
