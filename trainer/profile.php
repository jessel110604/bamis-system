<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'trainer') {
    header("Location: ../auth/login.php");
    exit();
}

require_once '../includes/head.php';
require_once '../includes/sidebar.php';
require_once '../includes/header.php';
require_once '../config/db.php';

$trainer_id = $_SESSION['user_id'];
$error = $success = '';

// Get trainer profile information
$stmt = $pdo->prepare("
    SELECT t.*, u.username 
    FROM trainers t 
    JOIN users u ON t.user_id = u.id 
    WHERE t.user_id = ?
");
$stmt->execute([$trainer_id]);
$trainer = $stmt->fetch(PDO::FETCH_ASSOC);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'update_profile') {
        $full_name = trim($_POST['full_name'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $bio = trim($_POST['bio'] ?? '');
        
        // Handle profile picture upload
        $profile_picture = $trainer['profile_picture']; // Keep existing if no new upload
        if (isset($_FILES['profile_picture']) && $_FILES['profile_picture']['error'] === UPLOAD_ERR_OK) {
            $file_tmp = $_FILES['profile_picture']['tmp_name'];
            $file_name = uniqid() . '_' . $_FILES['profile_picture']['name'];
            $upload_dir = '../uploads/trainers/';
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }
            move_uploaded_file($file_tmp, $upload_dir . $file_name);
            $profile_picture = 'uploads/trainers/' . $file_name;
        }
        
        try {
            $stmt = $pdo->prepare("
                UPDATE trainers 
                SET full_name = ?, phone = ?, email = ?, bio = ?, profile_picture = ?
                WHERE user_id = ?
            ");
            $stmt->execute([$full_name, $phone, $email, $bio, $profile_picture, $trainer_id]);
            $success = 'Profile updated successfully!';
            
            // Refresh trainer data
            $stmt = $pdo->prepare("SELECT t.*, u.username FROM trainers t JOIN users u ON t.user_id = u.id WHERE t.user_id = ?");
            $stmt->execute([$trainer_id]);
            $trainer = $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            $error = 'Error updating profile: ' . $e->getMessage();
        }
    } elseif ($action === 'change_password') {
        $current_password = $_POST['current_password'] ?? '';
        $new_password = $_POST['new_password'] ?? '';
        $confirm_password = $_POST['confirm_password'] ?? '';
        
        if (!$current_password || !$new_password || !$confirm_password) {
            $error = 'All password fields are required.';
        } elseif ($new_password !== $confirm_password) {
            $error = 'New passwords do not match.';
        } elseif (strlen($new_password) < 6) {
            $error = 'New password must be at least 6 characters long.';
        } else {
            // Verify current password
            $stmt = $pdo->prepare("SELECT password FROM users WHERE id = ?");
            $stmt->execute([$trainer_id]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!password_verify($current_password, $user['password'])) {
                $error = 'Current password is incorrect.';
            } else {
                try {
                    $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
                    $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
                    $stmt->execute([$hashed_password, $trainer_id]);
                    $success = 'Password changed successfully!';
                } catch (PDOException $e) {
                    $error = 'Error changing password: ' . $e->getMessage();
                }
            }
        }
    }
}
?>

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
  margin-top: 5vh; 
  transition: margin-left 0.4s cubic-bezier(0.25, 0.8, 0.25, 1);
}

.profile-grid {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 30px;
  margin-top: 20px;
}

.profile-section {
  background: #ffffff;
  border-radius: 10px;
  padding: 30px;
  box-shadow: 0 2px 8px rgba(255, 179, 0, 0.15);
  border: 1px solid rgba(255, 179, 0, 0.3);
}

.section-title {
  color: #FFB300;
  font-size: 1.3rem;
  font-weight: 600;
  margin-bottom: 25px;
  display: flex;
  align-items: center;
  gap: 10px;
}

.form-group { 
  margin-bottom: 20px; 
}

label { 
  display: block; 
  margin-bottom: 8px; 
  color: #FFB300; 
  font-weight: 500; 
}

input, select, textarea { 
  width: 100%; 
  padding: 12px 15px; 
  border: 1px solid rgba(255, 179, 0, 0.3); 
  border-radius: 5px; 
  font-size: 1rem; 
  background: #fff; 
  color: #2c2c2c; 
  transition: all 0.3s ease;
  box-sizing: border-box;
}

input:focus, select:focus, textarea:focus { 
  outline: none; 
  border-color: #FFB300; 
  box-shadow: 0 0 0 2px rgba(255, 179, 0, 0.2);
  transform: translateY(-1px);
}

.btn { 
  padding: 12px 20px; 
  background: #FFB300; 
  color: #ffffff; 
  text-decoration: none; 
  border-radius: 5px; 
  font-weight: 500;
  transition: all 0.3s ease; 
  border: none; 
  cursor: pointer; 
  display: inline-flex; 
  align-items: center; 
  gap: 8px;
  box-shadow: 0 2px 8px rgba(255, 179, 0, 0.15);
  font-size: 1rem;
}

.btn:hover { 
  background: #FFC107; 
  color: #ffffff; 
  transform: translateY(-2px);
  box-shadow: 0 4px 12px rgba(255, 179, 0, 0.3);
}

.alert {
  margin-bottom: 20px;
  padding: 12px 16px;
  border-radius: 5px;
  font-weight: 500;
}

.success { 
  background: rgba(255, 179, 0, 0.1); 
  color: #FFB300; 
  border: 1px solid #FFB300; 
}

.error { 
  background: #fff0f0; 
  color: #e74c3c; 
  border: 1px solid #e74c3c; 
}

.profile-picture {
  width: 120px;
  height: 120px;
  border-radius: 50%;
  object-fit: cover;
  border: 3px solid #FFB300;
  margin-bottom: 15px;
}

.password-grid {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 15px;
}

/* Collapsed sidebar adjustments */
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
  
  .profile-grid {
    grid-template-columns: 1fr;
  }
  
  .password-grid {
    grid-template-columns: 1fr;
  }
}

@media (max-width: 600px) { 
  .container { 
    padding: 15px 10px; 
  } 
  
  .profile-section {
    padding: 20px;
  }
}
</style>

<div class="container">
  <h2>My Profile</h2>
  
  <?php if ($error): ?>
    <div class="alert error"><?= htmlspecialchars($error) ?></div>
  <?php endif; ?>
  
  <?php if ($success): ?>
    <div class="alert success"><?= htmlspecialchars($success) ?></div>
  <?php endif; ?>
  
  <div class="profile-grid">
    <!-- Profile Information -->
    <div class="profile-section">
      <h3 class="section-title">
        <i class="fas fa-user"></i>
        Profile Information
      </h3>
      
      <form method="POST" enctype="multipart/form-data">
        <input type="hidden" name="action" value="update_profile">
        
        <?php if ($trainer['profile_picture']): ?>
          <img src="../<?= htmlspecialchars($trainer['profile_picture']) ?>" alt="Profile Picture" class="profile-picture">
        <?php endif; ?>
        
        <div class="form-group">
          <label>Profile Picture:</label>
          <input type="file" name="profile_picture" accept="image/*">
        </div>
        
        <div class="form-group">
          <label>Username:</label>
          <input type="text" value="<?= htmlspecialchars($trainer['username']) ?>" disabled>
        </div>
        
        <div class="form-group">
          <label>Full Name:</label>
          <input type="text" name="full_name" value="<?= htmlspecialchars($trainer['full_name']) ?>" required>
        </div>
        
        <div class="form-group">
          <label>Phone:</label>
          <input type="text" name="phone" value="<?= htmlspecialchars($trainer['phone']) ?>">
        </div>
        
        <div class="form-group">
          <label>Email:</label>
          <input type="email" name="email" value="<?= htmlspecialchars($trainer['email']) ?>">
        </div>
        
        <div class="form-group">
          <label>Bio:</label>
          <textarea name="bio" rows="4"><?= htmlspecialchars($trainer['bio']) ?></textarea>
        </div>
        
        <button type="submit" class="btn">
          <i class="fas fa-save"></i>
          Update Profile
        </button>
      </form>
    </div>
    
    <!-- Change Password -->
    <div class="profile-section">
      <h3 class="section-title">
        <i class="fas fa-lock"></i>
        Change Password
      </h3>
      
      <form method="POST">
        <input type="hidden" name="action" value="change_password">
        
        <div class="form-group">
          <label>Current Password:</label>
          <input type="password" name="current_password" required>
        </div>
        
        <div class="password-grid">
          <div class="form-group">
            <label>New Password:</label>
            <input type="password" name="new_password" required>
          </div>
          
          <div class="form-group">
            <label>Confirm New Password:</label>
            <input type="password" name="confirm_password" required>
          </div>
        </div>
        
        <button type="submit" class="btn">
          <i class="fas fa-key"></i>
          Change Password
        </button>
      </form>
    </div>
  </div>
</div>

<script src="../assets/js/layout.js"></script> 