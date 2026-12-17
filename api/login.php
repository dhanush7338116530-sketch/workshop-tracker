<?php
session_start();

// Already logged in? Go straight to admin dashboard
if (isset($_SESSION['is_host']) && $_SESSION['is_host'] === true) {
    header("Location: admin.php");
    exit;
}

// Host credentials (default: admin / admin123)
$host_username = 'admin';
$host_password_hash = password_hash('admin123', PASSWORD_DEFAULT);

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username === $host_username && password_verify($password, $host_password_hash)) {
        session_regenerate_id(true);
        $_SESSION['is_host'] = true;
        $_SESSION['host_user'] = $username;
        header("Location: admin.php");
        exit;
    } else {
        $error = "Invalid username or password.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Host Login - Community Skill Hub</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <header>
        <div class="container nav-flex">
            <h1>Community Skill Hub</h1>
            <nav>
                <a href="index.php">Public View</a>
                <a href="login.php" class="active">Host Login</a>
            </nav>
        </div>
    </header>

    <main class="container">
        <div class="form-card">
            <h2>Organizer Login</h2>
            <p class="meta">Sign in to manage workshops and track participant progress.</p>

            <?php if ($error): ?>
                <div class="alert error"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <form method="POST" action="login.php">
                <label>Username</label>
                <input type="text" name="username" required autofocus>

                <label>Password</label>
                <input type="password" name="password" required>

                <button type="submit" class="btn full-width">Login</button>
            </form>
        </div>
    </main>
</body>
</html>