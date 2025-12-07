<?php
session_start();
require_once 'dbconnect.php';
require_once 'header.php';

if (!isset($_SESSION['username'])) {
    header("Location: login.php");
    exit();
}

$username = $_SESSION['username'];
$stmt = $conn->prepare("SELECT role FROM employees WHERE full_name = ?");
$stmt->bind_param("s", $username);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$role = $user['role'] ?? 'employee';

if (!in_array($role, ['admin', 'it manager'])) {
    die("Access denied. Common employees cannot access the leave approval module.");
}

$alert = '';
if (isset($_GET['action']) && isset($_GET['id'])) {
    $leave_id = intval($_GET['id']);
    $new_status = ($_GET['action'] === 'approve') ? 'Approved' : 'Rejected';

    $stmt = $conn->prepare("SELECT l.leave_id, l.leave_type, l.start_date, l.end_date, e.full_name, e.email FROM leaves l JOIN employees e ON l.employee_id = e.employee_id WHERE l.leave_id = ?");
    $stmt->bind_param("i", $leave_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $leave = $result->fetch_assoc();

    if ($leave) {
        $update = $conn->prepare("UPDATE leaves SET status = ? WHERE leave_id = ?");
        $update->bind_param("si", $new_status, $leave_id);
        $update->execute();

        $to = $leave['email'];
        $subject = "Leave Request $new_status";
        $message = "Dear " . $leave['full_name'] . ",\n\nYour leave request from " . $leave['start_date'] . " to " . $leave['end_date'] . " (" . $leave['leave_type'] . ") has been *$new_status*.\n\nRegards,\nHR Team";
        $headers = "From: hr@company.com";

        if (mail($to, $subject, $message, $headers)) {
            $alert = "<div class='alert alert-success'>✅ Leave $new_status and email sent to {$leave['full_name']}.</div>";
        } else {
            $alert = "<div class='alert alert-warning'>⚠️ Status updated but email failed.</div>";
        }
    } else {
        $alert = "<div class='alert alert-danger'>❌ Leave record not found.</div>";
    }
}

$query = "SELECT l.*, e.full_name, e.email FROM leaves l JOIN employees e ON l.employee_id = e.employee_id WHERE l.status = 'Pending' ORDER BY l.applied_at DESC";
$result = $conn->query($query);
?>

<!DOCTYPE html>
<html>
<head>
    <title>Leave Approvals</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container mt-4">
    <h2>📝 Pending Leave Requests</h2>
    <a href="dashboard.php" class="btn btn-secondary btn-sm mb-3">⬅ Back to Dashboard</a>
    <?= $alert ?>

    <?php if ($result && $result->num_rows > 0): ?>
        <div class="table-responsive">
            <table class="table table-bordered table-hover">
                <thead class="table-light">
                    <tr>
                        <th>Employee</th>
                        <th>Email</th>
                        <th>Leave Type</th>
                        <th>From</th>
                        <th>To</th>
                        <th>Status</th>
                        <th>Applied At</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($leave = $result->fetch_assoc()): ?>
                        <tr>
                            <td><?= htmlspecialchars($leave['full_name']) ?></td>
                            <td><?= htmlspecialchars($leave['email']) ?></td>
                            <td><?= htmlspecialchars($leave['leave_type']) ?></td>
                            <td><?= htmlspecialchars($leave['start_date']) ?></td>
                            <td><?= htmlspecialchars($leave['end_date']) ?></td>
                            <td><span class="badge bg-warning text-dark"><?= $leave['status'] ?></span></td>
                            <td><?= htmlspecialchars($leave['applied_at']) ?></td>
                            <td>
                                <a href="?action=approve&id=<?= $leave['leave_id'] ?>" class="btn btn-sm btn-success">✅ Approve</a>
                                <a href="?action=reject&id=<?= $leave['leave_id'] ?>" class="btn btn-sm btn-danger">❌ Reject</a>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    <?php else: ?>
        <div class="alert alert-info">📭 No pending leave requests.</div>
    <?php endif; ?>
</div>
</body>
</html>
