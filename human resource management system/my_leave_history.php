<?php
session_start();
require_once 'dbconnect.php';
require_once 'header.php';

if (!isset($_SESSION['username'])) {
    header("Location: login.php");
    exit();
}

 
 $username = $_SESSION['username'];

$sql = "SELECT employee_id FROM employees WHERE full_name = ? OR email = ?";
$stmt = $conn->prepare($sql);

if (!$stmt) {
    die("<div class='alert alert-danger'>❌ SQL Prepare Failed: " . $conn->error . "</div>");
}

$stmt->bind_param("ss", $username, $username);

$stmt->bind_param("ss", $username, $username);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    echo "<div class='alert alert-warning'>⚠️ Employee not found. Please contact HR.</div>";
    exit();
}

$employee = $result->fetch_assoc();
$employee_id = $employee['employee_id'];

// Fetch leave history (approved/rejected)
$leave_query = $conn->prepare("SELECT * FROM leaves WHERE employee_id = ? AND status IN ('Approved', 'Rejected') ORDER BY start_date DESC");

if (!$leave_query) {
    die("<div class='alert alert-danger'>❌ Leave Query Failed: " . $conn->error . "</div>");
}

$leave_query->bind_param("i", $employee_id);
$leave_query->execute();
$leaves = $leave_query->get_result();
?>

<!DOCTYPE html>
<html>
<head>
    <title>My Leave History</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container mt-4">
    <h2>📄 My Leave History</h2>
    <a href="dashboard.php" class="btn btn-secondary btn-sm mb-3">⬅ Back to Dashboard</a>

    <?php if ($leaves->num_rows > 0): ?>
        <div class="table-responsive">
            <table class="table table-bordered table-striped">
                <thead class="table-dark">
                    <tr>
                        <th>Leave Type</th>
                        <th>Start Date</th>
                        <th>End Date</th>
                        <th>Reason</th>
                        <th>Status</th>
                        <th>Applied On</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($row = $leaves->fetch_assoc()): ?>
                        <tr>
                            <td><?= htmlspecialchars($row['leave_type']) ?></td>
                            <td><?= htmlspecialchars($row['start_date']) ?></td>
                            <td><?= htmlspecialchars($row['end_date']) ?></td>
                            <td><?= htmlspecialchars($row['reason']) ?></td>
                            <td>
                                <?php if ($row['status'] === 'Approved'): ?>
                                    <span class="badge bg-success"><?= $row['status'] ?></span>
                                <?php else: ?>
                                    <span class="badge bg-danger"><?= $row['status'] ?></span>
                                <?php endif; ?>
                            </td>
                            <td><?= htmlspecialchars($row['applied_at']) ?></td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    <?php else: ?>
        <p class="text-muted">No approved or rejected leave history found.</p>
    <?php endif; ?>
</div>
</body>
</html>
