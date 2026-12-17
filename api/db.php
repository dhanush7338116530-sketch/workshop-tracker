<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../vendor/autoload.php';

$mongoUri = getenv('MONGODB_URI') ?: 'mongodb+srv://sinchana-ck-2407:YOUR_DB_PASSWORD@cluster0.xfrdaab.mongodb.net/?retryWrites=true&w=majority';

try {
    $client = new MongoDB\Client($mongoUri);
    $db = $client->workshop_tracker_db;

    $usersCollection = $db->users;
    $workshopsCollection = $db->workshops;
    $registrationsCollection = $db->registrations;
} catch (Exception $e) {
    http_response_code(500);
    header("Content-Type: application/json; charset=UTF-8");
    echo json_encode(['error' => 'Database connection failed: ' . $e->getMessage()]);
    exit;
}
?>