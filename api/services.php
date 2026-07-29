<?php
/**
 * Services & Products Catalog API
 */

require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../database/connection.php';
requireAuth();

$db = getDB();
$method = $_SERVER['REQUEST_METHOD'];
$input = getJsonInput();
$action = $input['action'] ?? $_GET['action'] ?? '';

switch ($action) {
    // ========= Combined catalog for POS grid =========
    case 'catalog':
        // Services
        $services = $db->query("
            SELECT s.id, s.name, s.price, s.category_id, c.name as category_name, 'service' as type
            FROM services s
            JOIN categories c ON s.category_id = c.id
            WHERE s.is_active = 1 AND c.is_active = 1
            ORDER BY c.sort_order, s.name
        ")->fetchAll();

        // Products
        $products = $db->query("
            SELECT p.id, p.name, p.sell_price as price, p.sku, p.stock_qty, p.category_id, c.name as category_name, 'product' as type
            FROM products p
            LEFT JOIN categories c ON p.category_id = c.id
            WHERE p.is_active = 1
            ORDER BY p.name
        ")->fetchAll();

        jsonSuccess(['items' => array_merge($services, $products)]);
        break;

    // ========= List services =========
    case 'list':
        $stmt = $db->query("
            SELECT s.*, c.name as category_name
            FROM services s
            JOIN categories c ON s.category_id = c.id
            ORDER BY c.sort_order, s.name
        ");
        jsonSuccess(['services' => $stmt->fetchAll()]);
        break;

    // ========= Create service =========
    case 'create':
        if ($method !== 'POST')
            jsonError('POST required');
        requireAdmin();

        $name = trim($input['name'] ?? '');
        $price = floatval($input['price'] ?? 0);
        $categoryId = intval($input['category_id'] ?? 0);

        if (!$name || !$price || !$categoryId)
            jsonError('Name, price, and category are required');

        $stmt = $db->prepare("INSERT INTO services (name, price, category_id) VALUES (?, ?, ?)");
        $stmt->execute([$name, $price, $categoryId]);
        jsonSuccess(['id' => $db->lastInsertId()], 'Service created');
        break;

    // ========= Update service =========
    case 'update':
        if ($method !== 'POST')
            jsonError('POST required');
        requireAdmin();

        $id = intval($input['id'] ?? 0);
        $name = trim($input['name'] ?? '');
        $price = floatval($input['price'] ?? 0);
        $categoryId = intval($input['category_id'] ?? 0);
        $isActive = intval($input['is_active'] ?? 1);

        if (!$id || !$name)
            jsonError('ID and name required');

        $stmt = $db->prepare("UPDATE services SET name = ?, price = ?, category_id = ?, is_active = ? WHERE id = ?");
        $stmt->execute([$name, $price, $categoryId, $isActive, $id]);
        jsonSuccess([], 'Service updated');
        break;

    // ========= Delete service (soft) =========
    case 'delete':
        if ($method !== 'POST')
            jsonError('POST required');
        requireAdmin();

        $id = intval($input['id'] ?? 0);
        $db->prepare("UPDATE services SET is_active = 0 WHERE id = ?")->execute([$id]);
        jsonSuccess([], 'Service removed');
        break;

    // ========= List categories =========
    case 'categories':
        $stmt = $db->query("SELECT * FROM categories ORDER BY sort_order, name");
        jsonSuccess(['categories' => $stmt->fetchAll()]);
        break;

    // ========= Create category =========
    case 'create_category':
        if ($method !== 'POST')
            jsonError('POST required');
        requireAdmin();

        $name = trim($input['name'] ?? '');
        $type = $input['type'] ?? 'service';
        $sortOrder = intval($input['sort_order'] ?? 0);

        if (!$name)
            jsonError('Category name required');

        $stmt = $db->prepare("INSERT INTO categories (name, type, sort_order) VALUES (?, ?, ?)");
        $stmt->execute([$name, $type, $sortOrder]);
        jsonSuccess(['id' => $db->lastInsertId()], 'Category created');
        break;

    // ========= Update category =========
    case 'update_category':
        if ($method !== 'POST')
            jsonError('POST required');
        requireAdmin();

        $id = intval($input['id'] ?? 0);
        $name = trim($input['name'] ?? '');
        $isActive = intval($input['is_active'] ?? 1);

        if (!$id || !$name)
            jsonError('ID and name required');

        $stmt = $db->prepare("UPDATE categories SET name = ?, is_active = ? WHERE id = ?");
        $stmt->execute([$name, $isActive, $id]);
        jsonSuccess([], 'Category updated');
        break;

    // ========= Products CRUD =========
    case 'products':
        $stmt = $db->query("
            SELECT p.*, c.name as category_name
            FROM products p
            LEFT JOIN categories c ON p.category_id = c.id
            ORDER BY p.name
        ");
        jsonSuccess(['products' => $stmt->fetchAll()]);
        break;

    case 'create_product':
        if ($method !== 'POST')
            jsonError('POST required');
        requireAdmin();

        $name = trim($input['name'] ?? '');
        $sku = trim($input['sku'] ?? '');
        $costPrice = floatval($input['cost_price'] ?? 0);
        $sellPrice = floatval($input['sell_price'] ?? 0);
        $stockQty = intval($input['stock_qty'] ?? 0);
        $catId = intval($input['category_id'] ?? 0);
        $threshold = intval($input['reorder_level'] ?? 0);
        $supplierId = intval($input['supplier_id'] ?? 0);

        if (!$name || !$sellPrice)
            jsonError('Name and selling price required');

        $stmt = $db->prepare("INSERT INTO products (name, sku, cost_price, sell_price, stock_qty, category_id, supplier_id, reorder_level) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([$name, $sku ?: null, $costPrice, $sellPrice, $stockQty, $catId ?: null, $supplierId ?: null, $threshold]);
        jsonSuccess(['id' => $db->lastInsertId()], 'Product created');
        break;

    case 'update_product':
        if ($method !== 'POST')
            jsonError('POST required');
        requireAdmin();

        $id = intval($input['id'] ?? 0);
        $name = trim($input['name'] ?? '');
        $sku = trim($input['sku'] ?? '');
        $costPrice = floatval($input['cost_price'] ?? 0);
        $sellPrice = floatval($input['sell_price'] ?? 0);
        $stockQty = intval($input['stock_qty'] ?? 0);
        $isActive = intval($input['is_active'] ?? 1);
        $threshold = intval($input['reorder_level'] ?? 0);
        $supplierId = intval($input['supplier_id'] ?? 0);

        if (!$id || !$name)
            jsonError('ID and name required');

        $stmt = $db->prepare("UPDATE products SET name = ?, sku = ?, cost_price = ?, sell_price = ?, stock_qty = ?, is_active = ?, reorder_level = ?, supplier_id = ? WHERE id = ?");
        $stmt->execute([$name, $sku ?: null, $costPrice, $sellPrice, $stockQty, $isActive, $threshold, $supplierId ?: null, $id]);
        jsonSuccess([], 'Product updated');
        break;

    default:
        jsonError('Unknown action');
}
