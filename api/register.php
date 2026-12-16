<?php
require_once 'db.php';

$data = json_decode(file_get_contents("php://input"), true);

if (empty($data['workshop_id']) || empty($data['participant_name']) || empty($data['email'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'All fields are required.']);
    exit;
}

$workshopId = $data['workshop_id'];
$email = trim($data['email']);
$name = trim($data['participant_name']);

if ($registrationsCollection->findOne(['workshop_id' => $workshopId, 'email' => $email])) {
    echo json_encode(['success' => false, 'message' => 'You are already registered for this workshop.']);
    exit;
}

$workshop = $workshopsCollection->findOne(['_id' => new MongoDB\BSON\ObjectId($workshopId)]);
if (!$workshop) {
    echo json_encode(['success' => false, 'message' => 'Workshop not found.']);
    exit;
}

if ($registrationsCollection->countDocuments(['workshop_id' => $workshopId]) >= $workshop['capacity']) {
    echo json_encode(['success' => false, 'message' => 'This workshop is full.']);
    exit;
}

$registrationsCollection->insertOne([
    'workshop_id' => $workshopId,
    'workshop_title' => $workshop['title'],
    'participant_name' => $name,
    'email' => $email,
    'status' => 'Registered',
    'registered_at' => date('Y-m-d H:i:s')
]);

echo json_encode(['success' => true, 'message' => 'Registration confirmed!']);
?>