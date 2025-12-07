<?php
session_start();
require_once 'dbconnect.php';

$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');

    if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
        // Check if email exists
        $stmt = $conn->prepare("SELECT employee_id, full_name FROM employees WHERE email = ?");
        if (!$stmt) {
            die("Database error: " . $conn->error);
        }
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $res = $stmt->get_result();

        if ($res->num_rows === 1) {
            $user = $res->fetch_assoc();

            // Generate reset code (e.g. 6 digit numeric) and expiry (valid for 1 hour)
            $reset_code = random_int(100000, 999999);
            $expires = date('Y-m-d H:i:s', time() + 3600);

            // Store reset_code and expiry in DB
            $update = $conn->prepare("UPDATE employees SET reset_code = ?, reset_expires = ? WHERE employee_id = ?");
            if (!$update) {
                die("Database error: " . $conn->error);
            }
            $update->bind_param("isi", $reset_code, $expires, $user['employee_id']);
            $update->execute();

            // Generate reset link
            $resetLink = "http://human /reset_password.php?code=$reset_code&email=" . urlencode($email);

            // Create email body
            $subject = "Password Reset Request";
            $body = "Hello " . htmlspecialchars($user['full_name']) . ",<br><br>";
            $body .= "We received a request to reset your password. Use the code below or click the link to reset it:<br><br>";
            $body .= "<strong>Reset Code: $reset_code</strong><br><br>";
            $body .= "Or click the link below:<br>";
            $body .= "<a href='$resetLink'>$resetLink</a><br><br>";
            $body .= "This code/link will expire in 1 hour.<br><br>";
            $body .= "If you didn't request a password reset, please ignore this email.<br><br>";
            $body .= "Regards,<br>HR Department";

            // Send email (you need to configure mail sending logic here)
            // mail($email, $subject, $body, "Content-type:text/html;charset=UTF-8");

            // Show confirmation
            $message = "Reset instructions sent. <a href='$resetLink'>Click here to reset your password</a>";
        } else {
            $message = "No account found with that email address.";
        }
    } else {
        $message = "Please enter a valid email address.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <title>Forgot Password</title>
    <style>
        body {
            background: #f0f4f8;
            font-family: Arial, sans-serif;
            color: #333;
            display: flex;
            justify-content: center;
            align-items: center;
            height: 100vh;
            margin: 0;
        }
        .forgot-container {
            background: white;
            padding: 30px 40px;
            border-radius: 8px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
            width: 360px;
            text-align: center;
        }
        h2 {
            margin-bottom: 20px;
            color: #007bff;
        }
        form input[type="email"] {
            width: 100%;
            padding: 10px;
            margin-top: 6px;
            margin-bottom: 16px;
            border: 1px solid #ccc;
            border-radius: 4px;
            font-size: 14px;
        }
        form button {
            background-color: #007bff;
            color: white;
            border: none;
            padding: 12px;
            width: 100%;
            border-radius: 4px;
            font-size: 16px;
            cursor: pointer;
            transition: background-color 0.3s ease;
        }
        form button:hover {
            background-color: #0056b3;
        }
        p.message {
            margin-bottom: 15px;
            font-weight: 600;
            color: #d9534f;
        }
        p.message.success {
            color: #28a745;
        }
        a.login-link {
            display: block;
            margin-top: 20px;
            color: #007bff;
            text-decoration: none;
            font-weight: 600;
        }
        a.login-link:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body>
    <div class="forgot-container">
        <h2>Forgot Password</h2>

        <?php if ($message): ?>
            <p class="message <?= strpos($message, 'sent') !== false ? 'success' : '' ?>"><?= $message ?></p>
        <?php endif; ?>

        <form method="post" novalidate>
            <label for="email">Enter your email address:</label><br />
            <input type="email" id="email" name="email" required autocomplete="email" /><br />
            <button type="submit">Send Reset Code</button>
        </form>

        <a href="login.php" class="login-link">Back to Login</a>
    </div>
</body>
</html>
