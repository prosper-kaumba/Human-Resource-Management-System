<?php
session_start();
include 'dbconnect.php';
include 'header.php';

$username = $_SESSION['username'] ?? '';
if (!$username) {
    header("Location: login.php");
    exit();
}

// Get employee ID
$stmt = $conn->prepare("SELECT employee_id FROM employees WHERE full_name = ?");
$stmt->bind_param("s", $username);
$stmt->execute();
$res = $stmt->get_result();
$user = $res->fetch_assoc();
$employee_id = $user['employee_id'] ?? null;

// Handle leave application
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['apply_leave'])) {
    $start = $_POST['start_date'];
    $end = $_POST['end_date'];
    $reason = trim($_POST['reason']);

    $stmt = $conn->prepare("INSERT INTO leaves (employee_id, start_date, end_date, reason, status) VALUES (?, ?, ?, ?, 'Pending')");
    $stmt->bind_param("isss", $employee_id, $start, $end, $reason);
    $stmt->execute();
    $success = "✅ Leave application submitted.";
}

// Get leave history
$leaves = $conn->prepare("SELECT * FROM leaves WHERE employee_id = ? ORDER BY start_date DESC");
$leaves->bind_param("i", $employee_id);
$leaves->execute();
$leave_result = $leaves->get_result();
?>

<!DOCTYPE html>
<html>
<head>
    <title>My Leave Portal</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
</head>
<body class="bg-light">
<div class="container mt-4">
    <h3>📝 Apply for Leave</h3>
    <?php if (isset($success)): ?>
        <div class="alert alert-success"><?= $success ?></div>
    <?php endif; ?>

    <form method="POST" class="card p-3 mb-4">
        <div class="row g-3">
            <div class="col-md-4"><input type="date" name="start_date" class="form-control" required></div>
            <div class="col-md-4"><input type="date" name="end_date" class="form-control" required></div>
            <div class="col-md-12"><textarea name="reason" class="form-control" placeholder="Reason" required></textarea></div>
            <div class="col-md-3"><button name="apply_leave" class="btn btn-primary">Submit</button></div>
        </div>
    </form>

    <h4>📅 My Leave History</h4>
    <table class="table table-bordered table-sm">
        <thead class="table-light">
            <tr><th>Start</th><th>End</th><th>Reason</th><th>Status</th></tr>
        </thead>
        <tbody>
            <?php while ($row = $leave_result->fetch_assoc()): ?>
                <tr>
                    <td><?= $row['start_date'] ?></td>
                    <td><?= $row['end_date'] ?></td>
                    <td><?= htmlspecialchars($row['reason']) ?></td>
                    <td><span class="badge bg-<?= $row['status'] === 'Approved' ? 'success' : ($row['status'] === 'Rejected' ? 'danger' : 'warning') ?>">
                        <?= $row['status'] ?>
                    </span></td>
                </tr>
            <?php endwhile; ?>
        </tbody>
    </table>
</div>
</body>
</html>
