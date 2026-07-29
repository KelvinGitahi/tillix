-- Tillix POS — VPS Mirror Schema (MySQL / MariaDB)
-- Updated to match current SQLite schema (schema.sql)
-- Run once on your remote VPS:
--   mysql -u tillix_user -p tillix < schema_mysql_vps.sql
--
-- NOTE: This schema mirrors only the tables relevant to sync.
-- Tables that are local-only (appointments, settings, sync_log, etc.)
-- are intentionally excluded from this mirror.

-- =========================================================
-- Staff / Users
-- NOTE: pin_hash is intentionally excluded from the mirror
--       for security — PINs stay local only.
-- =========================================================
CREATE TABLE IF NOT EXISTS users (
    id INT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    phone VARCHAR(50),
    role VARCHAR(20) NOT NULL DEFAULT 'staff',
    is_active TINYINT NOT NULL DEFAULT 1,
    created_at DATETIME,
    updated_at DATETIME
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =========================================================
-- Clients
-- =========================================================
CREATE TABLE IF NOT EXISTS clients (
    id INT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    phone VARCHAR(50),
    email VARCHAR(255),
    notes TEXT,
    created_at DATETIME,
    updated_at DATETIME
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =========================================================
-- Categories
-- =========================================================
CREATE TABLE IF NOT EXISTS categories (
    id INT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    type VARCHAR(20) NOT NULL DEFAULT 'service',
    sort_order INT DEFAULT 0,
    is_active TINYINT NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =========================================================
-- Services
-- =========================================================
CREATE TABLE IF NOT EXISTS services (
    id INT PRIMARY KEY,
    category_id INT,
    name VARCHAR(255) NOT NULL,
    price DECIMAL(12,2) NOT NULL,
    is_active TINYINT NOT NULL DEFAULT 1,
    created_at DATETIME
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =========================================================
-- Suppliers
-- =========================================================
CREATE TABLE IF NOT EXISTS suppliers (
    id INT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    phone VARCHAR(50),
    email VARCHAR(255),
    address TEXT,
    notes TEXT,
    is_active TINYINT NOT NULL DEFAULT 1,
    created_at DATETIME
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =========================================================
-- Products
-- =========================================================
CREATE TABLE IF NOT EXISTS products (
    id INT PRIMARY KEY,
    category_id INT,
    supplier_id INT,
    name VARCHAR(255) NOT NULL,
    sku VARCHAR(100),
    cost_price DECIMAL(12,2) DEFAULT 0,
    sell_price DECIMAL(12,2) NOT NULL,
    stock_qty INT DEFAULT 0,
    reorder_level INT DEFAULT 0,
    is_active TINYINT NOT NULL DEFAULT 1,
    created_at DATETIME
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =========================================================
-- Stock movements
-- =========================================================
CREATE TABLE IF NOT EXISTS stock_movements (
    id INT PRIMARY KEY,
    product_id INT NOT NULL,
    type VARCHAR(20) NOT NULL,
    qty INT NOT NULL,
    reason TEXT,
    user_id INT,
    created_at DATETIME
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =========================================================
-- Orders
-- =========================================================
CREATE TABLE IF NOT EXISTS orders (
    id INT PRIMARY KEY,
    order_number VARCHAR(30) UNIQUE NOT NULL,
    client_id INT,
    user_id INT NOT NULL,
    subtotal DECIMAL(12,2) NOT NULL DEFAULT 0,
    discount_type VARCHAR(10),
    discount_value DECIMAL(12,2) DEFAULT 0,
    tax_amount DECIMAL(12,2) DEFAULT 0,
    total DECIMAL(12,2) NOT NULL DEFAULT 0,
    tip_amount DECIMAL(12,2) DEFAULT 0,
    tip_staff_id INT,
    status VARCHAR(20) NOT NULL DEFAULT 'completed',
    void_reason TEXT,
    notes TEXT,
    created_at DATETIME
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =========================================================
-- Order line items
-- =========================================================
CREATE TABLE IF NOT EXISTS order_items (
    id INT PRIMARY KEY,
    order_id INT NOT NULL,
    item_type VARCHAR(20) NOT NULL,
    item_id INT NOT NULL,
    item_name VARCHAR(255) NOT NULL,
    staff_id INT,
    qty INT NOT NULL DEFAULT 1,
    unit_price DECIMAL(12,2) NOT NULL,
    line_total DECIMAL(12,2) NOT NULL,
    notes TEXT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =========================================================
-- Payments
-- =========================================================
CREATE TABLE IF NOT EXISTS payments (
    id INT PRIMARY KEY,
    order_id INT NOT NULL,
    method VARCHAR(20) NOT NULL,
    amount DECIMAL(12,2) NOT NULL,
    reference VARCHAR(255),
    created_at DATETIME
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =========================================================
-- Expenses
-- =========================================================
CREATE TABLE IF NOT EXISTS expenses (
    id INT PRIMARY KEY,
    category VARCHAR(100) NOT NULL,
    description TEXT,
    amount DECIMAL(12,2) NOT NULL,
    payment_method VARCHAR(20),
    expense_date DATE NOT NULL,
    created_at DATETIME
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =========================================================
-- Expense categories
-- =========================================================
CREATE TABLE IF NOT EXISTS expense_categories (
    id INT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    sort_order INT DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =========================================================
-- Sync audit trail (VPS-only, tracks incoming sync batches)
-- =========================================================
CREATE TABLE IF NOT EXISTS sync_receipts (
    id INT PRIMARY KEY AUTO_INCREMENT,
    source VARCHAR(100),
    records_received INT DEFAULT 0,
    payload_from DATETIME,
    payload_to DATETIME,
    received_at DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =========================================================
-- Indexes
-- =========================================================
CREATE INDEX IF NOT EXISTS idx_orders_created    ON orders(created_at);
CREATE INDEX IF NOT EXISTS idx_orders_status     ON orders(status);
CREATE INDEX IF NOT EXISTS idx_orders_client     ON orders(client_id);
CREATE INDEX IF NOT EXISTS idx_orders_user       ON orders(user_id);
CREATE INDEX IF NOT EXISTS idx_oi_order          ON order_items(order_id);
CREATE INDEX IF NOT EXISTS idx_oi_staff         ON order_items(staff_id);
CREATE INDEX IF NOT EXISTS idx_payments_order    ON payments(order_id);
CREATE INDEX IF NOT EXISTS idx_clients_phone     ON clients(phone);
CREATE INDEX IF NOT EXISTS idx_services_category ON services(category_id);
CREATE INDEX IF NOT EXISTS idx_expenses_date     ON expenses(expense_date);
CREATE INDEX IF NOT EXISTS idx_stock_product     ON stock_movements(product_id);
CREATE INDEX IF NOT EXISTS idx_products_supplier ON products(supplier_id);