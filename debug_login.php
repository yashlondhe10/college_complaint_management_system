<?php
// Debug script to check admin login issue
require_once 'config.php';

echo "<h2>Database Connection Test</h2>";
if ($conn->connect_error) {
    echo "<p style='color: red;'>Database connection failed: " . $conn->connect_error . "</p>";
} else {
    echo "<p style='color: green;'>Database connection successful!</p>";
}

echo "<h2>Admin User Check</h2>";
$sql = "SELECT * FROM users WHERE user_type = 'admin'";
$result = $conn->query($sql);

if ($result->num_rows > 0) {
    echo "<p style='color: green;'>Found " . $result->num_rows . " admin user(s)</p>";
    while ($user = $result->fetch_assoc()) {
        echo "<p>Username: " . $user['username'] . "</p>";
        echo "<p>Email: " . $user['email'] . "</p>";
        echo "<p>Password Hash: " . substr($user['password'], 0, 20) . "...</p>";
        
        // Test password verification
        $test_password = 'admin123';
        if (password_verify($test_password, $user['password'])) {
            echo "<p style='color: green;'>Password verification: SUCCESS</p>";
        } else {
            echo "<p style='color: red;'>Password verification: FAILED</p>";
            
            // Create new hash for admin123
            $new_hash = password_hash('admin123', PASSWORD_DEFAULT);
            echo "<p>New hash for 'admin123': " . $new_hash . "</p>";
            
            // Update the password
            $update_sql = "UPDATE users SET password = ? WHERE id = ?";
            $update_stmt = $conn->prepare($update_sql);
            $update_stmt->bind_param("si", $new_hash, $user['id']);
            if ($update_stmt->execute()) {
                echo "<p style='color: green;'>Password updated successfully!</p>";
            }
        }
        echo "<hr>";
    }
} else {
    echo "<p style='color: red;'>No admin users found!</p>";
    
    // Create admin user
    $username = 'admin';
    $email = 'admin@college.edu';
    $password = 'admin123';
    $full_name = 'System Administrator';
    $user_type = 'admin';
    $hashed_password = password_hash($password, PASSWORD_DEFAULT);
    
    $sql = "INSERT INTO users (username, email, password, full_name, user_type) 
            VALUES (?, ?, ?, ?, ?)";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("sssss", $username, $email, $hashed_password, $full_name, $user_type);
    
    if ($stmt->execute()) {
        echo "<p style='color: green;'>Admin user created successfully!</p>";
    } else {
        echo "<p style='color: red;'>Error creating admin user: " . $conn->error . "</p>";
    }
}

echo "<h2>Test Login Process</h2>";
$test_username = 'admin';
$test_password = 'admin123';

$sql = "SELECT * FROM users WHERE username = ? OR email = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("ss", $test_username, $test_username);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 1) {
    $user = $result->fetch_assoc();
    echo "<p>User found: " . $user['username'] . "</p>";
    
    if (password_verify($test_password, $user['password'])) {
        echo "<p style='color: green;'>Login test: SUCCESS</p>";
    } else {
        echo "<p style='color: red;'>Login test: FAILED - Password mismatch</p>";
    }
} else {
    echo "<p style='color: red;'>Login test: FAILED - User not found</p>";
}

echo "<p><a href='index.php'>Go to Login Page</a></p>";
?>
