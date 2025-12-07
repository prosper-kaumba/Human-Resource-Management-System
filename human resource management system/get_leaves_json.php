<?php
session_start();
include 'dbconnect.php';

if (!isset($_SESSION['username'])) {
    http_response_code(401);
    echo json_encode([]);
    exit();
}

$username = $_SESSION['username'];

// Get user's role
$stmt = $conn->prepare("SELECT employee_id, position FROM employees WHERE full_name = ?");
$stmt->bind_param("s", $username);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$employee_id = $user['employee_id'];
$role = strtolower($user['position']);

// Fetch leaves according to role
if (in_array($role, ['admin', 'hr manager'])) {
    // Admin/HR see all leaves
    $sql = "SELECT l.*, e.full_name FROM leaves l JOIN employees e ON l.employee_id = e.employee_id WHERE l.status IN ('pending', 'approved') ORDER BY l.start_date";
    $result = $conn->query($sql);
} else {
    // Employee sees only own approved leaves
    $stmt = $conn->prepare("SELECT l.*, e.full_name FROM leaves l JOIN employees e ON l.employee_id = e.employee_id WHERE l.employee_id = ? AND l.status = 'approved' ORDER BY l.start_date");
    $stmt->bind_param("i", $employee_id);
    $stmt->execute();
    $result = $stmt->get_result();
}

$events = [];
while ($row = $result->fetch_assoc()) {
    // FullCalendar expects end date exclusive, so add one day to end_date
    $end_date = date('Y-m-d', strtotime($row['end_date'] . ' +1 day'));

    $events[] = [
        'title' => $row['full_name'] . ' - ' . $row['leave_type'],
        'start' => $row['start_date'],
        'end' => $end_date,
        'color' => $row['status'] === 'approved' ? '#198754' : '#ffc107' // green for approved, yellow for pending
    ];
}

header('Content-Type: application/json');
echo json_encode($events);
