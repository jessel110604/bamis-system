<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../auth/login.php");
    exit();
}
require_once '../config/db.php';

// Search/filter logic
$search = $_GET['search'] ?? '';
$status_filter = $_GET['status'] ?? '';
$membership_filter = $_GET['membership_id'] ?? '';

$where = [];
$params = [];
if ($search) {
    $where[] = "(m.full_name LIKE ? OR m.email LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}
if ($status_filter) {
    $where[] = "m.status = ?";
    $params[] = $status_filter;
}
if ($membership_filter) {
    $where[] = "m.membership_id = ?";
    $params[] = $membership_filter;
}
$where_sql = $where ? ('WHERE ' . implode(' AND ', $where)) : '';

$sql = "SELECT m.*, ms.name AS membership_name, ms.description AS membership_description FROM members m LEFT JOIN memberships ms ON m.membership_id = ms.id $where_sql ORDER BY m.join_date DESC, m.full_name ASC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$members = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch memberships for filter and dropdowns
$memberships = $pdo->query("SELECT id, name FROM memberships ORDER BY name")->fetchAll(PDO::FETCH_ASSOC);

?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Gym Members</title>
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
    h2{
      font-size: 2.0rem;
      font-weight: 700;
      color:rgb(5, 4, 0);
      margin-bottom: 18px;
      margin-top: 45px;
      letter-spacing: 0.5px;
    }
  </style>
</head>
<body>
<?php include '../includes/sidebar.php'; ?>
<?php include '../includes/header.php'; ?>
<div class="container">
  <div class="top-bar">
    <div class="actions-group" style="display: flex; align-items: center; justify-content: space-between; width: 100%;">
      <h2 style="margin: 0;">Gym Members</h2>
      <a href="add_member.php" class="btn success"><i class="fas fa-plus"></i> Add New Member</a>
    </div>

    <div class="search-filter-group">
      <!-- ... search form stays unchanged ... -->
    </div>
  </div>

  <div class="table-responsive">
    <table>
      <thead>
        <tr>
          <!-- Removed ID column -->
          <th>Full Name</th>
          <th>Gender</th>
          <th>Birth Date</th>
          <th>Phone</th>
          <th>Email</th>
          <th>Address</th>
          <th>Membership</th>
          <th>Status</th>
          <th>Join Date</th>
          <th>Actions</th>
        </tr>
      </thead>

      <tbody>
        <?php if (count($members) > 0): ?>
          <?php foreach ($members as $row): ?>
            <tr>
              <!-- Removed <td><?php echo $row['id']; ?></td> -->
              <td><?php echo htmlspecialchars($row['full_name']); ?></td>
              <td><?php echo htmlspecialchars($row['gender']); ?></td>
              <td><?php echo htmlspecialchars($row['birth_date']); ?></td>
              <td><?php echo htmlspecialchars($row['phone']); ?></td>
              <td><?php echo htmlspecialchars($row['email']); ?></td>
              <td><?php echo htmlspecialchars($row['address']); ?></td>
              <td><?php echo htmlspecialchars($row['membership_name']); ?></td>
              <td><?php echo htmlspecialchars(ucfirst($row['status'])); ?></td>
              <td><?php echo htmlspecialchars($row['join_date']); ?></td>
              <td>
                <!-- Icon-only action buttons -->
                <a href="edit_member.php?id=<?php echo $row['id']; ?>" class="btn" title="Edit"><i class="fas fa-edit"></i></a>
                <a href="delete_member.php?id=<?php echo $row['id']; ?>" class="btn danger" title="Delete" onclick="return confirm('Delete this member?')"><i class="fas fa-trash"></i></a>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php else: ?>
          <tr><td colspan="10" style="text-align:center;">No members found.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
<script src="../assets/js/layout.js"></script>
</body>
</html> 