<?php
/**
 * Staff API — CRUD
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
        $stmt = $db->query("SELECT id, name, phone, role, is_active, created_at FROM users ORDER BY name");
        jsonSuccess(['staff' => $stmt->fetchAll()]);
        break;

    case 'create':
        if ($method !== 'POST')
            jsonError('POST required');
        requireAdmin();

        $name = trim($input['name'] ?? '');
        $phone = trim($input['phone'] ?? '');
        $role = $input['role'] ?? 'stylist';
        $pin = $input['pin'] ?? '';

        if (!$name)
            jsonError('Name is required');
        if (!isValidPin($pin))
            jsonError('PIN must be ' . PIN_MIN_LENGTH . '-' . PIN_MAX_LENGTH . ' digits');
        if (!in_array($role, ['admin', 'cashier', 'stylist']))
            jsonError('Invalid role');

        // Check for duplicate PIN
        $stmt = $db->query("SELECT pin_hash FROM users WHERE is_active = 1");
        $existingPins = $stmt->fetchAll(PDO::FETCH_COLUMN);
        foreach ($existingPins as $existingHash) {
            if (password_verify($pin, $existingHash)) {
                jsonError('This PIN is already in use. Please choose a different one.');
            }
        }

        $stmt = $db->prepare("INSERT INTO users (name, phone, role, pin_hash) VALUES (?, ?, ?, ?)");
        $stmt->execute([$name, $phone ?: null, $role, hashPin($pin)]);
        jsonSuccess(['id' => $db->lastInsertId()], 'Staff member added');
        break;

    case 'update':
        if ($method !== 'POST')
            jsonError('POST required');
        requireAdmin();

        $id = intval($input['id'] ?? 0);
        $name = trim($input['name'] ?? '');
        $phone = trim($input['phone'] ?? '');
        $role = $input['role'] ?? 'stylist';
        $isActive = intval($input['is_active'] ?? 1);
        $newPin = $input['pin'] ?? '';

        if (!$id || !$name)
            jsonError('ID and name required');

        if ($newPin) {
            if (!isValidPin($newPin))
                jsonError('PIN must be ' . PIN_MIN_LENGTH . '-' . PIN_MAX_LENGTH . ' digits');

            // Check for duplicate PIN (exclude current user)
            $stmt = $db->prepare("SELECT pin_hash FROM users WHERE is_active = 1 AND id != ?");
            $stmt->execute([$id]);
            $existingPins = $stmt->fetchAll(PDO::FETCH_COLUMN);
            foreach ($existingPins as $existingHash) {
                if (password_verify($newPin, $existingHash)) {
                    jsonError('This PIN is already in use. Please choose a different one.');
                }
            }

            $stmt = $db->prepare("UPDATE users SET name = ?, phone = ?, role = ?, is_active = ?, pin_hash = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?");
            $stmt->execute([$name, $phone ?: null, $role, $isActive, hashPin($newPin), $id]);
        } else {
            $stmt = $db->prepare("UPDATE users SET name = ?, phone = ?, role = ?, is_active = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?");
            $stmt->execute([$name, $phone ?: null, $role, $isActive, $id]);
        }

        jsonSuccess([], 'Staff member updated');
        break;

    case 'delete':
        if ($method !== 'POST')
            jsonError('POST required');
        requireAdmin();

        $id = intval($input['id'] ?? 0);
        $user = getCurrentUser();
        if ($id == $user['id'])
            jsonError('You cannot delete your own account');

        $db->prepare("UPDATE users SET is_active = 0 WHERE id = ?")->execute([$id]);
        jsonSuccess([], 'Staff member deactivated');
        break;

    default:
        jsonError('Unknown action');
}
