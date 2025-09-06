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

// Get workout plans assigned to trainer's members
$stmt = $pdo->prepare("
    SELECT wp.*, m.full_name as member_name
    FROM workout_plans wp
    JOIN members m ON wp.member_id = m.id
    JOIN member_trainer_assignments mta ON m.id = mta.member_id
    WHERE mta.trainer_id = ?
    ORDER BY wp.created_at DESC
");
$stmt->execute([$trainer_id]);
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

.top-bar { 
  display: flex; 
  justify-content: space-between; 
  align-items: center; 
  margin-bottom: 25px; 
  flex-wrap: wrap; 
  gap: 15px; 
}

.workout-grid {
  display: grid;
  gap: 20px;
  margin-top: 20px;
}

.workout-card {
  background: #ffffff;
  border-radius: 10px;
  padding: 25px;
  box-shadow: 0 2px 8px rgba(255, 179, 0, 0.15);
  border: 1px solid rgba(255, 179, 0, 0.3);
  transition: all 0.3s ease;
}

.workout-card:hover {
  transform: translateY(-2px);
  box-shadow: 0 4px 12px rgba(255, 179, 0, 0.25);
}

.workout-header {
  display: flex;
  justify-content: space-between;
  align-items: flex-start;
  margin-bottom: 15px;
  gap: 15px;
}

.plan-name {
  font-weight: 600;
  color: #FFB300;
  font-size: 1.2rem;
  margin-bottom: 5px;
}

.plan-category {
  font-size: 0.9rem;
  color: #666;
  background: rgba(255, 179, 0, 0.1);
  padding: 4px 8px;
  border-radius: 12px;
  white-space: nowrap;
}

.plan-description {
  color: #2c2c2c;
  line-height: 1.6;
  margin-bottom: 20px;
}

.plan-details {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
  gap: 15px;
  margin-bottom: 20px;
}

.detail-item {
  display: flex;
  flex-direction: column;
  gap: 5px;
}

.detail-label {
  font-size: 0.9rem;
  color: #666;
  font-weight: 500;
}

.detail-value {
  color: #2c2c2c;
  font-weight: 600;
}

.member-info {
  background: rgba(255, 179, 0, 0.05);
  border: 1px solid rgba(255, 179, 0, 0.2);
  border-radius: 8px;
  padding: 15px;
  margin-top: 15px;
}

.member-name {
  font-weight: 600;
  color: #FFB300;
  margin-bottom: 5px;
}

.assigned-date {
  font-size: 0.9rem;
  color: #666;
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
  
  .workout-header {
    flex-direction: column;
    align-items: flex-start;
  }
  
  .plan-details {
    grid-template-columns: 1fr;
  }
}

@media (max-width: 600px) { 
  .container { 
    padding: 15px 10px; 
  } 
  
  .workout-card {
    padding: 20px;
  }
}
</style>

<div class="container">
  <div class="top-bar">
    <h2>Workout Plans</h2>
  </div>
  
  <?php if ($workout_plans): ?>
    <div class="workout-grid">
      <?php foreach ($workout_plans as $plan): ?>
        <div class="workout-card">
          <div class="workout-header">
            <div>
              <div class="plan-name"><?= htmlspecialchars($plan['title']) ?></div>
              <div class="plan-category"><?= htmlspecialchars($plan['goal']) ?></div>
            </div>
          </div>
          
          <div class="plan-description">
            <?= nl2br(htmlspecialchars($plan['description'])) ?>
          </div>
          
          <div class="plan-details">
            <div class="detail-item">
              <span class="detail-label">Duration</span>
              <span class="detail-value"><?= htmlspecialchars($plan['duration_weeks']) ?> weeks</span>
            </div>
            <div class="detail-item">
              <span class="detail-label">Difficulty</span>
              <span class="detail-value"><?= htmlspecialchars($plan['difficulty']) ?></span>
            </div>
            <div class="detail-item">
              <span class="detail-label">Access Level</span>
              <span class="detail-value"><?= htmlspecialchars($plan['access_level']) ?></span>
            </div>
          </div>
          
          <div class="member-info">
            <div class="member-name"><?= htmlspecialchars($plan['member_name']) ?></div>
            <div class="assigned-date">
              Created: <?= date('M d, Y', strtotime($plan['created_at'])) ?>
            </div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  <?php else: ?>
    <div class="empty-state">
      <i class="fas fa-dumbbell"></i>
      <h3>No Workout Plans Found</h3>
      <p>No workout plans have been assigned to your members yet.</p>
    </div>
  <?php endif; ?>
</div>

<script src="../assets/js/layout.js"></script> 