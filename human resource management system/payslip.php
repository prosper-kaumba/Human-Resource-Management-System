<?php
session_start();
include 'dbconnect.php';

if (!isset($_GET['payroll_id'])) {
    echo "Missing payroll ID.";
    exit();
}

$payroll_id = $_GET['payroll_id'];
$sql = "SELECT p.*, e.full_name, e.position FROM payrolls p
        JOIN employees e ON p.employee_id = e.employee_id
        WHERE payroll_id = '$payroll_id'";
$result = $conn->query($sql);

if ($result && $row = $result->fetch_assoc()) {

    // Add this check after fetching $row
if ($_SESSION['role'] === 'employee' && $_SESSION['employee_id'] != $row['employee_id']) {
    echo "Access denied. You can only view your own payslip.";
    exit();
}

?>
<!DOCTYPE html>
<html>
<head>
    <title>Payslip</title>
    <style>
        body { font-family: Arial; margin: 40px; }
        .payslip-box { border: 1px solid #000; padding: 20px; width: 70%; }
        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        td, th { border: 1px solid #ddd; padding: 8px; }
        h2 { text-align: center; }
    </style>
</head>
<body>
<div class="payslip-box">
    <h2>Employee Payslip</h2>
    <p><strong>Name:</strong> <?= $row['full_name'] ?></p>
    <p><strong>Position:</strong> <?= $row['position'] ?></p>
    <p><strong>Month:</strong> <?= $row['month_year'] ?></p>

    <h4>Payment Summary</h4>
    <table>
        <tr><th>Description</th><th>Amount (ZMW)</th></tr>
        <tr><td>Basic Salary</td><td><?= number_format($row['basic_salary'], 2) ?></td></tr>
        <tr><td>Housing Allowance</td><td><?= number_format($row['housing_allowance'], 2) ?></td></tr>
        <tr><td>Transport Allowance</td><td><?= number_format($row['transport_allowance'], 2) ?></td></tr>
        <tr><td>Health Shift</td><td><?= number_format($row['health_shift'], 2) ?></td></tr>
        <tr><td>Health Risk</td><td><?= number_format($row['health_risk'], 2) ?></td></tr>
        <tr><td><strong>Total Payments</strong></td><td><strong><?= number_format($row['total_payments'], 2) ?></strong></td></tr>
    </table>

    <h4 class="mt-4">Deductions</h4>
    <table>
        <tr><th>Description</th><th>Amount (ZMW)</th></tr>
        <tr><td>PAYE</td><td><?= number_format($row['paye'], 2) ?></td></tr>
        <tr><td>NAPSA EE</td><td><?= number_format($row['napsa_ee'], 2) ?></td></tr>
        <tr><td>NHIMA</td><td><?= number_format($row['nhima'], 2) ?></td></tr>
        <tr><td>Funeral Insurance</td><td><?= number_format($row['funeral_ee'], 2) ?></td></tr>
        <tr><td><strong>Total Deductions</strong></td><td><strong><?= number_format($row['total_deductions'], 2) ?></strong></td></tr>
    </table>

    <h4>Net Salary: ZMW <?= number_format($row['net_salary'], 2) ?></h4>
</div>
</body>
</html>
<?php
} else {
    echo "Payslip not found.";
}
?>
