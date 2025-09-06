<?php
// api/total_items.php

header('Content-Type: application/json; charset=utf-8');
require __DIR__ . '/../db.php';  // adjust path to your DB connection

try {
    $stmt = $db->query("SELECT total_items FROM vw_total_items");
    $row  = $stmt->fetch(PDO::FETCH_ASSOC);
    echo json_encode([
        'total_items' => (int)($row['total_items'] ?? 0)
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Database error']);
}