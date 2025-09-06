<?php
session_start();
$mysqli = new mysqli("localhost", "root", "", "fitness_center");

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = trim($_POST["username"]);
    $password = $_POST["password"];

    $stmt = $mysqli->prepare("SELECT id, username, password, role FROM users WHERE username = ?");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $stmt->store_result();

    if ($stmt->num_rows == 1) {
        $stmt->bind_result($id, $username_db, $hashed_password, $role);
        $stmt->fetch();

        if (password_verify($password, $hashed_password)) {
            $_SESSION["user_id"] = $id;
            $_SESSION["username"] = $username_db;
            $_SESSION["role"] = $role;

            // Redirect based on role
            if ($role == "admin") {
                header("Location: admin_dashboard.php");
            } elseif ($role == "trainer") {
                header("Location: trainer_dashboard.php");
            } elseif ($role == "member") {
                header("Location: member_dashboard.php");
            }
            exit();
        } else {
            $error = "Invalid password.";
        }
    } else {
        $error = "No user found.";
    }

    $stmt->close();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Login | Green Pulse Gym</title>
  <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;700&display=swap" rel="stylesheet"/>
  <style>
    body {
      background-color: #0e0e0e;
      font-family: 'Montserrat', sans-serif;
      color: #f1f1f1;
      display: flex;
      justify-content: center;
      align-items: center;
      height: 100vh;
    }

    .login-box {
      background-color: #1e1e1e;
      padding: 40px;
      border-radius: 15px;
      box-shadow: 0 0 25px rgba(50, 230, 133, 0.2);
      width: 100%;
      max-width: 400px;
    }

    .login-box h2 {
      text-align: center;
      color: #32e685;
      margin-bottom: 20px;
    }

    .login-box input[type="text"],
    .login-box input[type="password"] {
      width: 100%;
      padding: 12px;
      margin: 10px 0;
      background: #111;
      border: none;
      border-radius: 8px;
      color: #f1f1f1;
    }

    .login-box input[type="submit"] {
      background: #32e685;
      color: #000;
      border: none;
      width: 100%;
      padding: 12px;
      border-radius: 8px;
      font-weight: bold;
      cursor: pointer;
      transition: 0.3s ease;
    }

    .login-box input[type="submit"]:hover {
      background: #28c77a;
    }

    .login-box p.error {
      color: #ff6b6b;
      text-align: center;
    }

    .footer-note {
      text-align: center;
      margin-top: 20px;
      font-size: 0.9em;
      color: #888;
    }
  </style>
</head>
<body>

<div class="login-box">
  <h2>🔐 Login to Green Pulse</h2>

  <?php if (!empty($error)) echo "<p class='error'>⚠️ $error</p>"; ?>

  <form method="post" action="">
    <input type="text" name="username" placeholder="👤 Username" required>
    <input type="password" name="password" placeholder="🔒 Password" required>
    <input type="submit" value="Login">
  </form>

  <div class="footer-note">
    Not a member? Contact admin to register. 💪
  </div>
</div>

</body>
</html>
