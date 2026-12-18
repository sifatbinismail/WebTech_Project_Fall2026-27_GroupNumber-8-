CREATE DATABASE IF NOT EXISTS hotel_system_db
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_general_ci;

USE hotel_system_db;

-- Shared table for all 4 roles (Admin, Manager, Receptionist, Guest)
CREATE TABLE IF NOT EXISTS users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  first_name VARCHAR(80) NOT NULL,
  last_name VARCHAR(80) NOT NULL,
  email VARCHAR(120) NOT NULL UNIQUE,
  birthday DATE NOT NULL,
  phone VARCHAR(20) NOT NULL,
  password VARCHAR(255) NOT NULL,
  role ENUM('admin', 'manager', 'receptionist', 'guest') NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Manager table: Hotel Rooms (other roles can also read from this table)
CREATE TABLE IF NOT EXISTS rooms (
  id INT AUTO_INCREMENT PRIMARY KEY,
  room_number VARCHAR(10) NOT NULL UNIQUE,
  room_type VARCHAR(40) NOT NULL,
  floor INT NOT NULL,
  price DECIMAL(10,2) NOT NULL,
  status VARCHAR(30) NOT NULL DEFAULT 'Available',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Manager table: Housekeeping & Maintenance Tasks
CREATE TABLE IF NOT EXISTS housekeeping_tasks (
  id INT AUTO_INCREMENT PRIMARY KEY,
  room_number VARCHAR(10) NOT NULL,
  task_text VARCHAR(200) NOT NULL,
  assigned_to VARCHAR(100) NOT NULL,
  status VARCHAR(30) NOT NULL DEFAULT 'Pending',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Initial sample rooms (same data as midterm Manager.js)
INSERT IGNORE INTO rooms (room_number, room_type, floor, price, status) VALUES
('101', 'Standard', 1, 50.00, 'Available'),
('102', 'Standard', 1, 50.00, 'Occupied'),
('201', 'Deluxe',   2, 90.00, 'Occupied'),
('301', 'Suite',    3, 150.00, 'Maintenance');

-- Initial sample tasks (same data as midterm Manager.js)
INSERT INTO housekeeping_tasks (room_number, task_text, assigned_to, status)
SELECT '301', 'Fix air conditioner', 'Karim', 'Pending'
WHERE NOT EXISTS (SELECT 1 FROM housekeeping_tasks WHERE room_number = '301' AND task_text = 'Fix air conditioner');

INSERT INTO housekeeping_tasks (room_number, task_text, assigned_to, status)
SELECT '101', 'Clean bathroom', 'Rina', 'Done'
WHERE NOT EXISTS (SELECT 1 FROM housekeeping_tasks WHERE room_number = '101' AND task_text = 'Clean bathroom');