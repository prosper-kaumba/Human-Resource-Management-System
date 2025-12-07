<?php
session_start();
require_once 'dbconnect.php';           // renamed for consistency
require_once 'header.php';      // header includes logo, nav, etc.
require_once 'functions.php';   // utility file for reusable logic

ini_set('display_errors', 1);
error_reporting(E_ALL);

// Redirect if user not logged in
if (!isset($_SESSION['username'])) {
    header("Location: login.php");
    exit();
}

$username = $_SESSION['username'];

// Get role of logged-in user
$stmt = $conn->prepare("SELECT employee_id, position FROM employees WHERE full_name = ?");
if (!$stmt) {
    die("Prepare failed: " . $conn->error);
}
$stmt->bind_param("s", $username);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();

if (!$user) {
    die("⚠️ Employee not found.");
}

$user_id = $user['employee_id'];
$role = strtolower($user['position'] ?? 'user');

// Only admin or IT manager can track attendance
if (!in_array($role, ['admin', 'it manager'])) {
    die("❌ Access Denied. You do not have permission to manage attendance.");
}

// Fetch employee list
$employees = [];
$res = $conn->query("SELECT employee_id, full_name FROM employees ORDER BY full_name");
while ($row = $res->fetch_assoc()) {
    $employees[] = $row;
}

// Handle form submission
$alert = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $date = $_POST['date'] ?? '';
    if (!$date) {
        $alert = "<div class='alert alert-danger'>Please select a date.</div>";
    } else {
        $successCount = 0;
        foreach ($_POST['status'] as $employee_id => $status) {
            $remarks = $_POST['remarks'][$employee_id] ?? '';

            $stmt = $conn->prepare("INSERT INTO attendance (employee_id, date, status, remarks)
                                    VALUES (?, ?, ?, ?)
                                    ON DUPLICATE KEY UPDATE status = VALUES(status), remarks = VALUES(remarks)");
            $stmt->bind_param("isss", $employee_id, $date, $status, $remarks);
            if ($stmt->execute()) {
                $successCount++;
            }
        }

        $alert = "<div class='alert alert-success'>✅ Attendance saved for $successCount employee(s)!</div>";
       logAction($user_id, 'Attendance Updated', "Marked attendance for $successCount employee(s) on $date.");
    }
    }

?>

<!DOCTYPE html>
<html>
<head>
    <title>Attendance Tracker</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="container mt-4 bg-light">
    <h3>📅 Attendance Tracker</h3>
    <?= $alert ?>
    <form method="post">
        <div class="mb-3">
            <label for="date">Select Date:</label>
            <input type="date" name="date" class="form-control" required value="<?= date('Y-m-d') ?>">
        </div>

        <table class="table table-bordered">
            <thead class="table-light">
                <tr>
                    <th>Employee</th>
                    <th>Status</th>
                    <th>Remarks</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($employees as $emp): ?>
                    <tr>
                        <td><?= htmlspecialchars($emp['full_name']) ?></td>
                        <td>
                            <select name="status[<?= $emp['employee_id'] ?>]" class="form-select" required>
                                <option value="Present">Present</option>
                                <option value="Absent">Absent</option>
                                <option value="Leave">Leave</option>
                            </select>
                        </td>
                        <td>
                            <input type="text" name="remarks[<?= $emp['employee_id'] ?>]" class="form-control" placeholder="Optional">
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <button class="btn btn-primary">💾 Save Attendance</button>
    </form>
</body>
</html>