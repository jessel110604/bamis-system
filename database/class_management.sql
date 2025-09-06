-- Class Management System Database Structure
-- Run this SQL to create the necessary tables

-- Classes table
CREATE TABLE IF NOT EXISTS classes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    class_name VARCHAR(255) NOT NULL,
    description TEXT,
    trainer_id INT NOT NULL,
    schedule_day VARCHAR(50) NOT NULL, -- Monday, Tuesday, etc.
    schedule_time TIME NOT NULL,
    duration INT NOT NULL, -- in minutes
    mode ENUM('Online', 'In-Gym', 'Hybrid') DEFAULT 'In-Gym',
    difficulty ENUM('Beginner', 'Intermediate', 'Advanced') DEFAULT 'Beginner',
    capacity INT NOT NULL DEFAULT 25,
    price DECIMAL(10,2) DEFAULT 0.00,
    image_path VARCHAR(500),
    status ENUM('Draft', 'Active', 'Archived') DEFAULT 'Draft',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (trainer_id) REFERENCES trainers(id) ON DELETE CASCADE
);

-- Class enrollments table
CREATE TABLE IF NOT EXISTS class_enrollments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    class_id INT NOT NULL,
    member_id INT NOT NULL,
    enrolled_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    status ENUM('Enrolled', 'Attended', 'Cancelled', 'No-Show') DEFAULT 'Enrolled',
    FOREIGN KEY (class_id) REFERENCES classes(id) ON DELETE CASCADE,
    FOREIGN KEY (member_id) REFERENCES members(id) ON DELETE CASCADE,
    UNIQUE KEY unique_enrollment (class_id, member_id)
);

-- Class attendance table
CREATE TABLE IF NOT EXISTS class_attendance (
    id INT AUTO_INCREMENT PRIMARY KEY,
    class_id INT NOT NULL,
    member_id INT NOT NULL,
    attendance_date DATE NOT NULL,
    status ENUM('Present', 'Absent', 'Late') DEFAULT 'Present',
    notes TEXT,
    recorded_by INT, -- admin/trainer who recorded
    recorded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (class_id) REFERENCES classes(id) ON DELETE CASCADE,
    FOREIGN KEY (member_id) REFERENCES members(id) ON DELETE CASCADE,
    FOREIGN KEY (recorded_by) REFERENCES users(id) ON DELETE SET NULL
);

-- Class feedback table
CREATE TABLE IF NOT EXISTS class_feedback (
    id INT AUTO_INCREMENT PRIMARY KEY,
    class_id INT NOT NULL,
    member_id INT NOT NULL,
    rating INT NOT NULL CHECK (rating >= 1 AND rating <= 5),
    comment TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (class_id) REFERENCES classes(id) ON DELETE CASCADE,
    FOREIGN KEY (member_id) REFERENCES members(id) ON DELETE CASCADE
);

-- Class templates table (for recurring classes)
CREATE TABLE IF NOT EXISTS class_templates (
    id INT AUTO_INCREMENT PRIMARY KEY,
    template_name VARCHAR(255) NOT NULL,
    description TEXT,
    trainer_id INT NOT NULL,
    schedule_day VARCHAR(50) NOT NULL,
    schedule_time TIME NOT NULL,
    duration INT NOT NULL,
    mode ENUM('Online', 'In-Gym', 'Hybrid') DEFAULT 'In-Gym',
    difficulty ENUM('Beginner', 'Intermediate', 'Advanced') DEFAULT 'Beginner',
    capacity INT NOT NULL DEFAULT 25,
    price DECIMAL(10,2) DEFAULT 0.00,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (trainer_id) REFERENCES trainers(id) ON DELETE CASCADE
);

-- Class rooms table (for in-gym classes)
CREATE TABLE IF NOT EXISTS class_rooms (
    id INT AUTO_INCREMENT PRIMARY KEY,
    room_name VARCHAR(100) NOT NULL,
    capacity INT NOT NULL,
    equipment TEXT,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Add room_id to classes table if needed
ALTER TABLE classes ADD COLUMN room_id INT NULL AFTER trainer_id;
ALTER TABLE classes ADD FOREIGN KEY (room_id) REFERENCES class_rooms(id) ON DELETE SET NULL;

-- Insert sample data for testing
INSERT INTO class_rooms (room_name, capacity, equipment) VALUES 
('Studio A', 25, 'Yoga mats, blocks, straps'),
('Studio B', 30, 'Weights, benches, mirrors'),
('Cardio Room', 20, 'Treadmills, bikes, ellipticals'),
('Weight Room', 15, 'Free weights, machines');

-- Insert sample classes
INSERT INTO classes (class_name, description, trainer_id, schedule_day, schedule_time, duration, mode, difficulty, capacity, price, status) VALUES 
('Yoga Flow', 'Gentle yoga flow for all levels', 1, 'Monday', '18:00:00', 60, 'In-Gym', 'Beginner', 25, 15.00, 'Active'),
('Power Yoga', 'Intensive yoga workout', 1, 'Wednesday', '19:00:00', 75, 'In-Gym', 'Advanced', 20, 20.00, 'Active'),
('Cardio Blast', 'High-intensity cardio workout', 2, 'Tuesday', '17:30:00', 45, 'In-Gym', 'Intermediate', 30, 18.00, 'Active'),
('Strength Training', 'Weight training fundamentals', 2, 'Thursday', '18:30:00', 60, 'In-Gym', 'Beginner', 20, 22.00, 'Active'),
('Online Pilates', 'Pilates workout from home', 1, 'Friday', '19:00:00', 45, 'Online', 'Intermediate', 50, 12.00, 'Active');

-- Create indexes for better performance
CREATE INDEX idx_classes_trainer ON classes(trainer_id);
CREATE INDEX idx_classes_status ON classes(status);
CREATE INDEX idx_classes_schedule ON classes(schedule_day, schedule_time);
CREATE INDEX idx_enrollments_class ON class_enrollments(class_id);
CREATE INDEX idx_enrollments_member ON class_enrollments(member_id);
CREATE INDEX idx_attendance_class_date ON class_attendance(class_id, attendance_date); 