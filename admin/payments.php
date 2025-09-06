<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../auth/login.php");
    exit();
}
require_once '../config/db.php';

$success = $error = '';
$status_filter = $_GET['status'] ?? '';

// Handle new payment
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_payment'])) {
    $member_id = intval($_POST['member_id']);
    $amount = floatval($_POST['amount']);
    $payment_date = $_POST['payment_date'];
    $due_date = $_POST['due_date'];
    $status = $_POST['status'];
    $method = trim($_POST['method']);
    $stmt = $pdo->prepare("INSERT INTO payments (member_id, amount, payment_date, due_date, status, method) VALUES (?, ?, ?, ?, ?, ?)");
    if ($stmt->execute([$member_id, $amount, $payment_date, $due_date, $status, $method])) {
        $success = 'Payment record added.';
    } else {
        $error = 'Failed to add payment.';
    }
}

// Fetch members for dropdown
$members = $pdo->query("SELECT id, full_name FROM members ORDER BY full_name ASC")->fetchAll(PDO::FETCH_ASSOC);
// Fetch payments
$where = $status_filter ? "WHERE status = " . $pdo->quote($status_filter) : '';
$payments = $pdo->query("SELECT p.*, m.full_name FROM payments p JOIN members m ON p.member_id = m.id $where ORDER BY p.payment_date DESC LIMIT 200")->fetchAll(PDO::FETCH_ASSOC);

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
  color: #FFB300; 
  font-size: 1.4rem; 
  font-weight: 700; 
  margin-bottom: 24px; 
  text-align: left; 
  letter-spacing: 0.5px; 
}

.payments-form { 
  margin-bottom: 24px; 
}

.payments-table { 
  width: 100%; 
  border-collapse: collapse; 
  margin-top: 10px; 
  background: #ffffff; 
}

.payments-table th, 
.payments-table td { 
  padding: 10px 8px; 
  border-bottom: 1px solid rgba(255, 179, 0, 0.2); 
  text-align: left; 
  font-size: 1rem; 
}

.payments-table th { 
  background: rgba(255, 179, 0, 0.1); 
  color: #FFB300; 
  font-weight: 600; 
}

.payments-table tr:last-child td { 
  border-bottom: none; 
}

.payments-table tr:hover { 
  background: rgba(255, 179, 0, 0.05); 
}

.btn-payments { 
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

.btn-payments:hover { 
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

/* Form styling */
.payments-form select,
.payments-form input {
  padding: 8px 12px;
  border: 1px solid rgba(255, 179, 0, 0.3);
  border-radius: 5px;
  background: #ffffff;
  color: #2c2c2c;
  transition: all 0.3s ease;
}

.payments-form select:focus,
.payments-form input:focus {
  outline: none;
  border-color: #FFB300;
  box-shadow: 0 0 0 2px rgba(255, 179, 0, 0.2);
  transform: translateY(-1px);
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
  
  .payments-table th, 
  .payments-table td { 
    font-size: 0.95rem; 
    padding: 8px 4px; 
  } 
}
</style>
<div class="container">
  <div class="card">
    <div class="card-title"><i class="fas fa-money-check-alt"></i> Payments Management</div>
    <?php if ($success): ?><div class="message success"><?= htmlspecialchars($success) ?></div><?php endif; ?>
    <?php if ($error): ?><div class="message error"><?= htmlspecialchars($error) ?></div><?php endif; ?>
    <form class="payments-form" method="POST">
      <label style="color:#FFB300;font-weight:500;">Add Payment</label>
      <div style="display:flex;gap:10px;flex-wrap:wrap;align-items:center;">
        <select name="member_id" required style="flex:2;min-width:120px;">
          <option value="">Select Member</option>
          <?php foreach ($members as $m): ?>
            <option value="<?= $m['id'] ?>"><?= htmlspecialchars($m['full_name']) ?></option>
          <?php endforeach; ?>
        </select>
        <input type="number" name="amount" step="0.01" placeholder="Amount" required style="flex:1;min-width:80px;">
        <input type="date" name="payment_date" required style="flex:1;min-width:120px;">
        <input type="date" name="due_date" required style="flex:1;min-width:120px;">
        <select name="status" required style="flex:1;min-width:100px;">
          <option value="paid">Paid</option>
          <option value="unpaid">Unpaid</option>
          <option value="overdue">Overdue</option>
        </select>
        <input type="text" name="method" placeholder="Method" required style="flex:1;min-width:100px;">
        <button type="submit" name="add_payment" class="btn-payments"><i class="fas fa-plus"></i> Add</button>
      </div>
    </form>
    <div style="margin-bottom:12px;">
      <form method="GET" style="display:inline-block;">
        <label for="status" style="color:#FFB300;font-weight:500;">Filter by Status:</label>
        <select name="status" id="status" onchange="this.form.submit()" style="min-width:120px;">
          <option value="">All</option>
          <option value="paid" <?= $status_filter==='paid'?'selected':'' ?>>Paid</option>
          <option value="unpaid" <?= $status_filter==='unpaid'?'selected':'' ?>>Unpaid</option>
          <option value="overdue" <?= $status_filter==='overdue'?'selected':'' ?>>Overdue</option>
        </select>
      </form>
    </div>
    <table class="payments-table">
      <thead><tr><th>Date</th><th>Member</th><th>Amount</th><th>Status</th><th>Due Date</th><th>Method</th></tr></thead>
      <tbody>
        <?php foreach ($payments as $p): ?>
          <tr>
            <td><?= htmlspecialchars($p['payment_date']) ?></td>
            <td><?= htmlspecialchars($p['full_name']) ?></td>
            <td>₱<?= number_format($p['amount'],2) ?></td>
            <td><?= htmlspecialchars(ucfirst($p['status'])) ?></td>
            <td><?= htmlspecialchars($p['due_date']) ?></td>
            <td><?= htmlspecialchars($p['method']) ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div> 
<script src="../assets/js/layout.js"></script>