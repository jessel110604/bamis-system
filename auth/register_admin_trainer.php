<?php
session_start();
require_once '../config/db.php';

// If already logged in, redirect to dashboard
if (isset($_SESSION['user_id']) && isset($_SESSION['role'])) {
    $role = $_SESSION['role'];
    header("Location: ../dashboard/{$role}.php");
    exit();
}

$error = '';
$success = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = trim($_POST["username"] ?? '');
    $password = trim($_POST["password"] ?? '');
    $role = $_POST["role"] ?? '';

    if (!$username || !$password || !in_array($role, ['admin', 'trainer'])) {
        $error = "All fields are required and role must be admin or trainer.";
    } else {
        // Check if username exists
        $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ?");
        $stmt->execute([$username]);
        if ($stmt->fetch()) {
            $error = "Username already exists.";
        } else {
            $hashed = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("INSERT INTO users (username, password, role) VALUES (?, ?, ?)");
            if ($stmt->execute([$username, $hashed, $role])) {
                // Log in the new user
                $user_id = $pdo->lastInsertId();
                $_SESSION['user_id'] = $user_id;
                $_SESSION['role'] = $role;
                $_SESSION['username'] = $username;
                session_write_close();
                // Redirect to dashboard
                header("Location: ../dashboard/{$role}.php");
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
  <meta charset="UTF-8">
  <title>Register Admin/Trainer</title>
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
  <style>
    body {
      background: #0e0e0e;
      color: white;
      font-family: 'Segoe UI', sans-serif;
      display: flex;
      align-items: center;
      justify-content: center;
      height: 100vh;
      margin: 0;
      background-image: url('../assets/images/gym-bg-dark.jpg');
      background-size: cover;
      backdrop-filter: blur(4px);
    }
    .form-container {
      background: rgba(20, 20, 20, 0.95);
      padding: 30px;
      border-radius: 12px;
      box-shadow: 0 0 15px #00ffcc70;
      width: 350px;
    }
    h2 {
      text-align: center;
      color: #00ffcc;
      text-transform: uppercase;
    }
    label {
      display: block;
      margin-top: 10px;
      font-size: 14px;
      color: #ccc;
    }
    input, select {
      width: 100%;
      padding: 10px;
      background: #1a1a1a;
      border: none;
      color: white;
      margin-top: 5px;
      border-radius: 6px;
    }
    input[type="submit"] {
      background: #00ffcc;
      color: #000;
      font-weight: bold;
      cursor: pointer;
      margin-top: 20px;
    }
    input[type="submit"]:hover {
      background: #00cba0;
    }
    .message {
      text-align: center;
      padding: 10px;
      border-radius: 6px;
      margin-bottom: 15px;
    }
    .error { background: #ff4d4d; color: white; }
    .success { background: #33cc99; color: black; }
    .login-link {
      text-align: center;
      margin-top: 15px;
      font-size: 13px;
      color: #aaa;
    }
    .login-link a {
      color: #00ffcc;
      text-decoration: none;
    }
  </style>
</head>
<body>
  <div class="form-container">
    <h2>Register Admin/Trainer</h2>
    <?php if ($error): ?><div class="message error"><?= htmlspecialchars($error) ?></div><?php endif; ?>
    <?php if ($success): ?><div class="message success"><?= htmlspecialchars($success) ?></div><?php endif; ?>
    <form method="POST">
      <label>Username</label>
      <input type="text" name="username" required>
      <label>Password</label>
      <input type="password" name="password" required>
      <label>Role</label>
      <select name="role" required>
        <option value="admin">Admin</option>
        <option value="trainer">Trainer</option>
      </select>
      <input type="submit" value="Register">
    </form>
    <div class="login-link">
      Already have an account? <a href="login.php">Login here</a>
    </div>
  </div>
</body>
</html> 