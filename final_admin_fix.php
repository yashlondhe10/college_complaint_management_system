<?php
require_once 'config.php';

echo "<h2>Final Admin Password Fix</h2>";

// Delete any existing admin users
$delete_sql = "DELETE FROM users WHERE username = 'admin'";
$conn->query($delete_sql);

// Create admin user with plain text password
$username = 'admin';
$email = 'admin@college.edu';
$password = 'admin123'; // Plain text
$full_name = 'System Administrator';
$user_type = 'admin';

$sql = "INSERT INTO users (username, email, password, full_name, user_type) 
        VALUES (?, ?, ?, ?, ?)";
$stmt = $conn->prepare($sql);
$stmt->bind_param("sssss", $username, $email, $password, $full_name, $user_type);

if ($stmt->execute()) {
    echo "<p style='color: green;'>Admin user created with plain text password!</p>";
    echo "<p>Username: admin</p>";
    echo "<p>Password: admin123</p>";
    echo "<p><a href='index.php'>Go to Login Page</a></p>";
} else {
    echo "<p style='color: red;'>Error: " . $conn->error . "</p>";
}
?>
