<?php
session_start();

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $input_code = $_POST['code'] ?? '';
    if ($input_code == $_SESSION['reset_code']) {
        header("Location: reset_password.php");
        exit();
    } else {
        $error = "Invalid code.";
    }
}
?>

<!DOCTYPE html>
<html>
<head><title>Enter Code</title></head>
<body>
<div class="form-container">
    <h2>Enter 4-digit Code</h2>
    <?php if (!empty($error)) echo "<p style='color:red;'>$error</p>"; ?>
    <form method="POST">
        <input type="number" name="code" placeholder="Enter code" required />
        <button type="submit">Verify</button>
    </form>
</div>
</body>
</html>
