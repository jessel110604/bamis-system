<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../auth/login.php");
    exit();
}
require_once '../config/db.php';

// Fetch memberships for dropdown
$memberships = $pdo->query("SELECT id, name, description FROM memberships ORDER BY name")->fetchAll(PDO::FETCH_ASSOC);

$success = false;
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name = $_POST['full_name'] ?? '';
    $gender = $_POST['gender'] ?? '';
    $birth_date = $_POST['birth_date'] ?? '';
    $phone = $_POST['phone'] ?? '';
    $email = $_POST['email'] ?? '';
    $address = $_POST['address'] ?? '';
    $membership_id = $_POST['membership_id'] ?? '';
    $status = $_POST['status'] ?? '';
    if ($full_name && $gender && $birth_date && $phone && $email && $address && $membership_id && $status) {
        $stmt = $pdo->prepare("INSERT INTO members (full_name, gender, birth_date, phone, email, address, membership_id, status, join_date) VALUES (?, ?, ?, ?, ?, ?, ?, ?, CURRENT_DATE)");
        if ($stmt->execute([$full_name, $gender, $birth_date, $phone, $email, $address, $membership_id, $status])) {
            $success = true;
        } else {
            $error = 'Failed to add member.';
        }
    } else {
        $error = 'Please fill in all fields.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Add Member</title>
  <?php include '../includes/head.php'; ?>
  <style>
    body {
      background: #fafaf5;
      color: #2c2c2c;
      font-family: 'Segoe UI', Arial, sans-serif;
      margin: 0;
      padding: 0;
    }

    .container {
      margin-left: 240px;
      padding: 40px 24px 24px 24px;
      min-height: 100vh;
      background: #fafaf5;
      margin-top: 10vh;
      transition: margin-left 0.4s ease;
    }

    .form-container {
      max-width: 480px;
      margin: 0 auto;
      background: #fff;
      padding: 32px 28px;
      border-radius: 10px;
      box-shadow: 0 2px 12px rgba(255, 179, 0, 0.1);
    }

    label {
      display: block;
      margin-bottom: 6px;
      color: #FFB300;
      font-weight: 500;
    }

    input, textarea, select {
      width: 100%;
      padding: 10px 15px;
      border: 1px solid rgba(255, 179, 0, 0.3);
      border-radius: 5px;
      font-size: 1rem;
      background: #fff;
      color: #2c2c2c;
      transition: all 0.3s ease;
    }

    input:focus, textarea:focus, select:focus {
      border-color: #FFB300;
      box-shadow: 0 0 0 2px rgba(255, 179, 0, 0.2);
      transform: translateY(-1px);
      outline: none;
    }

    textarea {
      resize: vertical;
      min-height: 80px;
    }

    .btn {
      padding: 10px 18px;
      min-width: 120px;
      text-align: center;
      border-radius: 5px;
      font-weight: 500;
      border: none;
      cursor: pointer;
      display: inline-flex;
      justify-content: center;
      align-items: center;
      gap: 10px;
      transition: all 0.3s ease;
      text-decoration: none;
    }

    .btn.save {
      background: #FFB300;
      color: #fff;
      box-shadow: 0 2px 8px rgba(255, 179, 0, 0.15);
      font-size:15px;
    }

    .btn.save:hover {
      background: #FFC107;
      color: #fff;
      transform: translateY(-2px);
      box-shadow: 0 4px 12px rgba(255, 179, 0, 0.3);
    }

    .btn.cancel {
      background: #ffffff;
      color: #2c2c2c;
      border: 1px solid #2c2c2c;
      box-shadow: 0 2px 6px rgba(0, 0, 0, 0.05);
    }

    .btn.cancel:hover {
      background: #2c2c2c;
      color: #ffffff;
      border-color: #2c2c2c;
      box-shadow: 0 4px 12px rgba(0, 0, 0, 0.2);
    }

    .btn-group {
      display: flex;
      justify-content: space-between;
      margin-top: 20px;
      gap: 10px;
    }

    .alert {
      margin-bottom: 18px;
      padding: 12px;
      border-radius: 5px;
      font-size: 0.95rem;
    }

    .success {
      background: #fffef4;
      border: 1px solid #FFB300;
      color: #7a5c00;
    }

    .error {
      background: #fff0f0;
      border: 1px solid #e74c3c;
      color: #e74c3c;
    }

    body.sidebar-collapsed .container {
      margin-left: 80px;
    }

    @media (max-width: 900px) {
      .container {
        margin-left: 0;
        padding: 20px 15px;
      }
      body.sidebar-collapsed .container {
        margin-left: 0;
      }
    }

    @media (max-width: 600px) {
      .container {
        padding: 15px 10px;
      }

      .btn-group {
        flex-direction: column;
      }
    }
  </style>
</head>
<body>
<?php include '../includes/sidebar.php'; ?>
<?php include '../includes/header.php'; ?>

<div class="container">
  <div class="form-container">
    <h2>Add Member</h2>

    <?php if ($success): ?>
      <div class="alert success">Member added successfully!</div>
      <a href="members.php" class="btn cancel"><i class="fas fa-arrow-left"></i> Back to Members</a>
    <?php else: ?>
      <?php if ($error): ?><div class="alert error"><?= htmlspecialchars($error) ?></div><?php endif; ?>
      <form action="" method="POST">
        <label for="full_name">Full Name</label>
        <input type="text" name="full_name" id="full_name" required>

        <label for="gender">Gender</label>
        <select name="gender" id="gender" required>
          <option value="">Select Gender</option>
          <option value="Male">Male</option>
          <option value="Female">Female</option>
          <option value="Other">Other</option>
        </select>

        <label for="birth_date">Birth Date</label>
        <input type="date" name="birth_date" id="birth_date" required>

        <label for="phone">Phone</label>
        <input type="text" name="phone" id="phone" required>

        <label for="email">Email</label>
        <input type="email" name="email" id="email" required>

        <label for="address">Address</label>
        <textarea name="address" id="address" rows="2" required></textarea>

        <label for="membership_id">Membership</label>
        <select name="membership_id" id="membership_id" required>
          <option value="">Select Membership</option>
          <?php foreach ($memberships as $ms): ?>
            <option value="<?= $ms['id'] ?>">
              <?= htmlspecialchars($ms['name']) ?>
              <?php if (!empty($ms['description'])): ?> - <?= htmlspecialchars($ms['description']) ?><?php endif; ?>
            </option>
          <?php endforeach; ?>
        </select>

        <label for="status">Status</label>
        <select name="status" id="status" required>
          <option value="active">Active</option>
          <option value="inactive">Inactive</option>
          <option value="expired">Expired</option>
        </select>

        <div class="btn-group">
          <button type="submit" class="btn save"><i class="fas fa-plus"></i> Add Member</button>
          <a href="members.php" class="btn cancel"><i class="fas fa-arrow-left"></i> Back to Members</a>
        </div>
      </form>
    <?php endif; ?>
  </div>
</div>
<script src="../assets/js/layout.js"></script>
</body>
</html>
