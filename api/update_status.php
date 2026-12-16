<?php
require_once 'db.php';

$data = json_decode(file_get_contents("php://input"), true);

if (empty($data['registration_id']) || empty($data['status'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Missing parameters.']);
    exit;
}

$registrationsCollection->updateOne(
    ['_id' => new MongoDB\BSON\ObjectId($data['registration_id'])],
    ['$set' => ['status' => $data['status']]]
);

echo json_encode(['success' => true]);
?>