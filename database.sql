-- Smart College Complaint Management System Database Schema
-- Created for XAMPP/WAMP environment

-- Create database
CREATE DATABASE IF NOT EXISTS college_complaint_system;
USE college_complaint_system;

-- Users table for students and admin
CREATE TABLE users (
    id INT(11) PRIMARY KEY AUTO_INCREMENT,
    username VARCHAR(50) UNIQUE NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    roll_number VARCHAR(20) UNIQUE,
    phone_number VARCHAR(15),
    user_type ENUM('student', 'admin') DEFAULT 'student',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Categories table for complaint categories
CREATE TABLE categories (
    id INT(11) PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(50) NOT NULL,
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Departments table for assigning complaints
CREATE TABLE departments (
    id INT(11) PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Complaints table
CREATE TABLE complaints (
    id INT(11) PRIMARY KEY AUTO_INCREMENT,
    student_id INT(11) NOT NULL,
    category_id INT(11) NOT NULL,
    department_id INT(11),
    title VARCHAR(200) NOT NULL,
    description TEXT NOT NULL,
    image_path VARCHAR(255),
    status ENUM('Pending', 'In Progress', 'Resolved') DEFAULT 'Pending',
    priority ENUM('Low', 'Medium', 'High') DEFAULT 'Medium',
    assigned_to VARCHAR(100),
    admin_notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (student_id) REFERENCES users(id),
    FOREIGN KEY (category_id) REFERENCES categories(id),
    FOREIGN KEY (department_id) REFERENCES departments(id)
);

-- Complaint updates table for tracking status changes
CREATE TABLE complaint_updates (
    id INT(11) PRIMARY KEY AUTO_INCREMENT,
    complaint_id INT(11) NOT NULL,
    updated_by INT(11) NOT NULL,
    old_status VARCHAR(20),
    new_status VARCHAR(20) NOT NULL,
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (complaint_id) REFERENCES complaints(id),
    FOREIGN KEY (updated_by) REFERENCES users(id)
);

-- Insert default admin user (password: admin123)
INSERT INTO users (username, email, password, full_name, user_type) 
VALUES ('admin', 'admin@college.edu', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'System Administrator', 'admin');

-- Insert default categories
INSERT INTO categories (name, description) VALUES
('Water', 'Issues related to water supply, plumbing, and water facilities'),
('Electricity', 'Power supply issues, electrical problems, lighting'),
('Wifi', 'Internet connectivity, WiFi issues, network problems'),
('Classroom', 'Classroom maintenance, furniture, equipment issues'),
('Hostel', 'Hostel facilities, room maintenance, hostel services'),
('Library', 'Library facilities, book issues, study area problems');

-- Insert default departments
INSERT INTO departments (name, description) VALUES
('Maintenance Department', 'Handles building and facility maintenance'),
('IT Department', 'Manages computer and network infrastructure'),
('Electrical Department', 'Handles electrical and power issues'),
('Water Department', 'Manages water supply and plumbing'),
('Academic Affairs', 'Handles classroom and academic facilities'),
('Hostel Management', 'Manages hostel facilities and services'),
('Library Services', 'Manages library facilities and services');
