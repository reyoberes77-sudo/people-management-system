<?php

require_once __DIR__ . '/database.php';

$db->exec("
    CREATE TABLE IF NOT EXISTS admins (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        username TEXT NOT NULL UNIQUE,
        password TEXT NOT NULL
    )
");

$password = password_hash('admin123', PASSWORD_DEFAULT);

$stmt = $db->prepare("
    INSERT OR IGNORE INTO admins (username, password)
    VALUES ('admin', :password)
");

$stmt->execute([
    ':password' => $password
]);

echo "Admin account created!";