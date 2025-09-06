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

// Get activity logs for this trainer
$stmt = $pdo->prepare("
    SELECT * FROM activity_logs 
    WHERE user_id = ? AND user_type = 'trainer'
    ORDER BY activity_date DESC 
    LIMIT 100
");
$stmt->execute([$trainer_id]);
$activity_logs = $stmt->fetchAll(PDO::FETCH_ASSOC);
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

.activity-list {
  display: flex;
  flex-direction: column;
  gap: 15px;
  margin-top: 20px;
}

.activity-item {
  background: #ffffff;
  border-radius: 10px;
  padding: 20px;
  box-shadow: 0 2px 8px rgba(255, 179, 0, 0.15);
  border: 1px solid rgba(255, 179, 0, 0.3);
  transition: all 0.3s ease;
  position: relative;
}

.activity-item:hover {
  transform: translateY(-2px);
  box-shadow: 0 4px 12px rgba(255, 179, 0, 0.25);
}

.activity-header {
  display: flex;
  justify-content: space-between;
  align-items: flex-start;
  margin-bottom: 10px;
  gap: 15px;
}

.activity-type {
  display: inline-block;
  padding: 4px 8px;
  border-radius: 12px;
  font-size: 0.8rem;
  font-weight: 500;
  text-transform: uppercase;
}

.type-login {
  background: rgba(76, 175, 80, 0.1);
  color: #4CAF50;
}

.type-logout {
  background: rgba(244, 67, 54, 0.1);
  color: #F44336;
}

.type-activity {
  background: rgba(33, 150, 243, 0.1);
  color: #2196F3;
}

.activity-time {
  font-size: 0.85rem;
  color: #666;
  white-space: nowrap;
}

.activity-description {
  color: #2c2c2c;
  line-height: 1.6;
  margin-bottom: 10px;
}

.activity-details {
  font-size: 0.9rem;
  color: #666;
  background: rgba(255, 179, 0, 0.05);
  border: 1px solid rgba(255, 179, 0, 0.2);
  border-radius: 6px;
  padding: 10px;
  margin-top: 10px;
}

.ip-address {
  font-family: monospace;
  color: #FFB300;
  font-weight: 500;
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
  
  .activity-header {
    flex-direction: column;
    align-items: flex-start;
  }
}

@media (max-width: 600px) { 
  .container { 
    padding: 15px 10px; 
  } 
  
  .activity-item {
    padding: 15px;
  }
}
</style>

<div class="container">
  <div class="top-bar">
    <h2>Activity Logs</h2>
  </div>
  
  <?php if ($activity_logs): ?>
    <div class="activity-list">
      <?php foreach ($activity_logs as $activity): ?>
        <div class="activity-item">
          <div class="activity-header">
            <div>
              <div class="activity-description">
                <?= htmlspecialchars($activity['description']) ?>
              </div>
              <div class="activity-time">
                <?= date('M d, Y g:i A', strtotime($activity['activity_date'])) ?>
              </div>
            </div>
            <span class="activity-type type-<?= strtolower($activity['activity_type']) ?>">
              <?= htmlspecialchars($activity['activity_type']) ?>
            </span>
          </div>
          
          <?php if ($activity['ip_address'] || $activity['user_agent']): ?>
            <div class="activity-details">
              <?php if ($activity['ip_address']): ?>
                <div><strong>IP Address:</strong> <span class="ip-address"><?= htmlspecialchars($activity['ip_address']) ?></span></div>
              <?php endif; ?>
              <?php if ($activity['user_agent']): ?>
                <div><strong>Browser:</strong> <?= htmlspecialchars($activity['user_agent']) ?></div>
              <?php endif; ?>
            </div>
          <?php endif; ?>
        </div>
      <?php endforeach; ?>
    </div>
  <?php else: ?>
    <div class="empty-state">
      <i class="fas fa-history"></i>
      <h3>No Activity Logs</h3>
      <p>No activity logs found for your account.</p>
    </div>
  <?php endif; ?>
</div>

<script src="../assets/js/layout.js"></script> 