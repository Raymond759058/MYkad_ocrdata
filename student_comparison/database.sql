CREATE TABLE IF NOT EXISTS comparisons (
    id INT AUTO_INCREMENT PRIMARY KEY,
    hash VARCHAR(64) NOT NULL,
    filename_a VARCHAR(255) NOT NULL,
    filename_b VARCHAR(255) NOT NULL,
    total_a INT DEFAULT 0,
    total_b INT DEFAULT 0,
    matched INT DEFAULT 0,
    not_matched INT DEFAULT 0,
    missing_a INT DEFAULT 0,
    missing_b INT DEFAULT 0,
    duplicates_a INT DEFAULT 0,
    duplicates_b INT DEFAULT 0,
    invalid_records INT DEFAULT 0,
    modified_records INT DEFAULT 0,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS comparison_results (
    id INT AUTO_INCREMENT PRIMARY KEY,
    comparison_id INT NOT NULL,
    row_no INT,
    name_a VARCHAR(255),
    name_b VARCHAR(255),
    ic_a VARCHAR(50),
    ic_b VARCHAR(50),
    student_id_a VARCHAR(50),
    student_id_b VARCHAR(50),
    status VARCHAR(50),
    difference TEXT,
    remarks TEXT,
    FOREIGN KEY (comparison_id) REFERENCES comparisons(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS settings (
    setting_key VARCHAR(50) PRIMARY KEY,
    setting_value VARCHAR(255)
);

INSERT IGNORE INTO settings (setting_key, setting_value) VALUES 
('max_upload_size', '104857600'), -- 100MB
('allowed_extensions', 'xlsx,xls,csv'),
('default_mode', 'smart'),
('default_language', 'en'),
('theme', 'dark'),
('timezone', 'Asia/Kuala_Lumpur');
