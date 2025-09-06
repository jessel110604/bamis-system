<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../auth/login.php");
    exit();
}
require_once '../config/db.php';

$id = $_GET['id'] ?? 0;
$error = $success = '';

// Fetch membership info
$stmt = $pdo->prepare("SELECT * FROM memberships WHERE id = ?");
$stmt->execute([$id]);
$membership = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$membership) {
    die('Membership not found.');
}

$name = $membership['name'];
$description = $membership['description'];
$price = $membership['price'];
$duration = $membership['duration_in_days'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = $_POST['name'] ?? '';
    $description = $_POST['description'] ?? '';
    $price = $_POST['price'] ?? '';
    $duration = $_POST['duration'] ?? '';

    if (!$name || !$price || !$duration) {
        $error = 'All fields except description are required.';
    } else {
        try {
            $stmt = $pdo->prepare("UPDATE memberships SET name = ?, description = ?, price = ?, duration_in_days = ? WHERE id = ?");
            $stmt->execute([$name, $description, $price, $duration, $id]);
            $success = 'Membership updated successfully!';
        } catch (PDOException $e) {
            $error = 'Error: ' . $e->getMessage();
        }
    }
}
?>
<?php include '../includes/header.php'; include '../includes/sidebar.php'; ?>
<style>
  /* (Use the same CSS from your add.php here) */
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
  label {
    display: block;
    margin-bottom: 6px;
    color: #FFB300;
    font-weight: 500;
  }
  input, textarea {
    width: 100%;
    padding: 10px 15px;
    border: 1px solid rgba(255, 179, 0, 0.3);
    border-radius: 5px;
    font-size: 1rem;
    background: #fff;
    color: #2c2c2c;
    transition: all 0.3s ease;
  }
  textarea {
    resize: vertical;
    min-height: 80px;
  }
  input:focus, textarea:focus {
    border-color: #FFB300;
    box-shadow: 0 0 0 2px rgba(255, 179, 0, 0.2);
    transform: translateY(-1px);
    outline: none;
  }
  .form-container {
    max-width: 480px;
    margin: 0 auto;
    background: #fff;
    padding: 32px 28px;
    border-radius: 10px;
    box-shadow: 0 2px 12px rgba(255, 179, 0, 0.1);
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

<div class="container">
  <div class="form-container">
    <h2>Edit Membership</h2>
    <?php if ($error): ?>
      <div class="alert error"><?= htmlspecialchars($error) ?></div>
    <?php elseif ($success): ?>
      <div class="alert success"><?= htmlspecialchars($success) ?></div>
    <?php endif; ?>
    <form method="POST" autocomplete="off">
      <label for="name">Name<span style="color:#ff4d4d">*</span></label>
      <input type="text" name="name" value="<?= htmlspecialchars($name) ?>" required>

      <label for="description">Description</label>
      <textarea name="description"><?= htmlspecialchars($description) ?></textarea>

      <label for="price">Price<span style="color:#ff4d4d">*</span></label>
      <input type="number" name="price" step="0.01" value="<?= htmlspecialchars($price) ?>" required>

      <label for="duration">Duration (in days)<span style="color:#ff4d4d">*</span></label>
      <input type="number" name="duration" value="<?= htmlspecialchars($duration) ?>" required>

      <div class="btn-group">
        <button type="submit" class="btn save"><i class="fas fa-save"></i> Update</button>
        <a href="memberships.php" class="btn cancel"><i class="fas fa-arrow-left"></i> Back</a>
      </div>
    </form>
  </div>
</div>
<script src="../assets/js/layout.js"></script>
