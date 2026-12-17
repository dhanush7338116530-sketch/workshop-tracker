<?php
session_start();
if (!isset($_SESSION['is_host']) || $_SESSION['is_host'] !== true) {
    header("Location: login.php");
    exit;
}

require 'db.php';

// Add new workshop
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_workshop'])) {
    $stmt = $pdo->prepare("INSERT INTO workshops (title, instructor, workshop_date, capacity, description) VALUES (?, ?, ?, ?, ?)");
    $stmt->execute([
        trim($_POST['title']),
        trim($_POST['instructor']),
        $_POST['workshop_date'],
        (int) $_POST['capacity'],
        trim($_POST['description'])
    ]);
    header("Location: admin.php?msg=workshop_added");
    exit;
}

// Delete workshop (and its linked registrations via ON DELETE CASCADE)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_workshop'])) {
    $stmt = $pdo->prepare("DELETE FROM workshops WHERE id = ?");
    $stmt->execute([$_POST['workshop_id']]);
    header("Location: admin.php?msg=workshop_deleted");
    exit;
}

// Update participant status
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    $stmt = $pdo->prepare("UPDATE registrations SET status = ? WHERE id = ?");
    $stmt->execute([$_POST['status'], $_POST['reg_id']]);
    header("Location: admin.php?msg=status_updated");
    exit;
}

// Fetch all workshops with enrollment count
$workshops = $pdo->query("
    SELECT w.*, COUNT(r.id) AS enrolled 
    FROM workshops w 
    LEFT JOIN registrations r ON w.id = r.workshop_id 
    GROUP BY w.id 
    ORDER BY w.workshop_date ASC
")->fetchAll(PDO::FETCH_ASSOC);

// Fetch all registrations
$registrations = $pdo->query("
    SELECT r.*, w.title AS workshop_title 
    FROM registrations r 
    JOIN workshops w ON r.workshop_id = w.id 
    ORDER BY r.registered_at DESC
")->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Organizer Tracker</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <header>
        <div class="container nav-flex">
            <h1>Community Skill Hub (Admin)</h1>
            <nav>
                <a href="index.php">Public View</a>
                <a href="admin.php" class="active">Organizer Tracker</a>
                <a href="logout.php">Logout</a>
            </nav>
        </div>
    </header>

    <main class="container">
        <?php if (isset($_GET['msg'])): ?>
            <div class="alert success">
                <?php
                    if ($_GET['msg'] === 'workshop_added') echo "Workshop added successfully!";
                    elseif ($_GET['msg'] === 'workshop_updated') echo "Workshop updated successfully!";
                    elseif ($_GET['msg'] === 'workshop_deleted') echo "Workshop deleted successfully!";
                    else echo "Participant status updated!";
                ?>
            </div>
        <?php endif; ?>

        <!-- Add Workshop Form -->
        <section class="tracker-box">
            <h2>Create New Workshop</h2>
            <form method="POST" action="admin.php" class="grid-form">
                <input type="text" name="title" placeholder="Workshop Title" required>
                <input type="text" name="instructor" placeholder="Instructor Name" required>
                <input type="date" name="workshop_date" required>
                <input type="number" name="capacity" placeholder="Max Seats" min="1" required>
                <textarea name="description" placeholder="Short description..." rows="2" required></textarea>
                <button type="submit" name="add_workshop" class="btn">Add Workshop</button>
            </form>
        </section>

        <!-- Manage Workshops Table -->
        <section class="tracker-box">
            <h2>Manage Workshops</h2>
            <?php if (count($workshops) > 0): ?>
                <table>
                    <thead>
                        <tr>
                            <th>Title</th>
                            <th>Instructor</th>
                            <th>Date</th>
                            <th>Enrolled</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($workshops as $w): ?>
                            <tr>
                                <td><?= htmlspecialchars($w['title']) ?></td>
                                <td><?= htmlspecialchars($w['instructor']) ?></td>
                                <td><?= htmlspecialchars($w['workshop_date']) ?></td>
                                <td><?= $w['enrolled'] ?> / <?= $w['capacity'] ?></td>
                                <td>
                                    <div class="action-group">
                                        <a href="edit_workshop.php?id=<?= $w['id'] ?>" class="btn small">Edit</a>
                                        <form method="POST" action="admin.php" onsubmit="return confirm('Delete this workshop and all its registrations?');">
                                            <input type="hidden" name="workshop_id" value="<?= $w['id'] ?>">
                                            <button type="submit" name="delete_workshop" class="btn danger small">Delete</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <p class="muted">No workshops created yet.</p>
            <?php endif; ?>
        </section>

        <!-- Participant Attendance & Completion Tracker -->
        <section class="tracker-box">
            <h2>Participant Attendance & Skill Completion Tracker</h2>
            <table>
                <thead>
                    <tr>
                        <th>Participant</th>
                        <th>Contact</th>
                        <th>Workshop</th>
                        <th>Current Status</th>
                        <th>Update Progress</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($registrations as $r): ?>
                        <tr>
                            <td><?= htmlspecialchars($r['participant_name']) ?></td>
                            <td><?= htmlspecialchars($r['email']) ?><br><small><?= htmlspecialchars($r['phone']) ?></small></td>
                            <td><?= htmlspecialchars($r['workshop_title']) ?></td>
                            <td><span class="badge <?= strtolower($r['status']) ?>"><?= $r['status'] ?></span></td>
                            <td>
                                <form method="POST" action="admin.php" class="inline-form">
                                    <input type="hidden" name="reg_id" value="<?= $r['id'] ?>">
                                    <select name="status">
                                        <option value="Registered" <?= $r['status'] == 'Registered' ? 'selected' : '' ?>>Registered</option>
                                        <option value="Attended" <?= $r['status'] == 'Attended' ? 'selected' : '' ?>>Attended</option>
                                        <option value="Completed" <?= $r['status'] == 'Completed' ? 'selected' : '' ?>>Completed</option>
                                    </select>
                                    <button type="submit" name="update_status" class="btn small">Save</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </section>
    </main>
</body>
</html>