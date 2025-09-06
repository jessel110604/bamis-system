<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../auth/login.php");
    exit();
}
require_once '../config/db.php';

// Fetch activity logs (login events)
$stmt = $pdo->query("SELECT * FROM activity_logs WHERE activity = 'login' ORDER BY timestamp DESC LIMIT 200");
$logs = $stmt->fetchAll(PDO::FETCH_ASSOC);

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

.table-responsive { 
  overflow-x: auto; 
}

table.activity-table { 
  width: 100%; 
  border-collapse: collapse; 
  margin-top: 10px; 
  background: #ffffff; 
}

table.activity-table th, 
table.activity-table td { 
  padding: 12px 10px; 
  border-bottom: 1px solid rgba(255, 179, 0, 0.2); 
  text-align: left; 
  font-size: 1rem; 
}

table.activity-table th { 
  background: rgba(255, 179, 0, 0.1); 
  color: #FFB300; 
  font-weight: 600; 
}

table.activity-table tr:last-child td { 
  border-bottom: none; 
}

table.activity-table tr:hover { 
  background: rgba(255, 179, 0, 0.05); 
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
  
  table.activity-table th, 
  table.activity-table td { 
    font-size: 0.95rem; 
    padding: 8px 4px; 
  } 
  h2{
      font-size: 2.0rem;
      font-weight: 700;
      color:rgb(5, 4, 0);
      margin-bottom: 18px;
      margin-top: 45px;
      letter-spacing: 0.5px;
    }
}
</style>
<div class="container">
  <div class="card">
    <div class="card-title"><i class="fas fa-clipboard-list"></i> User Login Activity Logs</div>
    <div class="table-responsive">
      <table class="activity-table">
        <thead>
          <tr>
            <th>Date/Time</th>
            <th>Username</th>
            <th>Role</th>
            <th>IP Address</th>
            <th>User Agent</th>
          </tr>
        </thead>
        <tbody>
          <?php if (count($logs) === 0): ?>
            <tr><td colspan="5" style="text-align:center;color:#aaa;">No login activity found.</td></tr>
          <?php else: ?>
            <?php foreach ($logs as $log): ?>
              <tr>
                <td><?= htmlspecialchars(date('Y-m-d H:i:s', strtotime($log['timestamp']))) ?></td>
                <td><?= htmlspecialchars($log['username']) ?></td>
                <td><?= htmlspecialchars(ucfirst($log['role'])) ?></td>
                <td><?= htmlspecialchars($log['ip_address']) ?></td>
                <td style="max-width:320px;overflow-x:auto;white-space:nowrap;"><?= htmlspecialchars($log['user_agent']) ?></td>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div> 
<script src="../assets/js/layout.js"></script>