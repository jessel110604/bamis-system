<?php require_once '../includes/auth.php'; ?>
<?php if ($_SESSION['role'] !== 'trainer') {
    header("Location: ../auth/login.php");
    exit();
} ?>
<?php include '../includes/head.php'; ?>
<?php include '../includes/sidebar.php'; ?>
<?php include '../includes/header.php'; ?>
<?php require_once '../config/db.php'; ?>

<?php
// Get trainer ID from trainers table
$stmt = $pdo->prepare("SELECT id FROM trainers WHERE user_id = ?");
$stmt->execute([$_SESSION['user_id']]);
$trainer = $stmt->fetch(PDO::FETCH_ASSOC);
$trainer_id = $trainer['id'] ?? 0; 

// Get trainer statistics
$stmt = $pdo->prepare("
    SELECT COUNT(DISTINCT m.id) as total_members,
           COUNT(pl.id) as total_progress_logs,
           COUNT(DISTINCT wp.id) as total_workout_plans
    FROM member_trainer_assignments mta
    JOIN members m ON mta.member_id = m.id
    LEFT JOIN progress_logs pl ON m.id = pl.member_id
    LEFT JOIN workout_plans wp ON m.id = wp.member_id
    WHERE mta.trainer_id = ?
");
$stmt->execute([$trainer_id]);
$stats = $stmt->fetch(PDO::FETCH_ASSOC);

// Get recent progress logs
$stmt = $pdo->prepare("
    SELECT pl.*, m.full_name as member_name
    FROM progress_logs pl
    JOIN members m ON pl.member_id = m.id
    JOIN member_trainer_assignments mta ON m.id = mta.member_id
    WHERE mta.trainer_id = ?
    ORDER BY pl.log_date DESC
    LIMIT 5
");
$stmt->execute([$trainer_id]);
$recent_progress = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<div class="main-content">
  <div class="dashboard-header">
    <h1>Trainer Dashboard</h1>
    <p>Welcome back! Here's an overview of your training activities.</p>
  </div>

  <!-- Statistics Cards -->
  <div class="stats-grid">
    <div class="stat-card">
      <div class="stat-icon">
        <i class="fas fa-users"></i>
      </div>
      <div class="stat-content">
        <h3><?= $stats['total_members'] ?? 0 ?></h3>
        <p>Assigned Members</p>
      </div>
    </div>
    
    <div class="stat-card">
      <div class="stat-icon">
        <i class="fas fa-chart-line"></i>
      </div>
      <div class="stat-content">
        <h3><?= $stats['total_progress_logs'] ?? 0 ?></h3>
        <p>Progress Logs</p>
      </div>
    </div>
    
    <div class="stat-card">
      <div class="stat-icon">
        <i class="fas fa-dumbbell"></i>
      </div>
      <div class="stat-content">
        <h3><?= $stats['total_workout_plans'] ?? 0 ?></h3>
        <p>Workout Plans</p>
      </div>
    </div>
  </div>

  <!-- Quick Actions -->
  <div class="quick-actions">
    <h2>Quick Actions</h2>
    <div class="actions-grid">
      <a href="../trainer/members.php" class="action-card">
        <i class="fas fa-users"></i>
        <h3>View Members</h3>
        <p>Manage your assigned members</p>
      </a>
      
      <a href="../trainer/add_progress.php" class="action-card">
        <i class="fas fa-plus"></i>
        <h3>Add Progress</h3>
        <p>Log member progress</p>
      </a>
      
      <a href="../trainer/schedule.php" class="action-card">
        <i class="fas fa-calendar-alt"></i>
        <h3>My Schedule</h3>
        <p>View class schedule</p>
      </a>
      
      <a href="../trainer/workout_plans.php" class="action-card">
        <i class="fas fa-dumbbell"></i>
        <h3>Workout Plans</h3>
        <p>View assigned plans</p>
      </a>
    </div>
  </div>

  <!-- Recent Progress -->
  <div class="recent-progress">
    <h2>Recent Progress Logs</h2>
    <?php if (empty($recent_progress)): ?>
      <div class="empty-state">
        <i class="fas fa-chart-line"></i>
        <p>No progress logs yet. Start tracking your members' progress!</p>
      </div>
    <?php else: ?>
      <div class="progress-list">
        <?php foreach ($recent_progress as $progress): ?>
          <div class="progress-item">
            <div class="progress-info">
              <h4><?= htmlspecialchars($progress['member_name']) ?></h4>
              <p>Weight: <?= $progress['weight'] ?>kg | Body Fat: <?= $progress['body_fat_percentage'] ?>%</p>
              <small><?= date('M j, Y', strtotime($progress['log_date'])) ?></small>
            </div>
            <div class="progress-actions">
              <a href="../trainer/edit_progress.php?id=<?= $progress['id'] ?>" class="btn-small">
                <i class="fas fa-edit"></i>
              </a>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</div>

<style>
body {
  background: #fafaf5;
  color: #2c2c2c;
  font-family: 'Segoe UI', Arial, sans-serif;
  margin: 0;
  padding: 0;
}

.main-content {
  margin-left: 240px;
  padding: 40px 24px 24px 24px;
  min-height: 100vh;
  background: #fafaf5;
  margin-top: 5vh;
  transition: margin-left 0.4s cubic-bezier(0.25, 0.8, 0.25, 1);
}

.dashboard-header {
  margin-bottom: 30px;
}

.dashboard-header h1 {
  color: #FFB300;
  font-size: 2.2rem;
  margin-bottom: 8px;
  font-weight: 600;
}

.dashboard-header p {
  color: #666;
  font-size: 1.1rem;
  margin: 0;
}

/* Statistics Grid */
.stats-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
  gap: 20px;
  margin-bottom: 40px;
}

.stat-card {
  background: #ffffff;
  padding: 25px;
  border-radius: 12px;
  box-shadow: 0 2px 8px rgba(255, 179, 0, 0.15);
  border: 1px solid rgba(255, 179, 0, 0.3);
  display: flex;
  align-items: center;
  gap: 20px;
  transition: all 0.3s ease;
}

.stat-card:hover {
  transform: translateY(-2px);
  box-shadow: 0 4px 12px rgba(255, 179, 0, 0.25);
}

.stat-icon {
  width: 60px;
  height: 60px;
  background: rgba(255, 179, 0, 0.1);
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  color: #FFB300;
  font-size: 1.5rem;
}

.stat-content h3 {
  font-size: 2rem;
  font-weight: 600;
  color: #FFB300;
  margin: 0 0 5px 0;
}

.stat-content p {
  color: #666;
  margin: 0;
  font-size: 0.95rem;
}

/* Quick Actions */
.quick-actions {
  margin-bottom: 40px;
}

.quick-actions h2 {
  color: #FFB300;
  font-size: 1.5rem;
  margin-bottom: 20px;
  font-weight: 600;
}

.actions-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
  gap: 20px;
}

.action-card {
  background: #ffffff;
  padding: 25px;
  border-radius: 12px;
  box-shadow: 0 2px 8px rgba(255, 179, 0, 0.15);
  border: 1px solid rgba(255, 179, 0, 0.3);
  text-decoration: none;
  color: inherit;
  text-align: center;
  transition: all 0.3s ease;
}

.action-card:hover {
  transform: translateY(-2px);
  box-shadow: 0 4px 12px rgba(255, 179, 0, 0.25);
  text-decoration: none;
  color: inherit;
}

.action-card i {
  font-size: 2rem;
  color: #FFB300;
  margin-bottom: 15px;
  display: block;
}

.action-card h3 {
  color: #FFB300;
  margin: 0 0 8px 0;
  font-size: 1.1rem;
}

.action-card p {
  color: #666;
  margin: 0;
  font-size: 0.9rem;
}

/* Recent Progress */
.recent-progress h2 {
  color: #FFB300;
  font-size: 1.5rem;
  margin-bottom: 20px;
  font-weight: 600;
}

.empty-state {
  background: #ffffff;
  padding: 40px;
  border-radius: 12px;
  text-align: center;
  box-shadow: 0 2px 8px rgba(255, 179, 0, 0.15);
  border: 1px solid rgba(255, 179, 0, 0.3);
}

.empty-state i {
  font-size: 3rem;
  color: #FFB300;
  margin-bottom: 15px;
  display: block;
}

.empty-state p {
  color: #666;
  margin: 0;
  font-size: 1.1rem;
}

.progress-list {
  display: flex;
  flex-direction: column;
  gap: 15px;
}

.progress-item {
  background: #ffffff;
  padding: 20px;
  border-radius: 10px;
  box-shadow: 0 2px 8px rgba(255, 179, 0, 0.15);
  border: 1px solid rgba(255, 179, 0, 0.3);
  display: flex;
  justify-content: space-between;
  align-items: center;
  transition: all 0.3s ease;
}

.progress-item:hover {
  transform: translateY(-1px);
  box-shadow: 0 4px 12px rgba(255, 179, 0, 0.25);
}

.progress-info h4 {
  color: #FFB300;
  margin: 0 0 5px 0;
  font-size: 1.1rem;
}

.progress-info p {
  color: #666;
  margin: 0 0 5px 0;
  font-size: 0.9rem;
}

.progress-info small {
  color: #999;
  font-size: 0.8rem;
}

.btn-small {
  padding: 8px 12px;
  background: #FFB300;
  color: #ffffff;
  border-radius: 5px;
  text-decoration: none;
  font-size: 0.9rem;
  transition: all 0.3s ease;
}

.btn-small:hover {
  background: #FFC107;
  transform: translateY(-1px);
  text-decoration: none;
  color: #ffffff;
}

/* Responsive */
@media (max-width: 768px) {
  .main-content {
    margin-left: 0;
    padding: 20px 15px;
  }
  
  .stats-grid {
    grid-template-columns: 1fr;
  }
  
  .actions-grid {
    grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
  }
}
</style>

<script src="../assets/js/layout.js"></script>
</body>
</html>