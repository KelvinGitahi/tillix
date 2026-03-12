<?php
/**
 * Auth API — login / logout
 */

require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/auth.php';

$input = getJsonInput();
$action = $input['action'] ?? '';

switch ($action) {
    case 'login':
        $pin = $input['pin'] ?? '';
        
        if (!$pin || strlen($pin) < PIN_MIN_LENGTH) {
            jsonError('Please enter a valid PIN');
        }
        
        $user = authenticateByPin($pin);
        
        if ($user) {
            jsonSuccess(['user' => $user], 'Welcome back, ' . $user['name'] . '!');
        } else {
            jsonError('Invalid PIN. Please try again.');
        }
        break;

    case 'logout':
        logout();
        jsonSuccess([], 'Logged out');
        break;

    case 'check':
        if (isAuthenticated()) {
            jsonSuccess(['user' => getCurrentUser()]);
        } else {
            jsonError('Not authenticated', 401);
        }
        break;

    default:
        jsonError('Unknown action', 400);
}
