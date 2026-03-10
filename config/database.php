<?php
/**
 * Database Configuration
 * 
 */

define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');          // XAMPP default: empty 
define('DB_NAME', 'library_system');
define('FINE_PER_DAY', 1.00);  // Fine in euros per overdue day
define('BORROW_DAYS', 14);      // Default borrow period in days
define('BASE_URL', 'http://localhost/Library');


function getDB() {
    static $conn = null;
    if ($conn === null) {
        $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
        if ($conn->connect_error) {
            die('<div style="background:#fee;padding:20px;border:2px solid red;font-family:sans-serif;">
                <h2>Database Connection Failed</h2>
                <p>' . htmlspecialchars($conn->connect_error) . '</p>
                <p>Please ensure MySQL is running in XAMPP/Laragon and the database is imported.</p>
            </div>');
        }
        $conn->set_charset('utf8mb4');
    }
    return $conn;
}
