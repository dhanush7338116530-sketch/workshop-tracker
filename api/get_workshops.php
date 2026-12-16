<?php
require_once 'db.php';

$workshops = [];
foreach ($workshopsCollection->find() as $doc) {
    $id = (string)$doc['_id'];
    $count = $registrationsCollection->countDocuments(['workshop_id' => $id]);

    $workshops[] = [
        'id' => $id,
        'title' => $doc['title'],
        'category' => $doc['category'],
        'date' => $doc['date'],
        'instructor' => $doc['instructor'],
        'capacity' => $doc['capacity'],
        'registered_count' => $count
    ];
}

$registrations = [];
foreach ($registrationsCollection->find([], ['sort' => ['_id' => -1]]) as $reg) {
    $registrations[] = [
        'id' => (string)$reg['_id'],
        'workshop_id' => $reg['workshop_id'],
        'workshop_title' => $reg['workshop_title'],
        'participant_name' => $reg['participant_name'],
        'email' => $reg['email'],
        'status' => $reg['status']
    ];
}

echo json_encode(['workshops' => $workshops, 'registrations' => $registrations]);
?>