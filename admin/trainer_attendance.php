<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../auth/login.php");
    exit();
}
require_once '../config/db.php';

$success = $error = '';
$date_today = date('Y-m-d');
$deduction_per_absence = 200;

// Handle search/filter
$search_name = trim($_GET['search_name'] ?? '');
$filter_date = $_GET['filter_date'] ?? $date_today;

// Handle attendance submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['attendance'])) {
    foreach ($_POST['attendance'] as $trainer_id => $status) {
        // Check if already marked for today
        $stmt = $pdo->prepare("SELECT * FROM trainer_attendance WHERE trainer_id = ? AND date = ?");
        $stmt->execute([$trainer_id, $date_today]);
        if ($stmt->rowCount() == 0) {
            $stmt = $pdo->prepare("INSERT INTO trainer_attendance (trainer_id, date, status) VALUES (?, ?, ?)");
            $stmt->execute([$trainer_id, $date_today, $status]);
        }
    }
    $success = 'Trainer attendance marked for today.';
}

// Fetch all trainers (filtered by name)
$trainers_sql = "SELECT t.id, t.full_name FROM trainers t";
$params = [];
if ($search_name !== '') {
    $trainers_sql .= " WHERE t.full_name LIKE ?";
    $params[] = "%$search_name%";
}
$trainers_sql .= " ORDER BY t.full_name ASC";
$trainers = $pdo->prepare($trainers_sql);
$trainers->execute($params);
$trainers = $trainers->fetchAll(PDO::FETCH_ASSOC);

// Fetch attendance for selected date
$attendance_today = $pdo->prepare("SELECT trainer_id, status FROM trainer_attendance WHERE date = ?");
$attendance_today->execute([$filter_date]);
$attendance_today = $attendance_today->fetchAll(PDO::FETCH_KEY_PAIR);

// Fetch recent attendance records (filtered)
$recent_sql = "SELECT a.*, t.full_name FROM trainer_attendance a JOIN trainers t ON a.trainer_id = t.id";
$recent_params = [];
$where = [];
if ($search_name !== '') {
    $where[] = "t.full_name LIKE ?";
    $recent_params[] = "%$search_name%";
}
if ($filter_date !== '') {
    $where[] = "a.date = ?";
    $recent_params[] = $filter_date;
}
if ($where) {
    $recent_sql .= " WHERE " . implode(' AND ', $where);
}
$recent_sql .= " ORDER BY a.date DESC, t.full_name ASC LIMIT 100";
$recent = $pdo->prepare($recent_sql);
$recent->execute($recent_params);
$recent = $recent->fetchAll(PDO::FETCH_ASSOC);

// Fetch absences per trainer
$absences = $pdo->query("SELECT trainer_id, COUNT(*) as total_absent FROM trainer_attendance WHERE status = 'absent' GROUP BY trainer_id")->fetchAll(PDO::FETCH_KEY_PAIR);

include '../includes/header.php';
include '../includes/sidebar.php';
?>
<style>
body { background: #f6f8fa; color: #222; font-family: 'Segoe UI', Arial, sans-serif; }
.container { margin-left: 240px; padding: 40px 24px 24px 24px; min-height: 100vh; background: #f6f8fa; margin-top: 5vh; }
.card { background: #fff; border-radius: 10px; box-shadow: 0 2px 12px #1db16a10; padding: 32px 28px; max-width: 1100px; margin: 0 auto; }
.card-title { color: #1db16a; font-size: 1.4rem; font-weight: 700; margin-bottom: 24px; text-align: left; letter-spacing: 0.5px; }
.attendance-form { margin-bottom: 32px; }
.attendance-table, .recent-table { width: 100%; border-collapse: collapse; margin-top: 10px; background: #fff; }
.attendance-table th, .attendance-table td, .recent-table th, .recent-table td { padding: 10px 8px; border-bottom: 1px solid #e6eaea; text-align: left; font-size: 1rem; }
.attendance-table th, .recent-table th { background: #f2fdf7; color: #159a57; font-weight: 600; }
.attendance-table tr:last-child td, .recent-table tr:last-child td { border-bottom: none; }
.attendance-table tr:hover, .recent-table tr:hover { background: #f6f8fa; }
.btn-attendance { padding: 8px 16px; background: #1db16a; color: #fff; border-radius: 5px; font-weight: 500; border: none; cursor: pointer; transition: background 0.18s; margin-top: 8px; }
.btn-attendance:hover { background: #159a57; }
.message { margin-bottom: 18px; padding: 12px; border-radius: 5px; }
.success { background: #f2fdf7; color: #1db16a; border: 1px solid #1db16a; }
.error { background: #fff0f0; color: #e74c3c; border: 1px solid #e74c3c; }
.filter-form { display: flex; gap: 12px; align-items: center; margin-bottom: 18px; }
.filter-form input[type='text'], .filter-form input[type='date'] { padding: 7px 12px; border: 1px solid #e6eaea; border-radius: 5px; font-size: 1rem; }
.filter-form button { padding: 7px 16px; background: #1db16a; color: #fff; border: none; border-radius: 5px; font-weight: 500; cursor: pointer; }
.filter-form button:hover { background: #159a57; }
@media (max-width: 900px) { .container { padding: 10px; } .card { padding: 10px 2px; } }
@media (max-width: 600px) { .container { padding: 2px; } .card { padding: 8px 2px; } .attendance-table th, .attendance-table td, .recent-table th, .recent-table td { font-size: 0.95rem; padding: 8px 4px; } }
</style>
<div class="container">
  <div class="card">
    <div class="card-title"><i class="fas fa-user-tie"></i> Trainer Attendance Tracking</div>
    <?php if ($success): ?><div class="message success"><?= htmlspecialchars($success) ?></div><?php endif; ?>
    <?php if ($error): ?><div class="message error"><?= htmlspecialchars($error) ?></div><?php endif; ?>
    <form class="filter-form" method="GET">
      <input type="text" name="search_name" placeholder="Search trainer name..." value="<?= htmlspecialchars($search_name) ?>">
      <input type="date" name="filter_date" value="<?= htmlspecialchars($filter_date) ?>">
      <button type="submit"><i class="fas fa-search"></i> Filter</button>
    </form>
    <form class="attendance-form" method="POST">
      <table class="attendance-table">
        <thead>
          <tr><th>Trainer Name</th><th>Status</th><th>Total Absences</th><th>Fee Deduction</th></tr>
        </thead>
        <tbody>
          <?php foreach ($trainers as $t): ?>
            <tr>
              <td><?= htmlspecialchars($t['full_name']) ?></td>
              <td>
                <?php if (isset($attendance_today[$t['id']])): ?>
                  <span style="color:#159a57;font-weight:600;">Marked: <?= htmlspecialchars(ucfirst($attendance_today[$t['id']])) ?></span>
                <?php else: ?>
                  <select name="attendance[<?= $t['id'] ?>]">
                    <option value="">--Select--</option>
                    <option value="present">Present</option>
                    <option value="absent">Absent</option>
                    <option value="late">Late</option>
                    <option value="on_leave">On Leave</option>
                  </select>
                <?php endif; ?>
              </td>
              <td style="text-align:center;">
                <?= isset($absences[$t['id']]) ? intval($absences[$t['id']]) : 0 ?>
              </td>
              <td style="text-align:center;">
                ₱<?= number_format((isset($absences[$t['id']]) ? intval($absences[$t['id']]) : 0) * $deduction_per_absence, 2) ?>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
      <button type="submit" class="btn-attendance"><i class="fas fa-save"></i> Save Attendance</button>
    </form>
    <h3 style="color:#159a57;margin-top:32px;">Recent Trainer Attendance Records</h3>
    <table class="recent-table">
      <thead><tr><th>Date</th><th>Trainer</th><th>Status</th></tr></thead>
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