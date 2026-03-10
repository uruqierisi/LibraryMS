<?php
/**
 * AJAX Live Search Endpoint
 * 
 * Called by the live search in catalog and navbar
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth_helper.php';

// Must be logged in
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode([]);
    exit();
}

// Set JSON content type header
header('Content-Type: application/json');

$query = trim($_GET['q'] ?? '');

// Minimum query length
if (strlen($query) < 2) {
    echo json_encode([]);
    exit();
}

$pdo = getDB();
$stmt = $pdo->prepare(
    "SELECT b.id, b.title, a.name as author, c.name as category, b.available_copies
     FROM books b
     JOIN authors a ON b.author_id = a.id
     JOIN categories c ON b.category_id = c.id
     WHERE b.title LIKE ? OR a.name LIKE ? OR b.isbn LIKE ?
     ORDER BY b.title
     LIMIT 8"
);

$q = "%$query%";
$stmt->execute([$q, $q, $q]);
$results = $stmt->fetchAll();

echo json_encode($results);
