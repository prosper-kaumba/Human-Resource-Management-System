<?php 
session_start();
$conn = mysqli_connect("localhost", "root", "", "hrm");

if (!$conn) {
    die("Connection failed: " . mysqli_connect_error());
}

$error = "";


if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = mysqli_real_escape_string($conn, trim($_POST['username'] ?? ''));
    $password = $_POST['password'] ?? '';

    if (empty($username) || empty($password)) {
        $error = "Please enter both username and password.";
    } else {
        $sql = "SELECT * FROM users WHERE username=?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $result = $stmt->get_result();
        $user = $result->fetch_assoc();

        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['username'] = $username;
            $_SESSION['role'] = $user['role'];
            header("Location: dashboard.php");
            exit();
        } else {
            $error = "Invalid username or password.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <title> HRM Login</title>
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
    <img src = "WEB PICS/HRM.jpg" alt="Human Resource Management">
    <h2>Human Resource Management</h2>
    <p class="subtitle">Human Resource Management</p>

    <?php if ($error): ?>
      <p class="error-message"><?= htmlspecialchars($error) ?></p>
    <?php endif; ?>

    <form method="POST" action="">
      <input type="text" name="username" placeholder="Enter Your Username" required value="<?= htmlspecialchars($_POST['username'] ?? '') ?>" />
      <input type="password" name="password" placeholder="Enter Your Password" required minlength="4" />
      <button type="submit">Sign In</button>
    </form>

    <div style="margin-top: 12px;">
     <a href="forgot_password.php">Forgot Password?</a>
      <a href="reset_request.php">Rest Password?</a>
    </div>

    <div class="footer">
      Don't have an account? <a href="index.php">Sign up</a>
    </div>
  </div>

</body>
</html>
