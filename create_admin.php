<?php
require_once 'config.php';

// Create admin user with password 'admin123'
$username = 'admin';
$email = 'admin@college.edu';
$password = 'admin123';
$full_name = 'System Administrator';
$user_type = 'admin';

// Hash the password
$hashed_password = password_hash($password, PASSWORD_DEFAULT);

// Check if admin already exists
$sql = "SELECT id FROM users WHERE username = ? OR email = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("ss", $username, $email);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    echo "Admin user already exists!";
} else {
    // Insert admin user
    $sql = "INSERT INTO users (username, email, password, full_name, user_type) 
            VALUES (?, ?, ?, ?, ?)";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("sssss", $username, $email, $hashed_password, $full_name, $user_type);
    
    if ($stmt->execute()) {
        echo "Admin user created successfully!<br>";
        echo "Username: admin<br>";
        echo "Password: admin123<br>";
        echo "<a href='index.php'>Go to Login</a>";
    } else {
        echo "Error creating admin user: " . $conn->error;
    }
}
?>
