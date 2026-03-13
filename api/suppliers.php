<?php
/**
 * Suppliers API — CRUD
 */

require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../database/connection.php';
requireAuth();

$db = getDB();
$method = $_SERVER['REQUEST_METHOD'];
$input = getJsonInput();
$action = $input['action'] ?? $_GET['action'] ?? '';

switch ($action) {
    case 'list':
        $stmt = $db->query("SELECT id, name, phone, email, address, notes, is_active, created_at FROM suppliers ORDER BY name");
        jsonSuccess(['suppliers' => $stmt->fetchAll()]);
        break;

    case 'create':
        if ($method !== 'POST')
            jsonError('POST required');
        requireAdmin();

        $name = trim($input['name'] ?? '');
        $phone = trim($input['phone'] ?? '');
        $email = trim($input['email'] ?? '');
        $address = trim($input['address'] ?? '');
        $notes = trim($input['notes'] ?? '');

        if (!$name)
            jsonError('Name is required');

        $stmt = $db->prepare("INSERT INTO suppliers (name, phone, email, address, notes) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$name, $phone ?: null, $email ?: null, $address ?: null, $notes ?: null]);
        jsonSuccess(['id' => $db->lastInsertId()], 'Supplier added');
        break;

    case 'update':
        if ($method !== 'POST')
            jsonError('POST required');
        requireAdmin();

        $id = intval($input['id'] ?? 0);
        $name = trim($input['name'] ?? '');
        $phone = trim($input['phone'] ?? '');
        $email = trim($input['email'] ?? '');
        $address = trim($input['address'] ?? '');
        $notes = trim($input['notes'] ?? '');
        $isActive = intval($input['is_active'] ?? 1);

        if (!$id || !$name)
            jsonError('ID and name required');

        $stmt = $db->prepare("UPDATE suppliers SET name = ?, phone = ?, email = ?, address = ?, notes = ?, is_active = ? WHERE id = ?");
        $stmt->execute([$name, $phone ?: null, $email ?: null, $address ?: null, $notes ?: null, $isActive, $id]);
        jsonSuccess([], 'Supplier updated');
        break;

    case 'delete':
        if ($method !== 'POST')
            jsonError('POST required');
        requireAdmin();

        $id = intval($input['id'] ?? 0);

        $db->prepare("UPDATE suppliers SET is_active = 0 WHERE id = ?")->execute([$id]);
        jsonSuccess([], 'Supplier deactivated');
        break;

    default:
        jsonError('Unknown action');
}