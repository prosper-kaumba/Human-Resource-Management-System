<?php
session_start();
require_once 'dbconnect.php';
require_once 'header.php';

if (!isset($_SESSION['username'])) {
    header("Location: login.php");
    exit();
}

$username = $_SESSION['username'];

// Fetch employee ID
$stmt = $conn->prepare("SELECT employee_id FROM employees WHERE full_name = ?");
$stmt->bind_param("s", $username);
$stmt->execute();
$res = $stmt->get_result();
$user = $res->fetch_assoc();
$employee_id = $user['employee_id'] ?? 0;

$success = $error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $leave_type = $_POST['leave_type'] ?? '';
    $start_date = $_POST['start_date'] ?? '';
    $end_date = $_POST['end_date'] ?? '';

    if ($leave_type && $start_date && $end_date) {
        $stmt = $conn->prepare("INSERT INTO leaves (employee_id, leave_type, start_date, end_date, status, applied_at) VALUES (?, ?, ?, ?, 'Pending', NOW())");
        $stmt->bind_param("isss", $employee_id, $leave_type, $start_date, $end_date);
        if ($stmt->execute()) {
            $success = "✅ Leave request submitted successfully!";
        } else {
            $error = "❌ Error submitting request.";
        }
    } else {
        $error = "❗ All fields are required.";
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Apply for Leave</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container mt-4">
    <h2>📝 Apply for Leave</h2>
    <a href="dashboard.php" class="btn btn-secondary btn-sm mb-3">⬅ Back to Dashboard</a>

    <?php if ($success): ?>
        <div class="alert alert-success"><?= $success ?></div>
    <?php elseif ($error): ?>
        <div class="alert alert-danger"><?= $error ?></div>
    <?php endif; ?>

    <div class="card shadow-sm">
        <div class="card-body">
            <form method="post">
                <div class="mb-3">
                    <label for="leave_type" class="form-label">Leave Type</label>
                    <select name="leave_type" id="leave_type" class="form-select" required>
                        <option value="">-- Select Leave Type --</option>
                        <option value="Sick">Sick Leave</option>
                        <option value="Casual">Casual Leave</option>
                        <option value="Annual">Annual Leave</option>
                        <option value="Maternity">Maternity Leave</option>
                        <option value="Paternity">Paternity Leave</option>
                        <option value="Study">Study Leave</option>
                        <option value="Compassionate">Compassionate Leave</option>
                        <option value="Unpaid">Unpaid Leave</option>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label">Start Date</label>
                    <input type="date" name="start_date" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">End Date</label>
                    <input type="date" name="end_date" class="form-control" required>
                </div>
                <button type="submit" class="btn btn-primary">Submit Leave Request</button>
            </form>
        </div>
    </div>
</div>
</body>
</html>
