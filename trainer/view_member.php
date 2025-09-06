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

$member_id = $_GET['id'] ?? 0;

// Verify this member is assigned to this trainer
$stmt = $pdo->prepare("
    SELECT COUNT(*) FROM member_trainer_assignments 
    WHERE trainer_id = ? AND member_id = ?
");
$stmt->execute([$trainer_id, $member_id]);
if (!$stmt->fetchColumn()) {
    header("Location: members.php");
    exit();
}

// Get member details
$stmt = $pdo->prepare("
    SELECT m.*, ms.name as membership_name, ms.duration_in_days
    FROM members m
    LEFT JOIN memberships ms ON m.membership_id = ms.id
    WHERE m.id = ?
");
$stmt->execute([$member_id]);
$member = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$member) {
    header("Location: members.php");
    exit();
}

// Get recent progress logs
$stmt = $pdo->prepare("
    SELECT * FROM progress_logs 
    WHERE member_id = ? 
    ORDER BY log_date DESC 
    LIMIT 5
");
$stmt->execute([$member_id]);
$recent_progress = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get assigned workout plans
$stmt = $pdo->prepare("
    SELECT wp.* FROM workout_plans wp
    WHERE wp.member_id = ?
    ORDER BY wp.created_at DESC
");
$stmt->execute([$member_id]);
$workout_plans = $stmt->fetchAll(PDO::FETCH_ASSOC);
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

.member-header {
  background: #ffffff;
  border-radius: 10px;
  padding: 30px;
  margin-bottom: 30px;
  box-shadow: 0 2px 8px rgba(255, 179, 0, 0.15);
  border: 1px solid rgba(255, 179, 0, 0.3);
}

.member-info {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
  gap: 20px;
  margin-top: 20px;
}

.info-item {
  display: flex;
  flex-direction: column;
  gap: 5px;
}

.info-label {
  font-size: 0.9rem;
  color: #666;
  font-weight: 500;
}

.info-value {
  font-size: 1.1rem;
  color: #2c2c2c;
  font-weight: 600;
}

.membership-status {
  padding: 6px 12px;
  border-radius: 20px;
  font-size: 0.9rem;
  font-weight: 500;
  display: inline-block;
  width: fit-content;
}

.status-active {
  background: rgba(76, 175, 80, 0.1);
  color: #4CAF50;
}

.status-expired {
  background: rgba(244, 67, 54, 0.1);
  color: #F44336;
}

.status-pending {
  background: rgba(255, 193, 7, 0.1);
  color: #FFC107;
}

.section {
  background: #ffffff;
  border-radius: 10px;
  padding: 25px;
  margin-bottom: 25px;
  box-shadow: 0 2px 8px rgba(255, 179, 0, 0.15);
  border: 1px solid rgba(255, 179, 0, 0.3);
}

.section-title {
  color: #FFB300;
  font-size: 1.3rem;
  font-weight: 600;
  margin-bottom: 20px;
  display: flex;
  align-items: center;
  gap: 10px;
}

.btn {
  padding: 10px 18px; 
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
}

.btn:hover { 
  background: #FFC107; 
  color: #ffffff; 
  transform: translateY(-2px);
  box-shadow: 0 4px 12px rgba(255, 179, 0, 0.3);
}

.progress-item {
  background: rgba(255, 179, 0, 0.05);
  border: 1px solid rgba(255, 179, 0, 0.2);
  border-radius: 8px;
  padding: 15px;
  margin-bottom: 10px;
}

.progress-date {
  font-size: 0.9rem;
  color: #666;
  margin-bottom: 5px;
}

.progress-notes {
  color: #2c2c2c;
  line-height: 1.5;
}

.workout-plan-item {
  background: rgba(255, 179, 0, 0.05);
  border: 1px solid rgba(255, 179, 0, 0.2);
  border-radius: 8px;
  padding: 15px;
  margin-bottom: 10px;
}

.plan-name {
  font-weight: 600;
  color: #FFB300;
  margin-bottom: 5px;
}

.plan-description {
  color: #666;
  font-size: 0.9rem;
  line-height: 1.4;
}

.empty-state {
  text-align: center;
  padding: 40px 20px;
  color: #666;
}

.empty-state i {
  font-size: 3rem;
  color: rgba(255, 179, 0, 0.3);
  margin-bottom: 15px;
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
  
  .member-info {
    grid-template-columns: 1fr;
  }
}

@media (max-width: 600px) { 
  .container { 
    padding: 15px 10px; 
  } 
  
  .member-header, .section {
    padding: 20px;
  }
}
</style>

<div class="container">
  <a href="members.php" class="back-btn">
    <i class="fas fa-arrow-left"></i>
    Back to Members
  </a>

  <div class="member-header">
    <h1><?= htmlspecialchars($member['full_name']) ?></h1>
    <div class="member-info">
      <div class="info-item">
        <span class="info-label">Email</span>
        <span class="info-value"><?= htmlspecialchars($member['email']) ?></span>
      </div>
      <div class="info-item">
        <span class="info-label">Phone</span>
        <span class="info-value"><?= htmlspecialchars($member['phone']) ?></span>
      </div>
      <div class="info-item">
        <span class="info-label">Membership Type</span>
        <span class="info-value"><?= htmlspecialchars($member['membership_name'] ?? 'N/A') ?></span>
      </div>
      <div class="info-item">
        <span class="info-label">Membership Status</span>
        <?php 
        $status = $member['status'] ?? 'Unknown';
        $statusClass = 'status-pending';
        if ($status === 'active') $statusClass = 'status-active';
        elseif ($status === 'expired') $statusClass = 'status-expired';
        ?>
        <span class="membership-status <?= $statusClass ?>">
          <?= htmlspecialchars(ucfirst($status)) ?>
        </span>
      </div>
      <div class="info-item">
        <span class="info-label">Join Date</span>
        <span class="info-value">
          <?= $member['join_date'] ? date('M d, Y', strtotime($member['join_date'])) : 'N/A' ?>
        </span>
      </div>
    </div>
  </div>

  <div class="section">
    <h2 class="section-title">
      <i class="fas fa-chart-line"></i>
      Recent Progress Logs
    </h2>
    <?php if ($recent_progress): ?>
      <?php foreach ($recent_progress as $progress): ?>
        <div class="progress-item">
          <div class="progress-date">
            <?= date('M d, Y', strtotime($progress['log_date'])) ?>
          </div>
          <div class="progress-notes">
            <?= htmlspecialchars($progress['trainer_notes']) ?>
          </div>
        </div>
      <?php endforeach; ?>
      <div style="margin-top: 20px;">
        <a href="progress.php?member_id=<?= $member_id ?>" class="btn">
          <i class="fas fa-list"></i>
          View All Progress
        </a>
        <a href="add_progress.php?member_id=<?= $member_id ?>" class="btn">
          <i class="fas fa-plus"></i>
          Add Progress
        </a>
      </div>
    <?php else: ?>
      <div class="empty-state">
        <i class="fas fa-chart-line"></i>
        <p>No progress logs found for this member.</p>
        <a href="add_progress.php?member_id=<?= $member_id ?>" class="btn">
          <i class="fas fa-plus"></i>
          Add First Progress Entry
        </a>
      </div>
    <?php endif; ?>
  </div>

  <div class="section">
    <h2 class="section-title">
      <i class="fas fa-dumbbell"></i>
      Assigned Workout Plans
    </h2>
    <?php if ($workout_plans): ?>
      <?php foreach ($workout_plans as $plan): ?>
        <div class="workout-plan-item">
          <div class="plan-name"><?= htmlspecialchars($plan['title']) ?></div>
          <div class="plan-description"><?= htmlspecialchars($plan['description']) ?></div>
        </div>
      <?php endforeach; ?>
    <?php else: ?>
      <div class="empty-state">
        <i class="fas fa-dumbbell"></i>
        <p>No workout plans assigned to this member.</p>
      </div>
    <?php endif; ?>
  </div>
</div>

<script src="../assets/js/layout.js"></script> 