<?php
/**
 * Tillix — Driver-aware database helper functions
 *
 * Abstracts SQLite vs MySQL syntax differences so API code
 * doesn't need to branch on DB_DRIVER directly.
 */

require_once __DIR__ . '/../config.php';

/**
 * Return the active DB driver name ('sqlite' or 'mysql').
 */
function dbDriver(): string {
    return DB_DRIVER;
}

/**
 * UPSERT a row: INSERT OR REPLACE (SQLite) / INSERT ... ON DUPLICATE KEY UPDATE (MySQL).
 *
 * $data is an associative array of column => value.
 * $uniqueCols is the list of columns that form the unique key (used for the UPDATE clause in MySQL).
 */
function dbUpsert(PDO $db, string $table, array $data, array $uniqueCols = []): void {
    $columns = array_keys($data);
    $placeholders = array_map(function ($col) {
        return ':' . $col;
    }, $columns);

    if (dbDriver() === 'mysql') {
        $sets = array_map(function ($col) {
            return "`$col` = VALUES(`$col`)";
        }, $columns);

        $sql = "INSERT INTO `$table` (`" . implode('`, `', $columns) . "`) VALUES (" . implode(', ', $placeholders) . ")";
        if (!empty($uniqueCols)) {
            $updateSets = array_map(function ($col) {
                return "`$col` = VALUES(`$col`)";
            }, $uniqueCols);
            $sql .= ' ON DUPLICATE KEY UPDATE ' . implode(', ', $updateSets);
        }
    } else {
        $sql = "INSERT OR REPLACE INTO `$table` (`" . implode('`, `', $columns) . "`) VALUES (" . implode(', ', $placeholders) . ")";
    }

    $stmt = $db->prepare($sql);
    $stmt->execute($data);
}

/**
 * INSERT IGNORE / INSERT OR IGNORE — silently skip duplicate-key rows.
 *
 * $data is an associative array of column => value.
 */
function dbInsertIgnore(PDO $db, string $table, array $data): void {
    $columns = array_keys($data);
    $placeholders = array_map(function ($col) {
        return ':' . $col;
    }, $columns);

    if (dbDriver() === 'mysql') {
        $sql = "INSERT IGNORE INTO `$table` (`" . implode('`, `', $columns) . "`) VALUES (" . implode(', ', $placeholders) . ")";
    } else {
        $sql = "INSERT OR IGNORE INTO `$table` (`" . implode('`, `', $columns) . "`) VALUES (" . implode(', ', $placeholders) . ")";
    }

    $stmt = $db->prepare($sql);
    $stmt->execute($data);
}

/**
 * Concatenate strings in SQL.
 *
 * Accepts an array of string fragments (either literal strings or placeholder-style expressions).
 * Returns the SQL concatenation expression.
 *
 * For SQLite: uses the || operator.
 * For MySQL: uses CONCAT() function.
 *
 * Example: dbConcat('Order ', '?') produces "CONCAT('Order ', ?)" on MySQL or "'Order ' || ?" on SQLite.
 */
function dbConcat(array $parts): string {
    if (dbDriver() === 'mysql') {
        return 'CONCAT(' . implode(', ', $parts) . ')';
    }

    return implode(' || ', $parts);
}

/**
 * Return a SQL expression for "date N days ago" relative to now.
 *
 * SQLite: DATE('now', '-N days')
 * MySQL:  CURDATE() - INTERVAL N DAY
 */
function dbDateOffset(int $days): string {
    if (dbDriver() === 'mysql') {
        return "CURDATE() - INTERVAL $days DAY";
    }

    return "DATE('now', '-$days days')";
}

/**
 * Check if a column exists in a table (driver-agnostic).
 *
 * Replaces SQLite's PRAGMA table_info($table) with MySQL's information_schema or SHOW COLUMNS.
 */
function dbColumnExists(PDO $db, string $table, string $column): bool {
    if (dbDriver() === 'mysql') {
        $stmt = $db->prepare("SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = ? AND column_name = ?");
        $stmt->execute([$table, $column]);
        return $stmt->fetchColumn() > 0;
    }

    $stmt = $db->query("PRAGMA table_info($table)");
    foreach ($stmt->fetchAll() as $col) {
        if ($col['name'] === $column) return true;
    }
    return false;
}

/**
 * Return the SQL for the current timestamp (driver-agnostic).
 * Both SQLite and MySQL support CURRENT_TIMESTAMP, but MySQL sometimes
 * prefers NOW() for non-default-value contexts. We use CURRENT_TIMESTAMP
 * which works in both.
 */
function dbNow(): string {
    return 'CURRENT_TIMESTAMP';
}

/**
 * Return the SQL for auto-incrementing primary key (for schema creation only).
 * SQLite: INTEGER PRIMARY KEY AUTOINCREMENT
 * MySQL:  INT AUTO_INCREMENT PRIMARY KEY
 */
function dbAutoIncrement(string $type = 'int'): string {
    if (dbDriver() === 'mysql') {
        return 'INT AUTO_INCREMENT PRIMARY KEY';
    }

    return 'INTEGER PRIMARY KEY AUTOINCREMENT';
}

/**
 * Return the appropriate integer type for schema creation.
 * SQLite uses INTEGER, MySQL uses INT.
 */
function dbIntType(): string {
    return dbDriver() === 'mysql' ? 'INT' : 'INTEGER';
}

/**
 * Return the appropriate varchar/nvarchar type for schema creation.
 */
function dbVarcharType(int $length = 255): string {
    return dbDriver() === 'mysql' ? "VARCHAR($length)" : "TEXT";
}

/**
 * Wrap a column reference in backticks for MySQL or double-quotes for SQLite.
 */
function dbCol(string $col): string {
    if (dbDriver() === 'mysql') {
        return '`' . str_replace('`', '``', $col) . '`';
    }

    return '"' . str_replace('"', '""', $col) . '"';
}

/**
 * Wrap a table reference in backticks for MySQL or double-quotes for SQLite.
 */
function dbTable(string $table): string {
    if (dbDriver() === 'mysql') {
        return '`' . str_replace('`', '``', $table) . '`';
    }

    return '"' . str_replace('"', '""', $table) . '"';
}

/**
 * Convert a boolean-ish value to the database-appropriate representation.
 * SQLite uses 0/1 integers, MySQL uses TINYINT(1) — both use 0/1.
 * Returns 1 or 0.
 */
function dbBool(bool $val): int {
    return $val ? 1 : 0;
}