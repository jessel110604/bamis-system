<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../auth/login.php");
    exit();
}
require_once '../config/db.php';

// Initialize variables for search and filter
$search_query = $_GET['search'] ?? '';
$filter_name = $_GET['filter_name'] ?? '';

// Build the SQL query based on search and filter
$where = [];
$params = [];
if (!empty($search_query)) {
    $where[] = "(name LIKE ? OR price LIKE ? OR description LIKE ?)";
    $params[] = "%$search_query%";
    $params[] = "%$search_query%";
    $params[] = "%$search_query%";
}
if (!empty($filter_name)) {
    $where[] = "name = ?";
    $params[] = $filter_name;
}
$where_sql = $where ? ('WHERE ' . implode(' AND ', $where)) : '';
$sql = "SELECT * FROM memberships $where_sql ORDER BY id DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$memberships = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch distinct names for filter dropdown
$name_stmt = $pdo->query("SELECT DISTINCT name FROM memberships ORDER BY name");
$names = $name_stmt->fetchAll(PDO::FETCH_COLUMN);
?>
<?php include '../includes/header.php'; include '../includes/sidebar.php'; ?>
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
    
    .search-filter-group input[type="text"],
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
    
    .search-filter-group input[type="text"]:focus,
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
  </style>
<div class="container">
  <div class="top-bar">
    <div class="actions-group">
      <h2>Membership Plans</h2>
      <a href="membership_add.php" class="btn success"><i class="fas fa-plus"></i> Add New Membership</a>
    </div>
    <div class="search-filter-group">
      <form action="" method="GET" class="search-form" style="display:flex;gap:10px;">
        <input type="text" name="search" placeholder="Search by name, price, or description..." value="<?= htmlspecialchars($search_query) ?>">
        <select name="filter_name" onchange="this.form.submit()">
          <option value="">All Plans</option>
          <?php foreach ($names as $name): ?>
            <option value="<?= htmlspecialchars($name) ?>" <?= $filter_name === $name ? 'selected' : '' ?>><?= htmlspecialchars($name) ?></option>
          <?php endforeach; ?>
        </select>
        <button type="submit" class="btn"><i class="fas fa-search"></i> Search</button>
        <?php if (!empty($search_query) || !empty($filter_name)): ?>
          <a href="memberships.php" class="btn btn-clear"><i class="fas fa-times"></i> Clear</a>
        <?php endif; ?>
      </form>
    </div>
  </div>

  <div class="table-responsive">
    <table>
      <thead>
        <tr>
          <th>Name</th>
          <th>Description</th>
          <th>Price</th>
          <th>Duration (days)</th>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php if (count($memberships) > 0): ?>
          <?php foreach ($memberships as $row): ?>
            <tr>
              <td><?= htmlspecialchars($row['name']) ?></td>
              <td><?= htmlspecialchars($row['description']) ?></td>
              <td>₱<?= number_format($row['price'], 2) ?></td>
              <td><?= $row['duration_in_days'] ?></td>
              <td>
                <a href="membership_edit.php?id=<?= $row['id'] ?>" class="btn"><i class="fas fa-edit"></i> Edit</a>
                <a href="membership_delete.php?id=<?= $row['id'] ?>" class="btn danger" onclick="return confirm('Are you sure you want to delete this membership?')"><i class="fas fa-trash"></i> Delete</a>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php else: ?>
          <tr>
            <td colspan="5" style="text-align: center; padding: 20px;">No membership plans found.</td>
          </tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<script src="../assets/js/layout.js"></script>