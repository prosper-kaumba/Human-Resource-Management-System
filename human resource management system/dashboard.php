<?php 
session_start();
require_once 'dbconnect.php';

if (!isset($_SESSION['username'])) {
    header("Location: login.php");
    exit();
}
$username = $_SESSION['username'];

// Get user role
$stmt = $conn->prepare("SELECT role FROM employees WHERE full_name = ?");
$stmt->bind_param("s", $username);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();
$role = $user['role'] ?? 'employee';

// Fetch dynamic data
function getCount($query) {
    global $conn;
    $res = $conn->query($query);
    return $res ? $res->fetch_assoc()['total'] : 0;
}
$month = date('m');
$year = date('Y');

$totalEmployees   = getCount("SELECT COUNT(*) AS total FROM employees");
$pendingLeaves    = getCount("SELECT COUNT(*) AS total FROM leaves WHERE status = 'Pending'");
$newEmployees     = getCount("SELECT COUNT(*) AS total FROM employees WHERE MONTH(hire_date) = '$month' AND YEAR(hire_date) = '$year'");
$payrollCount     = getCount("SELECT COUNT(*) AS total FROM payrolls WHERE MONTH(generated_at) = '$month' AND YEAR(generated_at) = '$year'");
$openJobs         = getCount("SELECT COUNT(*) AS total FROM recruitments WHERE status = 'Open'");
$applications     = getCount("SELECT COUNT(*) AS total FROM applications");

$monthlyPayroll = "ZMW 0.00";
$res = $conn->query("SELECT SUM(net_salary) AS total FROM payrolls WHERE MONTH(generated_at) = '$month' AND YEAR(generated_at) = '$year'");
if ($res && $row = $res->fetch_assoc()) {
    $monthlyPayroll = "ZMW " . number_format($row['total'], 2);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <title>HRM Dashboard</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" />
  <style>
    :root {
      --bg-color: #f9f9f9;
      --text-color: #333;
      --card-bg: #87ceeb;
      --card-text: #ffffff;
      --sidebar-bg: #90f792ff;
      --header-bg: #007bff;
      --link-color: #ffffff;
    }
    [data-theme="dark"] {
      --bg-color: #222;
      --text-color: #eee;
      --card-bg: #4682b4;
      --card-text: #ffffff;
      --sidebar-bg: #333;
      --header-bg: #0056b3;
      --link-color: #66bfff;
    }

    body {
      margin: 0;
      font-family: Arial, sans-serif;
      background: var(--bg-color);
      color: var(--text-color);
    }
    header {
      background: var(--header-bg);
      color: white;
      padding: 15px 20px;
      display: flex;
      justify-content: space-between;
      align-items: center;
    }
    .container {
      display: flex;
    }
    .sidebar {
      width: 220px;
      background: var(--sidebar-bg);
      min-height: 100vh;
      padding-top: 20px;
      transition: width 0.3s;
      overflow: auto;
    }
    .sidebar.collapsed {
      width: 60px;
    }
    .sidebar a {
      display: block;
      padding: 12px 20px;
      color: var(--text-color);
      text-decoration: none;
      white-space: nowrap;
    }
    .sidebar a:hover {
      background: rgba(0,0,0,0.1);
      color: var(--link-color);
    }
    .sidebar .submenu {
      display: none;
      padding-left: 20px;
    }
    .sidebar .submenu a {
      padding: 8px 20px;
      font-size: 0.9em;
    }
    .sidebar a.toggle-submenu {
      cursor: pointer;
      position: relative;
    }
    .sidebar a.toggle-submenu::after {
      content: "▸";
      position: absolute;
      right: 20px;
      transition: transform 0.3s ease;
    }
    .sidebar a.toggle-submenu.active::after {
      transform: rotate(90deg);
    }
    .main-content {
      flex: 1;
      padding: 20px;
    }
    .dashboard-cards {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
      gap: 15px;
      margin-bottom: 30px;
    }
    .card {
      background: var(--card-bg);
      padding: 20px;
      border-radius: 10px;
      text-align: center;
      box-shadow: 0 2px 6px rgba(0,0,0,0.1);
      transition: transform 0.2s;
      color: var(--card-text);
      cursor: pointer;
    }
    .card:hover {
      transform: scale(1.02);
      box-shadow: 0 4px 12px rgba(0,0,0,0.2);
    }
    .card a {
      color: var(--link-color);
      text-decoration: none;
    }
    .activities ul {
      list-style-type: disc;
      padding-left: 20px;
    }
    .toggle-btn {
      margin-left: auto;
      margin-right: 15px;
      cursor: pointer;
      background: none;
      border: none;
      color: white;
      font-size: 1.2em;
    }
  </style>
</head>
<body data-theme="light">
<header>
  <h1>HRM Dashboard</h1>
  <div>
    <span>Welcome, <?= htmlspecialchars($username) ?></span>
    <button class="toggle-btn" onclick="toggleTheme()" title="Toggle Dark/Light Theme">🌓</button>
    <a href="logout.php" class="logout" style="color:white; text-decoration:none; margin-left: 10px;">Logout</a>
  </div>
</header>

<div class="container">
  <nav class="sidebar" id="sidebar">
    <a href="employees.php"><i class="fas fa-users"></i> <span class="link-text">Employees</span></a>
    <a href="recruitment.php"><i class="fas fa-briefcase"></i> <span class="link-text">Recruitment</span></a>
    <a href="leaves.php"><i class="fas fa-calendar-alt"></i> <span class="link-text">Leaves</span></a>
    <a href="#" class="toggle-submenu" id="payrollToggle"><i class="fas fa-money-bill"></i> <span class="link-text">Payroll</span></a>
    <div class="submenu" id="payrollSubmenu">
      <a href="payroll.php">View Payroll</a>
      <a href="generate_payroll.php">Generate Payroll</a>
    </div>
    <a href="attendances.php"><i class="fas fa-clock"></i> <span class="link-text">Attendances</span></a>
    <a href="applications.php"><i class="fas fa-file-alt"></i> <span class="link-text">Applications</span></a>
    <a href="reports.php"><i class="fas fa-chart-bar"></i> <span class="link-text">Reports</span></a>
    <a href="#" id="sidebarToggle"><i class="fas fa-bars"></i> <span class="link-text">Toggle Sidebar</span></a>
  </nav>

  <main class="main-content">
    <div class="dashboard-cards">
      <a href="employees.php"><div class="card"><h3>Total Employees</h3><p><?= $totalEmployees ?></p></div></a>
      <a href="payroll.php"><div class="card"><h3>Monthly Payroll</h3><p><?= $monthlyPayroll ?></p></div></a>
      <a href="leaves.php"><div class="card"><h3>Pending Leaves</h3><p><?= $pendingLeaves ?></p></div></a>
      <a href="payroll.php"><div class="card"><h3>Payrolls Processed</h3><p><?= $payrollCount ?></p></div></a>
      <a href="recruitment.php"><div class="card"><h3>Open Jobs</h3><p><?= $openJobs ?></p></div></a>
      <a href="applications.php"><div class="card"><h3>Job Applications</h3><p><?= $applications ?></p></div></a>
    </div>

    <section class="activities">
      <h2>Recent Activities</h2>
      <ul>
        <li>New employee(s) this month: <?= $newEmployees ?></li>
        <li>Pending leave requests: <?= $pendingLeaves ?></li>
        <li>Payrolls processed this month: <?= $payrollCount ?></li>
      </ul>
    </section>
  </main>
</div>

<script>
  function toggleTheme() {
    const current = document.body.getAttribute('data-theme');
    const newTheme = current === 'light' ? 'dark' : 'light';
    document.body.setAttribute('data-theme', newTheme);
    localStorage.setItem('theme', newTheme);
  }

  document.addEventListener("DOMContentLoaded", () => {
    // Load saved theme
    const savedTheme = localStorage.getItem('theme') || 'light';
    document.body.setAttribute('data-theme', savedTheme);

    // Payroll submenu toggle
    const payrollToggle = document.getElementById('payrollToggle');
    const payrollSubmenu = document.getElementById('payrollSubmenu');
    payrollToggle.addEventListener('click', e => {
      e.preventDefault();
      payrollSubmenu.style.display = (payrollSubmenu.style.display === 'block') ? 'none' : 'block';
      payrollToggle.classList.toggle('active');
    });

    // Sidebar collapse toggle
    const sidebar = document.getElementById('sidebar');
    const sidebarToggle = document.getElementById('sidebarToggle');
    sidebarToggle.addEventListener('click', e => {
      e.preventDefault();
      sidebar.classList.toggle('collapsed');
    });
  });
</script>
</body>
</html>