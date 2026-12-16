<?php
require_once 'db.php';
header("Content-Type: application/json; charset=UTF-8");

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'host') {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$data = json_decode(file_get_contents("php://input"), true);
if (empty($data['registration_id']) || empty($data['status'])) {
    http_response_code(400);
    echo json_encode(['success' => false]);
    exit;
}

$registrationsCollection->updateOne(
    ['_id' => new MongoDB\BSON\ObjectId($data['registration_id'])],
    ['$set' => ['status' => $data['status']]]
);

echo json_encode(['success' => true]);
?>