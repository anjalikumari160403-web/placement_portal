-- Migration: Add course, registration_date, and application_status to student_users
-- Run this in phpMyAdmin or MySQL CLI against the placement_portal66 database

ALTER TABLE student_users 
ADD COLUMN IF NOT EXISTS course VARCHAR(255) DEFAULT NULL AFTER department,
ADD COLUMN IF NOT EXISTS registration_date DATETIME DEFAULT CURRENT_TIMESTAMP AFTER cv_file,
ADD COLUMN IF NOT EXISTS application_status ENUM('Pending', 'Approved', 'Rejected') DEFAULT 'Pending' AFTER registration_date;

-- If IF NOT EXISTS is not supported on your MySQL version, use these instead:
-- ALTER TABLE student_users ADD COLUMN course VARCHAR(255) DEFAULT NULL AFTER department;
-- ALTER TABLE student_users ADD COLUMN registration_date DATETIME DEFAULT CURRENT_TIMESTAMP AFTER cv_file;
-- ALTER TABLE student_users ADD COLUMN application_status ENUM('Pending', 'Approved', 'Rejected') DEFAULT 'Pending' AFTER registration_date;
