<?php
// Opens the database described in ../database.php and hides which version its table is at.

function db(): mysqli
{
    static $conn = null;
    if ($conn === null) {
        ob_start(); // a blank line in someone's database.php must not break redirects
        try {
            require __DIR__ . '/../database.php';
            mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
            $conn->set_charset('utf8mb4');
        } finally {
            ob_end_clean();
        }
    }
    return $conn;
}

/** The columns the table has. A legacy database lacks "format" and "details" until it is upgraded. */
function columns(): array
{
    static $columns = null;
    if ($columns === null) {
        $columns = [];
        foreach (db()->query('SHOW COLUMNS FROM system_specs') as $column) {
            $columns[] = strtolower($column['Field']);
        }
    }
    return $columns;
}

function is_upgraded(): bool
{
    return in_array('format', columns(), true) && in_array('details', columns(), true);
}

/** Runs a query with values in place of its question marks. */
function query(string $sql, array $values = [])
{
    $statement = db()->prepare($sql);
    if ($values) {
        $statement->bind_param(str_repeat('s', count($values)), ...$values);
    }
    $statement->execute();
    return $statement->get_result();
}

/** Whether a query failed because a legacy table does not know the characters in it. MySQL and MariaDB differ in how they say so. */
function is_foreign_alphabet(mysqli_sql_exception $problem): bool
{
    return in_array($problem->getCode(), [1366, 3988, 1267], true);
}

/** One table row with the same keys whatever the version of the database. */
function normal_row(array $row): array
{
    return array_change_key_case($row, CASE_LOWER) + ['format' => 'legacy', 'details' => null, 'owner' => null,
        'denomination' => null, 'device' => null, 'timestamp' => null];
}

function details_of(array $row): array
{
    $details = $row['details'] === null ? null : json_decode($row['details'], true);
    return is_array($details) ? $details : [];
}
