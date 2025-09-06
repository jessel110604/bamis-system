<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../auth/login.php");
    exit();
}
require_once '../config/db.php';

// Fetch current settings
$stmt = $pdo->query("SELECT * FROM settings LIMIT 1");
$settings = $stmt->fetch(PDO::FETCH_ASSOC);

$success = $error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Gym Info
    $site_name = trim($_POST['site_name'] ?? '');
    $contact_email = trim($_POST['contact_email'] ?? '');
    $gym_address = trim($_POST['gym_address'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $logo = $settings['logo'] ?? '';
    // Operating Hours
    $opening_time = $_POST['opening_time'] ?? '06:00';
    $closing_time = $_POST['closing_time'] ?? '21:00';
    $days_open = isset($_POST['days_open']) ? implode(',', $_POST['days_open']) : '';
    // Durations & Limits
    $default_class_duration = trim($_POST['default_class_duration'] ?? '1 hour');
    $default_trial_period = trim($_POST['default_trial_period'] ?? '7 days');
    $max_members_per_class = intval($_POST['max_members_per_class'] ?? 20);
    // Notifications
    $notify_before_expiry_days = intval($_POST['notify_before_expiry_days'] ?? 5);
    $notify_unpaid_dues = isset($_POST['notify_unpaid_dues']) ? 1 : 0;
    $low_inventory_threshold = intval($_POST['low_inventory_threshold'] ?? 5);
    // Discounts
    $student_discount_percent = floatval($_POST['student_discount_percent'] ?? 0);
    $referral_discount = floatval($_POST['referral_discount'] ?? 0);
    $first_time_signup_bonus = trim($_POST['first_time_signup_bonus'] ?? '');
    // Legal
    $terms_of_service = trim($_POST['terms_of_service'] ?? '');
    $privacy_policy = trim($_POST['privacy_policy'] ?? '');
    // UI Theme
    $theme_mode = $_POST['theme_mode'] ?? 'light';
    $primary_color = $_POST['primary_color'] ?? '#1db16a';
    $show_sidebar_icons = isset($_POST['show_sidebar_icons']) ? 1 : 0;
    $color_theme = $primary_color;

    // Handle logo upload
    if (isset($_FILES['logo']) && $_FILES['logo']['error'] === UPLOAD_ERR_OK) {
        $ext = strtolower(pathinfo($_FILES['logo']['name'], PATHINFO_EXTENSION));
        if (in_array($ext, ['jpg', 'jpeg', 'png', 'gif'])) {
            $logo_name = 'logo_' . time() . '.' . $ext;
            $target = '../assets/images/' . $logo_name;
            if (move_uploaded_file($_FILES['logo']['tmp_name'], $target)) {
                $logo = $logo_name;
            } else {
                $error = 'Logo upload failed.';
            }
        } else {
            $error = 'Invalid logo file type.';
        }
    }

    if (!$error) {
        // Insert or update settings
        if ($settings) {
            $stmt = $pdo->prepare("UPDATE settings SET site_name=?, contact_email=?, gym_address=?, phone=?, logo=?, opening_time=?, closing_time=?, days_open=?, default_class_duration=?, default_trial_period=?, max_members_per_class=?, notify_before_expiry_days=?, notify_unpaid_dues=?, low_inventory_threshold=?, student_discount_percent=?, referral_discount=?, first_time_signup_bonus=?, terms_of_service=?, privacy_policy=?, theme_mode=?, primary_color=?, show_sidebar_icons=?, color_theme=?");
            $stmt->execute([
                $site_name, $contact_email, $gym_address, $phone, $logo,
                $opening_time, $closing_time, $days_open,
                $default_class_duration, $default_trial_period, $max_members_per_class,
                $notify_before_expiry_days, $notify_unpaid_dues, $low_inventory_threshold,
                $student_discount_percent, $referral_discount, $first_time_signup_bonus,
                $terms_of_service, $privacy_policy,
                $theme_mode, $primary_color, $show_sidebar_icons, $color_theme
            ]);
        } else {
            $stmt = $pdo->prepare("INSERT INTO settings (site_name, contact_email, gym_address, phone, logo, opening_time, closing_time, days_open, default_class_duration, default_trial_period, max_members_per_class, notify_before_expiry_days, notify_unpaid_dues, low_inventory_threshold, student_discount_percent, referral_discount, first_time_signup_bonus, terms_of_service, privacy_policy, theme_mode, primary_color, show_sidebar_icons, color_theme) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([
                $site_name, $contact_email, $gym_address, $phone, $logo,
                $opening_time, $closing_time, $days_open,
                $default_class_duration, $default_trial_period, $max_members_per_class,
                $notify_before_expiry_days, $notify_unpaid_dues, $low_inventory_threshold,
                $student_discount_percent, $referral_discount, $first_time_signup_bonus,
                $terms_of_service, $privacy_policy,
                $theme_mode, $primary_color, $show_sidebar_icons, $color_theme
            ]);
        }
        $success = 'Settings updated successfully!';
        // Refresh settings
        $stmt = $pdo->query("SELECT * FROM settings LIMIT 1");
        $settings = $stmt->fetch(PDO::FETCH_ASSOC);
    }
}
?>
<?php include '../includes/header.php'; include '../includes/sidebar.php'; ?>
<style>
body { background: #f6f8fa; color: #222; font-family: 'Segoe UI', Arial, sans-serif; }
.container { margin-left: 240px; padding: 40px 24px 24px 24px; min-height: 100vh; background: #f6f8fa; margin-top: 5vh; }
.settings-wrapper { display: flex; gap: 32px; }
.settings-nav {
  min-width: 220px;
  background: #fff;
  border-radius: 10px;
  box-shadow: 0 2px 12px #1db16a10;
  padding: 24px 0;
  display: flex;
  flex-direction: column;
  gap: 2px;
  height: fit-content;
}
.settings-nav-btn {
  background: none;
  border: none;
  text-align: left;
  padding: 14px 32px;
  font-size: 1rem;
  color: #1db16a;
  font-weight: 500;
  cursor: pointer;
  border-radius: 0 20px 20px 0;
  transition: background 0.15s, color 0.15s;
}
.settings-nav-btn.active, .settings-nav-btn:hover {
  background: #f2fdf7;
  color: #159a57;
}
.form-container { max-width: 600px; width: 100%; background: #fff; border-radius: 10px; box-shadow: 0 2px 12px #1db16a10; padding: 32px 28px; }
.form-group { margin-bottom: 18px; }
label { display: block; margin-bottom: 6px; color: #1db16a; font-weight: 500; }
input, select, textarea { width: 100%; padding: 10px 15px; border: 1px solid #e6eaea; border-radius: 5px; font-size: 1rem; background: #fff; color: #222; transition: border 0.18s, box-shadow 0.18s; }
input:focus, select:focus, textarea:focus { outline: none; border-color: #1db16a; box-shadow: 0 0 0 2px #1db16a30; }
.btn { padding: 10px 18px; background: #1db16a; color: #fff; text-decoration: none; border-radius: 5px; font-weight: 500; transition: background 0.18s, color 0.18s, box-shadow 0.18s; border: none; cursor: pointer; display: inline-flex; align-items: center; gap: 8px; box-shadow: 0 1px 4px rgba(60,72,88,0.04); }
.btn:hover { background: #159a57; color: #fff; }
.form-actions { margin-top: 20px; }
.message { margin-bottom: 18px; padding: 12px; border-radius: 5px; }
.success { background: #f2fdf7; color: #1db16a; border: 1px solid #1db16a; }
.error { background: #fff0f0; color: #e74c3c; border: 1px solid #e74c3c; }
.section-title { font-size: 1.1rem; color: #159a57; margin: 0 0 10px 0; font-weight: 600; border-bottom: 1px solid #e6eaea; padding-bottom: 4px; }
.flex-row { display: flex; gap: 10px; }
.flex-row > div { flex: 1; }
@media (max-width: 900px) { .container { padding: 10px; } .settings-wrapper { flex-direction: column; gap: 0; } .settings-nav { flex-direction: row; min-width: 0; border-radius: 10px 10px 0 0; } .settings-nav-btn { border-radius: 10px 10px 0 0; padding: 12px 18px; } }
@media (max-width: 600px) { .container { padding: 2px; } .form-container { padding: 8px 2px; } }
</style>
<script>
function showSettingsSection(section) {
  document.querySelectorAll('.settings-section').forEach(function(div) {
    div.style.display = 'none';
  });
  document.getElementById('section-' + section).style.display = 'block';
  document.querySelectorAll('.settings-nav-btn').forEach(function(btn) {
    btn.classList.remove('active');
  });
  document.getElementById('btn-' + section).classList.add('active');
}
document.addEventListener('DOMContentLoaded', function() {
  showSettingsSection('system');
});
</script>
<div class="container">
  <h2 style="color:#1db16a;margin-bottom:24px;">Settings</h2>
  <?php if ($success): ?><div class="message success"><?= htmlspecialchars($success) ?></div><?php endif; ?>
  <?php if ($error): ?><div class="message error"><?= htmlspecialchars($error) ?></div><?php endif; ?>
  <div class="settings-wrapper">
    <nav class="settings-nav">
      <button type="button" class="settings-nav-btn" id="btn-system" onclick="showSettingsSection('system')">System Settings</button>
      <button type="button" class="settings-nav-btn" id="btn-hours" onclick="showSettingsSection('hours')">Operating Hours</button>
      <button type="button" class="settings-nav-btn" id="btn-durations" onclick="showSettingsSection('durations')">Default Durations & Limits</button>
      <button type="button" class="settings-nav-btn" id="btn-notifications" onclick="showSettingsSection('notifications')">Notification Settings</button>
      <button type="button" class="settings-nav-btn" id="btn-discounts" onclick="showSettingsSection('discounts')">Discount Configuration</button>
      <button type="button" class="settings-nav-btn" id="btn-legal" onclick="showSettingsSection('legal')">Terms & Privacy</button>
      <button type="button" class="settings-nav-btn" id="btn-theme" onclick="showSettingsSection('theme')">UI Theme Controls</button>
    </nav>
    <form method="POST" enctype="multipart/form-data" autocomplete="off" style="flex:1;">
      <div class="form-container settings-section" id="section-system">
        <div class="section-title">System Settings</div>
        <div class="form-group">
          <label for="site_name">Gym Name</label>
          <input type="text" name="site_name" id="site_name" value="<?= htmlspecialchars($settings['site_name'] ?? '') ?>" required>
        </div>
        <div class="form-group">
          <label for="contact_email">Contact Email</label>
          <input type="email" name="contact_email" id="contact_email" value="<?= htmlspecialchars($settings['contact_email'] ?? '') ?>" required>
        </div>
        <div class="form-group">
          <label for="phone">Contact Phone</label>
          <input type="text" name="phone" id="phone" value="<?= htmlspecialchars($settings['phone'] ?? '') ?>" required>
        </div>
        <div class="form-group">
          <label for="gym_address">Address</label>
          <textarea name="gym_address" id="gym_address" rows="2" required><?= htmlspecialchars($settings['gym_address'] ?? '') ?></textarea>
        </div>
        <div class="form-group">
          <label for="logo">Logo Upload</label>
          <?php if (!empty($settings['logo'])): ?>
            <img src="../assets/images/<?= htmlspecialchars($settings['logo']) ?>" alt="Logo" style="max-width:120px;display:block;margin-bottom:8px;">
          <?php endif; ?>
          <input type="file" name="logo" id="logo" accept="image/*">
        </div>
        <div class="form-actions"><button type="submit" class="btn"><i class="fas fa-save"></i> Save</button></div>
      </div>
      <div class="form-container settings-section" id="section-hours" style="display:none;">
        <div class="section-title">Operating Hours</div>
        <div class="flex-row">
          <div class="form-group">
            <label for="opening_time">Opening Time</label>
            <input type="time" name="opening_time" id="opening_time" value="<?= htmlspecialchars($settings['opening_time'] ?? '06:00') ?>">
          </div>
          <div class="form-group">
            <label for="closing_time">Closing Time</label>
            <input type="time" name="closing_time" id="closing_time" value="<?= htmlspecialchars($settings['closing_time'] ?? '21:00') ?>">
          </div>
        </div>
        <div class="form-group">
          <label>Days Open</label>
          <?php
            $days = ['Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday'];
            $selected_days = isset($settings['days_open']) ? explode(',', $settings['days_open']) : $days;
          ?>
          <div style="display:flex;gap:10px;flex-wrap:wrap;">
            <?php foreach ($days as $day): ?>
              <label style="font-weight:400;"><input type="checkbox" name="days_open[]" value="<?= $day ?>" <?= in_array($day, $selected_days) ? 'checked' : '' ?>> <?= $day ?></label>
            <?php endforeach; ?>
          </div>
        </div>
        <div class="form-actions"><button type="submit" class="btn"><i class="fas fa-save"></i> Save</button></div>
      </div>
      <div class="form-container settings-section" id="section-durations" style="display:none;">
        <div class="section-title">Default Durations & Limits</div>
        <div class="flex-row">
          <div class="form-group">
            <label for="default_class_duration">Default Class Duration</label>
            <input type="text" name="default_class_duration" id="default_class_duration" value="<?= htmlspecialchars($settings['default_class_duration'] ?? '1 hour') ?>">
          </div>
          <div class="form-group">
            <label for="default_trial_period">Default Trial Period</label>
            <input type="text" name="default_trial_period" id="default_trial_period" value="<?= htmlspecialchars($settings['default_trial_period'] ?? '7 days') ?>">
          </div>
        </div>
        <div class="form-group">
          <label for="max_members_per_class">Max Members Per Class</label>
          <input type="number" name="max_members_per_class" id="max_members_per_class" value="<?= htmlspecialchars($settings['max_members_per_class'] ?? 20) ?>">
        </div>
        <div class="form-actions"><button type="submit" class="btn"><i class="fas fa-save"></i> Save</button></div>
      </div>
      <div class="form-container settings-section" id="section-notifications" style="display:none;">
        <div class="section-title">Notification Settings</div>
        <div class="form-group">
          <label for="notify_before_expiry_days">Notify Before Membership Expiry (days)</label>
          <input type="number" name="notify_before_expiry_days" id="notify_before_expiry_days" value="<?= htmlspecialchars($settings['notify_before_expiry_days'] ?? 5) ?>">
        </div>
        <div class="form-group">
          <label><input type="checkbox" name="notify_unpaid_dues" <?= !empty($settings['notify_unpaid_dues']) ? 'checked' : '' ?>> Notify Unpaid Dues</label>
        </div>
        <div class="form-group">
          <label for="low_inventory_threshold">Low Inventory Threshold</label>
          <input type="number" name="low_inventory_threshold" id="low_inventory_threshold" value="<?= htmlspecialchars($settings['low_inventory_threshold'] ?? 5) ?>">
        </div>
        <div class="form-actions"><button type="submit" class="btn"><i class="fas fa-save"></i> Save</button></div>
      </div>
      <div class="form-container settings-section" id="section-discounts" style="display:none;">
        <div class="section-title">Discount Configuration</div>
        <div class="flex-row">
          <div class="form-group">
            <label for="student_discount_percent">Student Discount (%)</label>
            <input type="number" step="0.01" name="student_discount_percent" id="student_discount_percent" value="<?= htmlspecialchars($settings['student_discount_percent'] ?? 0) ?>">
          </div>
          <div class="form-group">
            <label for="referral_discount">Referral Discount (₱)</label>
            <input type="number" step="0.01" name="referral_discount" id="referral_discount" value="<?= htmlspecialchars($settings['referral_discount'] ?? 0) ?>">
          </div>
        </div>
        <div class="form-group">
          <label for="first_time_signup_bonus">First-Time Signup Bonus</label>
          <input type="text" name="first_time_signup_bonus" id="first_time_signup_bonus" value="<?= htmlspecialchars($settings['first_time_signup_bonus'] ?? '') ?>">
        </div>
        <div class="form-actions"><button type="submit" class="btn"><i class="fas fa-save"></i> Save</button></div>
      </div>
      <div class="form-container settings-section" id="section-legal" style="display:none;">
        <div class="section-title">Terms of Service & Privacy Policy</div>
        <div class="form-group">
          <label for="terms_of_service">Terms of Service</label>
          <textarea name="terms_of_service" id="terms_of_service" rows="4"><?= htmlspecialchars($settings['terms_of_service'] ?? '') ?></textarea>
        </div>
        <div class="form-group">
          <label for="privacy_policy">Privacy Policy</label>
          <textarea name="privacy_policy" id="privacy_policy" rows="4"><?= htmlspecialchars($settings['privacy_policy'] ?? '') ?></textarea>
        </div>
        <div class="form-actions"><button type="submit" class="btn"><i class="fas fa-save"></i> Save</button></div>
      </div>
      <div class="form-container settings-section" id="section-theme" style="display:none;">
        <div class="section-title">UI Theme Controls</div>
        <div class="form-group">
          <label for="theme_mode">Theme Mode</label>
          <select name="theme_mode" id="theme_mode">
            <option value="light" <?= ($settings['theme_mode'] ?? 'light') === 'light' ? 'selected' : '' ?>>Light</option>
            <option value="dark" <?= ($settings['theme_mode'] ?? 'light') === 'dark' ? 'selected' : '' ?>>Dark</option>
          </select>
        </div>
        <div class="form-group">
          <label for="primary_color">Primary Color</label>
          <input type="color" name="primary_color" id="primary_color" value="<?= htmlspecialchars($settings['primary_color'] ?? '#1db16a') ?>">
        </div>
        <div class="form-group">
          <label><input type="checkbox" name="show_sidebar_icons" <?= !empty($settings['show_sidebar_icons']) ? 'checked' : '' ?>> Show Sidebar Icons</label>
        </div>
        <div class="form-actions"><button type="submit" class="btn"><i class="fas fa-save"></i> Save</button></div>
      </div>
    </form>
  </div>
</div> 
<script src="../assets/js/layout.js"></script>