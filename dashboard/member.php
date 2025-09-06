<?php require_once '../includes/auth.php'; ?>
<?php if ($_SESSION['role'] !== 'member') header("Location: ../login.php"); ?>
<?php include '../includes/head.php'; ?>
<?php include '../includes/sidebar.php'; ?>
<?php include '../includes/header.php'; ?>

<div class="main-content">
  <h1>Welcome, <?php echo htmlspecialchars($_SESSION['username']); ?>!</h1>
  <div class="dashboard-grid">
    <div class="dashboard-box">
      <h3>My Schedule</h3>
      <p>View your upcoming workouts and class appointments.</p>
    </div>
    <div class="dashboard-box">
      <h3>Progress</h3>
      <p>Track fitness metrics like weight, body fat, and photos.</p>
    </div>
    <div class="dashboard-box">
      <h3>Trainer Feedback</h3>
      <p>Read messages and notes from your trainer.</p>
    </div>
    <div class="dashboard-box">
      <h3>My Membership</h3>
      <p>View membership status, payment dates, and renewal info.</p>
    </div>
  </div>
</div>

<style>
body {
  font-family: 'Segoe UI', sans-serif;
  background-color: #121212;
  color: white;
  margin: 0;
}
.dashboard-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
  gap: 20px;
  margin-top: 20px;
}
.dashboard-box {
  background: #1e1e1e;
  padding: 20px;
  border-radius: 12px;
  box-shadow: 0 0 10px #00ffcc33;
  transition: transform 0.2s;
}
.dashboard-box:hover {
  transform: translateY(-5px);
}
.dashboard-box h3 {
  color: #00ffcc;
  margin-bottom: 10px;
}
</style>
</body>
</html>
