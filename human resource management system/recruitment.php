<?php
session_start();
include 'dbconnect.php';
include 'header.php';

ini_set('display_errors', 1);
error_reporting(E_ALL);

// Automatically close jobs when due date is reached
$today = date('Y-m-d');
$conn->query("UPDATE recruitments SET status = 'closed' WHERE due_date <= '$today' AND status = 'open'");

// Restrict access
if (!isset($_SESSION['username'])) {
    header("Location: login.php");
    exit();
}

$username = $_SESSION['username'];

$stmt = $conn->prepare("SELECT employee_id, position FROM employees WHERE full_name = ?");
$stmt->bind_param("s", $username);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$role = strtolower($user['position']);

if (!in_array($role, ['admin', 'it manager'])) {
    die("Access denied. Common employees cannot access the recruitment module.");
}

$alert = '';
$edit_mode = false;
$edit_data = null;

// Edit
if (isset($_GET['edit'])) {
    $edit_id = intval($_GET['edit']);
    $stmt = $conn->prepare("SELECT * FROM recruitments WHERE job_id = ?");
    $stmt->bind_param("i", $edit_id);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result && $result->num_rows > 0) {
        $edit_data = $result->fetch_assoc();
        $edit_mode = true;
    }
}

// Delete
if (isset($_GET['delete'])) {
    $delete_id = intval($_GET['delete']);
    if ($conn->query("DELETE FROM recruitments WHERE job_id = $delete_id")) {
        $alert = "<div class='alert alert-warning'>🗑️ Job deleted.</div>";
    } else {
        $alert = "<div class='alert alert-danger'>❌ Delete failed: " . $conn->error . "</div>";
    }
}

// Toggle Status
if (isset($_GET['toggle_status'])) {
    $job_id = intval($_GET['toggle_status']);
    $current = $_GET['current'] ?? 'open';
    $new_status = ($current === 'open') ? 'closed' : 'open';

    $stmt = $conn->prepare("UPDATE recruitments SET status = ? WHERE job_id = ?");
    $stmt->bind_param("si", $new_status, $job_id);
    if ($stmt->execute()) {
        $alert = "<div class='alert alert-success'>✅ Job status updated.</div>";
    } else {
        $alert = "<div class='alert alert-danger'>❌ Status update failed: " . $stmt->error . "</div>";
    }
}

// Add or Update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $department = trim($_POST['department'] ?? '');
    $posted_date = trim($_POST['posted_date'] ?? '');
    $due_date = trim($_POST['due_date'] ?? '');
    $status = $_POST['status'] ?? 'open';
    $qualifications = trim($_POST['qualifications'] ?? '');

    if ($title && $description && $department && $posted_date && $due_date && $qualifications !== '') {
        if (!empty($_POST['job_id'])) {
            $job_id = intval($_POST['job_id']);
            $stmt = $conn->prepare("UPDATE recruitments SET title=?, description=?, department=?, posted_date=?, due_date=?, status=?, qualifications=? WHERE job_id=?");
            $stmt->bind_param("sssssssi", $title, $description, $department, $posted_date, $due_date, $status, $qualifications, $job_id);
            $stmt->execute();
            $alert = "<div class='alert alert-info'>✏️ Job updated.</div>";
            $edit_mode = false;
            $edit_data = null;
        } else {
            $stmt = $conn->prepare("INSERT INTO recruitments (title, description, department, posted_date, due_date, status, qualifications, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, NOW())");
            $stmt->bind_param("sssssss", $title, $description, $department, $posted_date, $due_date, $status, $qualifications);
            $stmt->execute();
            $alert = "<div class='alert alert-success'>✅ Job posted.</div>";
        }
    } else {
        $alert = "<div class='alert alert-warning'>⚠️ All fields including qualifications and dates are required.</div>";
    }
}

$jobs = $conn->query("SELECT * FROM recruitments ORDER BY created_at DESC");
?>

<!DOCTYPE html>
<html>
<head>
    <title>Recruitment Management</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        .status-open { color: #198754; font-weight: bold; }
        .status-closed { color: #dc3545; font-weight: bold; }
        tr:hover { background-color: #f9f9f9; }
        textarea.form-control { resize: vertical; }
    </style>
</head>
<body class="bg-light">
<div class="container mt-4">
    <h2>Recruitment Dashboard</h2>
    <a href="dashboard.php" class="btn btn-secondary btn-sm mb-3">⬅ Back to Dashboard</a>
    <?= $alert ?>

    <!-- Form -->
    <div class="card mb-5">
        <div class="card-header bg-primary text-white"><?= $edit_mode ? '✏️ Edit Job' : '➕ Post New Job' ?></div>
        <div class="card-body">
            <form method="POST" class="row g-3">
                <?php if ($edit_mode): ?>
                    <input type="hidden" name="job_id" value="<?= htmlspecialchars($edit_data['job_id']) ?>">
                <?php endif; ?>
                <div class="col-md-6">
                    <input type="text" name="title" class="form-control" placeholder="Job Title" value="<?= htmlspecialchars($edit_data['title'] ?? '') ?>" required>
                </div>
                <div class="col-md-6">
                    <input type="text" name="department" class="form-control" placeholder="Department" value="<?= htmlspecialchars($edit_data['department'] ?? '') ?>" required>
                </div>
                <div class="col-12">
                    <textarea name="description" class="form-control" placeholder="Description" required><?= htmlspecialchars($edit_data['description'] ?? '') ?></textarea>
                </div>
                <div class="col-12">
                    <textarea name="qualifications" class="form-control" placeholder="Qualifications" required><?= htmlspecialchars($edit_data['qualifications'] ?? '') ?></textarea>
                </div>
                <div class="col-md-4">
                    <label>Posted Date</label>
                    <input type="date" name="posted_date" class="form-control" value="<?= htmlspecialchars($edit_data['posted_date'] ?? date('Y-m-d')) ?>" required>
                </div>
                <div class="col-md-4">
                    <label>Due Date</label>
                    <input type="date" name="due_date" class="form-control" value="<?= htmlspecialchars($edit_data['due_date'] ?? '') ?>" required>
                </div>
                <div class="col-md-4">
                    <label>Status</label>
                    <select name="status" class="form-select" required>
                        <option value="open" <?= ($edit_data['status'] ?? '') === 'open' ? 'selected' : '' ?>>Open</option>
                        <option value="closed" <?= ($edit_data['status'] ?? '') === 'closed' ? 'selected' : '' ?>>Closed</option>
                    </select>
                </div>
                <div class="col-12">
                    <button class="btn btn-success w-100"><?= $edit_mode ? 'Update Job' : 'Post Job' ?></button>
                </div>
            </form>
        </div>
    </div>

    <!-- Table -->
    <div class="card shadow-sm">
        <div class="card-header bg-secondary text-white">📌 Job Listings</div>
        <div class="card-body p-0">
            <?php if ($jobs && $jobs->num_rows > 0): ?>
                <div class="table-responsive">
                    <table class="table table-bordered table-hover mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Title</th>
                                <th>Department</th>
                                <th>Qualifications</th>
                                <th>Posted</th>
                                <th>Due</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($job = $jobs->fetch_assoc()): ?>
                                <tr>
                                    <td><?= htmlspecialchars($job['title']) ?></td>
                                    <td><?= htmlspecialchars($job['department']) ?></td>
                                    <td><?= nl2br(htmlspecialchars($job['qualifications'])) ?></td>
                                    <td><?= htmlspecialchars($job['posted_date']) ?></td>
                                    <td><?= htmlspecialchars($job['due_date']) ?></td>
                                    <td><span class="status-<?= $job['status'] ?>"><?= ucfirst($job['status']) ?></span></td>
                                    <td>
                                        <a href="?edit=<?= $job['job_id'] ?>" class="btn btn-sm btn-warning">Edit</a>
                                        <a href="?delete=<?= $job['job_id'] ?>" onclick="return confirm('Delete this job?')" class="btn btn-sm btn-danger">Delete</a>
                                        <a href="?toggle_status=<?= $job['job_id'] ?>&current=<?= $job['status'] ?>" class="btn btn-sm btn-secondary">
                                            <?= $job['status'] === 'open' ? 'Close' : 'Reopen' ?>
                                        </a>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <p class="text-muted p-3">No jobs posted yet.</p>
            <?php endif; ?>
        </div>
    </div>
</div>
</body>
</html>
