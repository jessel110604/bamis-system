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

// Get trainer ID from trainers table
$stmt = $pdo->prepare("SELECT id FROM trainers WHERE user_id = ?");
$stmt->execute([$_SESSION['user_id']]);
$trainer = $stmt->fetch(PDO::FETCH_ASSOC);
$trainer_id = $trainer['id'] ?? 0;

$progress_id = $_GET['id'] ?? 0;
$error = $success = '';

// Get progress log details and verify ownership
$stmt = $pdo->prepare("
    SELECT pl.*, m.full_name as member_name
    FROM progress_logs pl
    JOIN members m ON pl.member_id = m.id
    WHERE pl.id = ? AND pl.trainer_id = ?
");
$stmt->execute([$progress_id, $trainer_id]);
$progress = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$progress) {
    header("Location: progress.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $log_date = $_POST['log_date'] ?? '';
    $notes = trim($_POST['notes'] ?? '');
    $weight = $_POST['weight'] ?? '';
    $body_fat_percentage = $_POST['body_fat_percentage'] ?? '';

    if (!$log_date || !$notes) {
        $error = 'Date and notes are required.';
    } else {
        try {
            $stmt = $pdo->prepare("
                UPDATE progress_logs 
                SET log_date = ?, trainer_notes = ?, weight = ?, body_fat_percentage = ?
                WHERE id = ? AND trainer_id = ?
            ");
            $stmt->execute([$log_date, $notes, $weight, $body_fat_percentage, $progress_id, $trainer_id]);
            
            // Redirect to progress page
            header("Location: progress.php?member_id=" . $progress['member_id'] . "&success=updated");
            exit();
        } catch (PDOException $e) {
            $error = 'Error: ' . $e->getMessage();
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

.back-btn {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  color: #FFB300;
  text-decoration: none;
  font-weight: 500;
  margin-bottom: 20px;
  transition: all 0.3s ease;
}

.back-btn:hover {
  color: #FFC107;
  transform: translateX(-5px);
}

.form-container { 
  max-width: 600px; 
  width: 100%; 
  margin: 0 auto; 
  background: #ffffff; 
  border-radius: 10px; 
  box-shadow: 0 2px 12px rgba(255, 179, 0, 0.15); 
  padding: 32px 28px; 
  border: 1px solid rgba(255, 179, 0, 0.3);
}

.member-info {
  background: rgba(255, 179, 0, 0.05);
  border: 1px solid rgba(255, 179, 0, 0.2);
  border-radius: 8px;
  padding: 15px;
  margin-bottom: 25px;
}

.member-name {
  font-weight: 600;
  color: #FFB300;
  font-size: 1.1rem;
  margin-bottom: 5px;
}

.member-label {
  font-size: 0.9rem;
  color: #666;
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

.metrics-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
  gap: 15px;
  margin-bottom: 20px;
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

.form-actions { 
  margin-top: 30px; 
  display: flex;
  gap: 15px;
  flex-wrap: wrap;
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
  
  .metrics-grid {
    grid-template-columns: 1fr;
  }
}

@media (max-width: 600px) { 
  .container { 
    padding: 15px 10px; 
  } 
  
  .form-container {
    padding: 20px;
  }
  
  .form-actions {
    flex-direction: column;
  }
}
</style>

<div class="container">
  <a href="progress.php" class="back-btn">
    <i class="fas fa-arrow-left"></i>
    Back to Progress Logs
  </a>

  <div class="form-container">
    <h2>Edit Progress Log</h2>
    
    <div class="member-info">
      <div class="member-name"><?= htmlspecialchars($progress['member_name']) ?></div>
      <div class="member-label">Member</div>
    </div>
    
    <?php if ($error): ?>
      <div class="alert error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <form method="POST" autocomplete="off">
      <div class="form-group">
        <label>Date<span style="color:#ff4d4d">*</span>:</label>
        <input type="date" name="log_date" value="<?= $progress['log_date'] ?>" required>
      </div>

      <div class="metrics-grid">
        <div class="form-group">
          <label>Weight (kg):</label>
          <input type="number" name="weight" step="0.1" placeholder="e.g., 70.5" value="<?= $progress['weight'] ?>">
        </div>
        <div class="form-group">
          <label>Body Fat (%):</label>
          <input type="number" name="body_fat_percentage" step="0.1" placeholder="e.g., 15.2" value="<?= $progress['body_fat_percentage'] ?>">
        </div>
      </div>

      <div class="form-group">
        <label>Progress Notes<span style="color:#ff4d4d">*</span>:</label>
        <textarea name="notes" rows="6" placeholder="Describe the member's progress, achievements, challenges, and recommendations..." required><?= htmlspecialchars($progress['trainer_notes']) ?></textarea>
      </div>

      <div class="form-actions">
        <button type="submit" class="btn">
          <i class="fas fa-save"></i>
          Update Progress Log
        </button>
        <a href="progress.php" class="btn back">
          <i class="fas fa-times"></i>
          Cancel
        </a>
      </div>
    </form>
  </div>
</div>

<script src="../assets/js/layout.js"></script> 