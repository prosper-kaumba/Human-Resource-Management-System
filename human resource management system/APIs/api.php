<?php
header("Content-Type: application/json");
include 'dbconnect.php';

// Allow CORS if needed
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST");
header("Access-Control-Allow-Headers: Content-Type");

$method = $_SERVER['REQUEST_METHOD'];
$type = $_GET['type'] ?? '';

switch ($method) {
    case 'GET':
        handleGET($conn, $type);
        break;

    case 'POST':
        handlePOST($conn, $type);
        break;

    default:
        echo json_encode(["error" => "Unsupported request method."]);
}

function handleGET($conn, $type) {
    switch ($type) {
        case 'employees':
            $result = $conn->query("SELECT * FROM employees");
            echo json_encode($result->fetch_all(MYSQLI_ASSOC));
            break;

        case 'jobs':
            $result = $conn->query("SELECT * FROM recruitments WHERE status = 'open'");
            echo json_encode($result->fetch_all(MYSQLI_ASSOC));
            break;

        case 'payroll':
            $result = $conn->query("SELECT * FROM payroll");
            echo json_encode($result->fetch_all(MYSQLI_ASSOC));
            break;

        case 'leaves':
            $result = $conn->query("SELECT * FROM leaves");
            echo json_encode($result->fetch_all(MYSQLI_ASSOC));
            break;

        default:
            echo json_encode(["error" => "Invalid type for GET."]);
    }
}

function handlePOST($conn, $type) {
    $data = json_decode(file_get_contents("php://input"), true);

    switch ($type) {
        case 'employee':
            $stmt = $conn->prepare("INSERT INTO employees (full_name, email, department, position, hire_date, salary, phone_number) VALUES (?, ?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("sssssss", $data['full_name'], $data['email'], $data['department'], $data['position'], $data['hire_date'], $data['salary'], $data['phone_number']);
            $stmt->execute();
            echo json_encode(["success" => true, "id" => $conn->insert_id]);
            break;

        case 'leave':
            $stmt = $conn->prepare("INSERT INTO leaves (employee_id, start_date, end_date, reason, status) VALUES (?, ?, ?, ?, 'Pending')");
            $stmt->bind_param("isss", $data['employee_id'], $data['start_date'], $data['end_date'], $data['reason']);
            $stmt->execute();
            echo json_encode(["success" => true, "id" => $conn->insert_id]);
            break;

        default:
            echo json_encode(["error" => "Invalid type for POST."]);
    }
}
?>


<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>HRM API Tester</title>
  <style>
    body {
      font-family: Arial, sans-serif;
      margin: 30px;
      background-color: #f2f2f2;
    }
    h2 {
      color: #333;
    }
    .section {
      background: white;
      padding: 20px;
      margin-bottom: 30px;
      border-radius: 10px;
      box-shadow: 0 1px 4px rgba(0,0,0,0.1);
    }
    label {
      display: block;
      margin-top: 10px;
    }
    input, textarea {
      width: 100%;
      padding: 8px;
      margin-top: 5px;
    }
    button {
      margin-top: 15px;
      padding: 10px 20px;
      background-color: #007bff;
      border: none;
      color: white;
      cursor: pointer;
      border-radius: 5px;
    }
    pre {
      background: #eee;
      padding: 10px;
      border-radius: 5px;
      max-height: 300px;
      overflow: auto;
    }
  </style>
</head>
<body>

  <h2>🔍 GET API Data</h2>
  <div class="section">
    <label for="getType">Select Data Type:</label>
    <select id="getType">
      <option value="employees">Employees</option>
      <option value="jobs">Jobs</option>
      <option value="payroll">Payroll</option>
      <option value="leaves">Leaves</option>
    </select>
    <button onclick="fetchData()">Fetch</button>
    <pre id="getOutput"></pre>
  </div>

  <h2>📝 POST New Employee</h2>
  <div class="section">
    <label>Full Name:</label>
    <input type="text" id="emp_name">
    <label>Email:</label>
    <input type="email" id="emp_email">
    <label>Department:</label>
    <input type="text" id="emp_dept">
    <label>Position:</label>
    <input type="text" id="emp_position">
    <label>Hire Date:</label>
    <input type="date" id="emp_hire">
    <label>Salary:</label>
    <input type="number" id="emp_salary">
    <label>Phone:</label>
    <input type="text" id="emp_phone">
    <button onclick="submitEmployee()">Submit Employee</button>
    <pre id="postOutput"></pre>
  </div>

  <script>
    const baseURL = 'http://localhost/yourpath/api.php';

    function fetchData() {
      const type = document.getElementById('getType').value;
      fetch(`${baseURL}?type=${type}`)
        .then(res => res.json())
        .then(data => {
          document.getElementById('getOutput').textContent = JSON.stringify(data, null, 2);
        })
        .catch(err => {
          document.getElementById('getOutput').textContent = 'Error: ' + err;
        });
    }

    function submitEmployee() {
      const data = {
        full_name: document.getElementById('emp_name').value,
        email: document.getElementById('emp_email').value,
        department: document.getElementById('emp_dept').value,
        position: document.getElementById('emp_position').value,
        hire_date: document.getElementById('emp_hire').value,
        salary: document.getElementById('emp_salary').value,
        phone_number: document.getElementById('emp_phone').value
      };

      fetch(`${baseURL}?type=employee`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(data)
      })
      .then(res => res.json())
      .then(response => {
        document.getElementById('postOutput').textContent = JSON.stringify(response, null, 2);
      })
      .catch(err => {
        document.getElementById('postOutput').textContent = 'Error: ' + err;
      });
    }
  </script>
</body>
</html>
