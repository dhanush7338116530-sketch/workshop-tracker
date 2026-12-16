<?php
require_once 'db.php';

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'host') {
    die("Unauthorized access. Please log in as a Workshop Host.");
}

$hostId = $_SESSION['user']['id'];
$workshopIds = [];
foreach ($workshopsCollection->find(['host_id' => $hostId]) as $ws) {
    $workshopIds[] = (string)$ws['_id'];
}

$filename = "Workshop_Registrations_" . date('Y-m-d') . ".xls";
header("Content-Type: application/vnd.ms-excel");
header("Content-Disposition: attachment; filename=\"$filename\"");

echo "Workshop Title\tParticipant Name\tEmail\tPhone\tStatus\tRegistered At\n";

$cursor = $registrationsCollection->find(
    ['workshop_id' => ['$in' => $workshopIds]],
    ['sort' => ['_id' => -1]]
);

foreach ($cursor as $row) {
    echo ($row['workshop_title'] ?? '') . "\t"
       . ($row['participant_name'] ?? '') . "\t"
       . ($row['email'] ?? '') . "\t"
       . ($row['phone'] ?? '') . "\t"
       . ($row['status'] ?? '') . "\t"
       . ($row['registered_at'] ?? '') . "\n";
}
exit;
?>