<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../auth/login.php");
    exit();
}
require_once '../config/db.php';

$id = $_GET['id'] ?? '';
if (!$id) {
    header("Location: members.php");
    exit();
}

// Updated membership fetch with name + description
$memberships = $pdo->query("SELECT id, name, description FROM memberships ORDER BY name")->fetchAll(PDO::FETCH_ASSOC);

// Fetch member data
$stmt = $pdo->prepare("SELECT * FROM members WHERE id = ?");
$stmt->execute([$id]);
$member = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$member) {
    header("Location: members.php");
    exit();
} 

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
        $stmt = $pdo->prepare("UPDATE members SET full_name=?, gender=?, birth_date=?, phone=?, email=?, address=?, membership_id=?, status=? WHERE id=?");
        if ($stmt->execute([$full_name, $gender, $birth_date, $phone, $email, $address, $membership_id, $status, $id])) {
            $success = true;
            $member = array_merge($member, [
                'full_name' => $full_name,
                'gender' => $gender,
                'birth_date' => $birth_date,
                'phone' => $phone,
                'email' => $email,
                'address' => $address,
                'membership_id' => $membership_id,
                'status' => $status
            ]);
        } else {
            $error = 'Failed to update member.';
        }
    } else {
        $error = 'Please fill in all fields.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Edit Member</title>
  <?php include '../includes/head.php'; ?>
  <style>
    body { background: #fffdf5; color: #222; font-family: 'Segoe UI', Arial, sans-serif; }
    .container { margin-left: 240px; padding: 40px 24px; min-height: 100vh; background: #fffdf5; margin-top: 5vh; }
    .form-container { max-width: 500px; margin: 0 auto; background: #fffaf0; padding: 32px; border-radius: 12px; box-shadow: 0 2px 12px rgba(255, 186, 0, 0.12); }
    .form-group { margin-bottom: 18px; }
    label { display: block; margin-bottom: 6px; color: #dba200; font-weight: 600; }
    input, select, textarea {
      width: 100%; padding: 10px 14px; font-size: 1rem;
      border: 1px solid #f1d98c; border-radius: 6px;
      background: #fff; color: #222;
      transition: border-color 0.2s ease, box-shadow 0.2s ease;
    }
    input:focus, select:focus, textarea:focus {
      border-color: #f2b400; box-shadow: 0 0 0 2px rgba(242, 180, 0, 0.2);
      outline: none;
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

    .form-actions { margin-top: 24px; }
    .message {
      padding: 14px; margin-bottom: 20px;
      border-radius: 6px; font-weight: 500;
    }
    .success { background: #fff9e5; color: #d4a900; border: 1px solid #f2d176; }
    .error { background: #fff2f2; color: #c0392b; border: 1px solid #e0a5a5; }
    @media (max-width: 768px) {
      .container { margin-left: 0; padding: 20px; }
    }
  </style>
</head>
<body>
<?php include '../includes/sidebar.php'; ?>
<?php include '../includes/header.php'; ?>

<div class="container">
  <div class="form-container">
    <h2>Edit Member</h2>

    <?php if ($success): ?>
      <div class="message success">Member updated successfully!</div>
      <a href="members.php" class="btn back"><i class="fas fa-arrow-left"></i> Back to Members</a>
    <?php else: ?>
      <?php if ($error): ?><div class="message error"><?= htmlspecialchars($error) ?></div><?php endif; ?>
      <form method="POST">
        <div class="form-group">
          <label for="full_name">Full Name</label>
          <input type="text" name="full_name" id="full_name" value="<?= htmlspecialchars($member['full_name']) ?>" required />
        </div>

        <div class="form-group">
          <label for="gender">Gender</label>
          <select name="gender" id="gender" required>
            <option value="">Select Gender</option>
            <option value="Male" <?= $member['gender'] === 'Male' ? 'selected' : '' ?>>Male</option>
            <option value="Female" <?= $member['gender'] === 'Female' ? 'selected' : '' ?>>Female</option>
            <option value="Other" <?= $member['gender'] === 'Other' ? 'selected' : '' ?>>Other</option>
          </select>
        </div>

        <div class="form-group">
          <label for="birth_date">Birth Date</label>
          <input type="date" name="birth_date" id="birth_date" value="<?= htmlspecialchars($member['birth_date']) ?>" required />
        </div>

        <div class="form-group">
          <label for="phone">Phone</label>
          <input type="text" name="phone" id="phone" value="<?= htmlspecialchars($member['phone']) ?>" required />
        </div>

        <div class="form-group">
          <label for="email">Email</label>
          <input type="email" name="email" id="email" value="<?= htmlspecialchars($member['email']) ?>" required />
        </div>

        <div class="form-group">
          <label for="address">Address</label>
          <textarea name="address" id="address" rows="2" required><?= htmlspecialchars($member['address']) ?></textarea>
        </div>

        <div class="form-group">
          <label for="membership_id">Membership</label>
          <select name="membership_id" id="membership_id" required>
            <option value="">Select Membership</option>
            <?php foreach ($memberships as $ms): ?>
              <option value="<?= $ms['id'] ?>" <?= $member['membership_id'] == $ms['id'] ? 'selected' : '' ?>>
                <?= htmlspecialchars($ms['name']) ?><?php if ($ms['description']) echo ' - ' . htmlspecialchars($ms['description']); ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="form-group">
          <label for="status">Status</label>
          <select name="status" id="status" required>
            <option value="active" <?= $member['status'] === 'active' ? 'selected' : '' ?>>Active</option>
            <option value="inactive" <?= $member['status'] === 'inactive' ? 'selected' : '' ?>>Inactive</option>
            <option value="expired" <?= $member['status'] === 'expired' ? 'selected' : '' ?>>Expired</option>
          </select>
        </div>

        <div class="btn-group">
         <button type="submit" class="btn save"><i class="fas fa-edit"></i> Update Member</button>
          <a href="members.php" class="btn cancel"><i class="fas fa-arrow-left"></i> Back to Members</a>
        </div>
      </form>
    <?php endif; ?>
  </div>
</div>

<script src="../assets/js/layout.js"></script>
</body>
</html>
