<?php
/**
 * Appointments API — CRUD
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
        $stmt = $db->query("
            SELECT a.*, c.name as client_name, s.name as service_name, u.name as stylist_name
            FROM appointments a
            LEFT JOIN clients c ON a.client_id = c.id
            LEFT JOIN services s ON a.service_id = s.id
            LEFT JOIN users u ON a.stylist_id = u.id
            ORDER BY a.scheduled_at
        ");
        jsonSuccess(['appointments' => $stmt->fetchAll()]);
        break;

    case 'create':
        if ($method !== 'POST')
            jsonError('POST required');

        $clientId = intval($input['client_id'] ?? 0);
        $serviceId = intval($input['service_id'] ?? 0);
        $stylistId = intval($input['stylist_id'] ?? 0);
        $scheduledAt = $input['scheduled_at'] ?? '';
        $duration = intval($input['duration_minutes'] ?? 60);
        $notes = trim($input['notes'] ?? '');

        if (!$clientId || !$serviceId || !$stylistId || !$scheduledAt)
            jsonError('All fields required');

        $stmt = $db->prepare("INSERT INTO appointments (client_id, service_id, stylist_id, scheduled_at, duration_minutes, notes) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->execute([$clientId, $serviceId, $stylistId, $scheduledAt, $duration, $notes ?: null]);
        jsonSuccess(['id' => $db->lastInsertId()], 'Appointment created');
        break;

    case 'update':
        if ($method !== 'POST')
            jsonError('POST required');

        $id = intval($input['id'] ?? 0);
        $clientId = intval($input['client_id'] ?? 0);
        $serviceId = intval($input['service_id'] ?? 0);
        $stylistId = intval($input['stylist_id'] ?? 0);
        $scheduledAt = $input['scheduled_at'] ?? '';
        $status = $input['status'] ?? 'scheduled';
        $duration = intval($input['duration_minutes'] ?? 60);
        $notes = trim($input['notes'] ?? '');

        if (!$id || !$clientId || !$serviceId || !$stylistId || !$scheduledAt)
            jsonError('All fields required');

        $stmt = $db->prepare("UPDATE appointments SET client_id = ?, service_id = ?, stylist_id = ?, scheduled_at = ?, status = ?, duration_minutes = ?, notes = ? WHERE id = ?");
        $stmt->execute([$clientId, $serviceId, $stylistId, $scheduledAt, $status, $duration, $notes ?: null, $id]);
        jsonSuccess([], 'Appointment updated');
        break;

    case 'delete':
        if ($method !== 'POST')
            jsonError('POST required');

        $id = intval($input['id'] ?? 0);

        $db->prepare("DELETE FROM appointments WHERE id = ?")->execute([$id]);
        jsonSuccess([], 'Appointment deleted');
        break;

    default:
        jsonError('Unknown action');
}