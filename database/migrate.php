<?php
/**
 * Database migration — creates tables and seeds initial data
 */

require_once __DIR__ . '/connection.php';

function migrate(): void {
    $db = getDB();
    
    // Run schema
    $schema = file_get_contents(__DIR__ . '/schema.sql');
    $db->exec($schema);
    
    // Seed default data if tables are empty
    seedDefaults($db);
}

function seedDefaults(PDO $db): void {
    // Check if already seeded
    $count = $db->query("SELECT COUNT(*) FROM users")->fetchColumn();
    if ($count > 0) return;
    
    // Default admin user (PIN: 1234)
    $adminPin = password_hash('1234', PASSWORD_BCRYPT);
    $db->prepare("INSERT INTO users (name, phone, role, pin_hash) VALUES (?, ?, ?, ?)")
       ->execute(['Admin', '+254704761390', 'admin', $adminPin]);
    
    // Default service categories
    $categories = [
        ['Hair Services', 'service', 1],
        ['Beauty & Makeup', 'service', 2],
        ['Nails', 'service', 3],
        ['Spa', 'service', 4],
        ['Other Services', 'service', 5],
        ['Drinks', 'product', 6],
        ['Products', 'product', 7],
    ];
    $catStmt = $db->prepare("INSERT INTO categories (name, type, sort_order) VALUES (?, ?, ?)");
    foreach ($categories as $cat) {
        $catStmt->execute($cat);
    }
    
    // Sample services (Hair)
    $hairId = $db->query("SELECT id FROM categories WHERE name = 'Hair Services'")->fetchColumn();
    $hairServices = [
        ['Cornrows Updo', 1970],
        ['Cornrow Knotless', 1970],
        ['Stitchlines', 1970],
        ['Stitchlines and Braids', 1970],
        ['Knotless Braids (Big)', 1470],
        ['Knotless Braids (Medium)', 1770],
        ['Knotless Braids (Small)', 1950],
        ['Normal Braids (Big)', 1470],
        ['Normal Braids (Medium)', 1770],
        ['Normal Braids (Small)', 1970],
        ['Double Weaving', 2500],
        ['Leave-in Plaiting', 2500],
        ['Undo', 400],
    ];
    $svcStmt = $db->prepare("INSERT INTO services (category_id, name, price) VALUES (?, ?, ?)");
    foreach ($hairServices as $svc) {
        $svcStmt->execute([$hairId, $svc[0], $svc[1]]);
    }
    
    // Sample services (Beauty)
    $beautyId = $db->query("SELECT id FROM categories WHERE name = 'Beauty & Makeup'")->fetchColumn();
    $beautyServices = [
        ['Basic Makeup', 2000],
        ['Bridal Makeup', 5000],
        ['Ear Piercing', 500],
    ];
    foreach ($beautyServices as $svc) {
        $svcStmt->execute([$beautyId, $svc[0], $svc[1]]);
    }
    
    // Sample services (Nails)
    $nailsId = $db->query("SELECT id FROM categories WHERE name = 'Nails'")->fetchColumn();
    $nailServices = [
        ['Manicure', 800],
        ['Pedicure', 1000],
        ['Gel Nails', 1500],
        ['Nail Art', 2000],
    ];
    foreach ($nailServices as $svc) {
        $svcStmt->execute([$nailsId, $svc[0], $svc[1]]);
    }
    
    // Default expense categories
    $expCats = ['Rent', 'Utilities', 'Supplies', 'Salaries', 'Consumables', 'Transport', 'Other'];
    $expStmt = $db->prepare("INSERT INTO expense_categories (name, sort_order) VALUES (?, ?)");
    foreach ($expCats as $i => $name) {
        $expStmt->execute([$name, $i + 1]);
    }
    
    // Default settings
    $settings = [
        ['business_name', 'Viva Trends Salon & Spa'],
        ['business_address', '3rd Floor, Standard Building, Kenyatta Avenue, Nairobi'],
        ['business_phone', '+254 704 761 390'],
        ['business_email', 'vivatrendskenya@gmail.com'],
        ['receipt_header', 'Viva Trends Salon & Spa'],
        ['receipt_footer', 'Thank you for choosing Viva Trends!'],
        ['tax_enabled', '0'],
        ['tax_rate', '16'],
        ['currency_symbol', 'KSh'],
    ];
    $setStmt = $db->prepare("INSERT OR IGNORE INTO settings (key, value) VALUES (?, ?)");
    foreach ($settings as $s) {
        $setStmt->execute($s);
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
