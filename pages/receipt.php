<?php
/**
 * Printable Receipt Page
 * Accessed via: /?page=receipt&id=ORDER_ID
 * Returns a full HTML page (not a fragment) suitable for printing.
 */

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../database/connection.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/auth.php';

if (!isAuthenticated()) {
    http_response_code(401);
    echo '<p>Not authenticated</p>';
    exit;
}

$id = intval($_GET['id'] ?? 0);
if (!$id) {
    echo '<p>Order ID required</p>';
    exit;
}

$db = getDB();

// Fetch order
$order = $db->prepare("
    SELECT o.*, c.name as client_name, c.phone as client_phone, u.name as cashier_name
    FROM orders o
    LEFT JOIN clients c ON o.client_id = c.id
    LEFT JOIN users u ON o.user_id = u.id
    WHERE o.id = ?
");
$order->execute([$id]);
$order = $order->fetch();
if (!$order) { echo '<p>Order not found</p>'; exit; }

// Items
$items = $db->prepare("
    SELECT oi.*, u.name as stylist_name
    FROM order_items oi
    LEFT JOIN users u ON oi.stylist_id = u.id
    WHERE oi.order_id = ?
");
$items->execute([$id]);
$items = $items->fetchAll();

// Payments
$payments = $db->prepare("SELECT * FROM payments WHERE order_id = ?");
$payments->execute([$id]);
$payments = $payments->fetchAll();

// Settings
$bizName    = getSetting($db, 'business_name', APP_NAME . ' ' . APP_TAGLINE);
$bizAddress = getSetting($db, 'business_address', '');
$bizPhone   = getSetting($db, 'business_phone', '');
$rcHeader   = getSetting($db, 'receipt_header', $bizName);
$rcFooter   = getSetting($db, 'receipt_footer', 'Thank you for choosing us!');
$taxEnabled = getSetting($db, 'tax_enabled', '0') === '1';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Receipt — <?php echo htmlspecialchars($order['order_number']); ?></title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }

        body {
            background: #f5f5f5;
            font-family: 'Courier New', Courier, monospace;
            font-size: 13px;
            color: #111;
            display: flex;
            justify-content: center;
            padding: 24px 12px;
        }

        .receipt {
            background: #fff;
            width: 100%;
            max-width: 320px;
            padding: 24px 20px;
            border-radius: 8px;
            box-shadow: 0 2px 12px rgba(0,0,0,0.1);
        }

        .receipt-header {
            text-align: center;
            margin-bottom: 16px;
            border-bottom: 1px dashed #ccc;
            padding-bottom: 14px;
        }

        .receipt-header .logo {
            width: 60px;
            height: 60px;
            border-radius: 12px;
            background: #D4A843;
            color: #111;
            font-size: 20px;
            font-weight: 900;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 10px;
            font-family: Arial, sans-serif;
        }

        .receipt-header h1 {
            font-size: 16px;
            font-weight: 900;
            text-transform: uppercase;
            letter-spacing: 0.08em;
            font-family: Arial, sans-serif;
        }

        .receipt-header p {
            font-size: 11px;
            color: #555;
            margin-top: 3px;
            line-height: 1.5;
        }

        .divider {
            border: none;
            border-top: 1px dashed #ccc;
            margin: 12px 0;
        }

        .receipt-meta {
            font-size: 11px;
            color: #555;
            margin-bottom: 14px;
        }

        .receipt-meta table {
            width: 100%;
            border-collapse: collapse;
        }

        .receipt-meta td:last-child {
            text-align: right;
            font-weight: 600;
            color: #222;
        }

        .receipt-meta tr td { padding: 2px 0; }

        .items-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 10px;
        }

        .items-table thead th {
            font-size: 10px;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            color: #777;
            border-bottom: 1px solid #eee;
            padding: 4px 0;
        }

        .items-table thead th:last-child,
        .items-table tbody td:last-child {
            text-align: right;
        }

        .items-table tbody td {
            padding: 5px 0;
            font-size: 12px;
            vertical-align: top;
        }

        .items-table tbody td.item-name { max-width: 140px; }
        .items-table tbody td.item-stylist {
            font-size: 10px;
            color: #888;
        }

        .totals-block {
            margin-top: 10px;
            border-top: 1px dashed #ccc;
            padding-top: 8px;
        }

        .totals-block table {
            width: 100%;
            border-collapse: collapse;
        }

        .totals-block td:last-child {
            text-align: right;
        }

        .totals-block tr td {
            padding: 2px 0;
            font-size: 12px;
            color: #444;
        }

        .totals-block tr.grand td {
            font-size: 16px;
            font-weight: 900;
            color: #111;
            font-family: Arial, sans-serif;
            padding-top: 6px;
            border-top: 1px solid #111;
        }

        .payment-block {
            margin-top: 10px;
            padding-top: 8px;
            border-top: 1px dashed #ccc;
        }

        .payment-block p {
            font-size: 11px;
            text-transform: uppercase;
            color: #888;
            margin-bottom: 4px;
            letter-spacing: 0.05em;
        }

        .pay-line {
            display: flex;
            justify-content: space-between;
            font-size: 12px;
            font-weight: 600;
            padding: 2px 0;
        }

        .pay-line .method { text-transform: uppercase; }

        .change-line {
            display: flex;
            justify-content: space-between;
            font-size: 12px;
            color: #444;
            margin-top: 4px;
        }

        .receipt-footer {
            text-align: center;
            margin-top: 16px;
            padding-top: 14px;
            border-top: 1px dashed #ccc;
            font-size: 11px;
            color: #666;
            line-height: 1.6;
        }

        .receipt-footer strong {
            display: block;
            font-size: 13px;
            color: #222;
            margin-top: 4px;
        }

        /* Print action bar (hidden on print) */
        .print-bar {
            max-width: 320px;
            margin: 0 auto 16px;
            display: flex;
            gap: 8px;
        }

        .print-bar button {
            flex: 1;
            padding: 10px;
            border-radius: 8px;
            cursor: pointer;
            font-size: 14px;
            font-weight: 600;
            border: none;
        }

        .btn-print {
            background: #D4A843;
            color: #111;
        }

        .btn-close-tab {
            background: #eee;
            color: #444;
        }

        @media print {
            body {
                background: #fff;
                padding: 0;
            }
            .print-bar { display: none !important; }
            .receipt {
                box-shadow: none;
                border-radius: 0;
                max-width: 100%;
            }
        }
    </style>
</head>
<body>

<div class="print-bar">
    <button class="btn-print" onclick="window.print()">🖨 Print Receipt</button>
    <button class="btn-close-tab" onclick="window.close()">✕ Close</button>
</div>

<div class="receipt">
    <!-- Header -->
    <div class="receipt-header">
        <div class="logo">VT</div>
        <h1><?php echo htmlspecialchars($rcHeader); ?></h1>
        <?php if ($bizAddress): ?>
            <p><?php echo htmlspecialchars($bizAddress); ?></p>
        <?php endif; ?>
        <?php if ($bizPhone): ?>
            <p>Tel: <?php echo htmlspecialchars($bizPhone); ?></p>
        <?php endif; ?>
    </div>

    <!-- Order meta -->
    <div class="receipt-meta">
        <table>
            <tr><td>Order #</td><td><?php echo htmlspecialchars($order['order_number']); ?></td></tr>
            <tr><td>Date</td><td><?php echo formatDateTime($order['created_at']); ?></td></tr>
            <tr><td>Cashier</td><td><?php echo htmlspecialchars($order['cashier_name'] ?? '—'); ?></td></tr>
            <?php if ($order['client_name']): ?>
                <tr><td>Client</td><td><?php echo htmlspecialchars($order['client_name']); ?></td></tr>
            <?php endif; ?>
        </table>
    </div>

    <hr class="divider">

    <!-- Items -->
    <table class="items-table">
        <thead>
            <tr>
                <th style="text-align:left;">Item</th>
                <th style="text-align:center;">Qty</th>
                <th>Total</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($items as $item): ?>
                <tr>
                    <td class="item-name">
                        <?php echo htmlspecialchars($item['item_name']); ?>
                        <?php if ($item['stylist_name']): ?>
                            <br><span class="item-stylist">by <?php echo htmlspecialchars($item['stylist_name']); ?></span>
                        <?php endif; ?>
                    </td>
                    <td style="text-align:center;"><?php echo $item['qty']; ?></td>
                    <td><?php echo formatMoney($item['line_total']); ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <!-- Totals -->
    <div class="totals-block">
        <table>
            <tr>
                <td>Subtotal</td>
                <td><?php echo formatMoney($order['subtotal']); ?></td>
            </tr>
            <?php
                $discVal  = floatval($order['discount_value']);
                $discType = $order['discount_type'];
                if ($discVal > 0):
                    if ($discType === 'percent') {
                        $discAmt = $order['subtotal'] * ($discVal / 100);
                        $discLabel = 'Discount (' . $discVal . '%)';
                    } else {
                        $discAmt   = $discVal;
                        $discLabel = 'Discount';
                    }
            ?>
                <tr>
                    <td><?php echo $discLabel; ?></td>
                    <td>- <?php echo formatMoney($discAmt); ?></td>
                </tr>
            <?php endif; ?>
            <?php if ($taxEnabled && floatval($order['tax_amount']) > 0): ?>
                <tr>
                    <td>VAT (<?php echo getSetting($db, 'tax_rate', '16'); ?>%)</td>
                    <td><?php echo formatMoney($order['tax_amount']); ?></td>
                </tr>
            <?php endif; ?>
            <?php if (floatval($order['tip_amount']) > 0): ?>
                <tr>
                    <td>Tip</td>
                    <td><?php echo formatMoney($order['tip_amount']); ?></td>
                </tr>
            <?php endif; ?>
            <tr class="grand">
                <td>TOTAL</td>
                <td><?php echo formatMoney($order['total']); ?></td>
            </tr>
        </table>
    </div>

    <!-- Payments -->
    <?php if (!empty($payments)): ?>
        <div class="payment-block">
            <p>Payment</p>
            <?php
                $amountPaid = 0;
                foreach ($payments as $p):
                    $amountPaid += floatval($p['amount']);
            ?>
                <div class="pay-line">
                    <span class="method"><?php echo htmlspecialchars($p['method']); ?></span>
                    <span><?php echo formatMoney($p['amount']); ?></span>
                </div>
                <?php if ($p['reference']): ?>
                    <div style="font-size:10px; color:#999; text-align:right; margin-bottom:2px;">
                        Ref: <?php echo htmlspecialchars($p['reference']); ?>
                    </div>
                <?php endif; ?>
            <?php endforeach; ?>
            <?php $change = $amountPaid - floatval($order['total']); ?>
            <?php if ($change > 0.01): ?>
                <div class="change-line">
                    <span>Change</span>
                    <span><?php echo formatMoney($change); ?></span>
                </div>
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <!-- Footer -->
    <div class="receipt-footer">
        <?php echo htmlspecialchars($rcFooter); ?>
        <strong>Viva Trends Salon & Spa</strong>
    </div>
</div>

<script>
    // Auto-print if ?autoprint=1 is in the URL
    if (new URLSearchParams(window.location.search).get('autoprint') === '1') {
        window.addEventListener('load', () => setTimeout(() => window.print(), 400));
    }
</script>
</body>
</html>
