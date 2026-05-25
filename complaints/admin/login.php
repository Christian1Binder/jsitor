<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/functions.php';

if (is_logged_in()) {
    header("Location: dashboard.php");
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validate_csrf_token($_POST['csrf_token'] ?? '')) {
        $error = "Ungültiges CSRF-Token.";
    } else {
        $username = $_POST['username'] ?? '';
        $password = $_POST['password'] ?? '';

        $stmt = $pdo->prepare("SELECT id, username, password_hash, role FROM admin_users WHERE username = ?");
        $stmt->execute([$username]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password_hash'])) {
            login_user($user['id'], $user['username'], $user['role']);
            header("Location: dashboard.php");
            exit;
        } else {
            $error = "Ungültige Anmeldedaten.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login - BJW AWO</title>
    <link rel="stylesheet" href="../public/assets/style.css">
    <style>
        .login-container {
            max-width: 400px;
            margin: 100px auto;
        }
    </style>
</head>
<body>
    <div class="container login-container">
        <header>
            <h1>Admin Login</h1>
        </header>

        <form action="login.php" method="POST" class="card">
            <?php echo csrf_field(); ?>

            <?php if ($error): ?>
                <p style="color: var(--error-color);"><?php echo h($error); ?></p>
            <?php endif; ?>

            <div class="form-group">
                <label for="username">Benutzername</label>
                <input type="text" name="username" id="username" required autofocus>
            </div>
            <div class="form-group">
                <label for="password">Passwort</label>
                <input type="password" name="password" id="password" required>
            </div>

            <button type="submit" class="btn btn-primary" style="width: 100%;">Anmelden</button>
        </form>
    </div>
</body>
</html>
