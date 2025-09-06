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

// Get classes for this trainer
$stmt = $pdo->prepare("
    SELECT c.*, t.full_name as trainer_name
    FROM classes c
    JOIN trainers t ON c.trainer_id = t.id
    WHERE c.trainer_id = ?
    ORDER BY c.schedule_day, c.schedule_time
");
$stmt->execute([$trainer_id]);
$classes = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Group classes by day
$days = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];
$classes_by_day = [];
foreach ($days as $day) {
    $classes_by_day[$day] = [];
}

foreach ($classes as $class) {
    $classes_by_day[$class['schedule_day']][] = $class;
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

.schedule-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
  gap: 20px;
  margin-top: 20px;
}

.day-card {
  background: #ffffff;
  border-radius: 10px;
  padding: 25px;
  box-shadow: 0 2px 8px rgba(255, 179, 0, 0.15);
  border: 1px solid rgba(255, 179, 0, 0.3);
  transition: all 0.3s ease;
}

.day-card:hover {
  transform: translateY(-2px);
  box-shadow: 0 4px 12px rgba(255, 179, 0, 0.25);
}

.day-header {
  display: flex;
  align-items: center;
  gap: 10px;
  margin-bottom: 20px;
  padding-bottom: 15px;
  border-bottom: 2px solid rgba(255, 179, 0, 0.2);
}

.day-name {
  font-weight: 600;
  color: #FFB300;
  font-size: 1.3rem;
}

.day-icon {
  color: #FFB300;
  font-size: 1.2rem;
}

.class-item {
  background: rgba(255, 179, 0, 0.05);
  border: 1px solid rgba(255, 179, 0, 0.2);
  border-radius: 8px;
  padding: 15px;
  margin-bottom: 15px;
  transition: all 0.3s ease;
}

.class-item:hover {
  background: rgba(255, 179, 0, 0.1);
  transform: translateX(5px);
}

.class-name {
  font-weight: 600;
  color: #2c2c2c;
  font-size: 1.1rem;
  margin-bottom: 8px;
}

.class-time {
  font-size: 0.9rem;
  color: #FFB300;
  font-weight: 500;
  margin-bottom: 5px;
}

.class-details {
  font-size: 0.9rem;
  color: #666;
  line-height: 1.4;
}

.class-capacity {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-top: 10px;
  padding-top: 10px;
  border-top: 1px solid rgba(255, 179, 0, 0.2);
}

.capacity-info {
  font-size: 0.85rem;
  color: #666;
}

.status-active {
  color: #4CAF50;
  font-weight: 500;
}

.status-draft {
  color: #FFC107;
  font-weight: 500;
}

.status-archived {
  color: #F44336;
  font-weight: 500;
}

.empty-day {
  text-align: center;
  padding: 30px 20px;
  color: #666;
}

.empty-day i {
  font-size: 2rem;
  color: rgba(255, 179, 0, 0.3);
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
  
  .schedule-grid {
    grid-template-columns: 1fr;
  }
}

@media (max-width: 600px) { 
  .container { 
    padding: 15px 10px; 
  } 
  
  .day-card {
    padding: 20px;
  }
}
</style>

<div class="container">
  <div class="top-bar">
    <h2>Class Schedule</h2>
  </div>
  
  <div class="schedule-grid">
    <?php foreach ($days as $day): ?>
      <div class="day-card">
        <div class="day-header">
          <i class="fas fa-calendar-day day-icon"></i>
          <div class="day-name"><?= $day ?></div>
        </div>
        
        <?php if (!empty($classes_by_day[$day])): ?>
          <?php foreach ($classes_by_day[$day] as $class): ?>
            <div class="class-item">
              <div class="class-name"><?= htmlspecialchars($class['class_name']) ?></div>
              <div class="class-time">
                <?= date('g:i A', strtotime($class['schedule_time'])) ?> - 
                <?= date('g:i A', strtotime('+' . $class['duration'] . ' minutes', strtotime($class['schedule_time']))) ?>
              </div>
              <div class="class-details">
                <?= htmlspecialchars($class['description'] ?? 'No description available') ?>
              </div>
              <div class="class-capacity">
                <div class="capacity-info">
                  Capacity: <?= (int)$class['capacity'] ?> students
                </div>
                <div class="capacity-info <?= $class['status'] === 'Active' ? 'status-active' : ($class['status'] === 'Draft' ? 'status-draft' : 'status-archived') ?>">
                  <?= htmlspecialchars($class['status']) ?>
                </div>
              </div>
            </div>
          <?php endforeach; ?>
        <?php else: ?>
          <div class="empty-day">
            <i class="fas fa-calendar-times"></i>
            <p>No classes scheduled</p>
          </div>
        <?php endif; ?>
      </div>
    <?php endforeach; ?>
  </div>
</div>

<script src="../assets/js/layout.js"></script> 