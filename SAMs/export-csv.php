<?php
require_once 'db-connect.php';
session_start();

if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin') {
    exit('Unauthorized access.');
}

// filename with timestamp
$filename = "inventory_export_" . date('Y-m-d_H-i-s') . ".csv";

// set headers for browser to download
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');

// open output stream
$output = fopen('php://output', 'w');

// column headers
fputcsv($output, [
    'ID', 
    'Item Name', 
    'Type', 
    'Quantity', 
    'Reserved', 
    'Damaged', 
    'Maintenance', 
    'Borrowed', 
    'Location', 
    'Added At'
]);

// fetch inventory
$stmt = $pdo->query("SELECT * FROM inventory ORDER BY id ASC");
while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    fputcsv($output, [
        $row['id'],
        $row['item_name'],
        $row['item_type'],
        $row['quantity'],
        $row['reserved_count'],
        $row['damaged'],
        $row['maintenance'],
        $row['borrowed'],
        $row['location'],
        $row['added_at']
    ]);
}

fclose($output);
exit;
