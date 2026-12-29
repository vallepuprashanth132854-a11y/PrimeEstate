<?php
require '../config/db.php';
require '../includes/functions.php';
header('Content-Type: application/json');

if (!isLoggedIn()) {
    echo json_encode(['status' => 'unauthorized']);
    exit;
}

$image_id = (int)($_POST['image_id'] ?? 0);

// verify the image belongs to a property owned by this user (or the user is an admin)
$stmt = $conn->prepare("SELECT pi.id, pi.image, p.user_id FROM property_images pi JOIN properties p ON pi.property_id = p.id WHERE pi.id = ?");
$stmt->bind_param("i", $image_id);
$stmt->execute();
$row = $stmt->get_result()->fetch_assoc();

if (!$row) {
    echo json_encode(['status' => 'not_found']);
    exit;
}

if ($row['user_id'] != $_SESSION['user_id'] && !isAdmin()) {
    echo json_encode(['status' => 'forbidden']);
    exit;
}

$del = $conn->prepare("DELETE FROM property_images WHERE id = ?");
$del->bind_param("i", $image_id);
if ($del->execute()) {
    if (!preg_match('#^https?://#i', $row['image'])) {
        $filePath = '../assets/uploads/properties/' . $row['image'];
        if ($row['image'] !== 'default.jpg' && file_exists($filePath)) {
            @unlink($filePath);
        }
    }
    echo json_encode(['status' => 'deleted']);
} else {
    echo json_encode(['status' => 'error']);
}
