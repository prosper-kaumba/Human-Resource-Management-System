<?php
require_once "dbconnect.php";

$email = $_GET['email'] ?? '';
$code = $_GET['code'] ?? '';
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $new_pass = $_POST['new_password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';

    if ($new_pass !== $confirm) {
        $error = "Passwords do not match.";
    } else {
        $stmt = $conn->prepare("SELECT * FROM employees WHERE email = ? AND rest_code = ?");
        $stmt->bind_param("ss", $email, $code);
        $stmt->execute();
        $res = $stmt->get_result();

        if ($res->num_rows > 0) {
            $stmt = $conn->prepare("UPDATE employees SET password = ?, rest_code = NULL WHERE email = ?");
            $stmt->bind_param("ss", $new_pass, $email);
            $stmt->execute();
            $success = "Password updated successfully. <a href='login.php'>Login</a>";
        } else {
            $error = "Invalid reset link or expired code.";
        }
    }
}
?>

<!DOCTYPE html>
<html>
<head><title>Reset Password</title></head>
<body>
    <h2>🔑 Reset Password</h2>
    <?php if ($error) echo "<p style='color:red'>$error</p>"; ?>
    <?php if ($success) echo "<p style='color:green'>$success</p>"; ?>
    <?php if (!$success): ?>
    <form method="POST">
        <input type="password" name="new_password" placeholder="New Password" required><br><br>
        <input type="password" name="confirm_password" placeholder="Confirm Password" required><br><br>
        <button type="submit">Reset Password</button>
    </form>
    <?php endif; ?>
</body>
</html>
