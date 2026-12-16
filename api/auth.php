<?php
require_once 'db.php';
header("Content-Type: application/json; charset=UTF-8");

$action = $_GET['action'] ?? '';
$data = json_decode(file_get_contents("php://input"), true) ?? [];

if ($action === 'signup') {
    $name = trim($data['name'] ?? '');
    $email = strtolower(trim($data['email'] ?? ''));
    $password = $data['password'] ?? '';
    $role = ($data['role'] ?? 'participant') === 'host' ? 'host' : 'participant';

    if (!$name || !$email || !$password) {
        echo json_encode(['success' => false, 'message' => 'All fields are required.']);
        exit;
    }

    if ($usersCollection->findOne(['email' => $email])) {
        echo json_encode(['success' => false, 'message' => 'Email already registered. Please log in.']);
        exit;
    }

    $res = $usersCollection->insertOne([
        'name' => $name,
        'email' => $email,
        'password' => password_hash($password, PASSWORD_DEFAULT),
        'role' => $role,
        'sheet_webhook_url' => ''
    ]);

    $_SESSION['user'] = [
        'id' => (string)$res->getInsertedId(),
        'name' => $name,
        'email' => $email,
        'role' => $role
    ];

    echo json_encode(['success' => true, 'user' => $_SESSION['user']]);
    exit;
}

if ($action === 'login') {
    $email = strtolower(trim($data['email'] ?? ''));
    $password = $data['password'] ?? '';

    $user = $usersCollection->findOne(['email' => $email]);
    if (!$user || !password_verify($password, $user['password'])) {
        echo json_encode(['success' => false, 'message' => 'Invalid email or password.']);
        exit;
    }

    $_SESSION['user'] = [
        'id' => (string)$user['_id'],
        'name' => $user['name'],
        'email' => $user['email'],
        'role' => $user['role']
    ];

    echo json_encode(['success' => true, 'user' => $_SESSION['user']]);
    exit;
}

if ($action === 'me') {
    if (!isset($_SESSION['user'])) {
        echo json_encode(['logged_in' => false]);
        exit;
    }
    $userDoc = $usersCollection->findOne(['_id' => new MongoDB\BSON\ObjectId($_SESSION['user']['id'])]);
    echo json_encode([
        'logged_in' => true,
        'user' => $_SESSION['user'],
        'sheet_webhook_url' => $userDoc['sheet_webhook_url'] ?? ''
    ]);
    exit;
}

if ($action === 'save_webhook') {
    if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'host') {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Unauthorized']);
        exit;
    }
    $url = trim($data['sheet_webhook_url'] ?? '');
    $usersCollection->updateOne(
        ['_id' => new MongoDB\BSON\ObjectId($_SESSION['user']['id'])],
        ['$set' => ['sheet_webhook_url' => $url]]
    );
    echo json_encode(['success' => true, 'message' => 'Excel / Spreadsheet Webhook URL saved!']);
    exit;
}

if ($action === 'logout') {
    session_destroy();
    echo json_encode(['success' => true]);
    exit;
}
?>