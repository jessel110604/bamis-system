-- Expanded SQL for the settings table
CREATE TABLE IF NOT EXISTS `settings` (
  `id` INT PRIMARY KEY AUTO_INCREMENT,
  -- Gym Information
  `site_name` VARCHAR(128) NOT NULL,
  `contact_email` VARCHAR(128) NOT NULL,
  `gym_address` VARCHAR(255) NOT NULL,
  `phone` VARCHAR(32) NOT NULL,
  `logo` VARCHAR(128) DEFAULT NULL,

  -- Operating Hours
  `opening_time` TIME DEFAULT '06:00:00',
  `closing_time` TIME DEFAULT '21:00:00',
  `days_open` VARCHAR(64) DEFAULT 'Monday,Tuesday,Wednesday,Thursday,Friday,Saturday',

  -- Default Durations & Limits
  `default_class_duration` VARCHAR(16) DEFAULT '1 hour',
  `default_trial_period` VARCHAR(16) DEFAULT '7 days',
  `max_members_per_class` INT DEFAULT 20,

  -- Notification Settings
  `notify_before_expiry_days` INT DEFAULT 5,
  `notify_unpaid_dues` TINYINT(1) DEFAULT 1,
  `low_inventory_threshold` INT DEFAULT 5,

  -- Discount Configuration
  `student_discount_percent` DECIMAL(5,2) DEFAULT 0.00,
  `referral_discount` DECIMAL(10,2) DEFAULT 0.00,
  `first_time_signup_bonus` VARCHAR(32) DEFAULT NULL,

  -- Legal Texts
  `terms_of_service` TEXT,
  `privacy_policy` TEXT,

  -- UI Theme Controls
  `theme_mode` ENUM('light','dark') DEFAULT 'light',
  `primary_color` VARCHAR(16) DEFAULT '#1db16a',
  `show_sidebar_icons` TINYINT(1) DEFAULT 1,

  -- Color theme (legacy, for compatibility)
  `color_theme` VARCHAR(16) DEFAULT '#1db16a'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Insert default settings (optional)
INSERT INTO `settings` (
  `site_name`, `contact_email`, `gym_address`, `phone`, `logo`,
  `opening_time`, `closing_time`, `days_open`,
  `default_class_duration`, `default_trial_period`, `max_members_per_class`,
  `notify_before_expiry_days`, `notify_unpaid_dues`, `low_inventory_threshold`,
  `student_discount_percent`, `referral_discount`, `first_time_signup_bonus`,
  `terms_of_service`, `privacy_policy`,
  `theme_mode`, `primary_color`, `show_sidebar_icons`, `color_theme`
) VALUES (
  'IronCore Fitness', 'info@ironcore.com', '123 Main St, City', '+1234567890', NULL,
  '06:00:00', '21:00:00', 'Monday,Tuesday,Wednesday,Thursday,Friday,Saturday',
  '1 hour', '7 days', 20,
  5, 1, 5,
  10.00, 100.00, 'Free 1 week',
  'Default Terms of Service...', 'Default Privacy Policy...',
  'light', '#1db16a', 1, '#1db16a'
);

-- Activity logs for user logins
CREATE TABLE IF NOT EXISTS `activity_logs` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT,
  `username` VARCHAR(50),
  `role` ENUM('admin','trainer','member'),
  `activity` VARCHAR(32),
  `ip_address` VARCHAR(64),
  `user_agent` VARCHAR(255),
  `timestamp` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`user_id`) REFERENCES users(id) ON DELETE SET NULL
);

-- Sample insert for a login event
INSERT INTO `activity_logs` (`user_id`, `username`, `role`, `activity`, `ip_address`, `user_agent`) VALUES (1, 'admin', 'admin', 'login', '127.0.0.1', 'Mozilla/5.0'); 

-- Trainer Attendance Table
CREATE TABLE IF NOT EXISTS trainer_attendance (
  id INT AUTO_INCREMENT PRIMARY KEY,
  trainer_id INT NOT NULL,
  date DATE NOT NULL,
  status ENUM('present','absent','late','on_leave') NOT NULL,
  time_in TIME DEFAULT NULL,
  time_out TIME DEFAULT NULL,
  FOREIGN KEY (trainer_id) REFERENCES trainers(id) ON DELETE CASCADE,
  UNIQUE KEY unique_trainer_attendance (trainer_id, date)
); 