<?php
/**
 * Tillix — Database migration — creates tables and seeds initial data
 */

require_once __DIR__ . '/connection.php';
require_once __DIR__ . '/../includes/db_helpers.php';

function migrate(): void {
    $db = getDB();
    $schemaFile = __DIR__ . '/schema.sql';

    if (dbDriver() === 'mysql') {
        $schemaFile = __DIR__ . '/schema_mysql.sql';
    }

    $schema = file_get_contents($schemaFile);
    $db->exec($schema);

    seedDefaults($db);
}

function seedDefaults(PDO $db): void {
    // Check if already seeded
    $count = $db->query("SELECT COUNT(*) FROM users")->fetchColumn();
    if ($count > 0) return;
    
    // Default admin user (PIN: 1234)
    $adminPin = password_hash('1234', PASSWORD_BCRYPT);
    $db->prepare("INSERT INTO users (name, phone, role, pin_hash) VALUES (?, ?, ?, ?)")
       ->execute(['Admin', '', 'admin', $adminPin]);
    
    // Default product categories (retail-oriented)
    $categories = [
        ['General', 'product', 1],
        ['Electronics', 'product', 2],
        ['Clothing & Apparel', 'product', 3],
        ['Food & Beverage', 'product', 4],
        ['Accessories', 'product', 5],
        ['Health & Beauty', 'product', 6],
        ['Stationery', 'product', 7],
    ];
    $catStmt = $db->prepare("INSERT INTO categories (name, type, sort_order) VALUES (?, ?, ?)");
    foreach ($categories as $cat) {
        $catStmt->execute($cat);
    }
    
    // Default expense categories
    $expCats = ['Rent', 'Utilities', 'Supplies', 'Salaries', 'Inventory Purchases', 'Transport', 'Marketing', 'Other'];
    $expStmt = $db->prepare("INSERT INTO expense_categories (name, sort_order) VALUES (?, ?)");
    foreach ($expCats as $i => $name) {
        $expStmt->execute([$name, $i + 1]);
    }
    
    // Default settings
    $settings = [
        ['business_name', 'My Store'],
        ['business_address', ''],
        ['business_phone', ''],
        ['business_email', ''],
        ['receipt_header', 'My Store'],
        ['receipt_footer', 'Thank you for your purchase!'],
        ['tax_enabled', '0'],
        ['tax_rate', '16'],
        ['currency_symbol', 'KSh'],
        ['services_enabled', '0'],
    ];
    foreach ($settings as $s) {
        dbInsertIgnore($db, 'settings', ['key' => $s[0], 'value' => $s[1]]);
    }
}

// Run migration when called directly
if (php_sapi_name() === 'cli' || basename($_SERVER['SCRIPT_FILENAME'] ?? '') === 'migrate.php') {
    try {
        migrate();
        echo "Migration complete.\n";
    } catch (Exception $e) {
        echo "Migration failed: " . $e->getMessage() . "\n";
        exit(1);
    }
}
