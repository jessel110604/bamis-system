<?php
session_start();
require_once '../config/db.php'; // Uses $pdo

$error = '';

if ($_SERVER["REQUEST_METHOD"] === "POST" && $_POST["action"] === "login") {
    $username = trim($_POST["username"]);
    $password = $_POST["password"];

    if (!empty($username) && !empty($password)) {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ?");
        $stmt->execute([$username]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($user) {
            if (password_verify($password, $user['password'])) {
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['role'] = $user['role'];

                // Redirect based on role
                switch ($user['role']) {
                    case 'admin':
                        header("Location: ../dashboard/admin.php");
                        break;
                    case 'trainer':
                        header("Location: ../dashboard/trainer.php");
                        break;
                    case 'member':
                        header("Location: ../dashboard/member.php");
                        break;
                    default:
                        $error = "Unknown role.";
                }
                exit;
            } else {
                $error = "Incorrect password.";
            }
        } else {
            $error = "User not found.";
        }
    } else {
        $error = "Please enter both username and password.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Login | Fitness Center</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
  <style>
    body {
      background: #0e0e0e;
      margin: 0;
      font-family: 'Segoe UI', sans-serif;
      display: flex;
      justify-content: center;
      align-items: center;
      min-height: 100vh;
      background-image: url('../assets/images/gym-bg-dark.jpg');
      background-size: cover;
      backdrop-filter: blur(5px);
    }

    .container {
      display: flex;
      background: rgba(255, 255, 255, 0.95);
      border-radius: 14px;
      box-shadow: 0 0 20px rgba(241, 15, 15, 0.3);
      overflow: hidden;
      max-width: 860px;
      width: 92%;
      margin: 10px;
    }

    .logo-section {
      flex: 1;
      background: #e0d7d7ff;
      display: flex;
      align-items: center;
      justify-content: center;
      padding: 30px 20px;
    }

    .logo-section img {
      max-width: 220px;
      width: 100%;
      border-radius: 50%;
      box-shadow: 0 0 20px #f10f0f80;
    }

    .form-section {
      flex: 1;
      padding: 30px 25px;
      color: #fff;
      display: flex;
      flex-direction: column;
      justify-content: center;
    }

    .form-section h2 {
      text-align: center;
      font-size: 22px;
      margin-bottom: 8px;
      text-transform: uppercase;
      color: #f10f0fff;
    }

    .form-section p {
      text-align: center;
      margin-bottom: 20px;
      font-size: 13px;
      color: #0b0b0bff;
    }

    .form-section form {
      display: flex;
      flex-direction: column;
      gap: 12px;
    }

    label {
      font-size: 13px;
      margin-bottom: 3px;
      display: block;
      color: #201f1fff;
    }

    .input-group {
      position: relative;
    }

    .input-group i {
      font-size: 13px;
    }

    .input-group input {
      padding-left: 32px !important;
      padding-right: 32px !important;
      width: 100%;
      padding: 9px;
      font-size: 13px;
      border-radius: 5px;
      background: #ffffffff;
      border: 1px solid #444;
      color: #080808ff;
      transition: border 0.3s;
      box-sizing: border-box;
    }

    .input-group input:focus {
      outline: none;
      border-color: #f10f0fff;
    }

    .input-group .fa-user,
    .input-group .fa-lock {
      position: absolute;
      left: 12px;
      top: 50%;
      transform: translateY(-50%);
      color: #101010ff;
    }

    .password-wrapper {
      position: relative;
    }

    .password-wrapper #togglePassword {
      position: absolute;
      right: 10px;
      top: 50%;
      transform: translateY(-50%);
      cursor: pointer;
      color: #030303ff;
    }

    .forgot-password {
      font-size: 12px;
      text-align: right;
      margin-top: -8px;
      margin-bottom: 6px;
    }

    .forgot-password a {
      color: #f10f16ff;
      text-decoration: none;
    }

    .forgot-password a:hover {
      text-decoration: underline;
    }

    input[type="submit"] {
      width: 100%;
      padding: 9px;
      font-size: 13px;
      border-radius: 5px;
      background-color: #f10f0fff;
      border: none;
      color: #000;
      font-weight: bold;
      transition: background 0.3s;
      box-sizing: border-box;
    }

    input[type="submit"]:hover {
      background-color: #d40d0dff;
    }

    .google-btn {
      display: flex;
      align-items: center;
      justify-content: center;
      gap: 8px;
      background: #f5f3f3ff;
      color: #333;
      font-weight: bold;
      border: none;
      padding: 9px;
      font-size: 13px;
      border-radius: 5px;
      margin-top: 6px;
      transition: background 0.3s;
    }

    .google-btn img {
      width: 16px;
      height: 16px;
    }

    .google-btn:hover {
      background-color: #e0e0e0;
    }

    .register {
      text-align: center;
      margin-top: 18px;
      font-size: 12px;
      color: #181717ff;
    }

    .register a {
      color: #f10f0fff;
      text-decoration: none;
    }

    .message {
      text-align: center;
      padding: 8px;
      border-radius: 5px;
      margin-bottom: 15px;
      font-size: 13px;
    }

    .error {
      background: #e74c3c;
      color: white;
    }

    @media (max-width: 768px) {
      .container {
        flex-direction: column;
      }

      .logo-section {
        order: -1;
      }

      .logo-section img {
        max-width: 160px;
      }

      .form-section {
        padding: 25px 20px;
      }
    }
  </style>
</head>
<body>
  <div class="container">
    <div class="logo-section">
      <img src="../assets/images/logo.png" alt="YC Fitness Hub Logo">
    </div>

    <div class="form-section">
      <h2>Login</h2>
      <p>Welcome to YC Fitness Hub</p>

      <?php if (!empty($error)): ?>
        <div class="message error"><?= htmlspecialchars($error) ?></div>
      <?php endif; ?>

      <form method="POST">
        <input type="hidden" name="action" value="login">
        <div>
          <label for="username">Username</label>
          <div class="input-group">
            <i class="fas fa-user"></i>
            <input type="text" name="username" required>
          </div>
        </div>

        <div>
          <label for="password">Password</label>
          <div class="input-group password-wrapper">
            <i class="fas fa-lock"></i>
            <input type="password" id="password" name="password" required>
            <i class="fas fa-eye" id="togglePassword"></i>
          </div>
        </div>

        <div class="forgot-password">
          <a href="forgot_password.php">Forgot Password?</a>
        </div>

        <input type="submit" value="Login">
      </form>

      <form action="your_google_login_script.php" method="POST">
        <button type="submit" class="google-btn">
          <img src="https://www.gstatic.com/firebasejs/ui/2.0.0/images/auth/google.svg" alt="Google Icon">
          Sign in with Google
        </button>
      </form>

      <div class="register">
        Don’t have an account? <a href="register.php">Register here</a>
      </div>
    </div>
  </div>

  <script>
    const toggle = document.getElementById('togglePassword');
    const password = document.getElementById('password');

    toggle.addEventListener('click', () => {
      const type = password.getAttribute('type') === 'password' ? 'text' : 'password';
      password.setAttribute('type', type);
      toggle.classList.toggle('fa-eye-slash');
    });
  </script>
</body>
</html>
