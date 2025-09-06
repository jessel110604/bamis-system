<?php
require_once '../config/db.php';
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../auth/login.php");
    exit();
}

$id = $_GET['id'] ?? 0;
$error = $success = '';

// Fetch trainer info
$stmt = $pdo->prepare("SELECT t.*, u.username FROM trainers t JOIN users u ON t.user_id = u.id WHERE t.id = ?");
$stmt->execute([$id]);
$trainer = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$trainer) {
    die('Trainer not found.');
}

$full_name = $trainer['full_name'];
$specialty = $trainer['specialization'];
$phone = $trainer['phone'];
$email = $trainer['email'];
$bio = $trainer['bio'];
$experience_years = $trainer['experience_years'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name = trim($_POST['full_name'] ?? '');
    $specialty = trim($_POST['specialty'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $bio = trim($_POST['bio'] ?? '');
    $experience_years = (int)($_POST['experience_years'] ?? 0);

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

    if (!$full_name || $experience_years === 0) {
        $error = 'Full name and experience years are required.';
    } else {
        try {
            $stmt = $pdo->prepare("UPDATE trainers SET full_name=?, specialization=?, phone=?, email=?, bio=?, experience_years=?, profile_picture=? WHERE id=?");
            $stmt->execute([$full_name, $specialty, $phone, $email, $bio, $experience_years, $profile_picture, $id]);
            
            // Redirect to trainers.php after successful update
            header("Location: trainers.php?success=updated");
            exit();
        } catch (PDOException $e) {
            $error = 'Error: ' . $e->getMessage();
        }
    }
}
?>

<?php include '../includes/header.php'; include '../includes/sidebar.php'; ?>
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
  .form-container {
    max-width: 480px;
    width: 100%;
    margin: 0 auto;
    background: #ffffff;
    border-radius: 10px;
    box-shadow: 0 2px 12px rgba(255, 179, 0, 0.15);
    padding: 32px 28px;
    border: 1px solid rgba(255, 179, 0, 0.3);
  }
  .form-group {
    margin-bottom: 18px;
  }
  label {
    display: block;
    margin-bottom: 6px;
    color: #FFB300;
    font-weight: 500;
  }
  input, select, textarea {
    width: 100%;
    padding: 10px 15px;
    border: 1px solid rgba(255, 179, 0, 0.3);
    border-radius: 5px;
    font-size: 1rem;
    background: #fff;
    color: #2c2c2c;
    transition: all 0.3s ease;
  }
  input:focus, select:focus, textarea:focus {
    outline: none;
    border-color: #FFB300;
    box-shadow: 0 0 0 2px rgba(255, 179, 0, 0.2);
    transform: translateY(-1px);
  }
  .btn {
    padding: 10px 18px;
    background: #FFB300;
    color: #fff;
    border: none;
    border-radius: 5px;
    font-weight: 500;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    gap: 8px;
    cursor: pointer;
    transition: all 0.3s ease;
    box-shadow: 0 2px 8px rgba(255, 179, 0, 0.15);
  }
  .btn:hover {
    background: #FFC107;
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(255, 179, 0, 0.3);
  }
  .btn.back {
    background: #ffffff;
    color: #FFB300;
    border: 1px solid #FFB300;
    margin-left: 10px;
  }
  .btn.back:hover {
    background: #FFB300;
    color: #ffffff;
  }
  .alert {
    margin-bottom: 18px;
    padding: 12px;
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
  }
  @media (max-width: 600px) {
    .container { 
      padding: 15px 10px; 
    } 
  }
</style>

<div class="container">
  <div class="form-container">
    <h2>Edit Trainer</h2>

    <?php if ($error): ?>
      <div class="alert error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <form method="POST" enctype="multipart/form-data" autocomplete="off">
      <label>Username:</label>
      <input type="text" value="<?= htmlspecialchars($trainer['username']) ?>" disabled>

      <label>Full Name<span style="color:#ff4d4d">*</span>:</label>
      <input type="text" name="full_name" value="<?= htmlspecialchars($full_name) ?>" required>

      <label>Specialty:</label>
      <select name="specialty">
        <option value="">-- Select Specialty --</option>
        <option value="Strength Training" <?= $specialty === 'Strength Training' ? 'selected' : '' ?>>Strength Training</option>
        <option value="Cardio" <?= $specialty === 'Cardio' ? 'selected' : '' ?>>Cardio</option>
        <option value="Yoga" <?= $specialty === 'Yoga' ? 'selected' : '' ?>>Yoga</option>
        <option value="Weight Loss" <?= $specialty === 'Weight Loss' ? 'selected' : '' ?>>Weight Loss</option>
        <option value="CrossFit" <?= $specialty === 'CrossFit' ? 'selected' : '' ?>>CrossFit</option>
        <option value="Bodybuilding" <?= $specialty === 'Bodybuilding' ? 'selected' : '' ?>>Bodybuilding</option>
      </select>

      <label>Phone:</label>
      <input type="text" name="phone" value="<?= htmlspecialchars($phone) ?>">

      <label>Email:</label>
      <input type="email" name="email" value="<?= htmlspecialchars($email) ?>">

      <label>Bio:</label>
      <textarea name="bio" rows="3"><?= htmlspecialchars($bio) ?></textarea>

      <label>Years of Experience<span style="color:#ff4d4d">*</span>:</label>
      <input type="number" name="experience_years" min="0" value="<?= htmlspecialchars($experience_years) ?>" required>

      <label>Profile Picture:</label>
      <input type="file" name="profile_picture" accept="image/*">
      <?php if ($trainer['profile_picture']): ?>
        <small style="color: #666; display: block; margin-top: 5px;">Current: <?= htmlspecialchars($trainer['profile_picture']) ?></small>
      <?php endif; ?>

      <div class="form-actions" style="margin-top:20px;">
        <button type="submit" class="btn">
          <i class="fas fa-save"></i> Save Changes
        </button>
        <a href="trainers.php" class="btn back">
          <i class="fas fa-times"></i> Cancel
        </a>
      </div>
    </form>
  </div>
</div>

<!-- Font Awesome -->
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<script src="../assets/js/layout.js"></script>
