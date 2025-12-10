<?php
require_once "config.php";

$error = $_SESSION['error'] ?? null;
$success = $_SESSION['success'] ?? null;
unset($_SESSION['error'], $_SESSION['success']);

$message = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $name     = trim($_POST["name"] ?? "");
    $email    = trim($_POST["email"] ?? "");
    $password = $_POST["password"] ?? "";
    $confirm  = $_POST["confirm_password"] ?? "";

    if ($name === "" || $email === "" || $password === "" || $confirm === "") {
        $message = "All fields are required.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $message = "Invalid email format.";
    } elseif ($password !== $confirm) {
        $message = "Passwords do not match.";
    } else {
        // Insert user into DB
        try {
            if (isset($conn) && $conn instanceof mysqli) {
                // Ensure users table exists with a unique email and hashed password column
                $conn->query(
                    "CREATE TABLE IF NOT EXISTS users (
                        id INT AUTO_INCREMENT PRIMARY KEY,
                        name VARCHAR(100) NOT NULL,
                        email VARCHAR(255) NOT NULL UNIQUE,
                        password_hash VARCHAR(255) NOT NULL,
                        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
                    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
                );

                // Check if email already exists
                $check = $conn->prepare("SELECT id FROM users WHERE email = ? LIMIT 1");
                if ($check) {
                    $check->bind_param("s", $email);
                    $check->execute();
                    $exists = $check->get_result();
                    $check->close();
                    if ($exists && $exists->num_rows > 0) {
                        $message = "Email already registered.";
                    } else {
                        $hash = password_hash($password, PASSWORD_DEFAULT);
                        $stmt = $conn->prepare("INSERT INTO users (name, email, password_hash) VALUES (?, ?, ?)");
                        if ($stmt) {
                            $stmt->bind_param("sss", $name, $email, $hash);
                            if ($stmt->execute()) {
                                $_SESSION['success'] = 'Signup successful! Please log in.';
                                header('Location: login.php');
                                exit;
                            } else {
                                $message = "Failed to create account.";
                            }
                            $stmt->close();
                        } else {
                            $message = "Unable to prepare signup query.";
                        }
                    }
                } else {
                    $message = "Unable to prepare email check.";
                }
            } else {
                $message = "Database connection not available.";
            }
        } catch (Throwable $e) {
            $message = 'Signup error: ' . htmlspecialchars($e->getMessage());
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create Account</title>
    <link rel="stylesheet" href="styles.css">
</head>
<body class="app">
    <main class="center">
        <section class="card">
            <header class="card-header">
                <div class="title">Create your account</div>
            </header>
            <p class="subtitle">Join us and get started quickly.</p>

            <?php if (!empty($error)): ?>
                <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>
            <?php if (!empty($success)): ?>
                <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
            <?php endif; ?>
            <?php if (!empty($message)): ?>
                <div class="alert alert-error"><?= htmlspecialchars($message) ?></div>
            <?php endif; ?>

            <form method="post" action="register.php" autocomplete="on">
                <div class="form-group">
                    <label class="label" for="name">Name</label>
                    <input class="input" type="text" id="name" name="name" placeholder="Jane Doe" required>
                </div>
                <div class="form-group">
                    <label class="label" for="email">Email</label>
                    <input class="input" type="email" id="email" name="email" placeholder="you@example.com" required>
                </div>
                <div class="form-group">
                    <label class="label" for="password">Password</label>
                    <input class="input" type="password" id="password" name="password" placeholder="Choose a strong password" required>
                </div>
                <div class="form-group">
                    <label class="label" for="confirm_password">Confirm Password</label>
                    <input class="input" type="password" id="confirm_password" name="confirm_password" placeholder="Confirm password" required>
                </div>
                <div class="actions">
                    <button class="btn btn-primary" type="submit">Sign up</button>
                    <a class="link" href="login.php">Already have an account?</a>
                </div>
            </form>
        </section>
    </main>
    <footer class="footer">© <?= date('Y') ?> Simple Auth</footer>
</body>
</html>