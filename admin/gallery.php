<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../auth/login.php");
    exit();
}
require_once '../config/db.php';

$success = $error = '';
$gallery_dir = '../assets/images/gallery/';
if (!is_dir($gallery_dir)) {
    mkdir($gallery_dir, 0777, true);
}

// Handle delete
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_id'])) {
    $delete_id = intval($_POST['delete_id']);
    $stmt = $pdo->prepare("SELECT filename FROM gallery WHERE gallery_id = ?");
    $stmt->execute([$delete_id]);
    $img = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($img) {
        $file_path = $gallery_dir . $img['filename'];
        if (file_exists($file_path)) {
            unlink($file_path);
        }
        $stmt = $pdo->prepare("DELETE FROM gallery WHERE gallery_id = ?");
        $stmt->execute([$delete_id]);
        $success = "Image deleted successfully.";
    } else {
        $error = "Image not found.";
    }
}

// Handle upload
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['gallery_images'])) {
    $files = $_FILES['gallery_images'];
    $allowed = ['jpg', 'jpeg', 'png', 'gif'];
    for ($i = 0; $i < count($files['name']); $i++) {
        $name = $files['name'][$i];
        $tmp = $files['tmp_name'][$i];
        $err = $files['error'][$i];
        $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
        if ($err === UPLOAD_ERR_OK && in_array($ext, $allowed)) {
            $new_name = 'gallery_' . time() . '_' . rand(1000,9999) . '.' . $ext;
            $target = $gallery_dir . $new_name;
            if (move_uploaded_file($tmp, $target)) {
                $stmt = $pdo->prepare("INSERT INTO gallery (filename, uploaded_at) VALUES (?, NOW())");
                $stmt->execute([$new_name]);
                $success = 'Image(s) uploaded successfully!';
            } else {
                $error = 'Failed to upload image: ' . htmlspecialchars($name);
            }
        } elseif ($err !== UPLOAD_ERR_NO_FILE) {
            $error = 'Invalid file or error for: ' . htmlspecialchars($name);
        }
    }
}

// Fetch gallery images
$stmt = $pdo->query("SELECT * FROM gallery ORDER BY uploaded_at DESC");
$images = $stmt->fetchAll(PDO::FETCH_ASSOC);

include '../includes/header.php';
include '../includes/sidebar.php';
?>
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
  max-width: 1100px; 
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

.gallery-upload-form { 
  margin-bottom: 24px; 
}

.gallery-grid { 
  display: grid; 
  grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); 
  gap: 18px; 
}

.gallery-item { 
  background: rgba(255, 179, 0, 0.05); 
  border-radius: 8px; 
  box-shadow: 0 1px 6px rgba(255, 179, 0, 0.15); 
  padding: 10px; 
  display: flex; 
  flex-direction: column; 
  align-items: center; 
  border: 1px solid rgba(255, 179, 0, 0.2);
}

.gallery-item img { 
  max-width: 100%; 
  max-height: 160px; 
  border-radius: 6px; 
  margin-bottom: 8px; 
  box-shadow: 0 1px 4px rgba(255, 179, 0, 0.2); 
}

.gallery-item .upload-date { 
  font-size: 0.93rem; 
  color: #FFB300; 
  margin-top: 2px; 
}

.btn-upload { 
  padding: 10px 18px; 
  background: #FFB300; 
  color: #ffffff; 
  border-radius: 5px; 
  font-weight: 500; 
  border: none; 
  cursor: pointer; 
  transition: all 0.3s ease; 
  margin-top: 8px; 
  box-shadow: 0 2px 8px rgba(255, 179, 0, 0.15);
}

.btn-upload:hover { 
  background: #FFC107; 
  transform: translateY(-2px);
  box-shadow: 0 4px 12px rgba(255, 179, 0, 0.3);
}

.message { 
  margin-bottom: 18px; 
  padding: 12px; 
  border-radius: 5px; 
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

/* Form styling */
.gallery-upload-form input[type="file"] {
  padding: 8px 12px;
  border: 1px solid rgba(255, 179, 0, 0.3);
  border-radius: 5px;
  background: #ffffff;
  color: #2c2c2c;
  transition: all 0.3s ease;
}

.gallery-upload-form input[type="file"]:focus {
  outline: none;
  border-color: #FFB300;
  box-shadow: 0 0 0 2px rgba(255, 179, 0, 0.2);
  transform: translateY(-1px);
}

.gallery-upload-form label {
  color: #FFB300;
  font-weight: 500;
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
  
  .gallery-grid { 
    grid-template-columns: 1fr 1fr; 
    gap: 8px; 
  } 
}
</style>
<div class="container">
  <div class="card">
    <div class="card-title"><i class="fas fa-images"></i> Gallery Management</div>
    <?php if ($success): ?><div class="message success"><?= htmlspecialchars($success) ?></div><?php endif; ?>
    <?php if ($error): ?><div class="message error"><?= htmlspecialchars($error) ?></div><?php endif; ?>

    <form class="gallery-upload-form" method="POST" enctype="multipart/form-data">
      <label style="color:#FFB300;font-weight:500;">Add Images to Gallery</label>
      <input type="file" name="gallery_images[]" accept="image/*" multiple required style="margin-bottom:10px;">
      <button type="submit" class="btn-upload"><i class="fas fa-upload"></i> Upload</button>
    </form>

    <div class="gallery-grid">
      <?php if (count($images) === 0): ?>
        <div style="color:#aaa;text-align:center;grid-column:1/-1;">No images in gallery yet.</div>
      <?php else: ?>
        <?php foreach ($images as $img): ?>
          <div class="gallery-item">
            <img src="../assets/images/gallery/<?= htmlspecialchars($img['filename']) ?>" alt="Gallery Image">
            <div class="upload-date"><i class="fa-regular fa-clock"></i> <?= htmlspecialchars(date('Y-m-d H:i', strtotime($img['uploaded_at']))) ?></div>
            
            <!-- Delete button -->
            <form method="POST" onsubmit="return confirm('Are you sure you want to delete this image?');" style="margin-top:8px;">
              <input type="hidden" name="delete_id" value="<?= $img['gallery_id'] ?>">
              <button type="submit" style="background:none;border:none;cursor:pointer;color:#F44336;">
                <i class="fas fa-trash"></i>
              </button>
            </form>
          </div>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>
  </div>
</div>

<script src="../assets/js/layout.js"></script>