<?php
$servername = "localhost";
$username = "root";
$password = "";

// Create connection
$conn = new mysqli($servername, $username, $password);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Create database
$sql = "CREATE DATABASE IF NOT EXISTS attendance_sys";
if ($conn->query($sql) === TRUE) {
    echo "Database created successfully or already exists.<br>";
} else {
    echo "Error creating database: " . $conn->error . "<br>";
}

// Select the database
$conn->select_db("attendance_sys");

// Create users table
$sql = "CREATE TABLE IF NOT EXISTS users (
    id INT(11) UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin', 'user') NOT NULL DEFAULT 'user',
    full_name VARCHAR(100) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)";

if ($conn->query($sql) === TRUE) {
    echo "Table 'users' created successfully.<br>";
} else {
    echo "Error creating table 'users': " . $conn->error . "<br>";
}

// Create attendance table
$sql = "CREATE TABLE IF NOT EXISTS attendance (
    id INT(11) UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT(11) UNSIGNED NOT NULL,
    record_date DATE NOT NULL,
    time_in DATETIME DEFAULT NULL,
    time_out DATETIME DEFAULT NULL,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    UNIQUE KEY user_date_unique (user_id, record_date)
)";

if ($conn->query($sql) === TRUE) {
    echo "Table 'attendance' created successfully.<br>";
} else {
    echo "Error creating table 'attendance': " . $conn->error . "<br>";
}

// Insert default admin if not exists
$admin_username = 'admin';
$admin_password = password_hash('admin123', PASSWORD_BCRYPT);
$admin_fullname = 'System Administrator';

$check_admin = "SELECT * FROM users WHERE username='admin'";
$result = $conn->query($check_admin);
if ($result->num_rows == 0) {
    $sql = "INSERT INTO users (username, password, role, full_name) VALUES ('$admin_username', '$admin_password', 'admin', '$admin_fullname')";
    if ($conn->query($sql) === TRUE) {
        echo "Default admin created successfully (username: admin, password: admin123).<br>";
    } else {
        echo "Error creating admin: " . $conn->error . "<br>";
    }
} else {
    echo "Admin user already exists.<br>";
}

$conn->close();
echo "<br><a href='index.php'>Go to Login</a>";
?>
