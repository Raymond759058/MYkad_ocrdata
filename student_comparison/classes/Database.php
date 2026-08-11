<?php
namespace App;

use PDO;
use PDOException;

class Database {
    private static $instance = null;
    private $pdo;

    private function __construct() {
        try {
            $this->pdo = new PDO('sqlite:' . DB_PATH);
            $this->pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $this->pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
            $this->initializeSchema();
        } catch (PDOException $e) {
            die("Database connection failed: " . $e->getMessage());
        }
    }

    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    public function getConnection() {
        return $this->pdo;
    }

    private function initializeSchema() {
        $queries = [
            "CREATE TABLE IF NOT EXISTS comparisons (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                hash VARCHAR(64) NOT NULL,
                filename_a VARCHAR(255) NOT NULL,
                filename_b VARCHAR(255) NOT NULL,
                total_a INTEGER DEFAULT 0,
                total_b INTEGER DEFAULT 0,
                matched INTEGER DEFAULT 0,
                not_matched INTEGER DEFAULT 0,
                missing_a INTEGER DEFAULT 0,
                missing_b INTEGER DEFAULT 0,
                duplicates_a INTEGER DEFAULT 0,
                duplicates_b INTEGER DEFAULT 0,
                invalid_records INTEGER DEFAULT 0,
                modified_records INTEGER DEFAULT 0,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP
            )",
            "CREATE TABLE IF NOT EXISTS comparison_results (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                comparison_id INTEGER NOT NULL,
                row_no INTEGER,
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
            )",
            "CREATE TABLE IF NOT EXISTS settings (
                setting_key VARCHAR(50) PRIMARY KEY,
                setting_value VARCHAR(255)
            )",
            "INSERT OR IGNORE INTO settings (setting_key, setting_value) VALUES 
                ('max_upload_size', '104857600'),
                ('allowed_extensions', 'xlsx,xls,csv'),
                ('default_mode', 'smart'),
                ('default_language', 'en'),
                ('theme', 'dark'),
                ('timezone', 'Asia/Kuala_Lumpur')
            "
        ];

        foreach ($queries as $query) {
            $this->pdo->exec($query);
        }
    }
}
