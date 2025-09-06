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

// Get assigned members for this trainer
$stmt = $pdo->prepare("
    SELECT m.*, ms.name as membership_name, ms.duration_in_days,
           (SELECT COUNT(*) FROM progress_logs pl WHERE pl.member_id = m.id) as progress_count
    FROM members m
    JOIN member_trainer_assignments mta ON m.id = mta.member_id
    LEFT JOIN memberships ms ON m.membership_id = ms.id
    WHERE mta.trainer_id = ?
    ORDER BY m.full_name ASC
");
$stmt->execute([$trainer_id]);
$members = $stmt->fetchAll(PDO::FETCH_ASSOC);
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

.table-responsive { 
  overflow-x: auto; 
  box-shadow: 0 2px 8px rgba(255, 179, 0, 0.15); 
  border-radius: 8px; 
  background: #ffffff; 
  border: 1px solid rgba(255, 179, 0, 0.3); 
}

table { 
  width: 100%; 
  border-collapse: collapse; 
  background: #ffffff; 
  border-radius: 8px; 
  overflow: hidden; 
  font-size: 1rem; 
  color: #2c2c2c; 
}

th, td { 
  padding: 15px 20px; 
  text-align: left; 
  border-bottom: 1px solid rgba(255, 179, 0, 0.2); 
}

th { 
  background: rgba(255, 179, 0, 0.1); 
  color: #FFB300; 
  font-weight: 600; 
  text-transform: uppercase; 
  font-size: 0.9rem; 
}

tr:nth-child(even) { 
  background-color: rgba(255, 179, 0, 0.02); 
}

tr:hover { 
  background: rgba(255, 179, 0, 0.05); 
}

.action-icons {
  display: flex;
  gap: 8px;
  align-items: center;
}

.action-icons a {
  padding: 8px;
  border-radius: 4px;
  text-decoration: none;
  transition: all 0.3s ease;
}

.action-icons a.view {
  color: #FFB300;
}

.action-icons a.view:hover {
  background: rgba(255, 179, 0, 0.1);
}

.action-icons a.progress {
  color: #2196F3;
}

.action-icons a.progress:hover {
  background: rgba(33, 150, 243, 0.1);
}

.membership-status {
  padding: 4px 8px;
  border-radius: 12px;
  font-size: 0.8rem;
  font-weight: 500;
}

.status-active {
  background: rgba(76, 175, 80, 0.1);
  color: #4CAF50;
}

.status-inactive {
  background: rgba(244, 67, 54, 0.1);
  color: #F44336;
}

.status-expired {
  background: rgba(255, 193, 7, 0.1);
  color: #FFC107;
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
  
  table, th, td { 
    font-size: 0.95rem; 
  } 
  
  th, td { 
    padding: 8px 4px; 
  } 
}

@media (max-width: 600px) { 
  .container { 
    padding: 15px 10px; 
  } 
  
  table, th, td { 
    font-size: 0.85rem; 
  } 
}
</style>

<div class="container">
  <div class="top-bar">
    <h2>My Assigned Members</h2>
    <div class="search-filter-group">
      <input type="text" placeholder="Search members..." class="search-filter-group-input">
      <select class="search-filter-group-select">
        <option value="">All Status</option>
        <option value="active">Active</option>
        <option value="inactive">Inactive</option>
        <option value="expired">Expired</option>
      </select>
      <button class="btn btn-clear">Clear Filters</button>
    </div>
  </div>
  
  <div class="table-responsive">
    <table>
      <thead>
        <tr>
          <th>Member Name</th>
          <th>Membership Type</th>
          <th>Status</th>
          <th>Join Date</th>
          <th>Progress Entries</th>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($members)): ?>
          <tr>
            <td colspan="6" style="text-align: center; padding: 40px; color: #666;">
              <i class="fas fa-users" style="font-size: 2rem; color: rgba(255, 179, 0, 0.3); margin-bottom: 10px; display: block;"></i>
              <p>No members assigned to you yet.</p>
            </td>
          </tr>
        <?php else: ?>
          <?php foreach ($members as $member): ?>
            <tr>
              <td><?= htmlspecialchars($member['full_name']) ?></td>
              <td><?= htmlspecialchars($member['membership_name'] ?? 'N/A') ?></td>
              <td>
                <?php 
                $status = $member['status'] ?? 'inactive';
                $statusClass = 'status-inactive';
                if ($status === 'active') $statusClass = 'status-active';
                elseif ($status === 'expired') $statusClass = 'status-expired';
                ?>
                <span class="membership-status <?= $statusClass ?>">
                  <?= ucfirst(htmlspecialchars($status)) ?>
                </span>
              </td>
              <td><?= $member['join_date'] ? date('M d, Y', strtotime($member['join_date'])) : 'N/A' ?></td>
              <td><?= (int)$member['progress_count'] ?> entries</td>
              <td>
                <div class="action-icons">
                  <a href="view_member.php?id=<?= $member['id'] ?>" class="view" title="View Profile">
                    <i class="fas fa-eye"></i>
                  </a>
                  <a href="progress.php?member_id=<?= $member['id'] ?>" class="progress" title="View Progress">
                    <i class="fas fa-chart-line"></i>
                  </a>
                  <a href="add_progress.php?member_id=<?= $member['id'] ?>" class="progress" title="Add Progress">
                    <i class="fas fa-plus"></i>
                  </a>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<script src="../assets/js/layout.js"></script> 