<?php
require_once 'db.php';
header("Content-Type: application/json; charset=UTF-8");

$data = json_decode(file_get_contents("php://input"), true);

if (empty($data['workshop_id']) || empty($data['participant_name']) || empty($data['email'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Please fill in all required fields.']);
    exit;
}

$workshopId = $data['workshop_id'];
$email = strtolower(trim($data['email']));
$name = trim($data['participant_name']);
$phone = trim($data['phone'] ?? '');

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
    echo json_encode(['success' => false, 'message' => 'Sorry, this workshop is full.']);
    exit;
}

$registeredAt = date('Y-m-d H:i:s');

$registrationsCollection->insertOne([
    'workshop_id' => $workshopId,
    'workshop_title' => $workshop['title'],
    'participant_name' => $name,
    'email' => $email,
    'phone' => $phone,
    'status' => 'Registered',
    'registered_at' => $registeredAt
]);

// Automatically push registration row to the Host's connected Excel / Google Sheet webhook
if (!empty($workshop['host_id'])) {
    $host = $usersCollection->findOne(['_id' => new MongoDB\BSON\ObjectId($workshop['host_id'])]);
    $webhookUrl = $host['sheet_webhook_url'] ?? '';

    if (!empty($webhookUrl) && filter_var($webhookUrl, FILTER_VALIDATE_URL)) {
        $sheetPayload = json_encode([
            'timestamp' => $registeredAt,
            'workshop_title' => $workshop['title'],
            'workshop_date' => $workshop['date'],
            'participant_name' => $name,
            'email' => $email,
            'phone' => $phone,
            'status' => 'Registered'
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
}

echo json_encode(['success' => true, 'message' => 'Registration confirmed! Your seat is reserved.']);
?>