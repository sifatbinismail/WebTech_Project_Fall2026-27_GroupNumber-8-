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

-- Manager table: Hotel Rooms sobai check korte parbe
CREATE TABLE IF NOT EXISTS rooms (
  id INT AUTO_INCREMENT PRIMARY KEY,
  room_number VARCHAR(10) NOT NULL UNIQUE,
  room_type VARCHAR(40) NOT NULL,
  floor INT NOT NULL,
  price DECIMAL(10,2) NOT NULL,
  status VARCHAR(30) NOT NULL DEFAULT 'Available',
  manager_id INT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (manager_id) REFERENCES users(id) ON DELETE SET NULL
);

-- Manager table: Housekeeping & Maintenance Tasks
CREATE TABLE IF NOT EXISTS housekeeping_tasks (
  id INT AUTO_INCREMENT PRIMARY KEY,
  room_number VARCHAR(10) NOT NULL,
  task_text VARCHAR(200) NOT NULL,
  assigned_to VARCHAR(100) NOT NULL,
  status VARCHAR(30) NOT NULL DEFAULT 'Pending',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (room_number) REFERENCES rooms(room_number)
    ON UPDATE CASCADE
    ON DELETE CASCADE
);

-- Receptionist tables
CREATE TABLE IF NOT EXISTS reservations (
  id INT AUTO_INCREMENT PRIMARY KEY,
  guest_name VARCHAR(80) NOT NULL,
  phone VARCHAR(20) NOT NULL,
  room_number VARCHAR(10) NOT NULL,
  check_in DATE NOT NULL,
  check_out DATE NOT NULL,
  status VARCHAR(20) NOT NULL DEFAULT 'Reserved',
  rate DECIMAL(10,2) NULL,
  total DECIMAL(10,2) NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_room_dates (room_number, check_in, check_out),
  FOREIGN KEY (room_number) REFERENCES rooms(room_number)
    ON UPDATE CASCADE
    ON DELETE CASCADE
);

-- Guest tables: Booking and Feedback
CREATE TABLE IF NOT EXISTS bookings (
  id INT AUTO_INCREMENT PRIMARY KEY,
  guest_id INT NOT NULL,
  room_number VARCHAR(10) NOT NULL,
  room_type VARCHAR(40) NOT NULL,
  check_in DATE NOT NULL,
  check_out DATE NOT NULL,
  FOREIGN KEY (guest_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (room_number) REFERENCES rooms(room_number)
    ON UPDATE CASCADE
    ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS feedback (
  id INT AUTO_INCREMENT PRIMARY KEY,
  guest_id INT NOT NULL,
  message TEXT NOT NULL,
  FOREIGN KEY (guest_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS desk_log (
  id INT AUTO_INCREMENT PRIMARY KEY,
  message VARCHAR(200) NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Kichu room add korchi age theke
INSERT IGNORE INTO rooms (room_number, room_type, floor, price, status) VALUES
('101', 'Standard', 1, 50.00, 'Available'),
('102', 'Standard', 1, 50.00, 'Occupied'),
('201', 'Deluxe',   2, 90.00, 'Occupied'),
('301', 'Suite',    3, 150.00, 'Maintenance');

-- Kichu task add kore rakhchi age theke
INSERT INTO housekeeping_tasks (room_number, task_text, assigned_to, status)
SELECT '301', 'Fix air conditioner', 'Karim', 'Pending'
WHERE NOT EXISTS (SELECT 1 FROM housekeeping_tasks WHERE room_number = '301' AND task_text = 'Fix air conditioner');

INSERT INTO housekeeping_tasks (room_number, task_text, assigned_to, status)
SELECT '101', 'Clean bathroom', 'Rina', 'Done'
WHERE NOT EXISTS (SELECT 1 FROM housekeeping_tasks WHERE room_number = '101' AND task_text = 'Clean bathroom');

-- Receptionist sample data
INSERT INTO reservations (guest_name, phone, room_number, check_in, check_out, status, rate, total)
SELECT * FROM (
  SELECT 'Tania Akter' AS g, '01855555555' AS p, '102' AS r, DATE_ADD(CURDATE(), INTERVAL -1 DAY) AS ci, DATE_ADD(CURDATE(), INTERVAL 2 DAY) AS co, 'Checked-in' AS s, NULL AS rt, NULL AS tt
  UNION ALL
  SELECT 'Sabbir Hossain', '01966666666', '201', DATE_ADD(CURDATE(), INTERVAL -2 DAY), DATE_ADD(CURDATE(), INTERVAL 1 DAY), 'Checked-in', NULL, NULL
  UNION ALL
  SELECT 'Nadia Islam', '01577777777', '101', CURDATE(), DATE_ADD(CURDATE(), INTERVAL 3 DAY), 'Reserved', NULL, NULL
  UNION ALL
  SELECT 'Karim Uddin', '01712345678', '101', DATE_ADD(CURDATE(), INTERVAL -5 DAY), DATE_ADD(CURDATE(), INTERVAL -3 DAY), 'Checked-out', 50.00, 100.00
) AS seed
WHERE NOT EXISTS (SELECT 1 FROM reservations);

INSERT INTO desk_log (message, created_at)
SELECT * FROM (
  SELECT 'Karim Uddin checked in to room 101' AS m, TIMESTAMP(DATE_ADD(CURDATE(), INTERVAL -5 DAY), '14:00:00') AS t
  UNION ALL SELECT 'Karim Uddin checked out of room 101', TIMESTAMP(DATE_ADD(CURDATE(), INTERVAL -3 DAY), '11:00:00')
  UNION ALL SELECT 'Sabbir Hossain checked in to room 201', TIMESTAMP(DATE_ADD(CURDATE(), INTERVAL -2 DAY), '14:10:00')
  UNION ALL SELECT 'Tania Akter checked in to room 102', TIMESTAMP(DATE_ADD(CURDATE(), INTERVAL -1 DAY), '15:30:00')
) AS seedlog
WHERE NOT EXISTS (SELECT 1 FROM desk_log);