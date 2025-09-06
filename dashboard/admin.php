<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../auth/login.php");
    exit();
}
require_once '../config/db.php';

date_default_timezone_set('Asia/Manila');
$today = date('Y-m-d');
$next7 = date('Y-m-d', strtotime('+7 days'));
$current_day = date('l'); // Get current day name (Monday, Tuesday, etc.)

// Metrics
$total_members = $pdo->query("SELECT COUNT(*) FROM members")->fetchColumn();
$total_trainers = $pdo->query("SELECT COUNT(*) FROM trainers")->fetchColumn();
$total_payments = $pdo->query("SELECT IFNULL(SUM(amount),0) FROM payments WHERE status = 'paid'")->fetchColumn();
$active_classes_today = $pdo->query("SELECT COUNT(*) FROM classes WHERE schedule_day = '$current_day' AND status = 'Active'")->fetchColumn();
$upcoming_expirations = $pdo->query("SELECT COUNT(*) FROM members WHERE status = 'active' AND membership_id IS NOT NULL AND join_date <= '$next7'")->fetchColumn();
$overdue_payments = $pdo->query("SELECT COUNT(*) FROM payments WHERE status = 'overdue'")->fetchColumn();

// Dynamic notifications
$notifications = [];
if ($overdue_payments > 0) {
    $notifications[] = [
        'icon' => 'fa-exclamation-triangle',
        'type' => 'danger',
        'text' => "$overdue_payments overdue payment(s)!",
        'time' => 'Now'
    ];
}
if ($upcoming_expirations > 0) {
    $notifications[] = [
        'icon' => 'fa-hourglass-half',
        'type' => 'warning',
        'text' => "$upcoming_expirations membership(s) expiring soon",
        'time' => 'Now'
    ];
}
$absent_trainers = $pdo->query("SELECT t.full_name FROM trainer_attendance ta JOIN trainers t ON ta.trainer_id = t.id WHERE ta.date = '$today' AND ta.status = 'absent'")->fetchAll(PDO::FETCH_COLUMN);
foreach ($absent_trainers as $trainer_name) {
    $notifications[] = [
        'icon' => 'fa-user-tie',
        'type' => 'info',
        'text' => "Trainer $trainer_name is absent today!",
        'time' => 'Today'
    ];
}

// Today's schedule (updated query for new classes table)
$schedule_stmt = $pdo->prepare("SELECT c.class_name, c.schedule_time, c.duration, c.mode, t.full_name AS trainer FROM classes c LEFT JOIN trainers t ON c.trainer_id = t.id WHERE c.schedule_day = ? AND c.status = 'Active' ORDER BY c.schedule_time");
$schedule_stmt->execute([$current_day]);
$todays_classes = $schedule_stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Admin Dashboard</title>
  <?php include '../includes/head.php'; ?>
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet" />
  <style>
    body {
      background: #fefef9ff; /* Even lighter background */
      color: #2c2c2c; /* Dark text for contrast */
      font-family: 'Segoe UI', Arial, sans-serif;
      margin: 0;
    }
    .container {
      margin-left: 240px;
      padding: 40px 24px 24px 24px;
      min-height: 100vh;
      background: #fafaf5; /* Even lighter background */
      transition: margin-left 0.4s cubic-bezier(0.25, 0.8, 0.25, 1);
    }
    
    h2{
      font-size: 2.0rem;
      font-weight: 700;
      color:rgb(5, 4, 0);
      margin-bottom: 18px;
      margin-top: 45px;
      letter-spacing: 0.5px;
    }
    .dashboard-cards { 
      display: flex; 
      flex-wrap: wrap; 
      gap: 24px; 
      margin-bottom: 32px; 
    } 
    
    .card {
      flex: 1 1 220px;
      background: #ffffffff;
      border-radius: 10px;
      box-shadow: 0 2px 8px rgba(255, 179, 0, 0.15);
      padding: 24px 20px;
      display: flex;
      align-items: center;
      gap: 16px;
      min-width: 220px;
      border: 1px solid rgba(255, 179, 0, 0.3);
      transition: all 0.3s ease;
    }
    
    .card:hover {
      box-shadow: 0 4px 16px rgba(255, 179, 0, 0.25);
      border: 1px solid rgba(255, 179, 0, 0.5);
      transform: translateY(-2px);
    }
    
    .card .icon {
      font-size: 1.7rem;
      color: #FFB300;
      background: rgba(255, 179, 0, 0.1);
      border-radius: 50%;
      padding: 12px;
      margin-right: 6px;
      display: flex;
      align-items: center;
      justify-content: center;
      transition: all 0.3s ease;
    }
    
    .card:hover .icon {
      transform: scale(1.1);
      background: #FFB300;
      color: #ffffff;
    }
    
    .card .details { flex: 1; }
    
    .card .metric {
      font-size: 1.7rem;
      font-weight: 600;
      color: #FFB300;
      letter-spacing: 0.5px;
      transition: color 0.3s ease;
    }
    
    .card .label {
      font-size: 1rem;
      color: #666;
      margin-top: 2px;
      font-weight: 500;
    }
    
    .quick-actions-container {
      background: #ffffff;
      border-radius: 10px;
      box-shadow: 0 2px 8px rgba(255, 179, 0, 0.15);
      border: 1px solid rgba(255, 179, 0, 0.3);
      padding: 24px;
      margin-bottom: 32px;
      transition: all 0.3s ease;
    }
    
    .quick-actions-container:hover {
      box-shadow: 0 4px 16px rgba(255, 179, 0, 0.25);
    }
    
    .quick-actions-container h3 {
      color: #FFB300;
      font-size: 1.2rem;
      margin-bottom: 20px;
      font-weight: 600;
      letter-spacing: 0.2px;
    }
    
    .quick-actions {
      display: flex;
      flex-wrap: wrap;
      gap: 14px;
    }
    
    .quick-action {
      background: #ffffff;
      color: #FFB300;
      border: 1px solid rgba(255, 179, 0, 0.5);
      border-radius: 8px;
      padding: 14px 20px;
      font-size: 1rem;
      font-weight: 500;
      display: flex;
      align-items: center;
      gap: 10px;
      cursor: pointer;
      transition: all 0.3s ease;
      text-decoration: none;
      box-shadow: 0 1px 4px rgba(255, 179, 0, 0.1);
    }
    
    .quick-action:hover {
      background: #FFB300;
      color: #ffffff;
      border: 1px solid #FFB300;
      transform: translateY(-2px);
      box-shadow: 0 4px 12px rgba(255, 179, 0, 0.3);
    }
    
    .quick-action .fa-solid, .quick-action .fa-regular {
      font-size: 1.1rem;
    }
    
    .dashboard-main { 
      display: flex; 
      flex-wrap: wrap; 
      gap: 32px; 
    } 
    
    .dashboard-left { 
      flex: 2 1 400px; 
      min-width: 320px; 
    } 
    
    .dashboard-right { 
      flex: 1 1 280px; 
      min-width: 260px; 
    } 
    
    .panel {
      background: #ffffff;
      border-radius: 8px;
      box-shadow: 0 2px 8px rgba(255, 179, 0, 0.15);
      border: 1px solid rgba(255, 179, 0, 0.3);
      padding: 20px 20px 10px 20px;
      margin-bottom: 24px;
      transition: all 0.3s ease;
    }
    
    .panel:hover {
      box-shadow: 0 4px 16px rgba(255, 179, 0, 0.25);
    }
    
    .panel h3 {
      color: #FFB300;
      font-size: 1.08rem;
      margin-bottom: 12px;
      font-weight: 600;
      letter-spacing: 0.2px;
    }
    
    .notif-item {
      display: flex;
      align-items: center;
      gap: 10px;
      padding: 10px 0;
      border-bottom: 1px solid rgba(255, 179, 0, 0.2);
      font-size: 0.98rem;
      color: #2c2c2c;
      transition: background-color 0.3s ease;
    }
    
    .notif-item:hover {
      background-color: rgba(255, 179, 0, 0.05);
    }
    
    .notif-item:last-child { border-bottom: none; }
    
    .notif-icon { font-size: 1.1rem; }
    .notif-danger { color: #F44336; }
    .notif-warning { color: #FF9800; }
    .notif-info { color: #FFB300; }
    .notif-text { flex: 1; }
    
    .schedule-list { list-style: none; padding: 0; margin: 0; }
    
    .schedule-item {
      display: flex;
      align-items: center;
      gap: 10px;
      padding: 10px 0;
      border-bottom: 1px solid rgba(255, 179, 0, 0.2);
      font-size: 0.98rem;
      color: #2c2c2c;
      transition: background-color 0.3s ease;
    }
    
    .schedule-item:hover {
      background-color: rgba(255, 179, 0, 0.05);
    }
    
    .schedule-item:last-child { border-bottom: none; }
    
    .schedule-time { 
      color: #FFB300; 
      font-size: 0.97rem; 
      min-width: 90px; 
      font-weight: 500; 
    }
    
    .schedule-class { 
      color: #2c2c2c; 
      font-weight: 500; 
    }
    
    .schedule-trainer { 
      color: #666; 
      font-size: 0.97rem; 
    }
    
    /* Collapsed sidebar adjustments */
    body.sidebar-collapsed .container {
      margin-left: 80px;
    }
    
    /* Responsive adjustments */
    @media (max-width: 1100px) {
      .dashboard-main { flex-direction: column; }
      .dashboard-left, .dashboard-right { min-width: 0; }
    }
    
    @media (max-width: 900px) {
      .container { 
        margin-left: 0; 
        padding: 20px 15px; 
      }
      
      body.sidebar-collapsed .container {
        margin-left: 0;
      }
      
      .dashboard-cards { gap: 15px; }
      .quick-actions { gap: 10px; }
    }
    
    @media (max-width: 600px) {
      .container { 
        padding: 15px 10px; 
      }
      
      .dashboard-cards { 
        flex-direction: column; 
        gap: 15px; 
      }
      
      .quick-actions { 
        flex-direction: column; 
        gap: 10px; 
      }
      
      .dashboard-main { gap: 20px; }
      
      .card {
        min-width: auto;
        padding: 20px 15px;
      }
      
      .card .metric {
        font-size: 1.5rem;
      }
    }
    
    .dashboard-notifications {
      margin-bottom: 24px;
      background: #ffffff;
      border-radius: 10px;
      box-shadow: 0 2px 12px rgba(255, 179, 0, 0.15);
      padding: 18px 22px;
      max-width: 700px;
      margin-left: auto;
      margin-right: auto;
      transition: all 0.3s ease;
      border: 1px solid rgba(255, 179, 0, 0.3);
    }
    
    .dashboard-notifications:hover {
      box-shadow: 0 4px 20px rgba(255, 179, 0, 0.25);
    }
    
    .dashboard-notifications .notif-item {
      display: flex;
      align-items: center;
      gap: 12px;
      padding: 10px 0;
      border-bottom: 1px solid rgba(255, 179, 0, 0.2);
      font-size: 1.05rem;
    }
    
    .dashboard-notifications .notif-item:last-child { border-bottom: none; }
    .dashboard-notifications .notif-icon { color: #FFB300; font-size: 1.2rem; }
    .dashboard-notifications .notif-time { color: #FF9800; font-size: 0.95rem; margin-left: auto; }
    .dashboard-notifications .notif-empty { color: #aaa; text-align: center; padding: 12px; }
  </style>
</head>
<body>
    <br>
<?php include '../includes/sidebar.php'; ?>
<?php include '../includes/header.php'; ?>
<div class="container">
  <h2>Admin Dashboard</h2>
  
  <!-- Overview Cards -->
  <div class="dashboard-cards">
    <div class="card">
      <span class="icon"><i class="fa-solid fa-users"></i></span>
      <div class="details">
        <div class="metric"><?php echo $total_members; ?></div>
        <div class="label">Total Members</div>
      </div>
    </div>
    <div class="card">
      <span class="icon"><i class="fa-solid fa-user-tie"></i></span>
      <div class="details">
        <div class="metric"><?php echo $total_trainers; ?></div>
        <div class="label">Total Trainers</div>
      </div>
    </div>
    <div class="card">
      <span class="icon"><i class="fa-solid fa-coins"></i></span>
      <div class="details">
        <div class="metric">₱<?php echo number_format($total_payments,2); ?></div>
        <div class="label">Total Payments Collected</div>
      </div>
    </div>
    <div class="card">
      <span class="icon"><i class="fa-solid fa-calendar-day"></i></span>
      <div class="details">
        <div class="metric"><?php echo $active_classes_today; ?></div>
        <div class="label">Active Classes Today</div>
      </div>
    </div>
    <div class="card">
      <span class="icon"><i class="fa-solid fa-hourglass-half"></i></span>
      <div class="details">
        <div class="metric"><?php echo $upcoming_expirations; ?></div>
        <div class="label">Upcoming Expirations (7d)</div>
      </div>
    </div>
    <div class="card">
      <span class="icon"><i class="fa-solid fa-exclamation-triangle"></i></span>
      <div class="details">
        <div class="metric"><?php echo $overdue_payments; ?></div>
        <div class="label">Overdue Payments</div>
      </div>
    </div>
  </div>

<!-- Summary Graphs -->
<div style="background:#ffffff;border-radius:10px;box-shadow:0 2px 8px rgba(255, 179, 0, 0.15);padding:24px 18px 18px 18px;max-width:900px;margin:0 auto 32px auto;transition:all 0.3s ease;border:1px solid rgba(255, 179, 0, 0.3);">
  <h3 style="color:#FFB300;font-size:1.15rem;font-weight:600;margin-bottom:18px;"><i class="fa-solid fa-chart-bar"></i> Dashboard Summary</h3>
  <canvas id="dashboardChart" height="80"></canvas>
</div>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
const ctx = document.getElementById('dashboardChart').getContext('2d');
const dashboardChart = new Chart(ctx, {
  type: 'bar',
  data: {
    labels: ['Members', 'Trainers', 'Payments', 'Classes Today', 'Expirations', 'Overdue'],
    datasets: [{
      label: 'Count',
      data: [
        <?php echo $total_members; ?>,
        <?php echo $total_trainers; ?>,
        <?php echo $total_payments; ?>,
        <?php echo $active_classes_today; ?>,
        <?php echo $upcoming_expirations; ?>,
        <?php echo $overdue_payments; ?>
      ],
      backgroundColor: [
        '#FFB300', '#FFA000', '#FFEE58', '#FFF9C4', '#FFCA28', '#FF9800'
      ]
    }]
  },
  options: {
    responsive: true,
    plugins: {
      legend: { display: false },
      title: { display: false }
    },
    scales: {
      y: { beginAtZero: true }
    }
  }
});
</script>

<!-- Quick Actions Container (keep only important) -->
<div class="quick-actions-container">
  <h3><i class="fa-solid fa-bolt"></i> Quick Actions</h3>
  <div class="quick-actions">
    <a href="../admin/add_member.php" class="quick-action">
      <i class="fa-solid fa-user-plus"></i> Add Member
    </a>
    <a href="../admin/add_trainer.php" class="quick-action">
      <i class="fa-solid fa-user-tie"></i> Add Trainer
    </a>
    <a href="../modules/payments/add_payment.php" class="quick-action">
      <i class="fa-solid fa-credit-card"></i> Add Payment
    </a>
    <a href="../admin/add_class.php" class="quick-action">
      <i class="fa-solid fa-calendar-plus"></i> Add Class
    </a>
  </div>
</div>

<div class="dashboard-main">
  <div class="dashboard-left">
    <!-- Today's Schedule with Calendar -->
    <div class="panel">
      <h3><i class="fa-solid fa-calendar-day"></i> Today's Schedule</h3>
      <div style="display:flex;align-items:center;gap:18px;margin-bottom:10px;">
        <input type="date" value="<?php echo $today; ?>" style="padding:6px 12px;border:1px solid rgba(255, 179, 0, 0.3);border-radius:6px;font-size:1rem;background:#ffffff;color:#2c2c2c;" readonly>
        <span style="color:#FFB300;font-weight:500;">Today: <?php echo date('l, F j, Y'); ?></span>
      </div>
      <?php if (count($todays_classes) > 0): ?>
        <ul class="schedule-list">
          <?php foreach ($todays_classes as $class): ?>
            <li class="schedule-item">
              <span class="schedule-time">
                <i class="fa-regular fa-clock"></i> 
                <?php echo htmlspecialchars(substr($class['schedule_time'],0,5)); ?>-<?php echo htmlspecialchars(date('H:i', strtotime($class['schedule_time'] . ' +' . $class['duration'] . ' minutes'))); ?>
              </span>
              <span class="schedule-class">🏋️ <?php echo htmlspecialchars($class['class_name']); ?></span>
              <span class="schedule-trainer">
                <i class="fa-solid fa-user-tie"></i> 
                <?php echo htmlspecialchars($class['trainer']); ?>
              </span>
            </li>
          <?php endforeach; ?>
        </ul>
      <?php else: ?>
        <div class="schedule-item">
          <span class="schedule-class">No classes scheduled for today.</span>
        </div>
      <?php endif; ?>
    </div>
  </div>
  <div class="dashboard-right">
    <!-- You can add more widgets here if needed -->
  </div>
</div>
</div>

<script src="../assets/js/layout.js"></script>
</body>
</html>