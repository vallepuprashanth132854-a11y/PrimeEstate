<?php
require '../../config/db.php';
require '../../includes/functions.php';
header('Content-Type: application/json');

if (!isLoggedIn() || !isAdmin()) {
    echo json_encode(['status' => 'unauthorized']);
    exit;
}

$property_id = (int)($_POST['property_id'] ?? 0);
$status = $_POST['status'] ?? '';
$allowed = ['Active', 'Sold', 'Inactive'];

if (!in_array($status, $allowed) || $property_id <= 0) {
    echo json_encode(['status' => 'invalid']);
    exit;
}

$stmt = $conn->prepare("UPDATE properties SET status = ? WHERE id = ?");
$stmt->bind_param("si", $status, $property_id);
if ($stmt->execute()) {
    echo json_encode(['status' => 'ok']);
} else {
    echo json_encode(['status' => 'error']);
}
