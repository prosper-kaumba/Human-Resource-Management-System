<?php
include 'dbconnect.php';

if (!isset($_GET['month_year'])) {
    die("Month not selected.");
}

$month = $_GET['month_year'];

header("Content-Type: application/vnd.ms-excel");
header("Content-Disposition: attachment; filename=payroll_$month.xls");
header("Pragma: no-cache");
header("Expires: 0");

echo "<table border='1'>";
echo "<tr>
    <th>Employee ID</th>
    <th>Full Name</th>
    <th>Month</th>
    <th>Basic Salary</th>
    <th>Housing Allowance</th>
    <th>Transport Allowance</th>
    <th>Health Shift</th>
    <th>Health Risk</th>
    <th>PAYE</th>
    <th>NAPSA EE</th>
    <th>NHIMA</th>
    <th>Funeral EE</th>
    <th>Total Payments</th>
    <th>Total Deductions</th>
    <th>Net Salary</th>
</tr>";

$query = "SELECT p.*, e.full_name FROM payrolls p
          JOIN employees e ON p.employee_id = e.employee_id
          WHERE p.month_year = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("s", $month);
$stmt->execute();
$result = $stmt->get_result();

while ($row = $result->fetch_assoc()) {
    echo "<tr>
        <td>{$row['employee_id']}</td>
        <td>{$row['full_name']}</td>
        <td>{$row['month_year']}</td>
        <td>{$row['basic_salary']}</td>
        <td>{$row['housing_allowance']}</td>
        <td>{$row['transport_allowance']}</td>
        <td>{$row['health_shift']}</td>
        <td>{$row['health_risk']}</td>
        <td>{$row['paye']}</td>
        <td>{$row['napsa_ee']}</td>
        <td>{$row['nhima']}</td>
        <td>{$row['funeral_ee']}</td>
        <td>{$row['total_payments']}</td>
        <td>{$row['total_deductions']}</td>
        <td>{$row['net_salary']}</td>
    </tr>";
}

echo "</table>";
?>
