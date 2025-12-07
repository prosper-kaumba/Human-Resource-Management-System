<?php
session_start();
include 'dbconnect.php';
include 'header.php';

if (!isset($_SESSION['username'])) {
    header("Location: login.php");
    exit();
}

$username = $_SESSION['username'];

// Get logged-in user's role
$stmt = $conn->prepare("SELECT employee_id, position FROM employees WHERE full_name = ?");
$stmt->bind_param("s", $username);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$employee_id = $user['employee_id'];
$role = strtolower($user['position']);

if (!in_array($role, ['admin', 'it manager'])) {
    die("Access denied.");
}

$alert = '';

// Fetch all employees
$employees = $conn->query("SELECT employee_id, full_name, salary FROM employees ORDER BY full_name")->fetch_all(MYSQLI_ASSOC);

// === Process Salary for All Employees ===
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['process_salary'])) {
    $month_year = $_POST['month_year'];
    list($year, $month) = explode('-', $month_year);

    foreach ($employees as $emp) {
        $emp_id = $emp['employee_id'];

        $basic_salary = floatval($_POST['basic_salary'][$emp_id] ?? $emp['salary']);
        $bonuses = floatval($_POST['bonuses'][$emp_id] ?? 0);
        $deductions = floatval($_POST['deductions'][$emp_id] ?? 0);
        $taxes = floatval($_POST['taxes'][$emp_id] ?? 0);

        $stmt = $conn->prepare("SELECT COUNT(*) AS present_days FROM attendance WHERE employee_id=? AND status='Present' AND MONTH(date)=? AND YEAR(date)=?");
        $stmt->bind_param("iii", $emp_id, $month, $year);
        $stmt->execute();
        $present_days = $stmt->get_result()->fetch_assoc()['present_days'];

        $daysInMonth = cal_days_in_month(CAL_GREGORIAN, $month, $year);
        $working_days = 0;
        for ($d = 1; $d <= $daysInMonth; $d++) {
            $dow = date('N', strtotime("$year-$month-$d"));
            if ($dow < 6) $working_days++;
        }

        $daily_rate = $basic_salary / $working_days;
        $absent_days = $working_days - $present_days;
        $absence_deduction = $absent_days * $daily_rate;

        $net_salary = $basic_salary + $bonuses - $deductions - $taxes - $absence_deduction;

        $stmt = $conn->prepare("INSERT INTO payrolls (employee_id, month_year, basic_salary, bonuses, deductions, taxes, absence_deduction, net_salary, status, generated_at)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'Paid', NOW())
            ON DUPLICATE KEY UPDATE basic_salary=?, bonuses=?, deductions=?, taxes=?, absence_deduction=?, net_salary=?, status='Paid'");
        $stmt->bind_param(
            "issdddddddddd",
            $emp_id, $month_year, $basic_salary, $bonuses, $deductions, $taxes, $absence_deduction, $net_salary,
            $basic_salary, $bonuses, $deductions, $taxes, $absence_deduction, $net_salary
        );
        $stmt->execute();
    }

    $alert = "<div class='alert alert-success'>✅ Salaries processed for $month_year</div>";
}

$records = $conn->query("SELECT p.*, e.full_name FROM payrolls p JOIN employees e ON p.employee_id = e.employee_id ORDER BY generated_at DESC");

// === Fetch monthly summary ===
$summary_result = $conn->query("SELECT month_year, COUNT(*) AS employees_paid, SUM(net_salary) AS total_paid FROM payrolls GROUP BY month_year ORDER BY month_year DESC");
$monthly_summaries = $summary_result ? $summary_result->fetch_all(MYSQLI_ASSOC) : [];
?>

<!DOCTYPE html>
<html>
<head>
    <title>Payroll System with Summary</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
</head>
<body class="bg-light">
<div class="container mt-4">
    <h3>💼 Payroll Management</h3>
    <?= $alert ?>

    <!-- 📊 Monthly Summary Table -->
    <div class="card mb-4">
        <div class="card-header">📅 Monthly Payroll Summary</div>
        <div class="card-body">
            <table class="table table-bordered table-sm">
                <thead class="table-light">
                    <tr>
                        <th>Month</th>
                        <th>Employees Paid</th>
                        <th>Total Paid (K)</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($monthly_summaries as $summary): ?>
                    <tr>
                        <td><?= htmlspecialchars($summary['month_year']) ?></td>
                        <td><?= $summary['employees_paid'] ?></td>
                        <td><strong>K<?= number_format($summary['total_paid'], 2) ?></strong></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- 💰 Salary Input Form -->
    <form method="post" class="card p-3 mb-4">
        <h5>📆 Process Salaries</h5>
        <input type="month" name="month_year" class="form-control mb-3" required>

        <div class="table-responsive" style="max-height:400px; overflow:auto;">
            <table class="table table-bordered table-sm">
                <thead class="table-light">
                    <tr>
                        <th>Employee</th>
                        <th>Basic Salary (K)</th>
                        <th>Bonuses (K)</th>
                        <th>Deductions (K)</th>
                        <th>Taxes (K)</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($employees as $emp): ?>
                    <tr>
                        <td><?= htmlspecialchars($emp['full_name']) ?></td>
                        <td><input type="number" step="0.01" name="basic_salary[<?= $emp['employee_id'] ?>]" class="form-control" value="<?= number_format($emp['salary'], 2, '.', '') ?>" required></td>
                        <td><input type="number" step="0.01" name="bonuses[<?= $emp['employee_id'] ?>]" class="form-control" value="0"></td>
                        <td><input type="number" step="0.01" name="deductions[<?= $emp['employee_id'] ?>]" class="form-control" value="0"></td>
                        <td><input type="number" step="0.01" name="taxes[<?= $emp['employee_id'] ?>]" class="form-control" value="0"></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <button name="process_salary" class="btn btn-primary mt-3">Generate Payroll</button>
    </form>

    <!-- 📋 Payroll Records Table -->
    <div class="card">
        <div class="card-header">📄 Payroll History</div>
        <div class="card-body">
            <table class="table table-bordered table-sm">
                <thead class="table-light">
                    <tr>
                        <th>Employee</th>
                        <th>Month</th>
                        <th>Basic</th>
                        <th>Bonuses</th>
                        <th>Deductions</th>
                        <th>Taxes</th>
                        <th>Absence Deduction</th>
                        <th>Net</th>
                        <th>Status</th>
                        <th>Generated</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($row = $records->fetch_assoc()): ?>
                    <tr>
                        <td><?= htmlspecialchars($row['full_name']) ?></td>
                        <td><?= $row['month_year'] ?></td>
                        <td>K<?= number_format($row['basic_salary'], 2) ?></td>
                        <td>K<?= number_format($row['bonuses'], 2) ?></td>
                        <td>K<?= number_format($row['deductions'], 2) ?></td>
                        <td>K<?= number_format($row['taxes'], 2) ?></td>
                        <td>K<?= number_format($row['absence_deduction'], 2) ?></td>
                        <td><strong>K<?= number_format($row['net_salary'], 2) ?></strong></td>
                        <td><span class="badge bg-success">Paid</span></td>
                        <td><?= $row['generated_at'] ?></td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
</body>
</html>