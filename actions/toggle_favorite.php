<?php
require '../config/db.php';
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['status' => 'login_required']);
    exit;
}

$user_id = $_SESSION['user_id'];
$property_id = (int)($_POST['property_id'] ?? 0);

$stmt = $conn->prepare("SELECT id FROM favorites WHERE user_id = ? AND property_id = ?");
$stmt->bind_param("ii", $user_id, $property_id);
$stmt->execute();
$existing = $stmt->get_result()->fetch_assoc();

if ($existing) {
    $del = $conn->prepare("DELETE FROM favorites WHERE id = ?");
    $del->bind_param("i", $existing['id']);
    $del->execute();
    echo json_encode(['status' => 'removed']);
} else {
    $ins = $conn->prepare("INSERT INTO favorites (user_id, property_id) VALUES (?, ?)");
    $ins->bind_param("ii", $user_id, $property_id);
    $ins->execute();
    echo json_encode(['status' => 'added']);
}
