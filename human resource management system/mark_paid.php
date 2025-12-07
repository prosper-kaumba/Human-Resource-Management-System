<?php
session_start();
include 'dbconnect.php';

// Check user is logged in
if (!isset($_SESSION['username'])) {
    header("Location: login.php");
    exit();
}

// Check if payroll ID is passed
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    die("Invalid payroll ID.");
}

$payroll_id = intval($_GET['id']);

// Optional: Allow only Admins/IT Managers
$username = $_SESSION['username'];
$stmt = $conn->prepare("SELECT position FROM employees WHERE full_name = ?");
$stmt->bind_param("s", $username);
$stmt->execute();
$role_result = $stmt->get_result();
$role_data = $role_result->fetch_assoc();
$role = strtolower($role_data['position'] ?? '');

if ($role !== 'admin' && $role !== 'it manager') {
    die("Access denied.");
}

// Update payroll status to Paid
$update = $conn->prepare("UPDATE payrolls SET status = 'Paid' WHERE payroll_id = ?");
$update->bind_param("i", $payroll_id);
$update->execute();

// Redirect back to payroll page
header("Location: payroll.php?status_updated=1");
exit();
?>
