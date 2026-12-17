<?php
session_start();
if (!isset($_SESSION['is_host']) || $_SESSION['is_host'] !== true) {
    header("Location: login.php");
    exit;
}

require 'db.php';

$id = $_GET['id'] ?? $_POST['workshop_id'] ?? null;
if (!$id) {
    header("Location: admin.php");
    exit;
}

// Fetch existing workshop
$stmt = $pdo->prepare("SELECT * FROM workshops WHERE id = ?");
$stmt->execute([$id]);
$workshop = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$workshop) {
    die("Workshop not found.");
}

// Handle update submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_workshop'])) {
    $update = $pdo->prepare("
        UPDATE workshops 
        SET title = ?, instructor = ?, workshop_date = ?, capacity = ?, description = ? 
        WHERE id = ?
    ");
    $update->execute([
        trim($_POST['title']),
        trim($_POST['instructor']),
        $_POST['workshop_date'],
        (int) $_POST['capacity'],
        trim($_POST['description']),
        $id
    ]);
    header("Location: admin.php?msg=workshop_updated");
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Edit Workshop - Community Skill Hub</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <header>
        <div class="container nav-flex">
            <h1>Community Skill Hub (Admin)</h1>
            <nav>
                <a href="admin.php">Back to Tracker</a>
                <a href="logout.php">Logout</a>
            </nav>
        </div>
    </header>

    <main class="container">
        <div class="form-card">
            <h2>Edit Workshop</h2>
            <form method="POST" action="edit_workshop.php">
                <input type="hidden" name="workshop_id" value="<?= $workshop['id'] ?>">

                <label>Workshop Title</label>
                <input type="text" name="title" value="<?= htmlspecialchars($workshop['title']) ?>" required>

                <label>Instructor Name</label>
                <input type="text" name="instructor" value="<?= htmlspecialchars($workshop['instructor']) ?>" required>

                <label>Workshop Date</label>
                <input type="date" name="workshop_date" value="<?= htmlspecialchars($workshop['workshop_date']) ?>" required>

                <label>Max Seats</label>
                <input type="number" name="capacity" min="1" value="<?= htmlspecialchars($workshop['capacity']) ?>" required>

                <label>Description</label>
                <textarea name="description" rows="3" required><?= htmlspecialchars($workshop['description']) ?></textarea>

                <div class="action-group" style="margin-top: 16px;">
                    <button type="submit" name="update_workshop" class="btn">Save Changes</button>
                    <a href="admin.php" class="btn secondary">Cancel</a>
                </div>
            </form>
        </div>
    </main>
</body>
</html>