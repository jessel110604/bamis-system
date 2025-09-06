<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../auth/login.php");
    exit();
}
require_once '../config/db.php';

// Search/filter logic
$search = $_GET['search'] ?? '';
$trainer_filter = $_GET['trainer_id'] ?? '';
$difficulty_filter = $_GET['difficulty'] ?? '';
$mode_filter = $_GET['mode'] ?? '';
$status_filter = $_GET['status'] ?? '';
$day_filter = $_GET['day'] ?? '';

$where = [];
$params = [];

if ($search) {
    $where[] = "(c.class_name LIKE ? OR c.description LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if ($trainer_filter) {
    $where[] = "c.trainer_id = ?";
    $params[] = $trainer_filter;
}

if ($difficulty_filter) {
    $where[] = "c.difficulty = ?";
    $params[] = $difficulty_filter;
}

if ($mode_filter) {
    $where[] = "c.mode = ?";
    $params[] = $mode_filter;
}

if ($status_filter) {
    $where[] = "c.status = ?";
    $params[] = $status_filter;
}

if ($day_filter) {
    $where[] = "c.schedule_day = ?";
    $params[] = $day_filter;
}

$where_sql = $where ? ('WHERE ' . implode(' AND ', $where)) : '';

// Main query with enrollment count
$sql = "SELECT c.*, t.full_name AS trainer_name, 
        (SELECT COUNT(*) FROM class_enrollments ce WHERE ce.class_id = c.id AND ce.status = 'Enrolled') as enrolled_count,
        (SELECT AVG(cf.rating) FROM class_feedback cf WHERE cf.class_id = c.id) as avg_rating
        FROM classes c 
        LEFT JOIN trainers t ON c.trainer_id = t.id 
        $where_sql 
        ORDER BY c.created_at DESC, c.class_name ASC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$classes = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch trainers for filter and dropdowns
$trainers = $pdo->query("SELECT id, full_name FROM trainers ORDER BY full_name")->fetchAll(PDO::FETCH_ASSOC);

// Fetch rooms for dropdowns
$rooms = $pdo->query("SELECT id, room_name FROM class_rooms WHERE is_active = 1 ORDER BY room_name")->fetchAll(PDO::FETCH_ASSOC);

// Get analytics
$total_classes = $pdo->query("SELECT COUNT(*) FROM classes")->fetchColumn();
$active_classes = $pdo->query("SELECT COUNT(*) FROM classes WHERE status = 'Active'")->fetchColumn();
$total_enrollments = $pdo->query("SELECT COUNT(*) FROM class_enrollments WHERE status = 'Enrolled'")->fetchColumn();
$avg_rating = $pdo->query("SELECT AVG(rating) FROM class_feedback")->fetchColumn();
$avg_rating = round($avg_rating, 1);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Class Management</title>
  <?php include '../includes/head.php'; ?>
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet" />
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
    
    .btn.secondary {
      background: #6c757d;
      color: #ffffff;
    }
    
    .btn.secondary:hover {
      background: #5a6268;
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
    
    /* Analytics Cards */
    .analytics-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
      gap: 20px;
      margin-bottom: 30px;
    }
    
    .analytics-card {
      background: #ffffff;
      padding: 20px;
      border-radius: 10px;
      box-shadow: 0 2px 8px rgba(255, 179, 0, 0.15);
      border: 1px solid rgba(255, 179, 0, 0.3);
      text-align: center;
    }
    
    .analytics-card .number {
      font-size: 2rem;
      font-weight: bold;
      color: #FFB300;
      margin-bottom: 5px;
    }
    
    .analytics-card .label {
      color: #666;
      font-size: 0.9rem;
    }
    
    /* Status badges */
    .status-badge {
      padding: 4px 8px;
      border-radius: 12px;
      font-size: 0.8rem;
      font-weight: 500;
      text-transform: uppercase;
    }
    
    .status-active {
      background: rgba(40, 167, 69, 0.1);
      color: #28a745;
    }
    
    .status-draft {
      background: rgba(108, 117, 125, 0.1);
      color: #6c757d;
    }
    
    .status-archived {
      background: rgba(220, 53, 69, 0.1);
      color: #dc3545;
    }
    
    /* Difficulty badges */
    .difficulty-badge {
      padding: 3px 6px;
      border-radius: 8px;
      font-size: 0.75rem;
      font-weight: 500;
    }
    
    .difficulty-beginner {
      background: rgba(40, 167, 69, 0.1);
      color: #28a745;
    }
    
    .difficulty-intermediate {
      background: rgba(255, 193, 7, 0.1);
      color: #ffc107;
    }
    
    .difficulty-advanced {
      background: rgba(220, 53, 69, 0.1);
      color: #dc3545;
    }
    
    /* Mode badges */
    .mode-badge {
      padding: 3px 6px;
      border-radius: 8px;
      font-size: 0.75rem;
      font-weight: 500;
    }
    
    .mode-online {
      background: rgba(0, 123, 255, 0.1);
      color: #007bff;
    }
    
    .mode-in-gym {
      background: rgba(40, 167, 69, 0.1);
      color: #28a745;
    }
    
    .mode-hybrid {
      background: rgba(111, 66, 193, 0.1);
      color: #6f42c1;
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
      
      .analytics-grid {
        grid-template-columns: repeat(2, 1fr);
        gap: 15px;
      }
    }
    
    @media (max-width: 600px) { 
      .container { 
        padding: 15px 10px; 
      } 
      
      table, th, td { 
        font-size: 0.85rem; 
      } 
      
      .analytics-grid {
        grid-template-columns: 1fr;
      }
    }
  </style>
</head>
<body>
<?php include '../includes/sidebar.php'; ?>
<?php include '../includes/header.php'; ?>
<div class="container">
  <div class="top-bar">
    <div class="actions-group">
      <h2>Class Management</h2>
      <a href="add_class.php" class="btn success"><i class="fas fa-plus"></i> Add New Class</a>
      <a href="class_templates.php" class="btn secondary"><i class="fas fa-copy"></i> Templates</a>
      <a href="export_classes.php" class="btn secondary"><i class="fas fa-download"></i> Export</a>
    </div>
    <div class="search-filter-group">
      <form action="" method="GET" class="search-form" style="display:flex;gap:10px;">
        <input type="text" name="search" placeholder="Search by class name..." value="<?= htmlspecialchars($search) ?>">
        <select name="trainer_id">
          <option value="">All Trainers</option>
          <?php foreach ($trainers as $t): ?>
            <option value="<?= $t['id'] ?>" <?= $trainer_filter == $t['id'] ? 'selected' : '' ?>><?= htmlspecialchars($t['full_name']) ?></option>
          <?php endforeach; ?>
        </select>
        <select name="difficulty">
          <option value="">All Levels</option>
          <option value="Beginner" <?= $difficulty_filter == 'Beginner' ? 'selected' : '' ?>>Beginner</option>
          <option value="Intermediate" <?= $difficulty_filter == 'Intermediate' ? 'selected' : '' ?>>Intermediate</option>
          <option value="Advanced" <?= $difficulty_filter == 'Advanced' ? 'selected' : '' ?>>Advanced</option>
        </select>
        <select name="mode">
          <option value="">All Modes</option>
          <option value="Online" <?= $mode_filter == 'Online' ? 'selected' : '' ?>>Online</option>
          <option value="In-Gym" <?= $mode_filter == 'In-Gym' ? 'selected' : '' ?>>In-Gym</option>
          <option value="Hybrid" <?= $mode_filter == 'Hybrid' ? 'selected' : '' ?>>Hybrid</option>
        </select>
        <select name="status">
          <option value="">All Status</option>
          <option value="Active" <?= $status_filter == 'Active' ? 'selected' : '' ?>>Active</option>
          <option value="Draft" <?= $status_filter == 'Draft' ? 'selected' : '' ?>>Draft</option>
          <option value="Archived" <?= $status_filter == 'Archived' ? 'selected' : '' ?>>Archived</option>
        </select>
        <select name="day">
          <option value="">All Days</option>
          <option value="Monday" <?= $day_filter == 'Monday' ? 'selected' : '' ?>>Monday</option>
          <option value="Tuesday" <?= $day_filter == 'Tuesday' ? 'selected' : '' ?>>Tuesday</option>
          <option value="Wednesday" <?= $day_filter == 'Wednesday' ? 'selected' : '' ?>>Wednesday</option>
          <option value="Thursday" <?= $day_filter == 'Thursday' ? 'selected' : '' ?>>Thursday</option>
          <option value="Friday" <?= $day_filter == 'Friday' ? 'selected' : '' ?>>Friday</option>
          <option value="Saturday" <?= $day_filter == 'Saturday' ? 'selected' : '' ?>>Saturday</option>
          <option value="Sunday" <?= $day_filter == 'Sunday' ? 'selected' : '' ?>>Sunday</option>
        </select>
        <button type="submit" class="btn"><i class="fas fa-search"></i> Search</button>
        <a href="classes.php" class="btn btn-clear"><i class="fas fa-times"></i> Clear</a>
      </form>
    </div>
  </div>

  <!-- Analytics Cards -->
  <div class="analytics-grid">
    <div class="analytics-card">
      <div class="number"><?= $total_classes ?></div>
      <div class="label">Total Classes</div>
    </div>
    <div class="analytics-card">
      <div class="number"><?= $active_classes ?></div>
      <div class="label">Active Classes</div>
    </div>
    <div class="analytics-card">
      <div class="number"><?= $total_enrollments ?></div>
      <div class="label">Total Enrollments</div>
    </div>
    <div class="analytics-card">
      <div class="number"><?= $avg_rating ?: 'N/A' ?></div>
      <div class="label">Avg Rating</div>
    </div>
  </div>

  <div class="table-responsive">
    <table>
      <thead>
        <tr>
          <th>Class Name</th>
          <th>Trainer</th>
          <th>Mode</th>
          <th>Schedule</th>
          <th>Duration</th>
          <th>Difficulty</th>
          <th>Capacity</th>
          <th>Enrolled</th>
          <th>Rating</th>
          <th>Status</th>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php if (count($classes) > 0): ?>
          <?php foreach ($classes as $class): ?>
            <tr>
              <td>
                <strong><?= htmlspecialchars($class['class_name']) ?></strong>
                <?php if ($class['description']): ?>
                  <br><small style="color: #666;"><?= htmlspecialchars(substr($class['description'], 0, 50)) ?>...</small>
                <?php endif; ?>
              </td>
              <td><?= htmlspecialchars($class['trainer_name']) ?></td>
              <td>
                <span class="mode-badge mode-<?= strtolower(str_replace('-', '-', $class['mode'])) ?>">
                  <?= htmlspecialchars($class['mode']) ?>
                </span>
              </td>
              <td>
                <?= htmlspecialchars($class['schedule_day']) ?><br>
                <small><?= date('g:i A', strtotime($class['schedule_time'])) ?></small>
              </td>
              <td><?= $class['duration'] ?> mins</td>
              <td>
                <span class="difficulty-badge difficulty-<?= strtolower($class['difficulty']) ?>">
                  <?= htmlspecialchars($class['difficulty']) ?>
                </span>
              </td>
              <td><?= $class['capacity'] ?></td>
              <td>
                <?= $class['enrolled_count'] ?>/<?= $class['capacity'] ?>
                <?php if ($class['enrolled_count'] >= $class['capacity']): ?>
                  <br><small style="color: #dc3545;">Full</small>
                <?php elseif ($class['enrolled_count'] >= $class['capacity'] * 0.8): ?>
                  <br><small style="color: #ffc107;">Almost Full</small>
                <?php endif; ?>
              </td>
              <td>
                <?php if ($class['avg_rating']): ?>
                  <span style="color: #FFB300;">
                    <?= number_format($class['avg_rating'], 1) ?> ⭐
                  </span>
                <?php else: ?>
                  <span style="color: #999;">No ratings</span>
                <?php endif; ?>
              </td>
              <td>
                <span class="status-badge status-<?= strtolower($class['status']) ?>">
                  <?= htmlspecialchars($class['status']) ?>
                </span>
              </td>
              <td>
                <div style="display: flex; gap: 5px; flex-wrap: wrap;">
                  <a href="edit_class.php?id=<?= $class['id'] ?>" class="btn btn-clear" title="Edit Class">
                    <i class="fas fa-edit"></i>
                  </a>
                  <a href="class_attendance.php?id=<?= $class['id'] ?>" class="btn secondary" title="Attendance">
                    <i class="fas fa-user-check"></i>
                  </a>
                  <a href="class_enrollments.php?id=<?= $class['id'] ?>" class="btn secondary" title="Enrollments">
                    <i class="fas fa-users"></i>
                  </a>
                  <a href="delete_class.php?id=<?= $class['id'] ?>" class="btn danger" 
                     onclick="return confirm('Are you sure you want to delete this class?')" title="Delete Class">
                    <i class="fas fa-trash"></i>
                  </a>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php else: ?>
          <tr>
            <td colspan="11" style="text-align: center; padding: 40px; color: #666;">
              <i class="fas fa-info-circle" style="font-size: 2rem; color: #FFB300; margin-bottom: 10px;"></i><br>
              No classes found. <a href="add_class.php" style="color: #FFB300;">Add your first class</a>
            </td>
          </tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
<script src="../assets/js/layout.js"></script>
</body>
</html> 