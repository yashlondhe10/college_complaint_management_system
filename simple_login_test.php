<?php
// Simple login test without complex validation
require_once 'config.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = $_POST['username'];
    $password = $_POST['password'];
    
    // Simple direct query for testing
    $sql = "SELECT * FROM users WHERE username = 'admin'";
    $result = $conn->query($sql);
    
    if ($result->num_rows === 1) {
        $user = $result->fetch_assoc();
        
        // Test password
        if ($password === 'admin123') {
            // Set session
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['full_name'] = $user['full_name'];
            $_SESSION['user_type'] = $user['user_type'];
            
            echo "<p style='color: green;'>Login successful!</p>";
            echo "<p>Redirecting to admin dashboard...</p>";
            echo "<script>setTimeout(() => window.location.href='admin_dashboard.php', 2000);</script>";
        } else {
            echo "<p style='color: red;'>Wrong password!</p>";
        }
    } else {
        echo "<p style='color: red;'>Admin user not found!</p>";
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Simple Login Test</title>
    <style>
        body { font-family: Arial; padding: 20px; }
        .form-group { margin: 10px 0; }
        input { padding: 5px; }
        button { padding: 10px 20px; background: #667eea; color: white; border: none; cursor: pointer; }
    </style>
</head>
<body>
    <h2>Simple Admin Login Test</h2>
    
    <form method="POST">
        <div class="form-group">
            <label>Username:</label>
            <input type="text" name="username" value="admin" readonly>
        </div>
        <div class="form-group">
            <label>Password:</label>
            <input type="password" name="password" placeholder="Enter admin123">
        </div>
        <button type="submit">Login</button>
    </form>
    
    <p><a href="index.php">Back to Main Login</a></p>
    <p><a href="reset_admin.php">Reset Admin User</a></p>
</body>
</html>
