<?php
/**
 * Clients API — CRUD + search
 */

require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../database/connection.php';
requireAuth();

$db = getDB();
$method = $_SERVER['REQUEST_METHOD'];
$input = getJsonInput();
$action = $input['action'] ?? $_GET['action'] ?? '';

switch ($action) {
    case 'list':
        $search = $_GET['search'] ?? '';
        $limit = intval($_GET['limit'] ?? 50);
        $offset = intval($_GET['offset'] ?? 0);
        
        $where = '1=1';
        $params = [];
        
        if ($search) {
            $where = "(name LIKE ? OR phone LIKE ? OR email LIKE ?)";
            $params = ["%$search%", "%$search%", "%$search%"];
        }
        
        $params[] = $limit;
        $params[] = $offset;
        
        $stmt = $db->prepare("SELECT * FROM clients WHERE $where ORDER BY name LIMIT ? OFFSET ?");
        $stmt->execute($params);
        $clients = $stmt->fetchAll();
        
        // Get total count
        $countParams = $search ? ["%$search%", "%$search%", "%$search%"] : [];
        $count = $db->prepare("SELECT COUNT(*) FROM clients WHERE $where");
        $count->execute($countParams);
        
        jsonSuccess(['clients' => $clients, 'total' => $count->fetchColumn()]);
        break;

    case 'get':
        $id = intval($_GET['id'] ?? $input['id'] ?? 0);
        if (!$id) jsonError('Client ID required');
        
        $client = $db->prepare("SELECT * FROM clients WHERE id = ?");
        $client->execute([$id]);
        $client = $client->fetch();
        if (!$client) jsonError('Client not found', 404);
        
        // Stats
        $stats = $db->prepare("
            SELECT 
                COUNT(*) as total_visits,
                COALESCE(SUM(total), 0) as total_spend,
                COALESCE(AVG(total), 0) as avg_spend,
                MAX(created_at) as last_visit
            FROM orders 
            WHERE client_id = ? AND status = 'completed'
        ");
        $stats->execute([$id]);
        $client['stats'] = $stats->fetch();
        
        // Recent orders
        $orders = $db->prepare("
            SELECT o.*, u.name as cashier_name
            FROM orders o
            LEFT JOIN users u ON o.user_id = u.id
            WHERE o.client_id = ? AND o.status = 'completed'
            ORDER BY o.created_at DESC
            LIMIT 20
        ");
        $orders->execute([$id]);
        $client['orders'] = $orders->fetchAll();

        // Favourite service
        $fav = $db->prepare("
            SELECT oi.item_name, COUNT(*) as cnt
            FROM order_items oi
            JOIN orders o ON oi.order_id = o.id
            WHERE o.client_id = ? AND o.status = 'completed'
            GROUP BY oi.item_name
            ORDER BY cnt DESC
            LIMIT 1
        ");
        $fav->execute([$id]);
        $client['favourite_service'] = $fav->fetchColumn() ?: 'N/A';
        
        jsonSuccess(['client' => $client]);
        break;

    case 'create':
        if ($method !== 'POST') jsonError('POST required');
        
        $name = trim($input['name'] ?? '');
        $phone = trim($input['phone'] ?? '');
        $email = trim($input['email'] ?? '');
        $notes = trim($input['notes'] ?? '');
        
        if (!$name) jsonError('Client name is required');
        
        // Check duplicate phone
        if ($phone) {
            $dup = $db->prepare("SELECT id FROM clients WHERE phone = ?");
            $dup->execute([$phone]);
            if ($dup->fetch()) {
                jsonError('A client with this phone number already exists');
            }
        }
        
        $stmt = $db->prepare("INSERT INTO clients (name, phone, email, notes) VALUES (?, ?, ?, ?)");
        $stmt->execute([$name, $phone ?: null, $email ?: null, $notes ?: null]);
        jsonSuccess(['client_id' => $db->lastInsertId()], 'Client added');
        break;

    case 'update':
        if ($method !== 'POST') jsonError('POST required');
        
        $id = intval($input['id'] ?? 0);
        $name = trim($input['name'] ?? '');
        $phone = trim($input['phone'] ?? '');
        $email = trim($input['email'] ?? '');
        $notes = trim($input['notes'] ?? '');
        
        if (!$id || !$name) jsonError('ID and name required');
        
        // Check duplicate phone (exclude current)
        if ($phone) {
            $dup = $db->prepare("SELECT id FROM clients WHERE phone = ? AND id != ?");
            $dup->execute([$phone, $id]);
            if ($dup->fetch()) {
                jsonError('Another client with this phone number exists');
            }
        }
        
        $stmt = $db->prepare("UPDATE clients SET name = ?, phone = ?, email = ?, notes = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?");
        $stmt->execute([$name, $phone ?: null, $email ?: null, $notes ?: null, $id]);
        jsonSuccess([], 'Client updated');
        break;

    case 'delete':
        if ($method !== 'POST') jsonError('POST required');
        requireAdmin();
        
        $id = intval($input['id'] ?? 0);
        $db->prepare("DELETE FROM clients WHERE id = ?")->execute([$id]);
        jsonSuccess([], 'Client deleted');
        break;

    default:
        jsonError('Unknown action');
}
