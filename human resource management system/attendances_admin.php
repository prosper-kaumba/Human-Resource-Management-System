<?php
session_start();
include 'dbconnect.php';

// Access control: only admin
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    exit("Access denied.");
}

// Fetch attendance + employee names
$query = "
    SELECT a.*, e.full_name 
    FROM attendances a
    JOIN employees e ON a.employee_id = e.employee_id
    ORDER BY a.date DESC, a.attendance_id DESC
";
$result = $conn->query($query);

// Handle CSV Export
if (isset($_GET['export']) && $_GET['export'] == 1) {
    // CSV headers for download
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=attendance_export_' . date('Y-m-d') . '.csv');

    $output = fopen('php://output', 'w');

    // Column headers
    fputcsv($output, ['Employee ID', 'Employee Name', 'Date', 'Check-In', 'Check-Out']);

    while ($row = $result->fetch_assoc()) {
        fputcsv($output, [
            $row['employee_id'],
            $row['full_name'],
            $row['date'],
            $row['check_in'],
            $row['check_out'] ?: '-'
        ]);
    }
    fclose($output);
    exit();
}
?>

<!DOCTYPE html>
<html>
<head>
  <title>Admin - All Attendance</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container mt-4">
  <h2>All Employees Attendance (Admin View)</h2>

  <a href="?export=1" class="btn btn-success mb-3">Export CSV</a>

  <table class="table table-bordered table-striped table-hover">
    <thead>
      <tr>
        <th>Employee ID</th>
        <th>Employee Name</th>
        <th>Date</th>
        <th>Check-In</th>
        <th>Check-Out</th>
      </tr>
    </thead>
    <tbody>
      <?php while ($row = $result->fetch_assoc()): ?>
        <tr>
          <td><?= htmlspecialchars($row['employee_id']) ?></td>
          <td><?= htmlspecialchars($row['full_name']) ?></td>
          <td><?= date('Y-m-d', strtotime($row['date'])) ?></td>
          <td><?= date('H:i:s', strtotime($row['check_in'])) ?></td>
          <td><?= !empty($row['check_out']) ? date('H:i:s', strtotime($row['check_out'])) : '-' ?></td>
        </tr>
      <?php endwhile; ?>
    </tbody>
  </table>
</div>
</body>
</html>