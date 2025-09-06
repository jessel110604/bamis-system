<?php
if (!isset($_SESSION)) session_start();
require_once '../config/db.php';

// Fetch settings
$stmt = $pdo->query("SELECT site_name, logo FROM settings LIMIT 1");
$settings = $stmt->fetch(PDO::FETCH_ASSOC);
$site_name = $settings['site_name'] ?? 'YF Fitness Hub';
$logo_path = !empty($settings['logo']) ? "../assets/images/{$settings['logo']}" : '../assets/images/default_logo.png';

$role = $_SESSION['role'] ?? '';
?>

<style>
/* --- GLOBAL LAYOUT & MAIN CONTENT --- */
body {
    background-color: #0f0f0f;
    color: #e0e0e0;
    font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    margin: 0;
    padding: 0;
    transition: all 0.4s cubic-bezier(0.25, 0.8, 0.25, 1);
}

.main-content {
    padding: 90px 30px 20px;
    margin-left: 240px;
    transition: margin-left 0.4s cubic-bezier(0.25, 0.8, 0.25, 1);
    min-height: calc(100vh - 90px);
    background-color: #0f0f0f;
}

/* --- SIDEBAR STYLES --- */
.sidebar {
    width: 240px;
    height: 100vh;
    background-color: #1a1a1a;
    position: fixed;
    top: 0;
    left: 0;
    z-index: 1001;
    overflow-y: auto;
    overflow-x: hidden;
    box-shadow: 2px 0 10px rgba(255, 179, 0, 0.15);
    transition: width 0.4s cubic-bezier(0.25, 0.8, 0.25, 1);
}

.sidebar .logo {
    height: 70px;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 12px;
    font-weight: bold;
    font-size: 1.2rem;
    color: #FFB300;
    background-color: #0f0f0f;
    padding: 0 15px;
    white-space: nowrap;
    overflow: hidden;
    transition: all 0.4s cubic-bezier(0.25, 0.8, 0.25, 1);
    position: relative;
}

.sidebar .logo img {
    max-height: 40px;
    max-width: 40px;
    border-radius: 6px;
    flex-shrink: 0;
    transition: all 0.4s cubic-bezier(0.25, 0.8, 0.25, 1);
    display: block;
}

.sidebar .logo span {
    transition: opacity 0.3s ease, visibility 0.3s ease, transform 0.3s ease;
    flex-shrink: 0;
}

.sidebar nav {
    padding: 10px 0;
}

.sidebar a {
    display: flex;
    align-items: center;
    gap: 15px;
    padding: 14px 25px;
    color: #e0e0e0;
    text-decoration: none;
    transition: all 0.3s ease;
    white-space: nowrap;
    overflow: hidden;
    position: relative;
}

.sidebar a:hover {
    background-color: rgba(255, 179, 0, 0.1);
    color: #FFB300;
    transform: translateX(5px);
}

.sidebar a i.fa-solid, .sidebar a i.fas {
    width: 20px;
    text-align: center;
    color: #FFB300;
    font-size: 1.1rem;
    flex-shrink: 0;
    transition: all 0.3s ease;
    display: block;
}

.sidebar a span {
    transition: opacity 0.3s ease, visibility 0.3s ease, transform 0.3s ease;
    flex-shrink: 0;
}

/* Dropdown style */
.sidebar-dropdown .dropdown-toggle {
    cursor: pointer;
    display: flex;
    align-items: center;
    gap: 15px;
    padding: 14px 25px;
    color: #e0e0e0;
    text-decoration: none;
    transition: all 0.3s ease;
    white-space: nowrap;
    overflow: hidden;
    position: relative;
}

.sidebar-dropdown .dropdown-toggle:hover {
    background-color: rgba(255, 179, 0, 0.1);
    color: #ffffffff;
    transform: translateX(5px);
}

.sidebar-dropdown .dropdown-toggle i.fa-solid, 
.sidebar-dropdown .dropdown-toggle i.fas {
    width: 20px;
    text-align: center;
    color: #FFB300;
    font-size: 1.1rem;
    flex-shrink: 0;
    transition: all 0.3s ease;
    display: block;
}

.sidebar-dropdown .dropdown-toggle span {
    flex: 1;
    display: flex;
    align-items: center;
    justify-content: space-between;
}

.sidebar-dropdown .dropdown-toggle .fa-caret-down {
    margin-left: auto;
    transition: transform 0.3s ease;
    font-size: 0.9rem;
    color: #ffffffff;
}

.sidebar-dropdown .dropdown-content {
    background: #0f0f0f;
    border-left: 3px solid #ffffffff;
    margin: 0;
    max-height: 0;
    overflow: hidden;
    transition: max-height 0.4s cubic-bezier(0.25, 0.8, 0.25, 1);
}

.sidebar-dropdown .dropdown-content.show {
    max-height: 200px;
}

.sidebar-dropdown .dropdown-toggle.show .fa-caret-down {
    transform: rotate(180deg);
}

.sidebar-dropdown .dropdown-content a {
    color: #ffffffff;
    font-size: 0.9rem;
    padding-left: 70px;
    transition: all 0.3s ease;
}

.sidebar-dropdown .dropdown-content a:hover {
    background-color: rgba(255, 179, 0, 0.1);
    padding-left: 75px;
    color: #FFC107;
}

/* Collapsed state - hide dropdown content */
body.sidebar-collapsed .sidebar .sidebar-dropdown .dropdown-content {
    max-height: 0 !important;
    display: none !important;
}

body.sidebar-collapsed .sidebar .dropdown-toggle .fa-caret-down {
    display: none;
}

/* Collapsed state - style dropdown toggle like other links */
body.sidebar-collapsed .sidebar .dropdown-toggle {
    padding: 14px 20px;
    justify-content: center;
    gap: 0;
}

body.sidebar-collapsed .sidebar .dropdown-toggle span {
    opacity: 0;
    visibility: hidden;
    transform: translateX(-20px);
    position: absolute;
    width: 0;
}

body.sidebar-collapsed .sidebar .dropdown-toggle i.fa-solid,
body.sidebar-collapsed .sidebar .dropdown-toggle i.fas {
    margin: 0 auto;
}

/* --- COLLAPSED STATE STYLES --- */
body.sidebar-collapsed .sidebar {
    width: 80px;
}

body.sidebar-collapsed .header {
    left: 80px;
}

body.sidebar-collapsed .main-content {
    margin-left: 80px;
}

body.sidebar-collapsed .sidebar .logo {
    padding: 0 10px;
    justify-content: center;
    gap: 0;
}

/* Keep logo image visible, only hide the text */
body.sidebar-collapsed .sidebar .logo img {
    display: block;
    max-height: 40px;
    max-width: 40px;
    margin: 0 auto;
}

body.sidebar-collapsed .sidebar .logo span {
    opacity: 0;
    visibility: hidden;
    transform: translateX(-20px);
    position: absolute;
    width: 0;
}

body.sidebar-collapsed .sidebar a {
    padding: 14px 20px;
    justify-content: center;
    gap: 0;
}

/* Keep icons visible, only hide the text */
body.sidebar-collapsed .sidebar a i.fa-solid,
body.sidebar-collapsed .sidebar a i.fas {
    display: block;
    opacity: 1;
    visibility: visible;
    transform: none;
    margin: 0 auto;
}

body.sidebar-collapsed .sidebar a span {
    opacity: 0;
    visibility: hidden;
    transform: translateX(-20px);
    position: absolute;
    width: 0;
}

body.sidebar-collapsed .sidebar .sidebar-dropdown .dropdown-content {
    max-height: 0 !important;
    display: none;
}

body.sidebar-collapsed .sidebar .dropdown-toggle .fa-caret-down {
    display: none;
}

/* Tooltip for collapsed state */
body.sidebar-collapsed .sidebar a {
    position: relative;
}

body.sidebar-collapsed .sidebar a::after {
    content: attr(data-title);
    position: absolute;
    left: 100%;
    top: 50%;
    transform: translateY(-50%);
    background: #333;
    color: #fff;
    padding: 8px 12px;
    border-radius: 4px;
    font-size: 0.85rem;
    white-space: nowrap;
    opacity: 0;
    visibility: hidden;
    transition: all 0.3s ease;
    z-index: 1002;
    margin-left: 10px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.3);
}

body.sidebar-collapsed .sidebar a::before {
    content: '';
    position: absolute;
    left: 100%;
    top: 50%;
    transform: translateY(-50%);
    border: 5px solid transparent;
    border-right-color: #333;
    opacity: 0;
    visibility: hidden;
    transition: all 0.3s ease;
    z-index: 1002;
    margin-left: 5px;
}

body.sidebar-collapsed .sidebar a:hover::after,
body.sidebar-collapsed .sidebar a:hover::before {
    opacity: 1;
    visibility: visible;
}

/* Responsive adjustments */
@media (max-width: 768px) {
    .sidebar {
        transform: translateX(-100%);
        transition: transform 0.4s cubic-bezier(0.25, 0.8, 0.25, 1);
    }
    
    body.sidebar-mobile-open .sidebar {
        transform: translateX(0);
    }
    
    .main-content {
        margin-left: 0;
        padding: 90px 15px 20px;
    }
    
    body.sidebar-mobile-open .main-content {
        margin-left: 0;
    }
    
    .header {
        left: 0 !important;
    }
}
</style>

<aside class="sidebar" id="sidebar">
    <div class="logo">
        <img src="<?= htmlspecialchars($logo_path) ?>" alt="Logo">
        <span><?= htmlspecialchars($site_name) ?></span>
    </div>

    <nav>
        <?php if ($role === 'admin') : ?>
            <a href="../dashboard/admin.php" data-title="Dashboard"><i class="fas fa-home"></i><span>Dashboard</span></a>
            <div class="sidebar-dropdown">
            <a href="#" class="dropdown-toggle" data-title="User Management">
                <i class="fas fa-users-cog"></i>
                <span>
                    User Management
                    <i class="fas fa-caret-down"></i>
                </span>
            </a>
            <div class="dropdown-content">
                <a href="../admin/members.php"><i class="fas fa-user"></i> Manage Members</a>
                <a href="../admin/trainers.php"><i class="fas fa-user-tie"></i> Manage Trainers</a>
            </div>
        </div>
<a href="../admin/classes.php" data-title="Workout Classes"><i class="fas fa-dumbbell"></i><span>Workout Classes</span></a>
            <a href="../admin/memberships.php" data-title="Manage Memberships"><i class="fas fa-id-badge"></i><span>Membership Plans</span></a>
            <div class="sidebar-dropdown">
                <a href="#" class="dropdown-toggle" data-title="Attendance">
                    <i class="fas fa-user-check"></i>
                    <span>
                        Attendance
                        <i class="fas fa-caret-down"></i>
                    </span>
                </a>
                <div class="dropdown-content">
                    <a href="../admin/attendance.php"><i class="fas fa-users"></i> Member Attendance</a>
                    <a href="../admin/trainer_attendance.php"><i class="fas fa-user-tie"></i> Trainer Attendance</a>
                </div>
            </div>
            <a href="../admin/activity_logs.php" data-title="Activity Logs"><i class="fas fa-history"></i><span>Activity Logs</span></a>
            <a href="../admin/payments.php" data-title="Payments"><i class="fas fa-wallet"></i><span>Payments</span></a>
            <a href="../admin/gallery.php" data-title="Manage Gallery"><i class="fas fa-image"></i><span>Manage Gallery</span></a>
        <?php elseif ($role === 'trainer') : ?>
            <a href="../dashboard/trainer.php" data-title="Dashboard"><i class="fas fa-home"></i><span>Dashboard</span></a>
            <a href="../trainer/members.php" data-title="My Members"><i class="fas fa-users"></i><span>My Members</span></a>
            <a href="../trainer/schedule.php" data-title="My Schedule"><i class="fas fa-calendar-alt"></i><span>My Schedule</span></a>
            <a href="../trainer/workout_plans.php" data-title="Workout Plans"><i class="fas fa-dumbbell"></i><span>Workout Plans</span></a>
            <a href="../trainer/progress.php" data-title="Progress Tracking"><i class="fas fa-chart-line"></i><span>Progress Tracking</span></a>
            <a href="../trainer/notifications.php" data-title="Notifications"><i class="fas fa-bell"></i><span>Notifications</span></a>
            <a href="../trainer/profile.php" data-title="My Profile"><i class="fas fa-user-cog"></i><span>My Profile</span></a>
            <a href="../trainer/activity_logs.php" data-title="Activity Logs"><i class="fas fa-history"></i><span>Activity Logs</span></a>
        <?php elseif ($role === 'member') : ?>
            <a href="../dashboard/member.php" data-title="Dashboard"><i class="fas fa-home"></i><span>Dashboard</span></a>
            <a href="../member/schedule.php" data-title="My Schedule"><i class="fas fa-calendar-check"></i><span>My Schedule</span></a>
            <a href="../member/progress.php" data-title="My Progress"><i class="fas fa-chart-bar"></i><span>My Progress</span></a>
            <a href="../member/trainers.php" data-title="Trainers"><i class="fas fa-user-tie"></i><span>Trainers</span></a>
        <?php endif; ?>
    </nav>
</aside>
<script src="../assets/js/layout.js"></script>