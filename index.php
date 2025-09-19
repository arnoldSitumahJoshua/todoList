<?php
require_once 'config.php';
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (isset($_POST['add_task'])) {
        $title = $_POST['title'];
        $description = $_POST['description'];
        $due_date = $_POST['due_date'];
        $priority = $_POST['priority'];
        $stmt = $pdo->prepare("INSERT INTO tasks (user_id, title, description, due_date, priority) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$_SESSION['user_id'], $title, $description, $due_date, $priority]);
    }

    if (isset($_POST['complete_task'])) {
        $task_id = $_POST['task_id'];
        $stmt = $pdo->prepare("UPDATE tasks SET status = 'completed' WHERE id = ? AND user_id = ?");
        $stmt->execute([$task_id, $_SESSION['user_id']]);
    }

    if (isset($_POST['delete_task'])) {
        $task_id = $_POST['task_id'];
        $stmt = $pdo->prepare("DELETE FROM tasks WHERE id = ? AND user_id = ?");
        $stmt->execute([$task_id, $_SESSION['user_id']]);
    }

    if (isset($_POST['update_task'])) {
        $task_id = $_POST['task_id'];
        $title = $_POST['title'];
        $description = $_POST['description'];
        $due_date = $_POST['due_date'];
        $priority = $_POST['priority'];
        $stmt = $pdo->prepare("UPDATE tasks SET title = ?, description = ?, due_date = ?, priority = ? WHERE id = ? AND user_id = ?");
        $stmt->execute([$title, $description, $due_date, $priority, $task_id, $_SESSION['user_id']]);
    }
}

// Get task for editing
$edit_task = null;
if (isset($_GET['edit']) && is_numeric($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM tasks WHERE id = ? AND user_id = ?");
    $stmt->execute([$_GET['edit'], $_SESSION['user_id']]);
    $edit_task = $stmt->fetch();
}

// Get task statistics
$stmt = $pdo->prepare("SELECT 
    SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed_count,
    SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending_count,
    COUNT(*) as total_count
    FROM tasks WHERE user_id = ?");
$stmt->execute([$_SESSION['user_id']]);
$stats = $stmt->fetch();

// Get all tasks
$stmt = $pdo->prepare("SELECT * FROM tasks WHERE user_id = ? ORDER BY created_at DESC");
$stmt->execute([$_SESSION['user_id']]);
$tasks = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html>

<head>
    <!-- Add this line -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <title>Todo List</title>
    <link rel="stylesheet" href="style.css">
    <script src="script.js"></script>
</head>

<body>
    <div class="container">
        <div class="header">
            <h2>Welcome, <?php echo htmlspecialchars($_SESSION['username']); ?></h2>
            <form method="POST" action="logout.php" style="display: inline;">
                <button type="submit" class="logout-btn">Logout</button>
            </form>
        </div>

        <div class="dashboard">
            <div class="stat-card">
                <h3>Pending Tasks</h3>
                <p class="stat-number"><?php echo $stats['pending_count']; ?></p>
            </div>
            <div class="stat-card">
                <h3>Completed Tasks</h3>
                <p class="stat-number"><?php echo $stats['completed_count']; ?></p>
            </div>
            <div class="stat-card">
                <h3>Total Tasks</h3>
                <p class="stat-number"><?php echo $stats['total_count']; ?></p>
            </div>
        </div>

        <div class="search-filter">
            <input type="text" id="searchInput" placeholder="Search tasks...">
            <select id="priorityFilter">
                <option value="">All Priorities</option>
                <option value="high">High Priority</option>
                <option value="medium">Medium Priority</option>
                <option value="low">Low Priority</option>
            </select>
            <select id="statusFilter">
                <option value="">All Status</option>
                <option value="pending">Pending</option>
                <option value="completed">Completed</option>
            </select>
        </div>

        <form method="POST" class="task-form">
            <?php if ($edit_task): ?>
                <input type="hidden" name="task_id" value="<?php echo $edit_task['id']; ?>">
                <input type="text" name="title" placeholder="Task Title"
                    value="<?php echo htmlspecialchars($edit_task['title']); ?>" required>
                <textarea name="description"
                    placeholder="Task Description"><?php echo htmlspecialchars($edit_task['description']); ?></textarea>
                <input type="date" name="due_date" value="<?php echo $edit_task['due_date']; ?>" required>
                <select name="priority" required>
                    <option value="high" <?php echo $edit_task['priority'] == 'high' ? 'selected' : ''; ?>>High Priority
                    </option>
                    <option value="medium" <?php echo $edit_task['priority'] == 'medium' ? 'selected' : ''; ?>>Medium Priority
                    </option>
                    <option value="low" <?php echo $edit_task['priority'] == 'low' ? 'selected' : ''; ?>>Low Priority</option>
                </select>
                <button type="submit" name="update_task">Update Task</button>
                <a href="index.php" class="button">Cancel</a>
            <?php else: ?>
                <input type="text" name="title" placeholder="Task Title" required>
                <textarea name="description" placeholder="Task Description"></textarea>
                <input type="date" name="due_date" required>
                <select name="priority" required>
                    <option value="high">High Priority</option>
                    <option value="medium" selected>Medium Priority</option>
                    <option value="low">Low Priority</option>
                </select>
                <button type="submit" name="add_task">Add Task</button>
            <?php endif; ?>
        </form>

        <div class="tasks">
            <?php foreach ($tasks as $task): ?>
                <div class="task <?php echo $task['status'] == 'completed' ? 'completed' : ''; ?> priority-<?php echo $task['priority']; ?>"
                    data-priority="<?php echo $task['priority']; ?>" data-status="<?php echo $task['status']; ?>">
                    <h3><?php echo htmlspecialchars($task['title']); ?></h3>
                    <p><?php echo htmlspecialchars($task['description']); ?></p>
                    <div class="task-meta">
                        <span class="due-date">Due: <?php echo date('M d, Y', strtotime($task['due_date'])); ?></span>
                        <span class="priority">Priority: <?php echo ucfirst($task['priority']); ?></span>
                    </div>
                    <div class="task-actions">
                        <?php if ($task['status'] == 'pending'): ?>
                            <form method="POST" style="display: inline;">
                                <input type="hidden" name="task_id" value="<?php echo $task['id']; ?>">
                                <button type="submit" name="complete_task">Complete</button>
                            </form>
                            <form method="POST" style="display: inline;">
                                <button type="submit" class="edit-btn"
                                    onclick="window.location.href='?edit=<?php echo $task['id']; ?>'; return false;">Edit</button>
                            </form>
                        <?php endif; ?>
                        <form method="POST" style="display: inline;">
                            <input type="hidden" name="task_id" value="<?php echo $task['id']; ?>">
                            <button type="submit" name="delete_task" class="delete-btn"
                                onclick="return confirm('Are you sure you want to delete this task?')">Delete</button>
                        </form>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</body>

</html>