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

$member_id = $_GET['member_id'] ?? null;

// Get assigned members for filter dropdown
$stmt = $pdo->prepare("
    SELECT m.id, m.full_name FROM members m
    JOIN member_trainer_assignments mta ON m.id = mta.member_id
    WHERE mta.trainer_id = ?
    ORDER BY m.full_name ASC
");
$stmt->execute([$trainer_id]);
$assigned_members = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Build query for progress logs
$where_conditions = ["pl.trainer_id = ?"];
$params = [$trainer_id];

if ($member_id) {
    $where_conditions[] = "pl.member_id = ?";
    $params[] = $member_id;
}

$where_clause = implode(" AND ", $where_conditions);

$stmt = $pdo->prepare("
    SELECT pl.*, m.full_name as member_name
    FROM progress_logs pl
    JOIN members m ON pl.member_id = m.id
    WHERE $where_clause
    ORDER BY pl.log_date DESC
");
$stmt->execute($params);
$progress_logs = $stmt->fetchAll(PDO::FETCH_ASSOC);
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

.search-filter-group { 
  display: flex; 
  gap: 10px; 
  flex-grow: 1; 
  justify-content: flex-end; 
  flex-wrap: wrap; 
}

.search-filter-group input, 
.search-filter-group select, 
.search-filter-group button {
  padding: 10px 15px; 
  border: 1px solid rgba(255, 179, 0, 0.3); 
  border-radius: 5px; 
  font-size: 1rem; 
  background: #ffffff; 
  color: #2c2c2c;
  transition: all 0.3s ease;
}

.search-filter-group input:focus, 
.search-filter-group select:focus {
  outline: none; 
  border-color: #FFB300; 
  box-shadow: 0 0 0 2px rgba(255, 179, 0, 0.2);
  transform: translateY(-1px);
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

.btn-clear { 
  background: #ffffff; 
  color: #FFB300; 
  border: 1px solid #FFB300; 
}

.btn-clear:hover { 
  background: #FFB300; 
  color: #ffffff; 
}

.progress-grid {
  display: grid;
  gap: 20px;
  margin-top: 20px;
}

.progress-card {
  background: #ffffff;
  border-radius: 10px;
  padding: 20px;
  box-shadow: 0 2px 8px rgba(255, 179, 0, 0.15);
  border: 1px solid rgba(255, 179, 0, 0.3);
  transition: all 0.3s ease;
}

.progress-card:hover {
  transform: translateY(-2px);
  box-shadow: 0 4px 12px rgba(255, 179, 0, 0.25);
}

.progress-header {
  display: flex;
  justify-content: space-between;
  align-items: flex-start;
  margin-bottom: 15px;
  gap: 15px;
}

.member-name {
  font-weight: 600;
  color: #FFB300;
  font-size: 1.1rem;
}

.progress-date {
  font-size: 0.9rem;
  color: #666;
  background: rgba(255, 179, 0, 0.1);
  padding: 4px 8px;
  border-radius: 12px;
  white-space: nowrap;
}

.progress-notes {
  color: #2c2c2c;
  line-height: 1.6;
  margin-bottom: 15px;
}

.progress-actions {
  display: flex;
  gap: 10px;
  justify-content: flex-end;
}

.action-btn {
  padding: 6px 12px;
  border-radius: 4px;
  text-decoration: none;
  font-size: 0.9rem;
  transition: all 0.3s ease;
}

.action-btn.edit {
  color: #FFB300;
  background: rgba(255, 179, 0, 0.1);
}

.action-btn.edit:hover {
  background: rgba(255, 179, 0, 0.2);
}

.action-btn.delete {
  color: #F44336;
  background: rgba(244, 67, 54, 0.1);
}

.action-btn.delete:hover {
  background: rgba(244, 67, 54, 0.2);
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
  
  .progress-header {
    flex-direction: column;
    align-items: flex-start;
  }
}

@media (max-width: 600px) { 
  .container { 
    padding: 15px 10px; 
  } 
  
  .progress-card {
    padding: 15px;
  }
}
</style>

<div class="container">
  <div class="top-bar">
    <h2>Progress Logs</h2>
    <div class="search-filter-group">
      <select class="search-filter-group-select" onchange="filterByMember(this.value)">
        <option value="">All Members</option>
        <?php foreach ($assigned_members as $member): ?>
          <option value="<?= $member['id'] ?>" <?= $member_id == $member['id'] ? 'selected' : '' ?>>
            <?= htmlspecialchars($member['full_name']) ?>
          </option>
        <?php endforeach; ?>
      </select>
      <button class="btn btn-clear" onclick="clearFilters()">Clear Filters</button>
    </div>
  </div>
  
  <?php if ($progress_logs): ?>
    <div class="progress-grid">
      <?php foreach ($progress_logs as $progress): ?>
        <div class="progress-card">
          <div class="progress-header">
            <div class="member-name"><?= htmlspecialchars($progress['member_name']) ?></div>
            <div class="progress-date"><?= date('M d, Y', strtotime($progress['log_date'])) ?></div>
          </div>
          <div class="progress-notes">
            <?= nl2br(htmlspecialchars($progress['trainer_notes'])) ?>
          </div>
          <div class="progress-actions">
            <a href="edit_progress.php?id=<?= $progress['id'] ?>" class="action-btn edit" title="Edit Progress">
              <i class="fas fa-edit"></i> Edit
            </a>
            <a href="delete_progress.php?id=<?= $progress['id'] ?>" class="action-btn delete" 
               onclick="return confirm('Are you sure you want to delete this progress entry?')" title="Delete Progress">
              <i class="fas fa-trash"></i> Delete
            </a>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  <?php else: ?>
    <div class="empty-state">
      <i class="fas fa-chart-line"></i>
      <h3>No Progress Logs Found</h3>
      <p>
        <?php if ($member_id): ?>
          No progress logs found for the selected member.
        <?php else: ?>
          No progress logs have been created yet.
        <?php endif; ?>
      </p>
      <a href="add_progress.php<?= $member_id ? '?member_id=' . $member_id : '' ?>" class="btn">
        <i class="fas fa-plus"></i>
        Add Progress Entry
      </a>
    </div>
  <?php endif; ?>
</div>

<script>
function filterByMember(memberId) {
  if (memberId) {
    window.location.href = 'progress.php?member_id=' + memberId;
  } else {
    window.location.href = 'progress.php';
  }
}

function clearFilters() {
  window.location.href = 'progress.php';
}
</script>

<script src="../assets/js/layout.js"></script> 