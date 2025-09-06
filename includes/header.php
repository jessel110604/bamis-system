<?php
if (!isset($_SESSION)) session_start();
$username = $_SESSION['username'] ?? 'Guest';
$role = $_SESSION['role'] ?? '';

require_once __DIR__ . '/../config/db.php';

date_default_timezone_set('Asia/Manila');
$currentTime = date("l, F j, Y - h:i A");

// Fetch notifications based on user role
$notifications = [];
if ($role === 'trainer') {
    // For trainers, fetch their specific notifications
    $user_id = $_SESSION['user_id'] ?? 0;
    if ($user_id) {
        try {
            // Get trainer ID from trainers table
            $stmt = $pdo->prepare("SELECT id FROM trainers WHERE user_id = ?");
            $stmt->execute([$user_id]);
            $trainer = $stmt->fetch(PDO::FETCH_ASSOC);
            $trainer_id = $trainer['id'] ?? 0;
            
            $stmt = $pdo->prepare("SELECT * FROM notifications WHERE trainer_id = ? AND is_read = 0 ORDER BY created_at DESC LIMIT 5");
            $stmt->execute([$trainer_id]);
            $db_notifications = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            foreach ($db_notifications as $notif) {
                $notifications[] = [
                    "icon" => "fa-bell",
                    "text" => $notif['message'],
                    "time" => date('M j, g:i A', strtotime($notif['created_at']))
                ];
            }
        } catch (PDOException $e) {
            // Fallback to default notifications if database error
            $notifications = [
                ["icon" => "fa-dumbbell", "text" => "New workout plan available!", "time" => "2 mins ago"],
                ["icon" => "fa-user-plus", "text" => "New member assigned.", "time" => "10 mins ago"],
            ];
        }
    }
} else {
    // Default notifications for other roles
    $notifications = [
        ["icon" => "fa-dumbbell", "text" => "New workout plan available!", "time" => "2 mins ago"],
        ["icon" => "fa-user-plus", "text" => "New member registered.", "time" => "10 mins ago"],
    ];
}
?>

<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet" />

<style>
.header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  background: linear-gradient(90deg, #1a1a1a 60%, #FFB300 100%);
  color: white;
  height: 70px;
  padding: 0 30px;
  box-shadow: 0 0 10px rgba(255, 179, 0, 0.2);
  position: fixed;
  top: 0;
  left: 240px;
  right: 0;
  z-index: 1000;
  transition: left 0.4s cubic-bezier(0.25, 0.8, 0.25, 1);
}

.header-left {
  display: flex;
  align-items: center;
  gap: 15px;
}

.menu-toggle {
  font-size: 1.5rem;
  color: #FFB300;
  cursor: pointer;
  padding: 0 15px;
  transition: all 0.3s ease;
  border-radius: 6px;
  display: flex;
  align-items: center;
  justify-content: center;
  width: 40px;
  height: 40px;
}

.menu-toggle:hover {
  color: #fff;
  background-color: rgba(255, 179, 0, 0.15);
  transform: scale(1.05);
}

.menu-toggle:active {
  transform: scale(0.95);
}

.datetime {
  font-size: 15px;
  color: #FFB300;
  transition: opacity 0.3s ease;
}

.user-section {
  display: flex;
  align-items: center;
  gap: 18px;
  font-size: 15px;
}

.welcome {
  color:rgb(255, 255, 255);
  font-weight: 500;
  transition: opacity 0.3s ease;
}

.notifications, .messages {
  position: relative;
  margin-right: 8px;
}

.notifications .fa-bell,
.messages .fa-envelope {
  font-size: 1.4rem;
  color:rgb(255, 255, 255);
  cursor: pointer;
  transition: all 0.3s ease;
  padding: 8px;
  border-radius: 50%;
}

.notifications .fa-bell:hover,
.messages .fa-envelope:hover {
  background-color: rgba(255, 179, 0, 0.15);
  transform: scale(1.1);
}

.notifications-badge,
.messages-badge {
  position: absolute;
  top: -6px;
  right: -6px;
  background: #F44336;
  color: #fff;
  font-size: 11px;
  border-radius: 50%;
  padding: 2px 6px;
  transition: all 0.3s ease;
}

.notifications-dropdown {
  display: none;
  position: absolute;
  right: 0;
  top: 38px;
  background: #1a1a1a;
  min-width: 270px;
  box-shadow: 0 0 16px rgba(255, 179, 0, 0.2);
  border-radius: 8px;
  z-index: 9999;
  animation: slideDown 0.3s ease;
}

@keyframes slideDown {
  from {
    opacity: 0;
    transform: translateY(-10px);
  }
  to {
    opacity: 1;
    transform: translateY(0);
  }
}

.notifications-dropdown .notif-title {
  padding: 12px 16px;
  background: #0f0f0f;
  color: #FFB300;
  border-radius: 8px 8px 0 0;
}

.notifications-dropdown .notif-item {
  display: flex;
  align-items: flex-start;
  gap: 10px;
  padding: 12px 16px;
  color: #e0e0e0;
  border-bottom: 1px solid rgba(255, 179, 0, 0.2);
  transition: background-color 0.3s ease;
}

.notifications-dropdown .notif-item:hover {
  background-color: rgba(255, 179, 0, 0.05);
}

.notifications-dropdown .notif-item:last-child {
  border-bottom: none;
  border-radius: 0 0 8px 8px;
}

.user-dropdown {
  position: relative;
  color: #ccc;
  cursor: pointer;
}

.user-dropdown i.fa-user-circle {
  font-size: 1.5rem;
  color: #ffffff;
  transition: all 0.3s ease;
  padding: 8px;
  border-radius: 50%;
}

.user-dropdown i.fa-user-circle:hover {
  background-color: rgba(255, 179, 0, 0.15);
  transform: scale(1.1);
}

.user-dropdown-content {
  display: none;
  position: absolute;
  right: 0;
  top: 38px;
  background: #1a1a1a;
  min-width: 170px;
  box-shadow: 0 0 16px rgba(255, 179, 0, 0.2);
  border-radius: 8px;
  z-index: 9999;
  animation: slideDown 0.3s ease;
}

.user-dropdown-content a {
  color: #e0e0e0;
  padding: 12px 18px;
  text-decoration: none;
  display: block;
  transition: all 0.3s ease;
}

.user-dropdown-content a:hover {
  background-color: rgba(255, 179, 0, 0.1);
  color: #FFB300;
}

.user-dropdown-content a:first-child {
  border-radius: 8px 8px 0 0;
}

.user-dropdown-content a:last-child {
  border-radius: 0 0 8px 8px;
}

/* Collapsed sidebar adjustments */
body.sidebar-collapsed .header {
  left: 80px;
}

/* Mobile responsive */
@media (max-width: 768px) {
  .header {
    left: 0 !important;
    padding: 0 15px;
  }
  
  .datetime {
    display: none;
  }
  
  .welcome {
    display: none;
  }
  
  .user-section {
    gap: 10px;
  }
  
  .menu-toggle {
    width: 35px;
    height: 35px;
    font-size: 1.3rem;
  }
}

@media (max-width: 480px) {
  .header {
    padding: 0 10px;
  }
  
  .notifications, .messages {
    margin-right: 5px;
  }
  
  .user-section {
    gap: 8px;
  }
}
</style>

<header class="header">
  <div class="header-left">
    <div class="menu-toggle" id="menu-toggle" title="Toggle Sidebar">
      <i class="fas fa-bars"></i>
    </div>
    <div class="datetime">
      <i class="fa-regular fa-calendar"></i> <?= $currentTime ?>
    </div>
  </div>

  <div class="user-section">
    <div class="messages" title="Messages">
      <i class="fas fa-envelope"></i>
      <span class="messages-badge">3</span> <!-- Example badge -->
    </div>

    <div class="notifications" onclick="toggleNotifDropdown(event)">
      <i class="fas fa-bell"></i>
      <?php if (count($notifications) > 0): ?>
        <span class="notifications-badge"><?= count($notifications) ?></span>
      <?php endif; ?>
      <div class="notifications-dropdown" id="notifDropdown">
        <div class="notif-title">Notifications</div>
        <?php if (empty($notifications)): ?>
          <div class="notif-item">
            <i class="fas fa-info-circle"></i>
            <div>
              <div>No new notifications</div>
              <small>You're all caught up!</small>
            </div>
          </div>
        <?php else: ?>
          <?php foreach ($notifications as $notif): ?>
            <div class="notif-item">
              <i class="fas <?= $notif['icon'] ?>"></i>
              <div>
                <div><?= htmlspecialchars($notif['text']) ?></div>
                <small><?= $notif['time'] ?></small>
              </div>
            </div>
          <?php endforeach; ?>
        <?php endif; ?>
        <?php if ($role === 'trainer'): ?>
          <div class="notif-item" style="border-top: 1px solid rgba(255, 179, 0, 0.2);">
            <a href="../trainer/notifications.php" style="color: #FFB300; text-decoration: none; display: block; width: 100%;">
              <i class="fas fa-external-link-alt"></i>
              <div>View All Notifications</div>
            </a>
          </div>
        <?php endif; ?>
      </div>
    </div>

    <div class="welcome">Welcome, <strong><?= htmlspecialchars($username) ?></strong></div>

    <div class="user-dropdown" onclick="toggleUserDropdown(event)">
      <i class="fas fa-user-circle fa-lg" title="User Menu"></i>
      <div class="user-dropdown-content" id="userDropdownMenu">
        <?php if ($role === 'admin'): ?>
          <a href="../admin/settings.php"><i class="fas fa-cog"></i> Settings</a>
        <?php elseif ($role === 'trainer'): ?>
          <a href="../trainer/profile.php"><i class="fas fa-user-cog"></i> My Profile</a>
          <a href="../trainer/activity_logs.php"><i class="fas fa-history"></i> Activity Logs</a>
        <?php endif; ?>
        <a href="../profile.php"><i class="fas fa-user"></i> Profile</a>
        <a href="../auth/logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
      </div>
    </div>
  </div>
</header>

<script src="../assets/js/layout.js"></script>
