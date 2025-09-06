<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../auth/login.php");
    exit();
}
require_once '../config/db.php';

$success = $error = '';
$class_id = intval($_GET['id'] ?? 0);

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

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $class_name = trim($_POST['class_name']);
    $description = trim($_POST['description']);
    $trainer_id = intval($_POST['trainer_id']);
    $schedule_day = $_POST['schedule_day'];
    $schedule_time = $_POST['schedule_time'];
    $duration = intval($_POST['duration']);
    $mode = $_POST['mode'];
    $difficulty = $_POST['difficulty'];
    $capacity = intval($_POST['capacity']);
    $price = floatval($_POST['price']);
    $room_id = !empty($_POST['room_id']) ? intval($_POST['room_id']) : null;
    $status = $_POST['status'];
    
    // Validation
    if (empty($class_name)) {
        $error = 'Class name is required.';
    } elseif (empty($trainer_id)) {
        $error = 'Please select a trainer.';
    } elseif (empty($schedule_day) || empty($schedule_time)) {
        $error = 'Schedule day and time are required.';
    } elseif ($duration <= 0) {
        $error = 'Duration must be greater than 0.';
    } elseif ($capacity <= 0) {
        $error = 'Capacity must be greater than 0.';
    } else {
        // Handle image upload
        $image_path = $class['image_path']; // Keep existing image by default
        if (isset($_FILES['class_image']) && $_FILES['class_image']['error'] === UPLOAD_ERR_OK) {
            $upload_dir = '../assets/images/classes/';
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }
            
            $file_extension = strtolower(pathinfo($_FILES['class_image']['name'], PATHINFO_EXTENSION));
            $allowed_extensions = ['jpg', 'jpeg', 'png', 'gif'];
            
            if (in_array($file_extension, $allowed_extensions)) {
                $new_filename = 'class_' . time() . '_' . rand(1000, 9999) . '.' . $file_extension;
                $upload_path = $upload_dir . $new_filename;
                
                if (move_uploaded_file($_FILES['class_image']['tmp_name'], $upload_path)) {
                    // Delete old image if exists
                    if ($class['image_path'] && file_exists($upload_dir . $class['image_path'])) {
                        unlink($upload_dir . $class['image_path']);
                    }
                    $image_path = $new_filename;
                }
            }
        }
        
        // Update class
        $stmt = $pdo->prepare("UPDATE classes SET class_name = ?, description = ?, trainer_id = ?, room_id = ?, schedule_day = ?, schedule_time = ?, duration = ?, mode = ?, difficulty = ?, capacity = ?, price = ?, image_path = ?, status = ? WHERE id = ?");
        
        if ($stmt->execute([$class_name, $description, $trainer_id, $room_id, $schedule_day, $schedule_time, $duration, $mode, $difficulty, $capacity, $price, $image_path, $status, $class_id])) {
            $success = 'Class updated successfully!';
            // Refresh class data
            $stmt = $pdo->prepare("SELECT * FROM classes WHERE id = ?");
            $stmt->execute([$class_id]);
            $class = $stmt->fetch(PDO::FETCH_ASSOC);
        } else {
            $error = 'Failed to update class. Please try again.';
        }
    }
}

// Fetch trainers for dropdown
$trainers = $pdo->query("SELECT id, full_name FROM trainers ORDER BY full_name")->fetchAll(PDO::FETCH_ASSOC);

// Fetch rooms for dropdown
$rooms = $pdo->query("SELECT id, room_name, capacity FROM class_rooms WHERE is_active = 1 ORDER BY room_name")->fetchAll(PDO::FETCH_ASSOC);

include '../includes/header.php';
include '../includes/sidebar.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Edit Class</title>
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
      max-width: 800px; 
      margin: 0 auto; 
      border: 1px solid rgba(255, 179, 0, 0.3);
    }
    
    .card-title { 
      color: #000000; /* Black heading */
      font-size: 1.4rem; 
      font-weight: 700; 
      margin-bottom: 24px; 
      text-align: left; 
      letter-spacing: 0.5px; 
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
    
    .form-group input,
    .form-group select,
    .form-group textarea {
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
    
    .form-group input:focus,
    .form-group select:focus,
    .form-group textarea:focus {
      outline: none;
      border-color: #FFB300;
      box-shadow: 0 0 0 2px rgba(255, 179, 0, 0.2);
      transform: translateY(-1px);
    }
    
    .form-row {
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 20px;
    }
    
    .form-row .form-group {
      margin-bottom: 0;
    }
    
    .btn {
      padding: 12px 24px;
      background: #FFB300;
      color: #ffffff;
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
    
    .btn:hover {
      background: #FFC107;
      transform: translateY(-2px);
      box-shadow: 0 4px 12px rgba(255, 179, 0, 0.3);
    }
    
    .btn-secondary {
      background: #6c757d;
      color: #ffffff;
    }
    
    .btn-secondary:hover {
      background: #5a6268;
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
    
    .file-upload {
      position: relative;
      display: inline-block;
      width: 100%;
    }
    
    .file-upload input[type=file] {
      position: absolute;
      left: -9999px;
    }
    
    .file-upload-label {
      display: block;
      padding: 12px;
      border: 2px dashed rgba(255, 179, 0, 0.3);
      border-radius: 5px;
      text-align: center;
      cursor: pointer;
      transition: all 0.3s ease;
      background: #fafafa;
    }
    
    .file-upload-label:hover {
      border-color: #FFB300;
      background: rgba(255, 179, 0, 0.05);
    }
    
    .file-upload input[type=file]:focus + .file-upload-label {
      border-color: #FFB300;
      box-shadow: 0 0 0 2px rgba(255, 179, 0, 0.2);
    }
    
    .current-image {
      margin-top: 10px;
      padding: 10px;
      background: rgba(255, 179, 0, 0.05);
      border-radius: 5px;
      text-align: center;
    }
    
    .current-image img {
      max-width: 200px;
      max-height: 150px;
      border-radius: 5px;
      box-shadow: 0 2px 8px rgba(0,0,0,0.1);
    }
    
    .form-actions {
      display: flex;
      gap: 15px;
      justify-content: flex-end;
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
      
      .form-row {
        grid-template-columns: 1fr;
        gap: 0;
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
    }
  </style>
</head>
<body>
  <div class="container">
    <div class="card">
      <div class="card-title">
        <i class="fas fa-edit"></i> Edit Class: <?= htmlspecialchars($class['class_name']) ?>
      </div>
      
      <?php if ($success): ?>
        <div class="message success"><?= htmlspecialchars($success) ?></div>
      <?php endif; ?>
      
      <?php if ($error): ?>
        <div class="message error"><?= htmlspecialchars($error) ?></div>
      <?php endif; ?>
      
      <form method="POST" enctype="multipart/form-data">
        <div class="form-group">
          <label for="class_name">Class Name *</label>
          <input type="text" id="class_name" name="class_name" value="<?= htmlspecialchars($class['class_name']) ?>" required>
        </div>
        
        <div class="form-group">
          <label for="description">Description</label>
          <textarea id="description" name="description" rows="4" placeholder="Describe the class, what members can expect..."><?= htmlspecialchars($class['description']) ?></textarea>
        </div>
        
        <div class="form-row">
          <div class="form-group">
            <label for="trainer_id">Assigned Trainer *</label>
            <select id="trainer_id" name="trainer_id" required>
              <option value="">Select Trainer</option>
              <?php foreach ($trainers as $trainer): ?>
                <option value="<?= $trainer['id'] ?>" <?= $class['trainer_id'] == $trainer['id'] ? 'selected' : '' ?>>
                  <?= htmlspecialchars($trainer['full_name']) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
          
          <div class="form-group">
            <label for="room_id">Room (Optional)</label>
            <select id="room_id" name="room_id">
              <option value="">Select Room</option>
              <?php foreach ($rooms as $room): ?>
                <option value="<?= $room['id'] ?>" <?= $class['room_id'] == $room['id'] ? 'selected' : '' ?>>
                  <?= htmlspecialchars($room['room_name']) ?> (Capacity: <?= $room['capacity'] ?>)
                </option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>
        
        <div class="form-row">
          <div class="form-group">
            <label for="schedule_day">Schedule Day *</label>
            <select id="schedule_day" name="schedule_day" required>
              <option value="">Select Day</option>
              <option value="Monday" <?= $class['schedule_day'] == 'Monday' ? 'selected' : '' ?>>Monday</option>
              <option value="Tuesday" <?= $class['schedule_day'] == 'Tuesday' ? 'selected' : '' ?>>Tuesday</option>
              <option value="Wednesday" <?= $class['schedule_day'] == 'Wednesday' ? 'selected' : '' ?>>Wednesday</option>
              <option value="Thursday" <?= $class['schedule_day'] == 'Thursday' ? 'selected' : '' ?>>Thursday</option>
              <option value="Friday" <?= $class['schedule_day'] == 'Friday' ? 'selected' : '' ?>>Friday</option>
              <option value="Saturday" <?= $class['schedule_day'] == 'Saturday' ? 'selected' : '' ?>>Saturday</option>
              <option value="Sunday" <?= $class['schedule_day'] == 'Sunday' ? 'selected' : '' ?>>Sunday</option>
            </select>
          </div>
          
          <div class="form-group">
            <label for="schedule_time">Schedule Time *</label>
            <input type="time" id="schedule_time" name="schedule_time" value="<?= htmlspecialchars($class['schedule_time']) ?>" required>
          </div>
        </div>
        
        <div class="form-row">
          <div class="form-group">
            <label for="duration">Duration (minutes) *</label>
            <input type="number" id="duration" name="duration" min="15" max="180" value="<?= htmlspecialchars($class['duration']) ?>" required>
          </div>
          
          <div class="form-group">
            <label for="capacity">Capacity *</label>
            <input type="number" id="capacity" name="capacity" min="1" max="100" value="<?= htmlspecialchars($class['capacity']) ?>" required>
          </div>
        </div>
        
        <div class="form-row">
          <div class="form-group">
            <label for="mode">Mode *</label>
            <select id="mode" name="mode" required>
              <option value="In-Gym" <?= $class['mode'] == 'In-Gym' ? 'selected' : '' ?>>In-Gym</option>
              <option value="Online" <?= $class['mode'] == 'Online' ? 'selected' : '' ?>>Online</option>
              <option value="Hybrid" <?= $class['mode'] == 'Hybrid' ? 'selected' : '' ?>>Hybrid</option>
            </select>
          </div>
          
          <div class="form-group">
            <label for="difficulty">Difficulty Level *</label>
            <select id="difficulty" name="difficulty" required>
              <option value="Beginner" <?= $class['difficulty'] == 'Beginner' ? 'selected' : '' ?>>Beginner</option>
              <option value="Intermediate" <?= $class['difficulty'] == 'Intermediate' ? 'selected' : '' ?>>Intermediate</option>
              <option value="Advanced" <?= $class['difficulty'] == 'Advanced' ? 'selected' : '' ?>>Advanced</option>
            </select>
          </div>
        </div>
        
        <div class="form-row">
          <div class="form-group">
            <label for="price">Price (₱)</label>
            <input type="number" id="price" name="price" min="0" step="0.01" value="<?= htmlspecialchars($class['price']) ?>">
          </div>
          
          <div class="form-group">
            <label for="status">Status *</label>
            <select id="status" name="status" required>
              <option value="Draft" <?= $class['status'] == 'Draft' ? 'selected' : '' ?>>Draft</option>
              <option value="Active" <?= $class['status'] == 'Active' ? 'selected' : '' ?>>Active</option>
              <option value="Archived" <?= $class['status'] == 'Archived' ? 'selected' : '' ?>>Archived</option>
            </select>
          </div>
        </div>
        
        <div class="form-group">
          <label for="class_image">Class Image (Optional)</label>
          <div class="file-upload">
            <input type="file" id="class_image" name="class_image" accept="image/*">
            <label for="class_image" class="file-upload-label">
              <i class="fas fa-cloud-upload-alt"></i><br>
              Click to upload new image or drag and drop<br>
              <small>JPG, PNG, GIF up to 5MB</small>
            </label>
          </div>
          <?php if ($class['image_path']): ?>
            <div class="current-image">
              <strong>Current Image:</strong><br>
              <img src="../assets/images/classes/<?= htmlspecialchars($class['image_path']) ?>" alt="Current class image">
            </div>
          <?php endif; ?>
        </div>
        
        <div class="form-actions">
          <a href="classes.php" class="btn btn-secondary">
            <i class="fas fa-arrow-left"></i> Back to Classes
          </a>
          <button type="submit" class="btn">
            <i class="fas fa-save"></i> Update Class
          </button>
        </div>
      </form>
    </div>
  </div>
  <script src="../assets/js/layout.js"></script>
</body>
</html> 