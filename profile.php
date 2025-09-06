<?php
require_once 'includes/auth.php';
require_once 'config/db.php';

$userId = $_SESSION['user_id'];
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$userId]);
$user = $stmt->fetch();

$success = '';
$error = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (isset($_POST['update_info'])) {
        $full_name = trim($_POST['full_name']);
        $email = trim($_POST['email']);

        $update = $pdo->prepare("UPDATE users SET full_name = ?, email = ? WHERE id = ?");
        if ($update->execute([$full_name, $email, $userId])) {
            $success = "Profile updated successfully.";
        } else {
            $error = "Something went wrong while updating.";
        }
    }

    if (isset($_POST['change_password'])) {
        $current = $_POST['current_password'];
        $new = $_POST['new_password'];

        if (password_verify($current, $user['password'])) {
            $newHashed = password_hash($new, PASSWORD_DEFAULT);
            $update = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
            $update->execute([$newHashed, $userId]);
            $success = "Password changed successfully.";
        } else {
            $error = "Current password is incorrect.";
        }
    }
}
?>

<?php include 'includes/head.php'; ?>
<?php include 'includes/sidebar.php'; ?>
<?php include 'includes/header.php'; ?>

<div class="profile-container">
  <div class="profile-card">
    <h2 class="profile-title"><i class="fas fa-user-circle"></i> My Profile</h2>
    <?php if (
      $success): ?><div class="message success"><?= htmlspecialchars($success) ?></div><?php endif; ?>
    <?php if ($error): ?><div class="message error"><?= htmlspecialchars($error) ?></div><?php endif; ?>
    <form method="POST" class="profile-form">
      <h3 class="form-section-title">Update Info</h3>
      <label>Full Name</label>
      <input type="text" name="full_name" value="<?= htmlspecialchars($user['full_name'] ?? '') ?>" required>
      <label>Email</label>
      <input type="email" name="email" value="<?= htmlspecialchars($user['email'] ?? '') ?>" required>
      <button type="submit" name="update_info" class="btn-profile">Update</button>
    </form>
    <form method="POST" class="profile-form" style="margin-top:30px;">
      <h3 class="form-section-title">Change Password</h3>
      <label>Current Password</label>
      <input type="password" name="current_password" required>
      <label>New Password</label>
      <input type="password" name="new_password" required>
      <button type="submit" name="change_password" class="btn-profile">Change Password</button>
    </form>
  </div>
</div>

<style>
body { background: #f6f8fa; }
.profile-container {
  display: flex;
  justify-content: center;
  align-items: flex-start;
  min-height: 80vh;
  padding-top: 60px;
}
.profile-card {
  background: #fff;
  border-radius: 14px;
  box-shadow: 0 4px 24px #1db16a18;
  padding: 40px 36px 32px 36px;
  max-width: 420px;
  width: 100%;
  margin: 40px 0;
  display: flex;
  flex-direction: column;
  align-items: stretch;
}
.profile-title {
  color: #1db16a;
  font-size: 1.6rem;
  font-weight: 700;
  margin-bottom: 24px;
  text-align: center;
  letter-spacing: 0.5px;
}
.form-section-title {
  color: #159a57;
  font-size: 1.1rem;
  font-weight: 600;
  margin-bottom: 12px;
  margin-top: 0;
  border-bottom: 1px solid #e6eaea;
  padding-bottom: 4px;
}
.profile-form {
  display: flex;
  flex-direction: column;
  gap: 12px;
}
.profile-form label {
  color: #1db16a;
  font-weight: 500;
  margin-bottom: 4px;
}
.profile-form input {
  padding: 10px 14px;
  border: 1px solid #e6eaea;
  border-radius: 6px;
  font-size: 1rem;
  background: #f9fdfb;
  color: #222;
  transition: border 0.18s, box-shadow 0.18s;
}
.profile-form input:focus {
  outline: none;
  border-color: #1db16a;
  box-shadow: 0 0 0 2px #1db16a30;
}
.btn-profile {
  padding: 10px 0;
  background: #1db16a;
  color: #fff;
  border: none;
  border-radius: 6px;
  font-weight: 600;
  font-size: 1rem;
  margin-top: 8px;
  cursor: pointer;
  transition: background 0.18s, color 0.18s, box-shadow 0.18s;
  box-shadow: 0 1px 4px rgba(60,72,88,0.04);
}
.btn-profile:hover {
  background: #159a57;
  color: #fff;
}
.message.success {
  background: #f2fdf7;
  color: #1db16a;
  border: 1px solid #1db16a;
  padding: 12px;
  border-radius: 5px;
  margin-bottom: 16px;
  text-align: center;
}
.message.error {
  background: #fff0f0;
  color: #e74c3c;
  border: 1px solid #e74c3c;
  padding: 12px;
  border-radius: 5px;
  margin-bottom: 16px;
  text-align: center;
}
@media (max-width: 600px) {
  .profile-card { padding: 16px 4px; }
}
</style>
