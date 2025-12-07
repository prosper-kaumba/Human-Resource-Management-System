<?php
session_start();
require_once 'dbconnect.php';

if (!isset($_SESSION['username'])) {
    header("Location: login.php");
    exit();
}

// Fetch role
$username = $_SESSION['username'];
$stmt = $conn->prepare("SELECT role FROM employees WHERE full_name = ?");
$stmt->bind_param("s", $username);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();
$role = $user['role'] ?? 'employee';

// Restrict access
if (!in_array($role, ['admin', 'it manager'])) {
    die("Access denied. Common employees cannot access the reports module.");
}

// Report generation logic
$reportData = [];
$section = $_POST['report_section'] ?? '';
$start = $_POST['start_date'] ?? '';
$end = $_POST['end_date'] ?? '';
$error = '';

// Fetch report
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $section && $start && $end) {
    switch ($section) {
        case 'payroll':
            $stmt = $conn->prepare("SELECT * FROM payrolls WHERE generated_at BETWEEN ? AND ?");
            break;
        case 'employees':
            $stmt = $conn->prepare("SELECT * FROM employees WHERE hire_date BETWEEN ? AND ?");
            break;
        case 'attendance':
            $stmt = $conn->prepare("SELECT * FROM attendances WHERE date BETWEEN ? AND ?");
            break;
        case 'leaves':
            $stmt = $conn->prepare("SELECT * FROM leaves WHERE start_date <= ? AND end_date >= ?");
            $temp = $start; $start = $end; $end = $temp;
            break;
        default:
            $stmt = false;
            $error = "Invalid section selected.";
    }

    if ($stmt) {
        $stmt->bind_param("ss", $start, $end);
        $stmt->execute();
        $reportData = $stmt->get_result();
    }
}

// Handle Excel Export
if (isset($_POST['export']) && $_POST['export'] === 'excel' && isset($_POST['report_section']) && isset($_POST['start_date']) && isset($_POST['end_date'])) {
    $section = $_POST['report_section'];
    $start = $_POST['start_date'];
    $end = $_POST['end_date'];

    switch ($section) {
        case 'payroll':
            $stmt = $conn->prepare("SELECT * FROM payrolls WHERE generated_at BETWEEN ? AND ?");
            break;
        case 'employees':
            $stmt = $conn->prepare("SELECT * FROM employees WHERE hire_date BETWEEN ? AND ?");
            break;
        case 'attendance':
            $stmt = $conn->prepare("SELECT * FROM attendances WHERE date BETWEEN ? AND ?");
            break;
        case 'leaves':
            $stmt = $conn->prepare("SELECT * FROM leaves WHERE start_date <= ? AND end_date >= ?");
            $temp = $start; $start = $end; $end = $temp;
            break;
    }

    if ($stmt) {
        $stmt->bind_param("ss", $start, $end);
        $stmt->execute();
        $reportData = $stmt->get_result();

        $filename = $section . "_report_" . date("Ymd_His") . ".xls";
        header("Content-Type: application/vnd.ms-excel");
        header("Content-Disposition: attachment; filename=$filename");
        echo "<table border='1'>";
        echo "<tr>";
        foreach ($reportData->fetch_fields() as $field) {
            echo "<th>" . htmlspecialchars($field->name) . "</th>";
        }
        echo "</tr>";
        while ($row = $reportData->fetch_assoc()) {
            echo "<tr>";
            foreach ($row as $value) {
                echo "<td>" . htmlspecialchars($value) . "</td>";
            }
            echo "</tr>";
        }
        echo "</table>";
        exit();
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>HRM Reports</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css"/>
    <style>
        * { box-sizing: border-box; font-family: Arial, sans-serif; margin: 0; padding: 0; }
        body { background: #f0f2f5; }

        .top-logo {
            background: white;
            padding: 10px 20px;
            display: flex;
            align-items: center;
            border-bottom: 1px solid #ddd;
        }
        .top-logo img {
            height: 60px;
        }

        header {
            background: #007BFF;
            color: white;
            padding: 15px 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .back-link {
            color: white;
            text-decoration: underline;
            font-size: 14px;
        }

        /* Container for side-by-side cards */
        .container {
            padding: 30px;
        }
        .flex-container {
            display: flex;
            gap: 30px;
            flex-wrap: wrap;
        }
        .card {
            background: white;
            border-radius: 10px;
            padding: 25px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.05);
            flex: 1 1 45%;
            min-width: 320px;
        }

        h3, h4 {
            color: #007BFF;
            margin-bottom: 15px;
        }

        form {
            display: flex;
            flex-wrap: wrap;
            gap: 15px;
            align-items: center;
        }

        select, input[type="date"], button {
            padding: 10px;
            font-size: 14px;
            border-radius: 5px;
            border: 1px solid #ccc;
        }

        button {
            background: #007BFF;
            color: white;
            border: none;
            cursor: pointer;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 25px;
        }

        th, td {
            padding: 10px;
            border: 1px solid #ddd;
        }

        th {
            background: #007BFF;
            color: white;
            text-transform: capitalize;
        }

        tr:nth-child(even) {
            background: #f9f9f9;
        }

        .no-data {
            margin-top: 20px;
            color: #888;
        }

        .error {
            color: red;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .flex-container {
                flex-direction: column;
            }
            .card {
                flex: 1 1 100%;
            }
        }

        /* Extra spacing for transfer report header */
        .card-header {
            font-size: 18px;
            font-weight: bold;
            padding: 16px 0 10px 0;
            border-bottom: 1px solid #e5e5e5;
            color: white;
            background-color: #17a2b8; /* bootstrap info color */
            border-radius: 6px 6px 0 0;
            margin-bottom: 15px;
        }

        /* Form inside transfer report */
        .transfer-form label {
            display: block;
            margin-bottom: 5px;
            font-weight: 600;
        }
        .transfer-form select,
        .transfer-form input[type="date"] {
            width: 100%;
            padding: 8px;
            margin-bottom: 15px;
            border-radius: 5px;
            border: 1px solid #ccc;
        }
        .transfer-form button {
            width: 100%;
            padding: 10px;
        }
        .export-buttons {
            margin-top: 15px;
            display: flex;
            gap: 10px;
        }
        .export-buttons button {
            flex: 1;
            padding: 8px;
        }
    </style>
</head>
<body>

<!-- Logo -->
<div class="top-logo">
    <img src="logo.png" alt="Human Resource Management Logo">
</div>

<!-- Blue Header -->
<header>
    <h2><i class="fas fa-chart-line"></i> Reports Dashboard</h2>
    <p>Welcome, <?= htmlspecialchars($username) ?> | <a href="dashboard.php" class="back-link">← Back to Dashboard</a></p>
</header>

<div class="container">
    <div class="flex-container">

        <!-- Generate Report Section -->
        <div class="card">
            <h3><i class="fas fa-file-alt"></i> Generate Report</h3>
            <?php if ($error): ?><p class="error"><?= $error ?></p><?php endif; ?>
            <form method="POST" class="mt-3 d-flex flex-wrap gap-3 align-items-end">
                <div>
                    <label for="report_section">Report Type:</label>
                    <select name="report_section" id="report_section" required class="form-select">
                        <option value="">-- Select --</option>
                        <option value="payroll" <?= $section === 'payroll' ? 'selected' : '' ?>>Payroll</option>
                        <option value="employees" <?= $section === 'employees' ? 'selected' : '' ?>>Employees</option>
                        <option value="attendance" <?= $section === 'attendance' ? 'selected' : '' ?>>Attendance</option>
                        <option value="leaves" <?= $section === 'leaves' ? 'selected' : '' ?>>Leave Summary</option>
                    </select>
                </div>
                <div>
                    <label for="start_date">Start Date:</label>
                    <input type="date" name="start_date" id="start_date" class="form-control" value="<?= htmlspecialchars($start) ?>" required>
                </div>
                <div>
                    <label for="end_date">End Date:</label>
                    <input type="date" name="end_date" id="end_date" class="form-control" value="<?= htmlspecialchars($end) ?>" required>
                </div>
                <button type="submit" class="btn btn-primary"><i class="fas fa-search"></i> Generate</button>
            </form>

            <?php if (!empty($reportData) && $reportData->num_rows > 0): ?>
                <form method="POST" class="mt-3">
                    <input type="hidden" name="report_section" value="<?= htmlspecialchars($section) ?>">
                    <input type="hidden" name="start_date" value="<?= htmlspecialchars($start) ?>">
                    <input type="hidden" name="end_date" value="<?= htmlspecialchars($end) ?>">
                    <button type="submit" name="export" value="excel" class="btn btn-success btn-sm">
                        <i class="fas fa-file-excel"></i> Export to Excel
                    </button>
                </form>

                <table class="table mt-3 table-bordered table-hover">
                    <thead class="table-light">
                        <tr>
                            <?php foreach ($reportData->fetch_fields() as $field): ?>
                                <th><?= htmlspecialchars($field->name) ?></th>
                            <?php endforeach; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($row = $reportData->fetch_assoc()): ?>
                            <tr>
                                <?php foreach ($row as $value): ?>
                                    <td><?= htmlspecialchars($value) ?></td>
                                <?php endforeach; ?>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            <?php elseif ($_SERVER['REQUEST_METHOD'] === 'POST'): ?>
                <p class="no-data">📭 No data found for this period.</p>
            <?php endif; ?>
        </div>

        <!-- Employee Transfer Report Section -->
        <div class="card">
            <div class="card-header">
                <h4><i class="fas fa-random"></i> Employee Transfers</h4>
            </div>
            <form method="get" action="reports.php" class="transfer-form">
                <input type="hidden" name="report_type" value="transfers">
                <label for="transfer_type">Transfer Type:</label>
                <select name="transfer_type" id="transfer_type" class="form-select" required>
                    <option value="">-- Select Type --</option>
                    <option value="in" <?= ($_GET['transfer_type'] ?? '') === 'in' ? 'selected' : '' ?>>Internal (In)</option>
                    <option value="out" <?= ($_GET['transfer_type'] ?? '') === 'out' ? 'selected' : '' ?>>External (Out)</option>
                </select>

                <label for="from_date">From Date:</label>
                <input type="date" name="from_date" id="from_date" class="form-control" value="<?= $_GET['from_date'] ?? '' ?>" required>

                <label for="to_date">To Date:</label>
                <input type="date" name="to_date" id="to_date" class="form-control" value="<?= $_GET['to_date'] ?? '' ?>" required>

                <button type="submit" class="btn btn-info text-white mt-3">Generate</button>
            </form>

            <?php if (isset($_GET['report_type']) && $_GET['report_type'] === 'transfers'): ?>
                <?php
                    $type = $_GET['transfer_type'];
                    $from = $_GET['from_date'];
                    $to = $_GET['to_date'];

                    $stmt = $conn->prepare("SELECT t.*, e.full_name FROM transfers t JOIN employees e ON t.employee_id = e.employee_id WHERE t.transfer_type = ? AND DATE(t.transfer_date) BETWEEN ? AND ?");
                    $stmt->bind_param("sss", $type, $from, $to);
                    $stmt->execute();
                    $result = $stmt->get_result();
                ?>
                <div class="table-responsive mt-3">
                    <table class="table table-bordered table-hover">
                        <thead class="table-light">
                            <tr>
                                <th>Employee</th>
                                <th>Type</th>
                                <th>From Dept</th>
                                <th>To Dept</th>
                                <th>Transfer Date</th>
                                <th>Reason</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($result->num_rows): while ($row = $result->fetch_assoc()): ?>
                                <tr>
                                    <td><?= htmlspecialchars($row['full_name']) ?></td>
                                    <td><?= ucfirst($row['transfer_type']) ?></td>
                                    <td><?= htmlspecialchars($row['from_department']) ?></td>
                                    <td><?= htmlspecialchars($row['to_department']) ?></td>
                                    <td><?= htmlspecialchars($row['transfer_date']) ?></td>
                                    <td><?= htmlspecialchars($row['reason']) ?></td>
                                </tr>
                            <?php endwhile; else: ?>
                                <tr><td colspan="6" class="text-center text-muted">No transfer records found.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <form method="post" action="export_transfer.php" class="export-buttons">
                    <input type="hidden" name="type" value="<?= htmlspecialchars($type) ?>">
                    <input type="hidden" name="from" value="<?= htmlspecialchars($from) ?>">
                    <input type="hidden" name="to" value="<?= htmlspecialchars($to) ?>">
                    <button type="submit" name="export_pdf" class="btn btn-danger btn-sm"><i class="fas fa-file-pdf"></i> PDF</button>
                    <button type="submit" name="export_excel" class="btn btn-success btn-sm"><i class="fas fa-file-excel"></i> Excel</button>
                </form>
            <?php endif; ?>
        </div>

    </div>
</div>

</body>
</html>
