<?php
require_once 'config.php';

echo "<h2>Reset Admin Password</h2>";

// First, delete any existing admin users
$delete_sql = "DELETE FROM users WHERE username = 'admin'";
$conn->query($delete_sql);

// Create new admin user with simple password hash
$username = 'admin';
$email = 'admin@college.edu';
$password = 'admin123';
$full_name = 'System Administrator';
$user_type = 'admin';

// Use a simple hash that we know works
$hashed_password = '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi';

$sql = "INSERT INTO users (username, email, password, full_name, user_type) 
        VALUES (?, ?, ?, ?, ?)";
$stmt = $conn->prepare($sql);
$stmt->bind_param("sssss", $username, $email, $hashed_password, $full_name, $user_type);

if ($stmt->execute()) {
    echo "<p style='color: green;'>Admin user created successfully!</p>";
    echo "<p>Username: admin</p>";
    echo "<p>Password: admin123</p>";
    
    // Test the login
    echo "<h3>Testing Login</h3>";
    $test_sql = "SELECT * FROM users WHERE username = ?";
    $test_stmt = $conn->prepare($test_sql);
    $test_stmt->bind_param("s", $username);
    $test_stmt->execute();
    $test_result = $test_stmt->get_result();
    
    if ($test_result->num_rows === 1) {
        $user = $test_result->fetch_assoc();
        if (password_verify($password, $user['password'])) {
            echo "<p style='color: green;'>Password verification: SUCCESS</p>";
        } else {
            echo "<p style='color: red;'>Password verification: FAILED</p>";
        }
    }
    
    echo "<p><a href='index.php'>Go to Login Page</a></p>";
} else {
    echo "<p style='color: red;'>Error creating admin user: " . $conn->error . "</p>";
}
?>
