<?php
require_once 'db.php';
header("Content-Type: application/json; charset=UTF-8");

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    $scope = $_GET['scope'] ?? 'all';
    $filter = [];

    if ($scope === 'host' && isset($_SESSION['user'])) {
        $filter = ['host_id' => $_SESSION['user']['id']];
    }

    $workshops = [];
    $workshopIds = [];

    foreach ($workshopsCollection->find($filter, ['sort' => ['_id' => -1]]) as $doc) {
        $id = (string)$doc['_id'];
        $workshopIds[] = $id;
        $count = $registrationsCollection->countDocuments(['workshop_id' => $id]);

        $workshops[] = [
            'id' => $id,
            'title' => $doc['title'],
            'category' => $doc['category'],
            'date' => $doc['date'],
            'instructor' => $doc['instructor'],
            'capacity' => (int)$doc['capacity'],
            'registered_count' => $count
        ];
    }

    $registrations = [];
    if ($scope === 'host' && isset($_SESSION['user'])) {
        $regCursor = $registrationsCollection->find(
            ['workshop_id' => ['$in' => $workshopIds]],
            ['sort' => ['_id' => -1]]
        );
        foreach ($regCursor as $reg) {
            $registrations[] = [
                'id' => (string)$reg['_id'],
                'workshop_id' => $reg['workshop_id'],
                'workshop_title' => $reg['workshop_title'],
                'participant_name' => $reg['participant_name'],
                'email' => $reg['email'],
                'phone' => $reg['phone'] ?? '',
                'status' => $reg['status'],
                'registered_at' => $reg['registered_at'] ?? ''
            ];
        }
    } elseif ($scope === 'participant' && isset($_SESSION['user'])) {
        $regCursor = $registrationsCollection->find(
            ['email' => $_SESSION['user']['email']],
            ['sort' => ['_id' => -1]]
        );
        foreach ($regCursor as $reg) {
            $registrations[] = [
                'id' => (string)$reg['_id'],
                'workshop_title' => $reg['workshop_title'],
                'status' => $reg['status'],
                'registered_at' => $reg['registered_at'] ?? ''
            ];
        }
    }

    echo json_encode(['workshops' => $workshops, 'registrations' => $registrations]);
    exit;
}

if ($method === 'POST') {
    if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'host') {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Only logged-in hosts can create workshops.']);
        exit;
    }

    $data = json_decode(file_get_contents("php://input"), true);
    if (empty($data['title']) || empty($data['category']) || empty($data['date']) || empty($data['capacity'])) {
        echo json_encode(['success' => false, 'message' => 'All workshop fields are required.']);
        exit;
    }

    $workshopsCollection->insertOne([
        'host_id' => $_SESSION['user']['id'],
        'instructor' => $_SESSION['user']['name'],
        'title' => trim($data['title']),
        'category' => trim($data['category']),
        'date' => $data['date'],
        'capacity' => (int)$data['capacity']
    ]);

    echo json_encode(['success' => true, 'message' => 'Workshop published successfully!']);
    exit;
}
?>