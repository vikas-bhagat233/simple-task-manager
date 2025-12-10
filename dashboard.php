<?php
require_once "config.php";

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

$userId = $_SESSION["user_id"];

// Handle Add Task
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["action"]) && $_POST["action"] === "add") {
    $title = trim($_POST["title"] ?? "");

    if ($title !== "") {
        $stmt = $conn->prepare("INSERT INTO tasks (user_id, title) VALUES (?, ?)");
        $stmt->bind_param("is", $userId, $title);
        $stmt->execute();
        $stmt->close();
    }
    // Refresh page so form resubmission doesn't happen on reload
    header("Location: dashboard.php");
    exit;
}

// Handle Mark Done
if (isset($_GET["done"])) {
    $taskId = (int) $_GET["done"];
    $stmt = $conn->prepare("UPDATE tasks SET is_done = 1 WHERE id = ? AND user_id = ?");
    $stmt->bind_param("ii", $taskId, $userId);
    $stmt->execute();
    $stmt->close();
    header("Location: dashboard.php");
    exit;
}

// Handle Delete
if (isset($_GET["delete"])) {
    $taskId = (int) $_GET["delete"];
    $stmt = $conn->prepare("DELETE FROM tasks WHERE id = ? AND user_id = ?");
    $stmt->bind_param("ii", $taskId, $userId);
    $stmt->execute();
    $stmt->close();
    header("Location: dashboard.php");
    exit;
}

// Fetch user info
$stmt = $conn->prepare("SELECT name, email, created_at FROM users WHERE id = ?");
$stmt->bind_param("i", $userId);
$stmt->execute();
$stmt->bind_result($name, $email, $created_at);
$stmt->fetch();
$stmt->close();

// Fetch tasks
$tasks = [];
$result = $conn->prepare("SELECT id, title, is_done, created_at FROM tasks WHERE user_id = ? ORDER BY created_at DESC");
$result->bind_param("i", $userId);
$result->execute();
$res = $result->get_result();
while ($row = $res->fetch_assoc()) {
    $tasks[] = $row;
}
$result->close();

// Stats
$totalTasks = count($tasks);
$pendingTasks = count(array_filter($tasks, fn($t) => !$t["is_done"]));
$completedTasks = $totalTasks - $pendingTasks;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MyTasks Dashboard</title>
    <link rel="stylesheet" href="styles.css">
</head>
<body class="app">
<main class="center">
    <section class="card" style="max-width: 900px; width:100%">
    <div class="top-bar">
        <div>
            <h2>Welcome, <?php echo htmlspecialchars($name); ?> 👋</h2>
            <div class="muted small">
                Email: <?php echo htmlspecialchars($email); ?><br>
                Member since: <?php echo htmlspecialchars($created_at); ?>
            </div>
        </div>
        <div>
            <form method="post" action="logout.php">
                <button class="btn btn-secondary" type="submit">Logout</button>
            </form>
        </div>
    </div>

        <hr style="margin:15px 0; border-color: rgba(255,255,255,0.25)">

        <h3>Overview</h3>
        <div class="grid grid-3" style="margin: 15px 0;">
            <div class="card card-sm" style="text-align:center;">
                <div class="title" style="font-size:1.2rem;">Total Tasks</div>
                <div style="font-size:2rem; font-weight:700;"><?php echo $totalTasks; ?></div>
            </div>
            <div class="card card-sm" style="text-align:center;">
                <div class="title" style="font-size:1.2rem;">Pending</div>
                <div style="font-size:2rem; font-weight:700;"><?php echo $pendingTasks; ?></div>
            </div>
            <div class="card card-sm" style="text-align:center;">
                <div class="title" style="font-size:1.2rem;">Completed</div>
                <div style="font-size:2rem; font-weight:700;"><?php echo $completedTasks; ?></div>
            </div>
        </div>

        <div class="card" style="margin-top: 10px;">
            <h3 class="title" style="font-size:1.2rem;">Add New Task</h3>
            <form method="post" action="dashboard.php">
                <input type="hidden" name="action" value="add">
                <div class="form-group">
                    <input class="input" type="text" name="title" placeholder="e.g. Study DSA for 1 hour" required>
                </div>
                <div class="actions">
                    <button class="btn btn-primary" type="submit">Add Task</button>
                </div>
            </form>
        </div>

        <div class="task-list" style="margin-top: 15px;">
            <h3>Your Tasks</h3>
            <?php if (empty($tasks)): ?>
                <p class="muted">No tasks yet. Add your first task above 👍</p>
            <?php else: ?>
                <div class="grid" style="gap: 10px;">
                    <?php foreach ($tasks as $task): ?>
                        <div class="card" style="display:flex; justify-content:space-between; align-items:center;">
                            <div class="<?php echo $task["is_done"] ? "muted" : ""; ?>">
                                <?php echo htmlspecialchars($task["title"]); ?>
                            </div>
                            <div class="actions">
                                <?php if (!$task["is_done"]): ?>
                                    <a class="btn btn-success" href="dashboard.php?done=<?php echo $task["id"]; ?>">Mark Done</a>
                                <?php endif; ?>
                                <a class="btn btn-danger" href="dashboard.php?delete=<?php echo $task["id"]; ?>">Delete</a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </section>
  </main>
  <footer class="footer">© <?= date('Y') ?> Simple Auth</footer>
</body>
</html>
