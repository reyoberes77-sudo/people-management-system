<?php

$dbPath = __DIR__ . '/database/database.db';

try {
    $db = new PDO('sqlite:' . $dbPath);
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Check existing columns in the people table
    $columns = $db->query("PRAGMA table_info(people)")->fetchAll(PDO::FETCH_ASSOC);

    $existingColumns = array_column($columns, 'name');

    // Add Purok column
    if (!in_array('purok', $existingColumns)) {
        $db->exec("ALTER TABLE people ADD COLUMN purok TEXT");
    }

    // Add Barangay column
    if (!in_array('barangay', $existingColumns)) {
        $db->exec("ALTER TABLE people ADD COLUMN barangay TEXT");
    }

    // Add Municipality column
    if (!in_array('municipality', $existingColumns)) {
        $db->exec("ALTER TABLE people ADD COLUMN municipality TEXT");
    }

    // Add Province column
    if (!in_array('province', $existingColumns)) {
        $db->exec("ALTER TABLE people ADD COLUMN province TEXT");
    }

      // Add Birthdate column
    if (!in_array('birthdate', $existingColumns)) {
        $db->exec("ALTER TABLE people ADD COLUMN birthdate TEXT");
    }

} catch (PDOException $e) {
    die("Database connection failed: " . $e->getMessage());
}