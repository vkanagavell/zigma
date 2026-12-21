CREATE TABLE IF NOT EXISTS leave_requests (
id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
client_uuid CHAR(36) NULL UNIQUE,
user_id INT UNSIGNED NOT NULL,
leave_type ENUM('casual','sick','annual','other') NOT NULL DEFAULT 'casual',
start_date DATE NOT NULL,
end_date DATE NOT NULL,
reason VARCHAR(500) NULL,
status ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
reviewed_by INT UNSIGNED NULL,
reviewed_at DATETIME NULL,
review_note VARCHAR(255) NULL,
created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
FOREIGN KEY (user_id) REFERENCES loginregister(id) ON DELETE CASCADE,
FOREIGN KEY (reviewed_by) REFERENCES loginregister(id) ON DELETE SET NULL,
INDEX idx_leave_user (user_id),
INDEX idx_leave_status (status)
);
