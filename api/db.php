<?php
require_once __DIR__ . '/../vendor/autoload.php';

header("Content-Type: application/json; charset=UTF-8");

// Uses Render's environment variable when hosted online, or your local string in XAMPP
$mongoUri = getenv('MONGODB_URI') ?: 'mongodb+srv://sinchana-ck-2407:YOUR_DB_PASSWORD@cluster0.xfrdaab.mongodb.net/?retryWrites=true&w=majority';

try {
    $client = new MongoDB\Client($mongoUri);
    $db = $client->workshop_tracker_db;

    $workshopsCollection = $db->workshops;
    $registrationsCollection = $db->registrations;

    // Seed 3 starter workshops automatically if the collection is empty
    if ($workshopsCollection->countDocuments() === 0) {
        $workshopsCollection->insertMany([
            [
                'title' => 'Intro to Web Development',
                'category' => 'Tech & Coding',
                'date' => '2026-12-22',
                'instructor' => 'Ananya Sharma',
                'capacity' => 25
            ],
            [
                'title' => 'Community Financial Literacy',
                'category' => 'Finance',
                'date' => '2026-12-26',
                'instructor' => 'Rahul Verma',
                'capacity' => 30
            ],
            [
                'title' => 'Urban Gardening & Composting',
                'category' => 'Sustainability',
                'date' => '2026-12-30',
                'instructor' => 'Meera Nair',
                'capacity' => 20
            ]
        ]);
    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Database connection failed: ' . $e->getMessage()]);
    exit;
}
?>