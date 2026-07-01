-- Placement Dashboard Database Setup - Complete Version
-- This script includes all features: DSY support, diploma marks, and comprehensive sample data
-- Run this script to create the database and tables from scratch

-- Create database
CREATE DATABASE IF NOT EXISTS placement_dashboard;
USE placement_dashboard;

-- Create users table for authentication
CREATE TABLE users (
    id INT PRIMARY KEY AUTO_INCREMENT,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Create classes table
CREATE TABLE classes (
    id INT PRIMARY KEY AUTO_INCREMENT,
    class_name VARCHAR(50) NOT NULL UNIQUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Create domains table
CREATE TABLE domains (
    id INT PRIMARY KEY AUTO_INCREMENT,
    domain_name VARCHAR(100) NOT NULL UNIQUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Create students table with all fields including diploma marks
CREATE TABLE students (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    class_id INT NOT NULL,
    year VARCHAR(10) NOT NULL,
    prn VARCHAR(20) NOT NULL UNIQUE,
    marks_10th FLOAT CHECK (marks_10th >= 0 AND marks_10th <= 100),
    marks_12th FLOAT CHECK (marks_12th >= 0 AND marks_12th <= 100),
    marks_diploma FLOAT CHECK (marks_diploma >= 0 AND marks_diploma <= 100),
    cgpa_fy FLOAT CHECK (cgpa_fy >= 0 AND cgpa_fy <= 10),
    cgpa_sy FLOAT CHECK (cgpa_sy >= 0 AND cgpa_sy <= 10),
    cgpa_ty FLOAT CHECK (cgpa_ty >= 0 AND cgpa_ty <= 10),
    cgpa_final FLOAT CHECK (cgpa_final >= 0 AND cgpa_final <= 10),
    domain_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (class_id) REFERENCES classes(id) ON DELETE CASCADE,
    FOREIGN KEY (domain_id) REFERENCES domains(id) ON DELETE CASCADE
);

-- Insert default admin user (password: admin123 - stored as plain text)
INSERT INTO users (username, password) VALUES 
('admin', 'admin123');

-- Insert sample classes (both degree and diploma)
INSERT INTO classes (class_name) VALUES 
('Computer Science'),
('Information Technology'),
('Electronics'),
('Mechanical'),
('Civil'),
('Electrical'),
('Diploma Computer Science'),
('Diploma Information Technology'),
('Diploma Electronics'),
('Diploma Mechanical');

-- Insert sample domains
INSERT INTO domains (domain_name) VALUES 
('Web Developer'),
('AI Model Trainer'),
('Data Analyst'),
('Mobile App Developer'),
('DevOps Engineer'),
('Full Stack Developer'),
('Machine Learning Engineer'),
('Software Engineer'),
('Database Administrator'),
('UI/UX Designer'),
('Frontend Developer'),
('Backend Developer'),
('Cybersecurity Specialist'),
('Cloud Engineer'),
('Data Scientist');

-- Insert comprehensive sample students for testing
INSERT INTO students (name, class_id, year, prn, marks_10th, marks_12th, marks_diploma, cgpa_fy, cgpa_sy, cgpa_ty, cgpa_final, domain_id) VALUES 
-- Final Year Students
('John Doe', 1, 'Final Year', 'PRN001', 85.5, 88.2, NULL, 8.2, 8.5, 8.8, 9.1, 1),
('David Brown', 3, 'Final Year', 'PRN005', 88.0, 86.5, NULL, 8.6, 8.4, 8.7, 8.9, 4),
('Tom Anderson', 1, 'Final Year', 'PRN009', 87.5, 88.8, NULL, 8.4, 8.6, 8.8, 9.0, 8),
('Priya Sharma', 2, 'Final Year', 'PRN015', 91.2, 89.5, NULL, 8.9, 9.1, 9.0, 9.2, 6),
('Rahul Kumar', 4, 'Final Year', 'PRN016', 79.8, 82.3, NULL, 7.9, 8.1, 8.3, 8.5, 14),

-- Third Year Students
('Jane Smith', 1, 'TY', 'PRN002', 92.0, 90.5, NULL, 9.1, 9.0, 8.9, NULL, 2),
('Emily Davis', 2, 'TY', 'PRN006', 91.5, 89.0, NULL, 8.9, 9.2, 9.0, NULL, 5),
('Amy White', 2, 'TY', 'PRN010', 93.0, 92.5, NULL, 9.2, 9.1, 9.0, NULL, 2),
('Arjun Patel', 3, 'TY', 'PRN017', 84.6, 87.1, NULL, 8.3, 8.5, 8.7, NULL, 11),
('Sneha Reddy', 1, 'TY', 'PRN018', 89.4, 91.2, NULL, 8.8, 8.9, 9.1, NULL, 13),

-- Second Year Students
('Mike Johnson', 2, 'SY', 'PRN003', 78.5, 82.0, NULL, 7.8, 8.2, NULL, NULL, 3),
('Alex Turner', 1, 'SY', 'PRN007', 83.0, 85.5, NULL, 8.0, 8.3, NULL, NULL, 6),
('Kavya Nair', 4, 'SY', 'PRN019', 86.7, 88.9, NULL, 8.4, 8.6, NULL, NULL, 12),
('Rohit Singh', 3, 'SY', 'PRN020', 81.3, 84.7, NULL, 7.9, 8.1, NULL, NULL, 15),

-- First Year Students
('Sarah Wilson', 1, 'FY', 'PRN004', 95.0, 94.5, NULL, 9.5, NULL, NULL, NULL, 1),
('Ananya Gupta', 2, 'FY', 'PRN021', 87.8, 90.3, NULL, 8.7, NULL, NULL, NULL, 7),
('Vikram Joshi', 5, 'FY', 'PRN022', 82.5, 85.8, NULL, 8.1, NULL, NULL, NULL, 9),
('Meera Iyer', 6, 'FY', 'PRN023', 90.2, 88.7, NULL, 8.9, NULL, NULL, NULL, 10),

-- Diploma Students (DSY - Diploma Second Year)
('Lisa Garcia', 7, 'DSY', 'PRN008', 89.5, NULL, 87.2, 8.8, NULL, NULL, NULL, 7),
('Amit Patil', 8, 'DSY', 'PRN011', 84.3, NULL, 85.6, 8.2, NULL, NULL, NULL, 1),
('Neha Deshmukh', 9, 'DSY', 'PRN012', 91.7, NULL, 89.4, 8.9, NULL, NULL, NULL, 3),
('Kiran Bhosale', 10, 'DSY', 'PRN013', 78.9, NULL, 82.1, 7.8, NULL, NULL, NULL, 4),
('Pooja Kulkarni', 7, 'DSY', 'PRN014', 93.2, NULL, 91.8, 9.1, NULL, NULL, NULL, 2),
('Suresh Jadhav', 8, 'DSY', 'PRN024', 86.4, NULL, 88.3, 8.5, NULL, NULL, NULL, 8),
('Ravi Pawar', 9, 'DSY', 'PRN025', 79.6, NULL, 83.7, 8.0, NULL, NULL, NULL, 5);

-- Create indexes for better performance
CREATE INDEX idx_students_class ON students(class_id);
CREATE INDEX idx_students_domain ON students(domain_id);
CREATE INDEX idx_students_year ON students(year);
CREATE INDEX idx_students_prn ON students(prn);
CREATE INDEX idx_students_marks_10th ON students(marks_10th);
CREATE INDEX idx_students_marks_12th ON students(marks_12th);
CREATE INDEX idx_students_marks_diploma ON students(marks_diploma);
CREATE INDEX idx_students_cgpa_fy ON students(cgpa_fy);
CREATE INDEX idx_students_cgpa_sy ON students(cgpa_sy);
CREATE INDEX idx_students_cgpa_ty ON students(cgpa_ty);
CREATE INDEX idx_students_cgpa_final ON students(cgpa_final);

-- Display setup completion message and statistics
SELECT 'Database setup completed successfully!' AS status;
SELECT COUNT(*) AS total_students FROM students;
SELECT COUNT(*) AS total_classes FROM classes;
SELECT COUNT(*) AS total_domains FROM domains;
SELECT year, COUNT(*) AS student_count FROM students GROUP BY year ORDER BY 
    CASE year 
        WHEN 'FY' THEN 1 
        WHEN 'SY' THEN 2 
        WHEN 'TY' THEN 3 
        WHEN 'DSY' THEN 4 
        WHEN 'Final Year' THEN 5 
        ELSE 6 
    END;