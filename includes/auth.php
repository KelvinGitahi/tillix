<?php
/**
 * Authentication — PIN-based login
 */

require_once __DIR__ . '/../database/connection.php';
require_once __DIR__ . '/helpers.php';

/**
 * Authenticate user by PIN
 */
function authenticateByPin(string $pin): ?array
{
    $db = getDB();

    // Get all active users (PINs are unique per user but we hash them, so we check all)
    $stmt = $db->query("SELECT id, name, phone, pin_hash, role FROM users WHERE is_active = 1");
    $users = $stmt->fetchAll();

    $matchingUsers = [];
    foreach ($users as $user) {
        if (password_verify($pin, $user['pin_hash'])) {
            $matchingUsers[] = $user;
        }
    }

    // If no matches or multiple matches, deny login
    if (count($matchingUsers) !== 1) {
        return null;
    }

    $user = $matchingUsers[0];
    // Set session
    $_SESSION['user'] = [
        'id' => $user['id'],
        'name' => $user['name'],
        'role' => $user['role'],
    ];
    $_SESSION['last_activity'] = time();
    return $_SESSION['user'];
}

/**
 * Log out current user
 */
function logout(): void
{
    unset($_SESSION['user']);
    unset($_SESSION['last_activity']);
    session_regenerate_id(true);
}

/**
 * Check session timeout
 */
function checkSessionTimeout(): void
{
    if (isAuthenticated() && isset($_SESSION['last_activity'])) {
        if (time() - $_SESSION['last_activity'] > SESSION_TIMEOUT) {
            logout();
        } else {
            $_SESSION['last_activity'] = time();
        }
    }
}

/**
 * Hash a PIN for storage
 */
function hashPin(string $pin): string
{
    return password_hash($pin, PASSWORD_BCRYPT);
}

/**
 * Validate PIN format
 */
function isValidPin(string $pin): bool
{
    $len = strlen($pin);
    return ctype_digit($pin) && $len >= PIN_MIN_LENGTH && $len <= PIN_MAX_LENGTH;
}
