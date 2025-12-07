<?php
// Start session only if none started yet
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Check user role for access control
if (!isset($_SESSION['role'])) {
    die("Access denied. No role found in session.");
}

$role = strtolower(trim($_SESSION['role']));

// You can enable this debug line temporarily to check the role value
// echo "DEBUG: Logged in role is '$role'<br>";

$allowed_roles = ['admin', 'it manager'];
if (!in_array($role, $allowed_roles)) {
    die("Access denied. Only admin or IT manager can access this page.");
}

include 'header.php';
include 'dbconnect.php';

// Search employee by employee_id
$search_result = [];
if (isset($_POST['search'])) {
    $employee_id = $_POST['employee_id'] ?? null;
    if ($employee_id) {
        $sql = "SELECT * FROM employees WHERE employee_id = ?";
        $stmt = $conn->prepare($sql);
        if (!$stmt) {
            die("Prepare failed: " . $conn->error);
        }
        $stmt->bind_param("i", $employee_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $search_result = $result->fetch_all(MYSQLI_ASSOC);
    }
}

// Payroll generation
if (isset($_POST['generate_payroll'])) {
    $emp_id = $_POST['emp_id'] ?? null; // This is employee_id
    if (!$emp_id) {
        die("Error: employee_id is missing.");
    }

    $month_year = $_POST['month_year'] ?? '';
    $basic_salary = floatval($_POST['basic_salary'] ?? 0);
    $housing = floatval($_POST['housing_allowance'] ?? 0);
    $transport = floatval($_POST['transport_allowance'] ?? 0);
    $health_shift = floatval($_POST['health_shift'] ?? 0);
    $health_risk = floatval($_POST['health_risk'] ?? 0);
    $taxes = floatval($_POST['taxes'] ?? 0);
    $napsa_ee = floatval($_POST['napsa_ee'] ?? 0);
    $nhima = floatval($_POST['nhima'] ?? 0);
    $funeral_ee = floatval($_POST['funeral_ee'] ?? 0);

    $gross = $basic_salary + $housing + $transport + $health_shift + $health_risk;
    $total_deductions = $taxes + $napsa_ee + $nhima + $funeral_ee;
    $total_payments = $gross;
    $net_salary = $gross - $total_deductions;

    $sql = "INSERT INTO payrolls (
        employee_id, month_year, basic_salary, housing_allowance, transport_allowance,
        health_shift, health_risk, total_deductions, total_payments, taxes, napsa_ee,
        nhima, funeral_ee, net_salary, status, generated_at
    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'Paid', NOW())
    ON DUPLICATE KEY UPDATE
        basic_salary=?, housing_allowance=?, transport_allowance=?, health_shift=?, health_risk=?,
        total_deductions=?, total_payments=?, taxes=?, napsa_ee=?, nhima=?, funeral_ee=?, net_salary=?, status='Paid'";

    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        die("Prepare failed: " . $conn->error);
    }

    $stmt->bind_param(
        "isdddddddddddddddddddddddd",
        $emp_id, $month_year, $basic_salary, $housing, $transport, $health_shift, $health_risk,
        $total_deductions, $total_payments, $taxes, $napsa_ee, $nhima, $funeral_ee, $net_salary,
        $basic_salary, $housing, $transport, $health_shift, $health_risk,
        $total_deductions, $total_payments, $taxes, $napsa_ee, $nhima, $funeral_ee, $net_salary
    );

    if (!$stmt->execute()) {
        die("Execute failed: " . $stmt->error);
    }

    // Fetch employee email to send payslip
    $emp_stmt = $conn->prepare("SELECT full_name, email FROM employees WHERE employee_id = ?");
    if (!$emp_stmt) {
        die("Prepare failed (email fetch): " . $conn->error);
    }
    $emp_stmt->bind_param("i", $emp_id);
    $emp_stmt->execute();
    $emp_result = $emp_stmt->get_result();

    if ($emp_data = $emp_result->fetch_assoc()) {
        $to = $emp_data['email'];
        $subject = "Payslip for $month_year";
        $body = "<p>Hello <strong>" . htmlspecialchars($emp_data['full_name']) . "</strong>,</p>
                 <p>Your salary for <b>$month_year</b> has been processed.</p>
                 <p><strong>Breakdown:</strong><br>
                 Basic Salary: K" . number_format($basic_salary, 2) . "<br>
                 Housing Allowance: K" . number_format($housing, 2) . "<br>
                 Transport Allowance: K" . number_format($transport, 2) . "<br>
                 Health Shift: K" . number_format($health_shift, 2) . "<br>
                 Health Risk: K" . number_format($health_risk, 2) . "<br>
                 Total Deductions: K" . number_format($total_deductions, 2) . "<br>
                 Total Payments: K" . number_format($total_payments, 2) . "<br>
                 Taxes: K" . number_format($taxes, 2) . "<br>
                 NAPSA: K" . number_format($napsa_ee, 2) . "<br>
                 NHIMA: K" . number_format($nhima, 2) . "<br>
                 Funeral: K" . number_format($funeral_ee, 2) . "<br>
                 <strong>Net Salary: K" . number_format($net_salary, 2) . "</strong></p>
                 <p>Regards,<br>HR Department</p>";

        $headers = "MIME-Version: 1.0\r\n";
        $headers .= "Content-type:text/html;charset=UTF-8\r\n";

        // Optionally add From header if mail() on Windows complains
        // $headers .= "From: no-reply@yourdomain.com\r\n";

        mail($to, $subject, $body, $headers);

        echo "<div class='alert alert-success'>Payroll generated and email sent to " . htmlspecialchars($emp_data['email']) . "!</div>";
    } else {
        echo "<div class='alert alert-warning'>Employee not found for payroll email.</div>";
    }
}

?>

<div class="container mt-4">
    <h2>Payroll Management</h2>
    <form method="POST" class="mb-4">
        <div class="input-group">
            <input type="number" name="employee_id" class="form-control" placeholder="Enter Employee ID" required>
            <button type="submit" name="search" class="btn btn-primary">Search</button>
        </div>
    </form>

    <?php if (!empty($search_result)): ?>
        <form method="POST">
            <input type="hidden" name="emp_id" value="<?= htmlspecialchars($search_result[0]['employee_id']) ?>">
            <input type="month" name="month_year" class="form-control mb-3" required>
            <table class="table table-bordered table-sm">
                <thead class="table-light">
                    <tr>
                        <th>Employee</th>
                        <th>Basic</th>
                        <th>Housing</th>
                        <th>Transport</th>
                        <th>Health Shift</th>
                        <th>Health Risk</th>
                        <th>Taxes</th>
                        <th>NAPSA</th>
                        <th>NHIMA</th>
                        <th>Funeral</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td><?= htmlspecialchars($search_result[0]['full_name']) ?></td>
                        <td><input type="number" name="basic_salary" step="0.01" class="form-control" value="<?= htmlspecialchars($search_result[0]['salary']) ?>" required></td>
                        <td><input type="number" name="housing_allowance" step="0.01" class="form-control" value="0"></td>
                        <td><input type="number" name="transport_allowance" step="0.01" class="form-control" value="0"></td>
                        <td><input type="number" name="health_shift" step="0.01" class="form-control" value="0"></td>
                        <td><input type="number" name="health_risk" step="0.01" class="form-control" value="0"></td>
                        <td><input type="number" name="taxes" step="0.01" class="form-control" value="0"></td>
                        <td><input type="number" name="napsa_ee" step="0.01" class="form-control" value="0"></td>
                        <td><input type="number" name="nhima" step="0.01" class="form-control" value="0"></td>
                        <td><input type="number" name="funeral_ee" step="0.01" class="form-control" value="0"></td>
                    </tr>
                </tbody>
            </table>
            <button type="submit" name="generate_payroll" class="btn btn-success">Generate Payroll</button>
        </form>
    <?php endif; ?>
</div>

<footer class="text-center mt-4 mb-2 text-muted">
    <hr>
    <p>&copy; <?= date("Y") ?> Human Resource Management System | Developed by Kaumba Prosper</p>
</footer>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
