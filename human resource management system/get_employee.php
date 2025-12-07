<?php
include 'dbconnect.php';

if (isset($_GET['id'])) {
    $id = intval($_GET['id']);

    // Check if table and column exist: adjust if your column is not `full_name`
    $stmt = $conn->prepare("SELECT full_name FROM employees WHERE employee_id = ?");
    
    if (!$stmt) {
        die("Prepare failed: " . $conn->error); // Show exact SQL error
    }

    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($row = $result->fetch_assoc()) {
        echo $row['full_name'];
    } else {
        echo "Employee not found";
    }
}
?>

