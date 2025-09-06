<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../auth/login.php");
    exit();
}
require_once '../includes/head.php';
require_once '../includes/sidebar.php';
require_once '../includes/header.php';
require_once '../config/db.php';

$stmt = $pdo->query("SELECT t.*, 
    (SELECT COUNT(*) FROM member_trainer_assignments mta WHERE mta.trainer_id = t.id) AS member_count
    FROM trainers t ORDER BY t.id DESC");
$trainers = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Handle success messages
$success_message = '';
if (isset($_GET['success'])) {
    switch ($_GET['success']) {
        case 'added':
            $success_message = 'Trainer added successfully!';
            break;
        case 'updated':
            $success_message = 'Trainer updated successfully!';
            break;
        case 'deleted':
            $success_message = 'Trainer deleted successfully!';
            break;
    }
}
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

.top-bar { 
  display: flex; 
  justify-content: space-between; 
  align-items: center; 
  margin-bottom: 25px; 
  flex-wrap: wrap; 
  gap: 15px; 
}

.actions-group { 
  display: flex; 
  gap: 10px; 
  align-items: center; 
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

.btn.success { 
  background: #FFB300; 
  color: #ffffff; 
}

.btn.danger { 
  background: #ffffff; 
  color: #F44336; 
  border: 1px solid #F44336; 
}

.btn.danger:hover { 
  background: #F44336; 
  color: #ffffff; 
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

td .btn { 
  padding: 6px 10px; 
  font-size: 0.85rem; 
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

.action-icons a.edit {
  color: #FFB300;
}

.action-icons a.edit:hover {
  background: rgba(255, 179, 0, 0.1);
}

.action-icons a.delete {
  color: #F44336;
}

.action-icons a.delete:hover {
  background: rgba(244, 67, 54, 0.1);
}

.success-message {
  background: rgba(255, 179, 0, 0.1);
  color: #FFB300;
  border: 1px solid #FFB300;
  padding: 12px 16px;
  border-radius: 5px;
  margin-bottom: 20px;
  font-weight: 500;
  display: flex;
  align-items: center;
  gap: 8px;
}

.success-message i {
  color: #FFB300;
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
  <?php if ($success_message): ?>
    <div class="success-message">
      <i class="fas fa-check-circle"></i>
      <?= htmlspecialchars($success_message) ?>
    </div>
  <?php endif; ?>
  
  <div class="top-bar">
    <h2>Trainer List</h2>
    <div class="actions-group">
      <a href="add_trainer.php" class="btn success"><i class="fas fa-plus"></i> Add Trainer</a>
      <div class="search-filter-group">
        <input type="text" placeholder="Search trainers..." class="search-filter-group-input">
        <select class="search-filter-group-select">
          <option value="">All Specialties</option>
          <option value="Strength Training">Strength Training</option>
          <option value="Cardio">Cardio</option>
          <option value="Yoga">Yoga</option>
          <option value="CrossFit">CrossFit</option>
        </select>
        <button class="btn btn-clear">Clear Filters</button>
      </div>
    </div>
  </div>
  <div class="table-responsive">
    <table>
      <thead>
        <tr>
          <th>Full Name</th>
          <th>Specialty</th>
          <th>Phone</th>
          <th>Email</th>
          <th>Experience (Years)</th>
          <th>Status</th>
          <th>Hire Date</th>
          <th>Assigned Members</th>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody class="text-center align-middle">
        <?php foreach ($trainers as $row): ?>
          <tr>
            <td><?= htmlspecialchars($row['full_name']) ?></td>
            <td><?= htmlspecialchars($row['specialization']) ?></td>
            <td><?= htmlspecialchars($row['phone']) ?></td>
            <td><?= htmlspecialchars($row['email']) ?></td>
            <td><?= (int)$row['experience_years'] ?> yrs</td>
            <td>
              <span class="badge <?= $row['status'] === 'Active' ? 'bg-success' : 'bg-secondary' ?>">
                <?= $row['status'] ?>
              </span>
            </td>
            <td><?= htmlspecialchars($row['hire_date']) ?></td>
            <td><?= (int)$row['member_count'] ?></td>
            <td>
              <div class="action-icons">
                <a href="edit_trainer.php?id=<?= $row['id'] ?>" class="edit" title="Edit Trainer">
                  <i class="fas fa-edit"></i>
                </a>
                <a href="delete_trainer.php?id=<?= $row['id'] ?>" class="delete" onclick="return confirm('Are you sure you want to delete this trainer?')" title="Delete Trainer">
                  <i class="fas fa-trash-alt"></i>
                </a>
              </div>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<script src="../assets/js/layout.js"></script>