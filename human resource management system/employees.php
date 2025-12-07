<?php
session_start();
require_once "dbconnect.php";
require_once "header.php";

$role = $_SESSION['role'] ?? 'employee';

if (!in_array($role, ['admin', 'it manager'])) {
    die("Access denied.");
}


$edit_mode = false;
$edit_data = null;

// DELETE
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    $stmt = $conn->prepare("DELETE FROM employees WHERE employee_id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    header("Location: employees.php?deleted=1");
    exit();
}

// EDIT
if (isset($_GET['edit'])) {
    $id = intval($_GET['edit']);
    $result = $conn->prepare("SELECT * FROM employees WHERE employee_id = ?");
    $result->bind_param("i", $id);
    $result->execute();
    $res = $result->get_result();
    if ($res && $res->num_rows > 0) {
        $edit_data = $res->fetch_assoc();
        $edit_mode = true;
    }
}

// ADD / UPDATE
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_employee'])) {
    $fullname = $_POST['full_name'];
    $nrc = $_POST['nrc'];
    $gender = $_POST['gender'];
    $email = $_POST['email'];
    $dept = $_POST['department'];
    $position = $_POST['position'];
    $hire_date = $_POST['hire_date'];
    $salary = $_POST['salary'];
    $phone = $_POST['phone_number'];
    $address = $_POST['address'];
    $role_field = $_POST['role'];

    if (!empty($_POST['employee_id'])) {
        $id = intval($_POST['employee_id']);
        $stmt = $conn->prepare("UPDATE employees SET full_name=?, gender=?, nrc=?, email=?, department=?, position=?, hire_date=?, salary=?, phone_number=?, address=?, role=? WHERE employee_id=?");
        $stmt->bind_param("sssssssssssi", $fullname, $gender, $nrc, $email, $dept, $position, $hire_date, $salary, $phone, $address, $role_field, $id);
    } else {
        $stmt = $conn->prepare("INSERT INTO employees (full_name, gender, nrc, email, department, position, hire_date, salary, phone_number, address, role) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("sssssssssss", $fullname, $gender, $nrc, $email, $dept, $position, $hire_date, $salary, $phone, $address, $role_field);
    }
    $stmt->execute();
    header("Location: employees.php?success=1");
    exit();
}

// PAGINATION + SEARCH
$limit = 5;
$page = isset($_GET['page']) ? max((int)$_GET['page'], 1) : 1;
$search = trim($_GET['search'] ?? '');
$offset = ($page - 1) * $limit;

$where = "";
$binds = [];
if (!empty($search)) {
    $where = "WHERE full_name LIKE ? OR email LIKE ? OR department LIKE ? OR position LIKE ?";
    $searchTerm = "%$search%";
    $binds = [$searchTerm, $searchTerm, $searchTerm, $searchTerm];
}

$count_sql = "SELECT COUNT(*) as total FROM employees $where";
$count_stmt = $conn->prepare($count_sql);
if ($where) {
    $count_stmt->bind_param("ssss", ...$binds);
}
$count_stmt->execute();
$count_stmt->bind_result($total);
$count_stmt->fetch();
$count_stmt->close();
$total_pages = max(ceil($total / $limit), 1);

$sql = "SELECT * FROM employees ";
if ($where) {
    $sql .= $where . " ";
}
$sql .= "ORDER BY full_name DESC LIMIT ?, ?";

$stmt = $conn->prepare($sql);
if ($where) {
    $types = "ssssii";
    $params = array_merge($binds, [$offset, $limit]);
    $stmt->bind_param($types, ...$params);
} else {
    $stmt->bind_param("ii", $offset, $limit);
}
$stmt->execute();
$result = $stmt->get_result();

// AJAX only content
if (isset($_GET['ajax'])) {
    ob_clean(); ?>
    <div class="table-responsive">
        <table class="table table-bordered table-hover">
            <thead class="table-light">
                <tr>
                    <th>Name</th><th>Gender</th><th>NRC</th><th>Email</th><th>Department</th>
                    <th>Position</th><th>Address</th><th>Role</th><th>Hire Date</th><th>Salary</th><th>Phone</th>
                </tr>
            </thead>
            <tbody>
            <?php if ($result->num_rows): while ($row = $result->fetch_assoc()): ?>
                <tr data-id="<?= $row['employee_id'] ?>" style="cursor:pointer;">
                    <td><?= htmlspecialchars($row['full_name']) ?></td>
                    <td><?= htmlspecialchars($row['gender']) ?></td>
                    <td><?= htmlspecialchars($row['nrc']) ?></td>
                    <td><?= htmlspecialchars($row['email']) ?></td>
                    <td><?= htmlspecialchars($row['department']) ?></td>
                    <td><?= htmlspecialchars($row['position']) ?></td>
                    <td><?= htmlspecialchars($row['address']) ?></td>
                    <td><?= htmlspecialchars($row['role']) ?></td>
                    <td><?= htmlspecialchars($row['hire_date']) ?></td>
                    <td>ZMW <?= number_format($row['salary'], 2) ?></td>
                    <td><?= htmlspecialchars($row['phone_number']) ?></td>
                </tr>
            <?php endwhile; else: ?>
                <tr><td colspan="11" class="text-center text-muted">No employees found.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
    <?php if ($total_pages > 1): ?>
        <nav>
            <ul class="pagination justify-content-center">
                <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                    <li class="page-item <?= ($i == $page) ? 'active' : '' ?>">
                        <a href="#" class="page-link" data-page="<?= $i ?>"><?= $i ?></a>
                    </li>
                <?php endfor; ?>
            </ul>
        </nav>
    <?php endif;
    exit();
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Employee Management</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container mt-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2>👥 Employee Management</h2>
        <a href="dashboard.php" class="btn btn-secondary btn-sm">⬅️ Back to Dashboard</a>
    </div>

    <?php if (isset($_GET['success'])): ?>
        <div class="alert alert-success">✅ Employee saved successfully!</div>
    <?php elseif (isset($_GET['deleted'])): ?>
        <div class="alert alert-warning">🗑️ Employee deleted successfully!</div>
    <?php endif; ?>

    <div class="card mb-5 shadow-sm">
        <div class="card-header bg-primary text-white">
            <?= $edit_mode ? '✏️ Edit Employee' : '➕ Add New Employee' ?>
        </div>
        <div class="card-body">
            <form method="post" class="row g-3">
                <input type="hidden" name="add_employee" value="1">
                <?php if ($edit_mode): ?>
                    <input type="hidden" name="employee_id" value="<?= $edit_data['employee_id'] ?>">
                <?php endif; ?>
                <div class="col-md-6"><input type="text" name="full_name" class="form-control" placeholder="Full Name" value="<?= htmlspecialchars($edit_data['full_name'] ?? '') ?>" required></div>
                <div class="col-md-6">
                    <select name="gender" class="form-control" required>
                        <option value="">-- Select Gender --</option>
                        <option value="Male" <?= ($edit_data['gender'] ?? '') == 'Male' ? 'selected' : '' ?>>Male</option>
                        <option value="Female" <?= ($edit_data['gender'] ?? '') == 'Female' ? 'selected' : '' ?>>Female</option>
                    </select>
                </div>
                <div class="col-md-6">
                    <input type="text" name="nrc" class="form-control" placeholder="XXXXXX/XX/X" maxlength="15" value="<?= htmlspecialchars($edit_data['nrc'] ?? '') ?>" pattern="\d{6}/\d{2}/\d" title="Format: XXXXXX/XX/X" required>
                </div>
                <div class="col-md-6"><input type="email" name="email" class="form-control" placeholder="Email" value="<?= htmlspecialchars($edit_data['email'] ?? '') ?>" required></div>
                <div class="col-md-4"><input type="text" name="department" class="form-control" placeholder="Department" value="<?= htmlspecialchars($edit_data['department'] ?? '') ?>" required></div>
                <div class="col-md-4"><input type="text" name="position" class="form-control" placeholder="Position" value="<?= htmlspecialchars($edit_data['position'] ?? '') ?>" required></div>
                <div class="col-md-4"><input type="date" name="hire_date" class="form-control" value="<?= htmlspecialchars($edit_data['hire_date'] ?? '') ?>" required></div>
                <div class="col-md-6"><input type="number" step="0.01" name="salary" class="form-control" placeholder="Salary" value="<?= htmlspecialchars($edit_data['salary'] ?? '') ?>" required></div>
                <div class="col-md-6"><input type="text" name="phone_number" class="form-control" placeholder="Phone Number" value="<?= htmlspecialchars($edit_data['phone_number'] ?? '') ?>" required></div>
                <div class="col-md-6"><input type="text" name="address" class="form-control" placeholder="Address" value="<?= htmlspecialchars($edit_data['address'] ?? '') ?>"></div>
                <div class="col-md-6"><input type="text" name="role" class="form-control" placeholder="Role" value="<?= htmlspecialchars($edit_data['role'] ?? '') ?>"></div>
                <div class="col-12 d-flex justify-content-between">
                    <button class="btn btn-success"><?= $edit_mode ? '📁 Update' : '➕ Add' ?> Employee</button>
                </div>
            </form>
        </div>
    </div>

    <div class="mb-3">
        <input type="text" id="search" class="form-control" placeholder="🔍 Live Search by name, email, department..." onkeyup="loadEmployees()">
    </div>

    <div id="employeeTable"></div>

    <!-- Move buttons here so they are always visible -->
    <div class="d-flex justify-content-start gap-2 mt-3">
        <button id="editBtn" class="btn btn-warning" disabled>Edit Selected</button>
        <button id="deleteBtn" class="btn btn-danger" disabled>Delete Selected</button>
    </div>
</div>

<script>
let selectedEmployeeId = null;

function loadEmployees(page = 1) {
    const query = document.getElementById('search').value;
    fetch(`employees.php?ajax=1&page=${page}&search=${encodeURIComponent(query)}`)
        .then(res => res.text())
        .then(data => {
            document.getElementById('employeeTable').innerHTML = data;
            selectedEmployeeId = null;
            document.getElementById('editBtn').disabled = true;
            document.getElementById('deleteBtn').disabled = true;
            attachRowListeners();
        });
}

function attachRowListeners() {
    document.querySelectorAll('#employeeTable table tbody tr').forEach(row => {
        row.addEventListener('click', () => {
            document.querySelectorAll('#employeeTable table tbody tr').forEach(tr => tr.classList.remove('table-primary'));
            row.classList.add('table-primary');
            selectedEmployeeId = row.dataset.id;
            document.getElementById('editBtn').disabled = false;
            document.getElementById('deleteBtn').disabled = false;
        });
    });
}

document.getElementById('editBtn').addEventListener('click', function () {
    if (selectedEmployeeId) {
        window.location.href = `employees.php?edit=${selectedEmployeeId}`;
    }
});

document.getElementById('deleteBtn').addEventListener('click', function () {
    if (selectedEmployeeId && confirm('Delete this employee?')) {
        window.location.href = `employees.php?delete=${selectedEmployeeId}`;
    }
});

document.addEventListener("click", function (e) {
    if (e.target.classList.contains("page-link")) {
        e.preventDefault();
        loadEmployees(e.target.dataset.page);
    }
});

window.onload = loadEmployees;
</script>
</body>
</html>
