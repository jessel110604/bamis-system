<?php
session_start();
require_once '../config/db.php';

$error = '';
$success = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = trim($_POST["reg_username"]);
    $password = password_hash(trim($_POST["reg_password"]), PASSWORD_DEFAULT);
    $fullname = trim($_POST["reg_fullname"]);
    $gender = $_POST["reg_gender"];
    $birthdate = $_POST["reg_birthdate"];
    $phone = trim($_POST["reg_phone"]);
    $email = trim($_POST["reg_email"]);
    $address = trim($_POST["reg_address"]);

    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ?");
        $stmt->execute([$username]);
        if ($stmt->fetch()) {
            $error = "Username already taken.";
        } else {
            $stmt = $pdo->prepare("INSERT INTO users (username, password, role) VALUES (?, ?, 'member')");
            $stmt->execute([$username, $password]);
            $user_id = $pdo->lastInsertId();

            $stmt = $pdo->prepare("INSERT INTO members (user_id, full_name, gender, birth_date, phone, email, address, status) VALUES (?, ?, ?, ?, ?, ?, ?, 'inactive')");
            $stmt->execute([$user_id, $fullname, $gender, $birthdate, $phone, $email, $address]);

            $pdo->commit();
            $success = "Registration successful. You can now log in.";
        }
    } catch (Exception $e) {
        $pdo->rollBack();
        $error = "Registration failed: " . $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Register | YC Fitness Hub</title>
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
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
      background: rgba(10, 10, 10, 0.95);
      border-radius: 14px;
      box-shadow: 0 0 20px rgba(255, 204, 0, 0.3);
      overflow: hidden;
      max-width: 960px;
      width: 95%;
      margin: 20px;
    }

    .logo-section {
      flex: 1;
      background: #111;
      display: flex;
      align-items: center;
      justify-content: center;
      padding: 30px 20px;
    }

    .logo-section img {
      max-width: 220px;
      width: 100%;
      border-radius: 50%;
      box-shadow: 0 0 20px #ffcc0080;
    }

    .form-section {
      flex: 2;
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
      color: #ffcc00;
    }

    .form-section p {
      text-align: center;
      margin-bottom: 20px;
      font-size: 13px;
      color: #bbb;
    }

    .form-section form {
      display: flex;
      flex-direction: column;
      gap: 14px;
    }

    label {
      font-size: 13px;
      color: #bbb;
      margin-bottom: 4px;
    }

    .input-group {
      position: relative;
    }

    .input-group i {
      position: absolute;
      left: 12px;
      top: 50%;
      transform: translateY(-50%);
      color: #999;
      font-size: 13px;
    }

    .input-group input,
    .input-group select {
      padding: 9px 10px 9px 34px;
      width: 100%;
      font-size: 13px;
      border-radius: 5px;
      background: #1c1c1c;
      border: 1px solid #444;
      color: #fff;
      transition: border 0.3s;
      box-sizing: border-box;
    }

    .input-group input:focus,
    .input-group select:focus {
      outline: none;
      border-color: #ffcc00;
    }

    input[type="submit"] {
      width: 100%;
      padding: 10px;
      font-size: 13px;
      border-radius: 5px;
      background-color: #ffcc00;
      border: none;
      color: #000;
      font-weight: bold;
      transition: background 0.3s;
    }

    input[type="submit"]:hover {
      background-color: #e6b800;
    }

    .message {
      text-align: center;
      padding: 10px;
      border-radius: 6px;
      margin-bottom: 15px;
      font-size: 13px;
    }

    .error {
      background: #e74c3c;
      color: white;
    }

    .success {
      background: #33cc99;
      color: black;
    }

    .back-link {
      text-align: center;
      display: block;
      margin-top: 14px;
      color: #ccc;
      text-decoration: none;
      font-size: 13px;
    }

    .back-link:hover {
      text-decoration: underline;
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
      <h2>Register</h2>
      <p>Create your account to join YC Fitness Hub</p>

      <?php if ($error): ?><div class="message error"><?= htmlspecialchars($error) ?></div><?php endif; ?>
      <?php if ($success): ?><div class="message success"><?= htmlspecialchars($success) ?></div><?php endif; ?>

      <form method="POST">
        <div class="input-group">
          <i class="fas fa-user"></i>
          <input type="text" name="reg_fullname" placeholder="Full Name" required>
        </div>

        <div class="input-group">
          <i class="fas fa-venus-mars"></i>
          <select name="reg_gender" required>
            <option value="">Select Gender</option>
            <option value="Male">Male</option>
            <option value="Female">Female</option>
            <option value="Other">Other</option>
          </select>
        </div>

        <div class="input-group">
          <i class="fas fa-calendar-alt"></i>
          <input type="date" name="reg_birthdate" placeholder="Birth Date" required>
        </div>

        <div class="input-group">
          <i class="fas fa-phone"></i>
          <input type="text" name="reg_phone" placeholder="Phone Number" required>
        </div>

        <div class="input-group">
          <i class="fas fa-envelope"></i>
          <input type="email" name="reg_email" placeholder="Email" required>
        </div>

        <div class="input-group">
          <i class="fas fa-map-marker-alt"></i>
          <input type="text" name="reg_address" placeholder="Address">
        </div>

        <div class="input-group">
          <i class="fas fa-user-circle"></i>
          <input type="text" name="reg_username" placeholder="Username" required>
        </div>

        <div class="input-group">
          <i class="fas fa-lock"></i>
          <input type="password" name="reg_password" placeholder="Password" required>
        </div>

        <input type="submit" value="Register">
      </form>

      <a href="login.php" class="back-link">Already have an account? Login</a>
    </div>
  </div>
</body>
</html>
