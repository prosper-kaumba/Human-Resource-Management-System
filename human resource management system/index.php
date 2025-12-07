<?php
session_start();
$conn = mysqli_connect("localhost", "root", "", "hrm");

if (!$conn) {
    die("Connection failed: " . mysqli_connect_error());
}

$error = '';
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = mysqli_real_escape_string($conn, trim($_POST['username'] ?? ''));
    $email = mysqli_real_escape_string($conn, trim($_POST['email'] ?? ''));
    $password = $_POST['password'] ?? '';

    if (empty($username) || empty($email) || empty($password)) {
        $error = "Please fill in all fields.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Invalid email format.";
    } elseif (strlen($password) < 8) {
        $error = "Password must be at least 8 characters long.";
    } else {
        $check = "SELECT * FROM users WHERE username = '$username' OR email = '$email'";
        $result = mysqli_query($conn, $check);
        if (mysqli_num_rows($result) > 0) {
            $error = "Username or email already exists.";
        } else {
            $Password = password_hash($password, PASSWORD_DEFAULT);
            $sql = "INSERT INTO users (username, email, password) VALUES ('$username', '$email', '$Password')";
            if (mysqli_query($conn, $sql)) {
                header("Location: login.php?success=1");
                exit();
            } else {
                $error = "Registration failed. Please try again.";
            }
        }
    }
}
?>


<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <title>HRM Registration</title>
  <link rel="stylesheet" href="style.css" />
  <style>
    body {
      background: url('WEB PICS/HRM.jpg') no-repeat center center fixed;
      background-size: cover;
      font-family: Arial, sans-serif;
    }

    .form-wrapper {
      max-width: 420px;
      margin: 80px auto;
      background: white;
      padding: 40px 30px;
      border-radius: 12px;
      box-shadow: 0 4px 20px rgba(0,0,0,0.15);
      text-align: center;
    }

    .form-wrapper img {
      width: 70px;
      margin-bottom: 15px;
    }

    .form-wrapper h2 {
      font-size: 22px;
      margin-bottom: 10px;
      color: #007BFF;
    }

    .form-wrapper p.subtitle {
      font-size: 14px;
      color: #666;
      margin-bottom: 25px;
    }

    .form-wrapper input[type="text"],
    .form-wrapper input[type="email"],
    .form-wrapper input[type="password"] {
      width: 100%;
      padding: 12px;
      margin: 10px 0;
      border: 1px solid #ccc;
      border-radius: 8px;
      box-sizing: border-box;
    }

    .form-wrapper button {
      width: 100%;
      background: #007BFF;
      color: white;
      padding: 12px;
      border: none;
      border-radius: 8px;
      font-size: 16px;
      margin-top: 15px;
    }

    .form-wrapper a {
      color: #007BFF;
      text-decoration: none;
      font-size: 14px;
    }

    .form-wrapper .footer {
      margin-top: 20px;
      font-size: 13px;
      color: #888;
    }

    .error-message {
      color: red;
      font-size: 14px;
      margin-top: -5px;
    }
  </style>
</head>
<body>

  <div class="form-wrapper">
    <img src="WEB PICS/HRM.jpg" alt="Human Resource Management">
    <h2>Human Resource Management</h2>
    <p class="subtitle">Human Resource Management</p>

    <?php if ($error): ?>
      <p class="error-message"><?= htmlspecialchars($error) ?></p>
    <?php endif; ?>

    <form method="POST" action="">
      <input type="text" name="username" placeholder="Enter Your Username" required value="<?= htmlspecialchars($_POST['username'] ?? '') ?>" />
      <input type="email" name="email" placeholder="Enter Your Email" required value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" />
      <input type="password" name="password" placeholder="Enter Your Password" required />
      <button type="submit">Sign Up</button>
    </form>

    <div class="footer">
      Already have an account? <a href="login.php">Sign in</a>
    </div>
  </div>

</body>
</html>
