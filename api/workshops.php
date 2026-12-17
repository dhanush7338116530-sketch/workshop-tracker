<?php
require_once 'db.php';
header('Content-Type: application/json; charset=UTF-8');

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    $scope = $_GET['scope'] ?? 'all';

    if ($scope === 'host') {
        if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'host') {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Unauthorized']);
            exit;
        }
        $hostId = $_SESSION['user']['id'];
        $workshops = [];
        $workshopIds = [];

        foreach ($workshopsCollection->find(['host_id' => $hostId], ['sort' => ['_id' => -1]]) as $ws) {
            $id = (string)$ws['_id'];
            $workshopIds[] = $id;
            $workshops[] = [
                'id' => $id,
                'title' => $ws['title'] ?? '',
                'category' => $ws['category'] ?? '',
                'date' => $ws['date'] ?? '',
                'instructor' => $ws['instructor'] ?? '',
                'capacity' => (int)($ws['capacity'] ?? 0),
                'registered_count' => (int)($ws['registered_count'] ?? 0)
            ];
        }

        $registrations = [];
        if (!empty($workshopIds)) {
            foreach ($registrationsCollection->find(['workshop_id' => ['$in' => $workshopIds]], ['sort' => ['_id' => -1]]) as $reg) {
                $registrations[] = [
                    'id' => (string)$reg['_id'],
                    'workshop_id' => $reg['workshop_id'] ?? '',
                    'workshop_title' => $reg['workshop_title'] ?? '',
                    'participant_name' => $reg['participant_name'] ?? '',
                    'email' => $reg['email'] ?? '',
                    'phone' => $reg['phone'] ?? '',
                    'status' => $reg['status'] ?? 'Registered',
                    'registered_at' => $reg['registered_at'] ?? ''
                ];
            }
        }

        echo json_encode(['success' => true, 'workshops' => $workshops, 'registrations' => $registrations]);
        exit;
    }

    if ($scope === 'participant') {
        if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'participant') {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Unauthorized']);
            exit;
        }
        $email = $_SESSION['user']['email'];
        $registrations = [];

        foreach ($registrationsCollection->find(['email' => $email], ['sort' => ['_id' => -1]]) as $reg) {
            $registrations[] = [
                'id' => (string)$reg['_id'],
                'workshop_id' => $reg['workshop_id'] ?? '',
                'workshop_title' => $reg['workshop_title'] ?? '',
                'status' => $reg['status'] ?? 'Registered',
                'registered_at' => $reg['registered_at'] ?? ''
            ];
        }

        echo json_encode(['success' => true, 'registrations' => $registrations]);
        exit;
    }

    // Public list of all workshops (scope=all)
    $workshops = [];
    foreach ($workshopsCollection->find([], ['sort' => ['_id' => -1]]) as $ws) {
        $workshops[] = [
            'id' => (string)$ws['_id'],
            'title' => $ws['title'] ?? '',
            'category' => $ws['category'] ?? '',
            'date' => $ws['date'] ?? '',
            'instructor' => $ws['instructor'] ?? '',
            'capacity' => (int)($ws['capacity'] ?? 0),
            'registered_count' => (int)($ws['registered_count'] ?? 0)
        ];
    }

    echo json_encode(['success' => true, 'workshops' => $workshops]);
    exit;
}

if ($method === 'POST') {
    if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'host') {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Please log in as a Workshop Host to publish a workshop.']);
        exit;
    }

    $data = json_decode(file_get_contents('php://input'), true);
    $title = trim($data['title'] ?? '');
    $category = trim($data['category'] ?? '');
    $date = trim($data['date'] ?? '');
    $capacity = (int)($data['capacity'] ?? 0);

    if ($title === '' || $category === '' || $date === '' || $capacity < 1) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Please fill in all workshop fields with a valid seat capacity.']);
        exit;
    }

    $workshopsCollection->insertOne([
        'host_id' => $_SESSION['user']['id'],
        'instructor' => $_SESSION['user']['name'],
        'title' => $title,
        'category' => $category,
        'date' => $date,
        'capacity' => $capacity,
        'registered_count' => 0,
        'created_at' => date('Y-m-d H:i:s')
    ]);

    echo json_encode(['success' => true, 'message' => 'Workshop published successfully!']);
    exit;
}

if ($method === 'PUT') {
    if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'host') {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Unauthorized']);
        exit;
    }

    $data = json_decode(file_get_contents('php://input'), true);
    $id = trim($data['id'] ?? '');
    $title = trim($data['title'] ?? '');
    $category = trim($data['category'] ?? '');
    $date = trim($data['date'] ?? '');
    $capacity = (int)($data['capacity'] ?? 0);

    if ($id === '' || $title === '' || $category === '' || $date === '' || $capacity < 1) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Please fill in all workshop fields with a valid seat capacity.']);
        exit;
    }

    try {
        $objectId = new MongoDB\BSON\ObjectId($id);
    } catch (Exception $e) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Invalid workshop ID.']);
        exit;
    }

    $hostId = $_SESSION['user']['id'];
    $result = $workshopsCollection->updateOne(
        ['_id' => $objectId, 'host_id' => $hostId],
        ['$set' => [
            'title' => $title,
            'category' => $category,
            'date' => $date,
            'capacity' => $capacity
        ]]
    );

    if ($result->getMatchedCount() === 0) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Workshop not found or you do not have permission to edit it.']);
        exit;
    }

    // Keep workshop_title synced in existing registrations
    $registrationsCollection->updateMany(
        ['workshop_id' => $id],
        ['$set' => ['workshop_title' => $title]]
    );

    echo json_encode(['success' => true, 'message' => 'Workshop updated successfully!']);
    exit;
}

if ($method === 'DELETE') {
    if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'host') {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Unauthorized']);
        exit;
    }

    $data = json_decode(file_get_contents('php://input'), true);
    $id = trim($data['id'] ?? $_GET['id'] ?? '');

    if ($id === '') {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Workshop ID is required.']);
        exit;
    }

    try {
        $objectId = new MongoDB\BSON\ObjectId($id);
    } catch (Exception $e) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Invalid workshop ID.']);
        exit;
    }

    $hostId = $_SESSION['user']['id'];
    $result = $workshopsCollection->deleteOne([
        '_id' => $objectId,
        'host_id' => $hostId
    ]);

    if ($result->getDeletedCount() === 0) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Workshop not found or you do not have permission to delete it.']);
        exit;
    }

    // Remove all linked participant registrations for this workshop
    $registrationsCollection->deleteMany(['workshop_id' => $id]);

    echo json_encode(['success' => true, 'message' => 'Workshop deleted successfully!']);
    exit;
}

http_response_code(405);
echo json_encode(['success' => false, 'message' => 'Method not allowed']);
?>