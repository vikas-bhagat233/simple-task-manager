<?php
require_once "config.php";

$message = "";

// Flash messages
$error = $_SESSION['error'] ?? null;
$success = $_SESSION['success'] ?? null;
unset($_SESSION['error'], $_SESSION['success']);

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $email    = trim($_POST["email"] ?? "");
    $password = $_POST["password"] ?? "";

    if ($email === "" || $password === "") {
        $message = "Email and password are required.";
    } else {
        // Authenticate against DB if available
        try {
            if (isset($conn) && $conn instanceof mysqli) {
                // Detect password column name
                $pwdCol = null;
                $candidateCols = ['password', 'pass', 'password_hash', 'pwd', 'hashed_password'];
                if ($res = $conn->query('SHOW COLUMNS FROM users')) {
                    while ($row = $res->fetch_assoc()) {
                        $col = strtolower($row['Field'] ?? '');
                        if (in_array($col, $candidateCols, true)) { $pwdCol = $row['Field']; break; }
                    }
                    $res->free();
                }
                if ($pwdCol === null) {
                    // Fallback: assume 'password' and handle query error
                    $pwdCol = 'password';
                }

                $sql = "SELECT id, name, email, `" . $conn->real_escape_string($pwdCol) . "` AS pwd FROM users WHERE email = ? LIMIT 1";
                $stmt = $conn->prepare($sql);
                if ($stmt) {
                    $stmt->bind_param("s", $email);
                    $stmt->execute();
                    $result = $stmt->get_result();
                    $user = $result ? $result->fetch_assoc() : null;
                    $stmt->close();

                    if ($user && isset($user['pwd']) && password_verify($password, $user['pwd'])) {
                        $_SESSION['user_id'] = (int)$user['id'];
                        $_SESSION['user_name'] = $user['name'] ?: 'User';
                        $_SESSION['success'] = 'Logged in successfully.';
                        header('Location: dashboard.php');
                        exit;
                    } else {
                        $message = 'Invalid email or password.';
                    }
                } else {
                    $message = 'Unable to prepare login query.';
                }
            } else {
                // Fallback: no DB connection available
                $message = 'Database connection not available.';
            }
        } catch (Throwable $e) {
            $message = 'Login error: ' . htmlspecialchars($e->getMessage());
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login</title>
    <link rel="stylesheet" href="styles.css">
</head>
<body class="app">
    <main class="center">
        <section class="card">
            <header class="card-header">
                <div class="title">Welcome back</div>
            </header>
            <p class="subtitle">Sign in to continue to your dashboard.</p>

            <?php if (!empty($error)): ?>
                <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>
            <?php if (!empty($success)): ?>
                <div class="alert alert-success" id="flash-success"><?= htmlspecialchars($success) ?></div>
            <?php endif; ?>
            <?php if (!empty($message)): ?>
                <div class="alert"><?= htmlspecialchars($message) ?></div>
            <?php endif; ?>

            <form method="post" action="login.php" autocomplete="on">
                <div class="form-group">
                    <label class="label" for="email">Email</label>
                    <input class="input" type="email" id="email" name="email" placeholder="you@example.com" required>
                </div>
                <div class="form-group">
                    <label class="label" for="password">Password</label>
                    <input class="input" type="password" id="password" name="password" placeholder="Enter your password" required>
                </div>
                <div class="actions">
                    <button class="btn btn-primary" type="submit">Login</button>
                    <a class="link" href="register.php">Create an account</a>
                </div>
            </form>
        </section>
    </main>
        <footer class="footer">© <?= date('Y') ?> Simple Auth</footer>
        <script>
            // Auto-hide success flash after 3 seconds
            const flash = document.getElementById('flash-success');
            if (flash) {
                setTimeout(() => {
                    flash.style.transition = 'opacity 300ms ease';
                    flash.style.opacity = '0';
                    setTimeout(() => flash.remove(), 350);
                }, 3000);
            }
        </script>
</body>
</html>
