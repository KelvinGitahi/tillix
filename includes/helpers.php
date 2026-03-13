<?php
/**
 * Helper functions used across the application
 */

require_once __DIR__ . '/../config.php';

/**
 * Format amount in Kenyan Shillings
 */
function formatMoney(float $amount): string {
    return VT_CURRENCY_SYMBOL . ' ' . number_format($amount, 0);
}

/**
 * Generate a unique order number (VT-20260312-001)
 */
function generateOrderNumber(PDO $db): string {
    $date = date('Ymd');
    $prefix = ORDER_PREFIX . '-' . $date . '-';
    
    $stmt = $db->prepare("SELECT order_number FROM orders WHERE order_number LIKE ? ORDER BY id DESC LIMIT 1");
    $stmt->execute([$prefix . '%']);
    $last = $stmt->fetchColumn();
    
    if ($last) {
        $seq = (int) substr($last, -3) + 1;
    } else {
        $seq = 1;
    }
    
    return $prefix . str_pad($seq, 3, '0', STR_PAD_LEFT);
}

/**
 * Format date for display
 */
function formatDate(string $date): string {
    return date('d M Y', strtotime($date));
}

/**
 * Format datetime for display
 */
function formatDateTime(string $datetime): string {
    return date('d M Y, g:i A', strtotime($datetime));
}

/**
 * Get current user from session
 */
function getCurrentUser(): ?array {
    return $_SESSION['user'] ?? null;
}

/**
 * Check if current user is admin
 */
function isAdmin(): bool {
    $user = getCurrentUser();
    return $user && $user['role'] === 'admin';
}

/**
 * Check if user is authenticated
 */
function isAuthenticated(): bool {
    return getCurrentUser() !== null;
}

/**
 * Send JSON response
 */
function jsonResponse(array $data, int $code = 200): void {
    http_response_code($code);
    header('Content-Type: application/json');
    echo json_encode($data);
    exit;
}

/**
 * Send error response
 */
function jsonError(string $message, int $code = 400): void {
    jsonResponse(['success' => false, 'error' => $message], $code);
}

/**
 * Send success response
 */
function jsonSuccess(array $data = [], string $message = 'OK'): void {
    jsonResponse(array_merge(['success' => true, 'message' => $message], $data));
}

/**
 * Get POST JSON body
 */
function getJsonInput(): array {
    $raw = file_get_contents('php://input');
    if (!$raw) return $_POST;
    $data = json_decode($raw, true);
    return is_array($data) ? $data : $_POST;
}

/**
 * Sanitize string input
 */
function clean(string $str): string {
    return htmlspecialchars(trim($str), ENT_QUOTES, 'UTF-8');
}

/**
 * Get a setting value from the database
 */
function getSetting(PDO $db, string $key, string $default = ''): string {
    $stmt = $db->prepare("SELECT value FROM settings WHERE key = ?");
    $stmt->execute([$key]);
    $val = $stmt->fetchColumn();
    return $val !== false ? $val : $default;
}

/**
 * Update a setting value
 */
function setSetting(PDO $db, string $key, string $value): void {
    $stmt = $db->prepare("INSERT OR REPLACE INTO settings (key, value) VALUES (?, ?)");
    $stmt->execute([$key, $value]);
}

/**
 * Require authentication — redirect to login if not authenticated
 */
function requireAuth(): void {
    if (!isAuthenticated()) {
        if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && 
            strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') {
            jsonError('Not authenticated', 401);
        }
        header('Location: /?page=login');
        exit;
    }
}

/**
 * Require admin role
 */
function requireAdmin(): void {
    requireAuth();
    if (!isAdmin()) {
        jsonError('Admin access required', 403);
    }
}
