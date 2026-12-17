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
    echo json_encode(['success' => false, 'message' => 'Missing parameters.']);
    exit;
}

$regId = new MongoDB\BSON\ObjectId($data['registration_id']);
$newStatus = trim($data['status']);

// Fetch the registration first so we have workshop_title and email
$registration = $registrationsCollection->findOne(['_id' => $regId]);
if (!$registration) {
    http_response_code(404);
    echo json_encode(['success' => false, 'message' => 'Registration not found.']);
    exit;
}

// 1. Update status in MongoDB
$registrationsCollection->updateOne(
    ['_id' => $regId],
    ['$set' => ['status' => $newStatus]]
);

// 2. Push the status update to the logged-in Host's Google Sheet webhook
$host = $usersCollection->findOne(['_id' => new MongoDB\BSON\ObjectId($_SESSION['user']['id'])]);
$webhookUrl = $host['sheet_webhook_url'] ?? '';

if (!empty($webhookUrl) && filter_var($webhookUrl, FILTER_VALIDATE_URL)) {
    $sheetPayload = json_encode([
        'action' => 'update_status',
        'workshop_title' => $registration['workshop_title'] ?? '',
        'email' => $registration['email'] ?? '',
        'status' => $newStatus
    ]);

    $ch = curl_init($webhookUrl);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $sheetPayload);
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 5);
    curl_exec($ch);
    curl_close($ch);
}

echo json_encode(['success' => true]);
?>