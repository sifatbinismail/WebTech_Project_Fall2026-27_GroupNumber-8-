USE hotel_system_db;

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
  INDEX idx_room_dates (room_number, check_in, check_out)
);

CREATE TABLE IF NOT EXISTS desk_log (
  id INT AUTO_INCREMENT PRIMARY KEY,
  message VARCHAR(200) NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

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