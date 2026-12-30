<?php
// Saves your current categories and products (with photo paths) to database/demo-seed.sql.
// Run in the terminal:  C:\xampp\php\php.exe database\make-demo-seed.php
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Run this from the terminal.');
}
require __DIR__ . '/../includes/db.php';

$sql = "USE technest;\n";
foreach (['categories', 'products'] as $table) {
    foreach ($pdo->query("SELECT * FROM $table ORDER BY id") as $row) {
        $values = array_map(fn($v) => $v === null ? 'NULL' : $pdo->quote((string) $v), array_values($row));
        $sql .= "INSERT INTO $table (" . implode(', ', array_keys($row)) . ') VALUES (' . implode(', ', $values) . ");\n";
    }
}
file_put_contents(__DIR__ . '/demo-seed.sql', $sql);
echo "Saved database/demo-seed.sql\n";
