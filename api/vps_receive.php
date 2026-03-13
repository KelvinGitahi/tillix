<?php
/**
 * Viva Trends POS — VPS Sync Receiver
 *
 * ── INSTALLATION ────────────────────────────────────────────────────
 * 1. On your VPS, create:   /var/www/viva-vps/api/receive.php  (this file)
 * 2. Run schema:            mysql -u USER -p DBNAME < schema_mysql_vps.sql
 * 3. Set environment vars   (or hard-code constants below for quick setup):
 *      VPS_DB_HOST, VPS_DB_NAME, VPS_DB_USER, VPS_DB_PASS, VPS_API_KEY
 * 4. In POS Settings → Sync:
 *      VPS URL  = https://yourdomain.com/viva-vps
 *      API Key  = same value as VPS_API_KEY
 * ────────────────────────────────────────────────────────────────────
 */

define('DB_HOST', getenv('VPS_DB_HOST') ?: 'localhost');
define('DB_NAME', getenv('VPS_DB_NAME') ?: 'vivatrends');
define('DB_USER', getenv('VPS_DB_USER') ?: 'vivatrends');
define('DB_PASS', getenv('VPS_DB_PASS') ?: 'CHANGE_THIS');
define('API_KEY', getenv('VPS_API_KEY') ?: '');

header('Content-Type: application/json');

// Enforce HTTPS (relax on localhost for dev)
$proto = $_SERVER['HTTP_X_FORWARDED_PROTO'] ?? ($_SERVER['HTTPS'] ? 'https' : 'http');
if ($proto !== 'https' && ($_SERVER['SERVER_NAME'] ?? '') !== 'localhost') {
    bail(400, 'HTTPS required');
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') bail(405, 'POST required');

$rawBody = file_get_contents('php://input');
if (!$rawBody) bail(400, 'Empty body');

// HMAC verification
if (API_KEY) {
    $expected = hash_hmac('sha256', $rawBody, API_KEY);
    $received = $_SERVER['HTTP_X_SYNC_SIG'] ?? '';
    if (!hash_equals($expected, $received)) bail(401, 'Invalid signature');
}

$payload = json_decode($rawBody, true);
if (!is_array($payload)) bail(400, 'Invalid JSON');

// Database
try {
    $pdo = new PDO(
        "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
        DB_USER, DB_PASS,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
    );
} catch (PDOException $e) {
    bail(500, 'DB connection failed');
}

$total = 0;
$pdo->beginTransaction();
try {
    foreach ($payload['users']       ?? [] as $r) { upsertUser($pdo, $r);      $total++; }
    foreach ($payload['clients']     ?? [] as $r) { upsertClient($pdo, $r);    $total++; }
    foreach ($payload['orders']      ?? [] as $r) { upsertOrder($pdo, $r);     $total++; }
    foreach ($payload['order_items'] ?? [] as $r) { upsertOrderItem($pdo, $r); $total++; }
    foreach ($payload['payments']    ?? [] as $r) { upsertPayment($pdo, $r);   $total++; }
    foreach ($payload['expenses']    ?? [] as $r) { upsertExpense($pdo, $r);   $total++; }

    $pdo->prepare("INSERT INTO sync_receipts (source, records_received, payload_from, payload_to, received_at) VALUES (?,?,?,?,NOW())")
        ->execute([$payload['business'] ?? 'unknown', $total, $payload['sync_from'] ?? null, $payload['synced_at'] ?? null]);

    $pdo->commit();
} catch (Exception $e) {
    $pdo->rollBack();
    error_log('[VPS] Sync error: ' . $e->getMessage());
    bail(500, 'DB error: ' . $e->getMessage());
}

echo json_encode(['success' => true, 'records_received' => $total]);
exit;


// ── Upserts ─────────────────────────────────────────────────────────

function upsertUser(PDO $p, array $r): void {
    $p->prepare("INSERT INTO users (id,name,phone,role,is_active,created_at,updated_at) VALUES(:id,:n,:ph,:ro,:ia,:ca,:ua)
        ON DUPLICATE KEY UPDATE name=VALUES(name),phone=VALUES(phone),role=VALUES(role),is_active=VALUES(is_active),updated_at=VALUES(updated_at)")
      ->execute([':id'=>$r['id'],':n'=>$r['name'],':ph'=>$r['phone']??null,':ro'=>$r['role']??'stylist',':ia'=>intval($r['is_active']??1),':ca'=>$r['created_at']??null,':ua'=>$r['updated_at']??null]);
}

function upsertClient(PDO $p, array $r): void {
    $p->prepare("INSERT INTO clients (id,name,phone,email,notes,created_at,updated_at) VALUES(:id,:n,:ph,:em,:no,:ca,:ua)
        ON DUPLICATE KEY UPDATE name=VALUES(name),phone=VALUES(phone),email=VALUES(email),notes=VALUES(notes),updated_at=VALUES(updated_at)")
      ->execute([':id'=>$r['id'],':n'=>$r['name'],':ph'=>$r['phone']??null,':em'=>$r['email']??null,':no'=>$r['notes']??null,':ca'=>$r['created_at']??null,':ua'=>$r['updated_at']??null]);
}

function upsertOrder(PDO $p, array $r): void {
    $p->prepare("INSERT INTO orders (id,order_number,client_id,user_id,subtotal,discount_type,discount_value,tax_amount,total,tip_amount,tip_stylist_id,status,void_reason,notes,created_at)
        VALUES(:id,:on,:ci,:ui,:sub,:dt,:dv,:tax,:tot,:tip,:tsi,:st,:vr,:no,:ca)
        ON DUPLICATE KEY UPDATE status=VALUES(status),void_reason=VALUES(void_reason)")
      ->execute([':id'=>$r['id'],':on'=>$r['order_number'],':ci'=>$r['client_id']??null,':ui'=>$r['user_id'],':sub'=>$r['subtotal'],':dt'=>$r['discount_type']??null,':dv'=>$r['discount_value']??0,':tax'=>$r['tax_amount']??0,':tot'=>$r['total'],':tip'=>$r['tip_amount']??0,':tsi'=>$r['tip_stylist_id']??null,':st'=>$r['status'],':vr'=>$r['void_reason']??null,':no'=>$r['notes']??null,':ca'=>$r['created_at']]);
}

function upsertOrderItem(PDO $p, array $r): void {
    $p->prepare("INSERT IGNORE INTO order_items (id,order_id,item_type,item_id,item_name,stylist_id,qty,unit_price,line_total,notes) VALUES(:id,:oid,:it,:iid,:in,:si,:qty,:up,:lt,:no)")
      ->execute([':id'=>$r['id'],':oid'=>$r['order_id'],':it'=>$r['item_type'],':iid'=>$r['item_id'],':in'=>$r['item_name'],':si'=>$r['stylist_id']??null,':qty'=>$r['qty'],':up'=>$r['unit_price'],':lt'=>$r['line_total'],':no'=>$r['notes']??null]);
}

function upsertPayment(PDO $p, array $r): void {
    $p->prepare("INSERT IGNORE INTO payments (id,order_id,method,amount,reference,created_at) VALUES(:id,:oid,:m,:a,:ref,:ca)")
      ->execute([':id'=>$r['id'],':oid'=>$r['order_id'],':m'=>$r['method'],':a'=>$r['amount'],':ref'=>$r['reference']??null,':ca'=>$r['created_at']??null]);
}

function upsertExpense(PDO $p, array $r): void {
    $p->prepare("INSERT IGNORE INTO expenses (id,category,description,amount,payment_method,expense_date,created_at) VALUES(:id,:cat,:desc,:amt,:pm,:date,:ca)")
      ->execute([':id'=>$r['id'],':cat'=>$r['category'],':desc'=>$r['description']??null,':amt'=>$r['amount'],':pm'=>$r['payment_method']??null,':date'=>$r['expense_date'],':ca'=>$r['created_at']??null]);
}

function bail(int $code, string $msg): never {
    http_response_code($code);
    echo json_encode(['success' => false, 'error' => $msg]);
    exit;
}
