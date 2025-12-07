<?php
session_start();
include 'dbconnect.php';
include 'mailer.php';

if (!isset($_SESSION['username'])) {
    header("Location: login.php");
    exit();
}

$username = $_SESSION['username'];

// Get user role
$stmt = $conn->prepare("SELECT position FROM employees WHERE full_name = ?");
$stmt->bind_param("s", $username);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();
$role = strtolower(trim($user['position'] ?? ''));

if (!in_array($role, ['admin', 'it manager'])) {
    die("Access denied. Only admin or IT manager can access this page.");
}

// Variables for email form
$send_mode = false;
$alert = '';
$to_email = '';
$employee_name = '';
$subject = '';
$body = '';
$type = $_GET['type'] ?? '';
$id = intval($_GET['id'] ?? 0);

// Handle load email form data
if ($type && $id) {
    if ($type === 'payrolls') {
        $stmt = $conn->prepare("SELECT e.email, e.full_name, p.month_year, p.net_salary FROM payrolls p JOIN employees e ON p.employee_id = e.employee_id WHERE p.payroll_id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $res = $stmt->get_result();
        if ($row = $res->fetch_assoc()) {
            $to_email = $row['email'];
            $employee_name = $row['full_name'];
            $subject = "Your Salary Details for " . $row['month_year'];
            $body = "Dear $employee_name,\n\nYour net salary for {$row['month_year']} is K{$row['net_salary']}.\n\nRegards,\nHR Department";
            $send_mode = true;
        }
    } elseif ($type === 'leaves') {
        $stmt = $conn->prepare("SELECT e.email, e.full_name, l.leave_type, l.status FROM leaves l JOIN employees e ON l.employee_id = e.employee_id WHERE l.leave_id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $res = $stmt->get_result();
        if ($row = $res->fetch_assoc()) {
            $to_email = $row['email'];
            $employee_name = $row['full_name'];
            $subject = "Leave Request {$row['status']}";
            $body = "Dear $employee_name,\n\nYour leave request ({$row['leave_type']}) has been {$row['status']}.\n\nRegards,\nHR Department";
            $send_mode = true;
        }
    }
}

// Handle form submission to send email
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['send_email'])) {
    $to = $_POST['email'];
    $subject = $_POST['subject'];
    $message = $_POST['message'];

    if (sendEmail($to, $subject, nl2br($message))) {
        $alert = "<div class='alert alert-success'>✅ Email sent to $to</div>";
    } else {
        $alert = "<div class='alert alert-danger'>❌ Failed to send email.</div>";
    }
}

// Fetch payrolls & leaves for lists
$payrolls = $conn->query("SELECT p.payroll_id, e.full_name, p.month_year, p.net_salary FROM payrolls p JOIN employees e ON p.employee_id = e.employee_id ORDER BY p.month_year DESC");
$leaves = $conn->query("SELECT l.leave_id, e.full_name, l.leave_type, l.status FROM leaves l JOIN employees e ON l.employee_id = e.employee_id ORDER BY l.leave_id DESC");

?>

<!DOCTYPE html>
<html>
<head>
    <title>Payroll and Leave Email Sender</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light p-4">

<div class="container">
    <h2 class="mb-4">📧 Payroll & Leave Email Sender</h2>

    <?php if ($alert) echo $alert; ?>

    <?php if ($send_mode): ?>
        <!-- Email Sending Form -->
        <div class="card mb-5">
            <div class="card-header bg-primary text-white">
                Send Email to <?= htmlspecialchars($employee_name) ?>
            </div>
            <div class="card-body">
                <form method="POST">
                    <input type="hidden" name="send_email" value="1">
                    <div class="mb-3">
                        <label>Email Address</label>
                        <input type="email" name="email" class="form-control" value="<?= htmlspecialchars($to_email) ?>" required>
                    </div>
                    <div class="mb-3">
                        <label>Subject</label>
                        <input type="text" name="subject" class="form-control" value="<?= htmlspecialchars($subject) ?>" required>
                    </div>
                    <div class="mb-3">
                        <label>Message</label>
                        <textarea name="message" rows="6" class="form-control"><?= htmlspecialchars(strip_tags($body)) ?></textarea>
                    </div>
                    <button type="submit" class="btn btn-success">Send Email</button>
                    <a href="send_emails.php" class="btn btn-secondary ms-2">Cancel</a>
                </form>
            </div>
        </div>
    <?php endif; ?>

    <!-- Payroll List -->
    <div class="card mb-4">
        <div class="card-header bg-info text-white">
            Payroll Records
        </div>
        <div class="card-body p-0">
            <?php if ($payrolls && $payrolls->num_rows > 0): ?>
                <table class="table table-bordered table-hover mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Employee</th>
                            <th>Month</th>
                            <th>Net Salary (K)</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php while ($row = $payrolls->fetch_assoc()): ?>
                        <tr>
                            <td><?= htmlspecialchars($row['full_name']) ?></td>
                            <td><?= htmlspecialchars($row['month_year']) ?></td>
                            <td><?= number_format($row['net_salary'], 2) ?></td>
                            <td>
                                <a href="?type=payrolls&id=<?= $row['payroll_id'] ?>" class="btn btn-sm btn-primary">Send Email</a>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <p class="p-3 text-muted">No payroll records found.</p>
            <?php endif; ?>
        </div>
    </div>

    <!-- Leave List -->
    <div class="card">
        <div class="card-header bg-warning text-dark">
            Leave Records
        </div>
        <div class="card-body p-0">
            <?php if ($leaves && $leaves->num_rows > 0): ?>
                <table class="table table-bordered table-hover mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Employee</th>
                            <th>Leave Type</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php while ($row = $leaves->fetch_assoc()): ?>
                        <tr>
                            <td><?= htmlspecialchars($row['full_name']) ?></td>
                            <td><?= htmlspecialchars($row['leave_type']) ?></td>
                            <td><?= htmlspecialchars(ucfirst($row['status'])) ?></td>
                            <td>
                                <a href="?type=leaves&id=<?= $row['leave_id'] ?>" class="btn btn-sm btn-primary">Send Email</a>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <p class="p-3 text-muted">No leave records found.</p>
            <?php endif; ?>
        </div>
    </div>

</div>

</body>
</html>