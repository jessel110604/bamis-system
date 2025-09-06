<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../auth/login.php");
    exit();
}
require_once '../config/db.php';

$class_id = intval($_GET['id'] ?? 0);
$action = $_GET['action'] ?? 'delete'; // delete or archive

if (!$class_id) {
    header("Location: classes.php");
    exit();
}

// Fetch class data
$stmt = $pdo->prepare("SELECT * FROM classes WHERE id = ?");
$stmt->execute([$class_id]);
$class = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$class) {
    header("Location: classes.php");
    exit();
}

$success = $error = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $confirm = $_POST['confirm'] ?? '';
    
    if ($confirm === 'yes') {
        if ($action === 'archive') {
            // Soft delete - archive the class
            $stmt = $pdo->prepare("UPDATE classes SET status = 'Archived' WHERE id = ?");
            if ($stmt->execute([$class_id])) {
                $success = 'Class archived successfully!';
            } else {
                $error = 'Failed to archive class.';
            }
        } else {
            // Hard delete - permanently remove the class
            // First, delete related records
            $pdo->beginTransaction();
            try {
                // Delete enrollments
                $stmt = $pdo->prepare("DELETE FROM class_enrollments WHERE class_id = ?");
                $stmt->execute([$class_id]);
                
                // Delete attendance records
                $stmt = $pdo->prepare("DELETE FROM class_attendance WHERE class_id = ?");
                $stmt->execute([$class_id]);
                
                // Delete feedback
                $stmt = $pdo->prepare("DELETE FROM class_feedback WHERE class_id = ?");
                $stmt->execute([$class_id]);
                
                // Delete the class
                $stmt = $pdo->prepare("DELETE FROM classes WHERE id = ?");
                $stmt->execute([$class_id]);
                
                // Delete class image if exists
                if ($class['image_path']) {
                    $image_path = '../assets/images/classes/' . $class['image_path'];
                    if (file_exists($image_path)) {
                        unlink($image_path);
                    }
                }
                
                $pdo->commit();
                $success = 'Class deleted permanently!';
                
                // Redirect after successful deletion
                header("Location: classes.php?deleted=1");
                exit();
            } catch (Exception $e) {
                $pdo->rollBack();
                $error = 'Failed to delete class. Please try again.';
            }
        }
    } else {
        $error = 'Please confirm the action.';
    }
}

include '../includes/header.php';
include '../includes/sidebar.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= $action === 'archive' ? 'Archive' : 'Delete' ?> Class</title>
  <?php include '../includes/head.php'; ?>
  <style>
    body { 
      background: #fafaf5; /* Even lighter background */
      color: #2c2c2c; 
      font-family: 'Segoe UI', Arial, sans-serif; 
      margin: 0;
      padding: 0;
    }
    
    .container { 
      margin-left: 240px; 
      padding: 40px 24px 24px 24px; 
      min-height: 100vh; 
      background: #fafaf5; /* Even lighter background */
      margin-top: 5vh; 
      transition: margin-left 0.4s cubic-bezier(0.25, 0.8, 0.25, 1);
    }
    
    .card { 
      background: #ffffff; 
      border-radius: 10px; 
      box-shadow: 0 2px 12px rgba(255, 179, 0, 0.15); 
      padding: 32px 28px; 
      max-width: 600px; 
      margin: 0 auto; 
      border: 1px solid rgba(255, 179, 0, 0.3);
    }
    
    .card-title { 
      color: #000000; /* Black heading */
      font-size: 1.4rem; 
      font-weight: 700; 
      margin-bottom: 24px; 
      text-align: center; 
      letter-spacing: 0.5px; 
    }
    
    .warning-box {
      background: rgba(255, 193, 7, 0.1);
      border: 1px solid #ffc107;
      border-radius: 8px;
      padding: 20px;
      margin-bottom: 20px;
      text-align: center;
    }
    
    .warning-box i {
      font-size: 3rem;
      color: #ffc107;
      margin-bottom: 15px;
    }
    
    .warning-box h3 {
      color: #856404;
      margin-bottom: 10px;
    }
    
    .warning-box p {
      color: #856404;
      margin: 0;
    }
    
    .class-details {
      background: rgba(255, 179, 0, 0.05);
      border: 1px solid rgba(255, 179, 0, 0.2);
      border-radius: 8px;
      padding: 20px;
      margin-bottom: 20px;
    }
    
    .class-details h4 {
      color: #FFB300;
      margin-bottom: 15px;
      border-bottom: 1px solid rgba(255, 179, 0, 0.2);
      padding-bottom: 10px;
    }
    
    .detail-row {
      display: flex;
      justify-content: space-between;
      margin-bottom: 8px;
    }
    
    .detail-label {
      font-weight: 500;
      color: #666;
    }
    
    .detail-value {
      color: #2c2c2c;
    }
    
    .form-group {
      margin-bottom: 20px;
    }
    
    .form-group label {
      display: block;
      margin-bottom: 8px;
      font-weight: 500;
      color: #2c2c2c;
    }
    
    .form-group select {
      width: 100%;
      padding: 12px;
      border: 1px solid rgba(255, 179, 0, 0.3);
      border-radius: 5px;
      font-size: 1rem;
      background: #ffffff;
      color: #2c2c2c;
      transition: all 0.3s ease;
      box-sizing: border-box;
    }
    
    .form-group select:focus {
      outline: none;
      border-color: #FFB300;
      box-shadow: 0 0 0 2px rgba(255, 179, 0, 0.2);
      transform: translateY(-1px);
    }
    
    .btn {
      padding: 12px 24px;
      border: none;
      border-radius: 5px;
      font-size: 1rem;
      font-weight: 500;
      cursor: pointer;
      transition: all 0.3s ease;
      text-decoration: none;
      display: inline-flex;
      align-items: center;
      gap: 8px;
      box-shadow: 0 2px 8px rgba(255, 179, 0, 0.15);
    }
    
    .btn-danger {
      background: #F44336;
      color: #ffffff;
    }
    
    .btn-danger:hover {
      background: #d32f2f;
      transform: translateY(-2px);
      box-shadow: 0 4px 12px rgba(244, 67, 54, 0.3);
    }
    
    .btn-secondary {
      background: #6c757d;
      color: #ffffff;
    }
    
    .btn-secondary:hover {
      background: #5a6268;
      transform: translateY(-2px);
    }
    
    .btn-warning {
      background: #ffc107;
      color: #000000;
    }
    
    .btn-warning:hover {
      background: #e0a800;
      transform: translateY(-2px);
      box-shadow: 0 4px 12px rgba(255, 193, 7, 0.3);
    }
    
    .message {
      padding: 12px 16px;
      border-radius: 5px;
      margin-bottom: 20px;
      font-weight: 500;
    }
    
    .success {
      background: rgba(255, 179, 0, 0.1);
      color: #FFB300;
      border: 1px solid #FFB300;
    }
    
    .error {
      background: rgba(244, 67, 54, 0.1);
      color: #F44336;
      border: 1px solid #F44336;
    }
    
    .form-actions {
      display: flex;
      gap: 15px;
      justify-content: center;
      margin-top: 30px;
      padding-top: 20px;
      border-top: 1px solid rgba(255, 179, 0, 0.2);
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
      
      .card {
        padding: 20px 15px;
      }
    }
    
    @media (max-width: 600px) {
      .container {
        padding: 15px 10px;
      }
      
      .card {
        padding: 15px 10px;
      }
      
      .form-actions {
        flex-direction: column;
      }
      
      .detail-row {
        flex-direction: column;
        gap: 5px;
      }
    }
  </style>
</head>
<body>
  <div class="container">
    <div class="card">
      <div class="card-title">
        <i class="fas fa-<?= $action === 'archive' ? 'archive' : 'trash' ?>"></i> 
        <?= $action === 'archive' ? 'Archive' : 'Delete' ?> Class
      </div>
      
      <?php if ($success): ?>
        <div class="message success"><?= htmlspecialchars($success) ?></div>
      <?php endif; ?>
      
      <?php if ($error): ?>
        <div class="message error"><?= htmlspecialchars($error) ?></div>
      <?php endif; ?>
      
      <div class="warning-box">
        <i class="fas fa-exclamation-triangle"></i>
        <h3><?= $action === 'archive' ? 'Archive Class' : 'Delete Class Permanently' ?></h3>
        <p>
          <?php if ($action === 'archive'): ?>
            This will archive the class. It will no longer appear in active class lists but can be restored later.
          <?php else: ?>
            This action cannot be undone. The class and all related data (enrollments, attendance, feedback) will be permanently deleted.
          <?php endif; ?>
        </p>
      </div>
      
      <div class="class-details">
        <h4>Class Information</h4>
        <div class="detail-row">
          <span class="detail-label">Class Name:</span>
          <span class="detail-value"><?= htmlspecialchars($class['class_name']) ?></span>
        </div>
        <div class="detail-row">
          <span class="detail-label">Schedule:</span>
          <span class="detail-value"><?= htmlspecialchars($class['schedule_day']) ?> at <?= date('g:i A', strtotime($class['schedule_time'])) ?></span>
        </div>
        <div class="detail-row">
          <span class="detail-label">Duration:</span>
          <span class="detail-value"><?= $class['duration'] ?> minutes</span>
        </div>
        <div class="detail-row">
          <span class="detail-label">Mode:</span>
          <span class="detail-value"><?= htmlspecialchars($class['mode']) ?></span>
        </div>
        <div class="detail-row">
          <span class="detail-label">Difficulty:</span>
          <span class="detail-value"><?= htmlspecialchars($class['difficulty']) ?></span>
        </div>
        <div class="detail-row">
          <span class="detail-label">Status:</span>
          <span class="detail-value"><?= htmlspecialchars($class['status']) ?></span>
        </div>
      </div>
      
      <form method="POST">
        <div class="form-group">
          <label for="confirm">Are you sure you want to <?= $action === 'archive' ? 'archive' : 'delete' ?> this class?</label>
          <select id="confirm" name="confirm" required>
            <option value="">Please select...</option>
            <option value="no">No, cancel this action</option>
            <option value="yes">Yes, I'm sure</option>
          </select>
        </div>
        
        <div class="form-actions">
          <a href="classes.php" class="btn btn-secondary">
            <i class="fas fa-arrow-left"></i> Cancel
          </a>
          <button type="submit" class="btn <?= $action === 'archive' ? 'btn-warning' : 'btn-danger' ?>">
            <i class="fas fa-<?= $action === 'archive' ? 'archive' : 'trash' ?>"></i> 
            <?= $action === 'archive' ? 'Archive' : 'Delete' ?> Class
          </button>
        </div>
      </form>
    </div>
  </div>
  <script src="../assets/js/layout.js"></script>
</body>
</html> 