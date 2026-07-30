<?php
/**
 * Tillix — Database Seeder for Mobile & Electronics Demo
 */

require_once __DIR__ . '/connection.php';
require_once __DIR__ . '/../includes/db_helpers.php';

function seedDemoData(): void {
    $db = getDB();

    // Reset tables for fresh demo data
    $db->exec("DELETE FROM stock_movements");
    $db->exec("DELETE FROM order_items");
    $db->exec("DELETE FROM payments");
    $db->exec("DELETE FROM orders");
    $db->exec("DELETE FROM products");
    $db->exec("DELETE FROM services");
    $db->exec("DELETE FROM suppliers");
    $db->exec("DELETE FROM categories");
    $db->exec("DELETE FROM clients");
    $db->exec("DELETE FROM users WHERE role != 'admin'");
    $db->exec("DELETE FROM settings");

    // Default settings
    $settings = [
        ['business_name', 'TechHub Mobile & Electronics'],
        ['business_address', 'Kimathi Street, Nairobi CBD'],
        ['business_phone', '+254 712 345 678'],
        ['business_email', 'sales@techhub.co.ke'],
        ['receipt_header', 'TECHHUB MOBILE & ELECTRONICS'],
        ['receipt_footer', 'Thank you for shopping with TechHub! Warranty valid with receipt.'],
        ['tax_enabled', '1'],
        ['tax_rate', '16'],
        ['currency_symbol', 'KSh'],
        ['services_enabled', '1'],
    ];
    foreach ($settings as $s) {
        dbUpsert($db, 'settings', ['key' => $s[0], 'value' => $s[1]], ['key']);
    }

    // Categories
    $categories = [
        ['Smartphones', 'product', 1],
        ['Audio & Accessories', 'product', 2],
        ['Charging & Cables', 'product', 3],
        ['Laptops & Computers', 'product', 4],
        ['Storage & Memory', 'product', 5],
        ['Repair & Tech Services', 'service', 6],
    ];
    $catStmt = $db->prepare("INSERT INTO categories (name, type, sort_order) VALUES (?, ?, ?)");
    $catIds = [];
    foreach ($categories as $cat) {
        $catStmt->execute($cat);
        $catIds[$cat[0]] = $db->lastInsertId();
    }

    // Suppliers
    $suppliers = [
        ['Anker Official Kenya', '0700111222', 'supply@anker.co.ke', 'Industrial Area, Block B'],
        ['Samsung East Africa Distributor', '0722333444', 'orders@samsungdist.co.ke', 'Mombasa Road'],
        ['Apple Authorized Dealer Hub', '0733555666', 'b2b@applehub.co.ke', 'Westlands, Nairobi'],
        ['Baseus Direct Accessories', '0788777888', 'info@baseus.ke', 'Luthuli Avenue'],
    ];
    $supStmt = $db->prepare("INSERT INTO suppliers (name, phone, email, address) VALUES (?, ?, ?, ?)");
    $supIds = [];
    foreach ($suppliers as $s) {
        $supStmt->execute($s);
        $supIds[$s[0]] = $db->lastInsertId();
    }

    // Products
    $products = [
        [$catIds['Smartphones'], $supIds['Samsung East Africa Distributor'], 'Samsung Galaxy S24 Ultra 512GB', 'SM-S928B', 155000, 185000, 8, 3],
        [$catIds['Smartphones'], $supIds['Apple Authorized Dealer Hub'], 'iPhone 15 Pro Max 256GB Natural Titanium', 'AP-IP15PM-256', 180000, 215000, 6, 2],
        [$catIds['Smartphones'], $supIds['Samsung East Africa Distributor'], 'Samsung Galaxy A55 5G 256GB', 'SM-A556B', 42000, 51999, 14, 5],
        [$catIds['Smartphones'], $supIds['Baseus Direct Accessories'], 'Redmi Note 13 Pro+ 5G 512GB', 'XI-RN13P-512', 45000, 54999, 12, 4],
        
        [$catIds['Audio & Accessories'], $supIds['Apple Authorized Dealer Hub'], 'AirPods Pro (2nd Gen) USB-C', 'AP-AIRPODSPRO2', 31000, 38500, 15, 5],
        [$catIds['Audio & Accessories'], $supIds['Anker Official Kenya'], 'Anker Soundcore Life Q30 ANC Headphones', 'ANK-A3028', 9500, 12999, 20, 5],
        [$catIds['Audio & Accessories'], $supIds['Baseus Direct Accessories'], 'JBL Flip 6 Portable Bluetooth Speaker', 'JBL-FLIP6-BLK', 13500, 16999, 9, 3],
        
        [$catIds['Charging & Cables'], $supIds['Anker Official Kenya'], 'Anker 737 Power Bank (PowerCore 24K 140W)', 'ANK-A1289', 16000, 21500, 10, 3],
        [$catIds['Charging & Cables'], $supIds['Anker Official Kenya'], 'Anker 65W GaN Fast Charger 3-Port', 'ANK-A2668', 5200, 6999, 25, 8],
        [$catIds['Charging & Cables'], $supIds['Baseus Direct Accessories'], 'Baseus 100W USB-C to USB-C Cable 2m', 'BAS-100W-2M', 1200, 1999, 45, 10],
        [$catIds['Charging & Cables'], $supIds['Apple Authorized Dealer Hub'], 'Apple 20W USB-C Power Adapter', 'AP-20W-ADP', 3200, 4500, 30, 8],
        
        [$catIds['Laptops & Computers'], $supIds['Apple Authorized Dealer Hub'], 'MacBook Pro 14" M3 Chip 16GB 512GB', 'AP-MBP14-M3', 225000, 265000, 4, 2],
        [$catIds['Laptops & Computers'], $supIds['Samsung East Africa Distributor'], 'Lenovo ThinkPad E16 Gen 1 i7 16GB 512GB', 'LN-E16-I7', 95000, 118000, 7, 3],
        
        [$catIds['Storage & Memory'], $supIds['Samsung East Africa Distributor'], 'Samsung T7 Shield 1TB Portable SSD', 'MU-PE1T0S', 14500, 18999, 16, 5],
        [$catIds['Storage & Memory'], $supIds['Baseus Direct Accessories'], 'SanDisk Extreme Pro 128GB MicroSDXC', 'SD-SQXCD-128G', 2800, 3999, 35, 10],
    ];

    $prodStmt = $db->prepare("INSERT INTO products (category_id, supplier_id, name, sku, cost_price, sell_price, stock_qty, reorder_level) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
    foreach ($products as $p) {
        $prodStmt->execute($p);
    }

    // Services
    $services = [
        [$catIds['Repair & Tech Services'], 'iPhone Screen Replacement (OLED OEM)', 12500],
        [$catIds['Repair & Tech Services'], 'Samsung Curved Display Glass Change', 14000],
        [$catIds['Repair & Tech Services'], 'Smartphone Battery Replacement', 3500],
        [$catIds['Repair & Tech Services'], 'Type-C Charging Port Soldering & Repair', 2500],
        [$catIds['Repair & Tech Services'], 'Laptop OS Installation & Firmware Flash', 2000],
        [$catIds['Repair & Tech Services'], 'Full Hydrogel Screen Protector Installation', 1500],
    ];
    $svcStmt = $db->prepare("INSERT INTO services (category_id, name, price) VALUES (?, ?, ?)");
    foreach ($services as $svc) {
        $svcStmt->execute($svc);
    }

    // Staff
    $staff = [
        ['Kevin Ochieng', '0711222333', 'cashier', password_hash('2222', PASSWORD_BCRYPT)],
        ['Grace Wanjiku', '0722444555', 'staff', password_hash('3333', PASSWORD_BCRYPT)],
        ['Brian Kiprop', '0733666777', 'staff', password_hash('4444', PASSWORD_BCRYPT)],
    ];
    $staffStmt = $db->prepare("INSERT INTO users (name, phone, role, pin_hash) VALUES (?, ?, ?, ?)");
    foreach ($staff as $st) {
        $staffStmt->execute($st);
    }

    // Clients
    $clients = [
        ['David Mutua', '0712987654', 'david.mutua@gmail.com', 'VIP Customer - Corporate Account'],
        ['Anita Nduta', '0723876543', 'anita.n@outlook.com', 'Regular accessory buyer'],
        ['Peter Otieno', '0734765432', 'potieno@techcorp.co.ke', 'Laptops & bulk buyer'],
        ['Mercy Chebet', '0799112233', '', 'Prefers Samsung products'],
    ];
    $cliStmt = $db->prepare("INSERT INTO clients (name, phone, email, notes) VALUES (?, ?, ?, ?)");
    $cliIds = [];
    foreach ($clients as $c) {
        $cliStmt->execute($c);
        $cliIds[] = $db->lastInsertId();
    }

    // Get staff & item IDs for creating realistic transactions
    $staffIds = $db->query("SELECT id FROM users")->fetchAll(PDO::FETCH_COLUMN);
    $allProducts = $db->query("SELECT id, name, sell_price FROM products")->fetchAll();
    $allServices = $db->query("SELECT id, name, price FROM services")->fetchAll();

    // Generate transactions over the past 7 days
    $orderCounter = 1001;
    for ($daysAgo = 6; $daysAgo >= 0; $daysAgo--) {
        $numOrders = rand(3, 7);
        $dateStr = date('Y-m-d H:i:s', strtotime("-$daysAgo days + " . rand(9, 18) . " hours"));

        for ($i = 0; $i < $numOrders; $i++) {
            $orderNum = 'TLX-' . $orderCounter++;
            $clientId = (rand(0, 1) === 1 && !empty($cliIds)) ? $cliIds[array_rand($cliIds)] : null;
            $userId = $staffIds[array_rand($staffIds)];
            $payMethod = ['mpesa', 'cash', 'card'][rand(0, 2)];

            // Pick 1-3 items
            $lineItems = [];
            $subtotal = 0;
            $itemCount = rand(1, 3);
            for ($k = 0; $k < $itemCount; $k++) {
                $isProduct = rand(0, 4) > 0; // 80% products, 20% services
                if ($isProduct && !empty($allProducts)) {
                    $p = $allProducts[array_rand($allProducts)];
                    $qty = rand(1, 2);
                    $lineTotal = $p['sell_price'] * $qty;
                    $subtotal += $lineTotal;
                    $lineItems[] = ['type' => 'product', 'id' => $p['id'], 'name' => $p['name'], 'price' => $p['sell_price'], 'qty' => $qty, 'total' => $lineTotal];
                } else if (!empty($allServices)) {
                    $s = $allServices[array_rand($allServices)];
                    $qty = 1;
                    $lineTotal = $s['price'] * $qty;
                    $subtotal += $lineTotal;
                    $lineItems[] = ['type' => 'service', 'id' => $s['id'], 'name' => $s['name'], 'price' => $s['price'], 'qty' => $qty, 'total' => $lineTotal];
                }
            }

            if ($subtotal == 0) continue;

            $taxAmount = round($subtotal * 0.16, 2);
            $total = $subtotal + $taxAmount;

            // Insert order
            $orderStmt = $db->prepare("INSERT INTO orders (order_number, client_id, user_id, subtotal, tax_amount, total, status, created_at) VALUES (?, ?, ?, ?, ?, ?, 'completed', ?)");
            $orderStmt->execute([$orderNum, $clientId, $userId, $subtotal, $taxAmount, $total, $dateStr]);
            $orderId = $db->lastInsertId();

            // Insert line items
            $itemStmt = $db->prepare("INSERT INTO order_items (order_id, item_type, item_id, item_name, staff_id, qty, unit_price, line_total) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
            foreach ($lineItems as $item) {
                $itemStmt->execute([$orderId, $item['type'], $item['id'], $item['name'], $userId, $item['qty'], $item['price'], $item['total']]);
            }

            // Insert payment
            $ref = ($payMethod === 'mpesa') ? 'QFE' . rand(100000, 999999) : '';
            $payStmt = $db->prepare("INSERT INTO payments (order_id, method, amount, reference, created_at) VALUES (?, ?, ?, ?, ?)");
            $payStmt->execute([$orderId, $payMethod, $total, $ref, $dateStr]);
        }
    }

    echo "Demo data and transactions successfully seeded!\n";
}

seedDemoData();
