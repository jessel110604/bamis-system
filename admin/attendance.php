<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../auth/login.php");
    exit();
}
require_once '../config/db.php';

$success = $error = '';
$date_today = date('Y-m-d');

// Handle search/filter
$search_name = trim($_GET['search_name'] ?? '');
$filter_date = $_GET['filter_date'] ?? $date_today;

// Handle attendance submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['attendance'])) {
    foreach ($_POST['attendance'] as $member_id => $status) {
        // Check if already marked for today
        $stmt = $pdo->prepare("SELECT * FROM attendance WHERE member_id = ? AND date = ?");
        $stmt->execute([$member_id, $date_today]);
        if ($stmt->rowCount() == 0) {
            $stmt = $pdo->prepare("INSERT INTO attendance (member_id, date, status) VALUES (?, ?, ?)");
            $stmt->execute([$member_id, $date_today, $status]);
        }
    }
    $success = 'Attendance marked for today.';
}

// Fetch all members (filtered by name)
$members_sql = "SELECT m.id, m.full_name, m.status FROM members m";
$params = [];
if ($search_name !== '') {
    $members_sql .= " WHERE m.full_name LIKE ?";
    $params[] = "%$search_name%";
}
$members_sql .= " ORDER BY m.full_name ASC";
$members = $pdo->prepare($members_sql);
$members->execute($params);
$members = $members->fetchAll(PDO::FETCH_ASSOC);

// Fetch attendance for selected date
$attendance_today = $pdo->prepare("SELECT member_id, status FROM attendance WHERE date = ?");
$attendance_today->execute([$filter_date]);
$attendance_today = $attendance_today->fetchAll(PDO::FETCH_KEY_PAIR);

// Fetch recent attendance records (filtered)
$recent_sql = "SELECT a.*, m.full_name FROM attendance a JOIN members m ON a.member_id = m.id";
$recent_params = [];
$where = [];
if ($search_name !== '') {
    $where[] = "m.full_name LIKE ?";
    $recent_params[] = "%$search_name%";
}
if ($filter_date !== '') {
    $where[] = "a.date = ?";
    $recent_params[] = $filter_date;
}
if ($where) {
    $recent_sql .= " WHERE " . implode(' AND ', $where);
}
$recent_sql .= " ORDER BY a.date DESC, m.full_name ASC LIMIT 100";
$recent = $pdo->prepare($recent_sql);
$recent->execute($recent_params);
$recent = $recent->fetchAll(PDO::FETCH_ASSOC);

include '../includes/header.php';
include '../includes/sidebar.php';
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

.card { 
  background: #ffffff; 
  border-radius: 10px; 
  box-shadow: 0 2px 12px rgba(255, 179, 0, 0.15); 
  padding: 32px 28px; 
  max-width: 1100px; 
  margin: 0 auto; 
  border: 1px solid rgba(255, 179, 0, 0.3);
}

.card-title { 
  color: #000000; /* Black heading */
  font-size: 1.4rem; 
  font-weight: 700; 
  margin-bottom: 24px; 
  text-align: left; 
  letter-spacing: 0.5px; 
}

.attendance-form { 
  margin-bottom: 32px; 
}

.attendance-table, 
.recent-table { 
  width: 100%; 
  border-collapse: collapse; 
  margin-top: 10px; 
  background: #ffffff; 
}

.attendance-table th, 
.attendance-table td, 
.recent-table th, 
.recent-table td { 
  padding: 10px 8px; 
  border-bottom: 1px solid rgba(255, 179, 0, 0.2); 
  text-align: left; 
  font-size: 1rem; 
}

.attendance-table th, 
.recent-table th { 
  background: rgba(255, 179, 0, 0.1); 
  color: #FFB300; 
  font-weight: 600; 
}

.attendance-table tr:last-child td, 
.recent-table tr:last-child td { 
  border-bottom: none; 
}

.attendance-table tr:hover, 
.recent-table tr:hover { 
  background: rgba(255, 179, 0, 0.05); 
}

.btn-attendance { 
  padding: 8px 16px; 
  background: #FFB300; 
  color: #ffffff; 
  border-radius: 5px; 
  font-weight: 500; 
  border: none; 
  cursor: pointer; 
  transition: all 0.3s ease; 
  margin-top: 8px; 
  box-shadow: 0 2px 8px rgba(255, 179, 0, 0.15);
}

.btn-attendance:hover { 
  background: #FFC107; 
  transform: translateY(-2px);
  box-shadow: 0 4px 12px rgba(255, 179, 0, 0.3);
}

.message { 
  margin-bottom: 18px; 
  padding: 12px; 
  border-radius: 5px; 
}

.success { 
  background: rgba(255, 179, 0, 0.1); 
  color: #FFB300; 
  border: 1px solid #FFB300; 
}

.error { 
  background: rgba(244, 67, 54, 0.1); 
  color: #F44336; 
  border: 1px solid #F44336; 
}

.filter-form { 
  display: flex; 
  gap: 12px; 
  align-items: center; 
  margin-bottom: 18px; 
}

.filter-form input[type='text'], 
.filter-form input[type='date'] { 
  padding: 7px 12px; 
  border: 1px solid rgba(255, 179, 0, 0.3); 
  border-radius: 5px; 
  font-size: 1rem; 
  background: #ffffff;
  color: #2c2c2c;
  transition: all 0.3s ease;
}

.filter-form input[type='text']:focus, 
.filter-form input[type='date']:focus {
  outline: none;
  border-color: #FFB300;
  box-shadow: 0 0 0 2px rgba(255, 179, 0, 0.2);
  transform: translateY(-1px);
}

.filter-form button { 
  padding: 7px 16px; 
  background: #FFB300; 
  color: #ffffff; 
  border: none; 
  border-radius: 5px; 
  font-weight: 500; 
  cursor: pointer; 
  transition: all 0.3s ease;
}

.filter-form button:hover { 
  background: #FFC107; 
  transform: translateY(-2px);
  box-shadow: 0 4px 12px rgba(255, 179, 0, 0.3);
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
  
  .card { 
    padding: 20px 15px; 
  } 
}

@media (max-width: 600px) { 
  .container { 
    padding: 15px 10px; 
  } 
  
  .card { 
    padding: 15px 10px; 
  } 
  
  .attendance-table th, 
  .attendance-table td, 
  .recent-table th, 
  .recent-table td { 
    font-size: 0.95rem; 
    padding: 8px 4px; 
  } 
}
</style>
<div class="container">
  <div class="card">
    <div class="card-title"><i class="fas fa-user-check"></i> Member Attendance Tracking</div>
    <?php if ($success): ?><div class="message success"><?= htmlspecialchars($success) ?></div><?php endif; ?>
    <?php if ($error): ?><div class="message error"><?= htmlspecialchars($error) ?></div><?php endif; ?>
    <form class="filter-form" method="GET">
      <input type="text" name="search_name" placeholder="Search member name..." value="<?= htmlspecialchars($search_name) ?>">
      <input type="date" name="filter_date" value="<?= htmlspecialchars($filter_date) ?>">
      <button type="submit"><i class="fas fa-search"></i> Filter</button>
    </form>
    <form class="attendance-form" method="POST">
      <table class="attendance-table">
        <thead>
          <tr><th>Member Name</th><th>Status</th></tr>
        </thead>
        <tbody>
          <?php foreach ($members as $m): ?>
            <tr>
              <td><?= htmlspecialchars($m['full_name']) ?></td>
              <td>
                <?php if (isset($attendance_today[$m['id']])): ?>
                  <span style="color:#159a57;font-weight:600;">Marked: <?= htmlspecialchars(ucfirst($attendance_today[$m['id']])) ?></span>
                <?php else: ?>
                  <select name="attendance[<?= $m['id'] ?>]">
                    <option value="">--Select--</option>
                    <option value="present">Present</option>
                    <option value="absent">Absent</option>
                  </select>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
      <button type="submit" class="btn-attendance"><i class="fas fa-save"></i> Save Attendance</button>
    </form>
    <h3 style="color:#159a57;margin-top:32px;">Recent Attendance Records</h3>
    <table class="recent-table">
      <thead><tr><th>Date</th><th>Member</th><th>Status</th></tr></thead>
      <tbody>
        <?php foreach ($recent as $r): ?>
          <tr>
            <td><?= htmlspecialchars($r['date']) ?></td>
            <td><?= htmlspecialchars($r['full_name']) ?></td>
            <td><?= htmlspecialchars(ucfirst($r['status'])) ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div> 
<script src="../assets/js/layout.js"></script>