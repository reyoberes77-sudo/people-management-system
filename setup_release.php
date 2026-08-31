<?php

require_once __DIR__ . '/database.php';

$db->exec("
    CREATE TABLE IF NOT EXISTS release_records (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        person_id INTEGER NOT NULL,
        amount REAL NOT NULL,
        date_released DATE NOT NULL,
        remarks TEXT,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (person_id) REFERENCES people(id)
    )
");

echo "Release records table created!";
?>