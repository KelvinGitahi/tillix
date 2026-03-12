<?php
/**
 * Settings API — read/update business settings
 */

require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../database/connection.php';
requireAdmin();

$db = getDB();
$method = $_SERVER['REQUEST_METHOD'];
$input = getJsonInput();
$action = $input['action'] ?? $_GET['action'] ?? '';

switch ($action) {
    case 'get':
        $stmt = $db->query("SELECT key, value FROM settings");
        $settings = [];
        foreach ($stmt->fetchAll() as $row) {
            $settings[$row['key']] = $row['value'];
        }
        jsonSuccess(['settings' => $settings]);
        break;

    case 'update':
        if ($method !== 'POST') jsonError('POST required');
        
        $data = $input['settings'] ?? [];
        if (empty($data)) jsonError('No settings provided');
        
        $stmt = $db->prepare("INSERT OR REPLACE INTO settings (key, value) VALUES (?, ?)");
        foreach ($data as $key => $value) {
            $stmt->execute([$key, $value]);
        }
        
        jsonSuccess([], 'Settings saved');
        break;

    case 'backup':
        // Return a downloadable DB file path
        if (file_exists(DB_FILE)) {
            $backupName = 'viva_pos_backup_' . date('Y-m-d_His') . '.db';
            header('Content-Type: application/octet-stream');
            header('Content-Disposition: attachment; filename="' . $backupName . '"');
            header('Content-Length: ' . filesize(DB_FILE));
            readfile(DB_FILE);
            exit;
        }
        jsonError('Database file not found');
        break;

    default:
        jsonError('Unknown action');
}
