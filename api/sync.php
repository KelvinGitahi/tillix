<?php
/**
 * Viva Trends POS — Remote Sync Engine (Phase 2)
 *
 * Reads all records created/updated since the last successful sync and
 * pushes them to the configured VPS endpoint as a signed JSON payload.
 *
 * Can be run:
 *  - via a Windows Scheduled Task:  php C:\path\to\app\sync\sync.php
 *  - via the Settings UI (manual trigger → /?page=api/sync&action=run)
 *  - automatically (the Settings UI polls every N minutes using JS setInterval)
 *
 * Sync is change-log based: each table tracks rows by created_at / updated_at.
 * The last sync timestamp is stored in the `settings` table under key `last_sync_at`.
 */

require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../database/connection.php';

// Allow CLI execution without auth check
$isCli = php_sapi_name() === 'cli';
if (!$isCli) {
    requireAdmin();
}

$db = getDB();

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$input  = $isCli ? [] : getJsonInput();
$action = $input['action'] ?? $_GET['action'] ?? 'run';

switch ($action) {

    // ========= Get sync status =========
    case 'status':
        $lastSync      = getSetting($db, 'last_sync_at', null);
        $syncEnabled   = getSetting($db, 'sync_enabled', '0');
        $vpsUrl        = getSetting($db, 'vps_url', '');
        $syncFrequency = getSetting($db, 'sync_frequency_minutes', '15');

        // Get last log entry
        $lastLog = $db->query("SELECT * FROM sync_log ORDER BY id DESC LIMIT 1")->fetch();

        jsonSuccess([
            'sync_enabled'   => $syncEnabled === '1',
            'vps_url'        => $vpsUrl ? preg_replace('/https?:\/\//', '', $vpsUrl) : '',
            'last_sync_at'   => $lastSync,
            'frequency'      => intval($syncFrequency),
            'last_log'       => $lastLog ?: null,
        ]);
        break;

    // ========= Run a sync =========
    case 'run':
        $result = runSync($db);
        if ($result['success']) {
            jsonSuccess($result);
        } else {
            jsonError($result['error'] ?? 'Sync failed', 500);
        }
        break;

    default:
        jsonError('Unknown action');
}

// =====================================================================
// Core sync function — callable from CLI too
// =====================================================================
function runSync(PDO $db): array {

    $syncEnabled = getSetting($db, 'sync_enabled', '0');
    if ($syncEnabled !== '1') {
        return ['success' => false, 'error' => 'Sync is disabled in settings.'];
    }

    $vpsUrl = getSetting($db, 'vps_url', '');
    if (!$vpsUrl) {
        return ['success' => false, 'error' => 'VPS URL is not configured.'];
    }

    $apiKey = getSetting($db, 'vps_api_key', '');

    // Last sync timestamp — default to epoch if never synced
    $lastSync = getSetting($db, 'last_sync_at', '1970-01-01 00:00:00');
    $syncStart = date('Y-m-d H:i:s'); // Capture now before any queries

    // ---- Collect changed rows ----
    $payload = [
        'source'      => 'local_pos',
        'business'    => getSetting($db, 'business_name', 'Viva Trends'),
        'sync_from'   => $lastSync,
        'synced_at'   => $syncStart,
        'orders'      => fetchChangedRows($db, 'orders', $lastSync),
        'order_items' => fetchChangedOrderItems($db, $lastSync),
        'payments'    => fetchChangedPayments($db, $lastSync),
        'clients'     => fetchChangedRows($db, 'clients', $lastSync, ['id','name','phone','email','notes','created_at','updated_at']),
        'expenses'    => fetchChangedRows($db, 'expenses', $lastSync),
        'users'       => fetchChangedRows($db, 'users', $lastSync, ['id','name','phone','role','is_active','created_at','updated_at']),
    ];

    $recordCount = array_sum(array_map('count', array_filter($payload, 'is_array')));

    // Skip network call if nothing changed
    if ($recordCount === 0) {
        setSetting($db, 'last_sync_at', $syncStart);
        logSync($db, 'push', 'success', 0);
        return ['success' => true, 'records_synced' => 0, 'message' => 'Nothing to sync.'];
    }

    // ---- POST to VPS ----
    $endpoint = rtrim($vpsUrl, '/') . '/api/receive.php';
    $body     = json_encode($payload);
    $sig      = $apiKey ? hash_hmac('sha256', $body, $apiKey) : '';

    $ch = curl_init($endpoint);
    curl_setopt_array($ch, [
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => $body,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 30,
        CURLOPT_HTTPHEADER     => [
            'Content-Type: application/json',
            'X-Sync-Sig: '    . $sig,
            'X-Sync-Version: 1',
        ],
        CURLOPT_SSL_VERIFYPEER => true,
    ]);

    $response   = curl_exec($ch);
    $httpCode   = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlError  = curl_error($ch);
    curl_close($ch);

    if ($curlError) {
        logSync($db, 'push', 'error', 0, "cURL error: $curlError");
        return ['success' => false, 'error' => "Network error: $curlError"];
    }

    if ($httpCode !== 200) {
        $msg = "VPS returned HTTP $httpCode";
        logSync($db, 'push', 'error', 0, $msg . ': ' . substr($response, 0, 200));
        return ['success' => false, 'error' => $msg];
    }

    $json = json_decode($response, true);
    if (!$json || empty($json['success'])) {
        $errMsg = $json['error'] ?? 'VPS rejected payload';
        logSync($db, 'push', 'error', 0, $errMsg);
        return ['success' => false, 'error' => $errMsg];
    }

    // ---- Mark success ----
    setSetting($db, 'last_sync_at', $syncStart);
    logSync($db, 'push', 'success', $recordCount);

    return [
        'success'        => true,
        'records_synced' => $recordCount,
        'message'        => "Synced $recordCount records to VPS.",
        'synced_at'      => $syncStart,
    ];
}

/**
 * Fetch rows from a table that were created or updated since $lastSync.
 */
function fetchChangedRows(PDO $db, string $table, string $lastSync, array $cols = ['*']): array {
    try {
        $colSQL = implode(', ', $cols);
        // Some tables have updated_at, some only created_at
        $hasUpdated = columnExists($db, $table, 'updated_at');
        $condition  = $hasUpdated
            ? "(created_at > ? OR updated_at > ?)"
            : "created_at > ?";

        $params = $hasUpdated ? [$lastSync, $lastSync] : [$lastSync];
        $stmt = $db->prepare("SELECT $colSQL FROM $table WHERE $condition ORDER BY id");
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (Exception $e) {
        return [];
    }
}

/**
 * Order items don't have their own timestamp — join through orders.
 */
function fetchChangedOrderItems(PDO $db, string $lastSync): array {
    try {
        $stmt = $db->prepare("
            SELECT oi.*
            FROM order_items oi
            JOIN orders o ON oi.order_id = o.id
            WHERE o.created_at > ?
            ORDER BY oi.id
        ");
        $stmt->execute([$lastSync]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (Exception $e) {
        return [];
    }
}

/**
 * Payments — join through orders for the timestamp.
 */
function fetchChangedPayments(PDO $db, string $lastSync): array {
    try {
        $stmt = $db->prepare("
            SELECT p.*
            FROM payments p
            JOIN orders o ON p.order_id = o.id
            WHERE o.created_at > ?
            ORDER BY p.id
        ");
        $stmt->execute([$lastSync]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (Exception $e) {
        return [];
    }
}

/**
 * Check if a column exists in a table.
 */
function columnExists(PDO $db, string $table, string $column): bool {
    try {
        $stmt = $db->query("PRAGMA table_info($table)");
        foreach ($stmt->fetchAll() as $col) {
            if ($col['name'] === $column) return true;
        }
        return false;
    } catch (Exception $e) {
        return false;
    }
}

/**
 * Write a row to the sync_log table.
 */
function logSync(PDO $db, string $direction, string $status, int $count, string $error = ''): void {
    try {
        $db->prepare("
            INSERT INTO sync_log (direction, status, records_synced, error_message)
            VALUES (?, ?, ?, ?)
        ")->execute([$direction, $status, $count, $error ?: null]);
    } catch (Exception $e) {
        // Non-fatal
    }
}

// ---- CLI entry point ----
if ($isCli) {
    $result = runSync($db);
    echo ($result['success'] ? '[OK] ' : '[FAIL] ') . ($result['message'] ?? $result['error']) . PHP_EOL;
    exit($result['success'] ? 0 : 1);
}
