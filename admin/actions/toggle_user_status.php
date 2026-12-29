<?php
require '../../config/db.php';
require '../../includes/functions.php';
header('Content-Type: application/json');

if (!isLoggedIn() || !isAdmin()) {
    echo json_encode(['status' => 'unauthorized']);
    exit;
}

$user_id = (int)($_POST['user_id'] ?? 0);
$status = $_POST['status'] ?? '';
$allowed = ['Active', 'Blocked'];

if (!in_array($status, $allowed) || $user_id <= 0) {
    echo json_encode(['status' => 'invalid']);
    exit;
}

// prevent an admin from blocking themself or other admins
$check = $conn->prepare("SELECT is_admin FROM users WHERE id = ?");
$check->bind_param("i", $user_id);
$check->execute();
$target = $check->get_result()->fetch_assoc();
if (!$target || $target['is_admin'] == 1) {
    echo json_encode(['status' => 'forbidden']);
    exit;
}

$stmt = $conn->prepare("UPDATE users SET status = ? WHERE id = ?");
$stmt->bind_param("si", $status, $user_id);
if ($stmt->execute()) {
    echo json_encode(['status' => 'ok']);
} else {
    echo json_encode(['status' => 'error']);
}
