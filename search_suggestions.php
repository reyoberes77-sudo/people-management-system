<?php

session_start();

header('Content-Type: application/json');

if (!isset($_SESSION['admin_id'])) {
    echo json_encode([]);
    exit;
}

require_once __DIR__ . '/database.php';

$query = trim($_GET['q'] ?? '');

if ($query === '') {
    echo json_encode([]);
    exit;
}

$stmt = $db->prepare("
    SELECT
        id,
        first_name,
        middle_name,
        last_name,
        purok,
        contact_number
    FROM people
    WHERE 
        first_name LIKE :search
        OR middle_name LIKE :search
        OR last_name LIKE :search
        OR contact_number LIKE :search
        OR purok LIKE :search
    ORDER BY first_name ASC
    LIMIT 10
");

$stmt->execute([
    ':search' => '%' . $query . '%'
]);

$results = [];

while ($person = $stmt->fetch(PDO::FETCH_ASSOC)) {

    $full_name = trim(
        ($person['first_name'] ?? '') . ' ' .
        ($person['middle_name'] ?? '') . ' ' .
        ($person['last_name'] ?? '')
    );

    $results[] = [
        'id' => $person['id'],
        'full_name' => $full_name,
        'purok' => $person['purok'],
        'contact_number' => $person['contact_number']
    ];
}

echo json_encode($results);