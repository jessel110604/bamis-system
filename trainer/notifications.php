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

// Get notifications for this trainer
$stmt = $pdo->prepare("
    SELECT * FROM notifications 
    WHERE trainer_id = ? 
    ORDER BY created_at DESC 
    LIMIT 50
");
$stmt->execute([$trainer_id]);
$notifications = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Mark notifications as read
if (!empty($notifications)) {
    $notification_ids = array_column($notifications, 'id');
    $placeholders = str_repeat('?,', count($notification_ids) - 1) . '?';
    $stmt = $pdo->prepare("UPDATE notifications SET is_read = 1 WHERE id IN ($placeholders)");
    $stmt->execute($notification_ids);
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

.top-bar { 
  display: flex; 
  justify-content: space-between; 
  align-items: center; 
  margin-bottom: 25px; 
  flex-wrap: wrap; 
  gap: 15px; 
}

.notifications-list {
  display: flex;
  flex-direction: column;
  gap: 15px;
  margin-top: 20px;
}

.notification-item {
  background: #ffffff;
  border-radius: 10px;
  padding: 20px;
  box-shadow: 0 2px 8px rgba(255, 179, 0, 0.15);
  border: 1px solid rgba(255, 179, 0, 0.3);
  transition: all 0.3s ease;
  position: relative;
}

.notification-item:hover {
  transform: translateY(-2px);
  box-shadow: 0 4px 12px rgba(255, 179, 0, 0.25);
}

.notification-item.unread {
  border-left: 4px solid #FFB300;
  background: rgba(255, 179, 0, 0.02);
}

.notification-header {
  display: flex;
  justify-content: space-between;
  align-items: flex-start;
  margin-bottom: 10px;
  gap: 15px;
}

.notification-title {
  font-weight: 600;
  color: #2c2c2c;
  font-size: 1.1rem;
  margin-bottom: 5px;
}

.notification-time {
  font-size: 0.85rem;
  color: #666;
  white-space: nowrap;
}

.notification-message {
  color: #2c2c2c;
  line-height: 1.6;
  margin-bottom: 10px;
}

.notification-type {
  display: inline-block;
  padding: 4px 8px;
  border-radius: 12px;
  font-size: 0.8rem;
  font-weight: 500;
  text-transform: uppercase;
}

.type-info {
  background: rgba(33, 150, 243, 0.1);
  color: #2196F3;
}

.type-warning {
  background: rgba(255, 193, 7, 0.1);
  color: #FFC107;
}

.type-success {
  background: rgba(76, 175, 80, 0.1);
  color: #4CAF50;
}

.type-error {
  background: rgba(244, 67, 54, 0.1);
  color: #F44336;
}

.empty-state {
  text-align: center;
  padding: 60px 20px;
  color: #666;
}

.empty-state i {
  font-size: 4rem;
  color: rgba(255, 179, 0, 0.3);
  margin-bottom: 20px;
}

.empty-state h3 {
  color: #2c2c2c;
  margin-bottom: 10px;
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
  
  .notification-header {
    flex-direction: column;
    align-items: flex-start;
  }
}

@media (max-width: 600px) { 
  .container { 
    padding: 15px 10px; 
  } 
  
  .notification-item {
    padding: 15px;
  }
}
</style>

<div class="container">
  <div class="top-bar">
    <h2>Notifications</h2>
  </div>
  
  <?php if ($notifications): ?>
    <div class="notifications-list">
      <?php foreach ($notifications as $notification): ?>
        <div class="notification-item <?= !$notification['is_read'] ? 'unread' : '' ?>">
          <div class="notification-header">
            <div>
              <div class="notification-title"><?= htmlspecialchars($notification['type']) ?></div>
              <div class="notification-time">
                <?= date('M d, Y g:i A', strtotime($notification['created_at'])) ?>
              </div>
            </div>
            <span class="notification-type type-<?= strtolower($notification['type']) ?>">
              <?= htmlspecialchars($notification['type']) ?>
            </span>
          </div>
          <div class="notification-message">
            <?= nl2br(htmlspecialchars($notification['message'])) ?>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  <?php else: ?>
    <div class="empty-state">
      <i class="fas fa-bell"></i>
      <h3>No Notifications</h3>
      <p>You're all caught up! No new notifications at the moment.</p>
    </div>
  <?php endif; ?>
</div>

<script src="../assets/js/layout.js"></script> 