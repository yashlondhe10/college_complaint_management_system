<?php
session_start();
require_once 'config.php';

// Check if user is logged in and is admin
if (!is_logged_in() || !is_admin()) {
    redirect('index.php');
}

echo "<h2>Simple Reports Debug</h2>";

// Test basic query first
echo "<h3>Test 1: Basic Count Query</h3>";
$sql = "SELECT COUNT(*) as total FROM complaints";
$result = $conn->query($sql);
if ($result) {
    $row = $result->fetch_assoc();
    echo "<p>Total complaints: " . $row['total'] . "</p>";
} else {
    echo "<p style='color: red;'>Error: " . $conn->error . "</p>";
}

// Test status query
echo "<h3>Test 2: Status Query</h3>";
$sql = "SELECT 
            COUNT(*) as total,
            SUM(CASE WHEN status = 'Pending' THEN 1 ELSE 0 END) as pending,
            SUM(CASE WHEN status = 'In Progress' THEN 1 ELSE 0 END) as in_progress,
            SUM(CASE WHEN status = 'Resolved' THEN 1 ELSE 0 END) as resolved
        FROM complaints";
$result = $conn->query($sql);
if ($result) {
    $row = $result->fetch_assoc();
    echo "<p>Total: " . $row['total'] . "</p>";
    echo "<p>Pending: " . $row['pending'] . "</p>";
    echo "<p>In Progress: " . $row['in_progress'] . "</p>";
    echo "<p>Resolved: " . $row['resolved'] . "</p>";
} else {
    echo "<p style='color: red;'>Error: " . $conn->error . "</p>";
}

// Test priority query
echo "<h3>Test 3: Priority Query</h3>";
$sql = "SELECT 
            SUM(CASE WHEN priority = 'High' THEN 1 ELSE 0 END) as high_count,
            SUM(CASE WHEN priority = 'Medium' THEN 1 ELSE 0 END) as medium_count,
            SUM(CASE WHEN priority = 'Low' THEN 1 ELSE 0 END) as low_count
        FROM complaints";
$result = $conn->query($sql);
if ($result) {
    $row = $result->fetch_assoc();
    echo "<p>High: " . $row['high_count'] . "</p>";
    echo "<p>Medium: " . $row['medium_count'] . "</p>";
    echo "<p>Low: " . $row['low_count'] . "</p>";
} else {
    echo "<p style='color: red;'>Error: " . $conn->error . "</p>";
}

// Test the problematic query with date condition
echo "<h3>Test 4: Full Query with Date</h3>";
$start_date = date('Y-m-01');
$end_date = date('Y-m-d');
$sql = "SELECT 
            COUNT(*) as total,
            SUM(CASE WHEN status = 'Pending' THEN 1 ELSE 0 END) as pending,
            SUM(CASE WHEN status = 'In Progress' THEN 1 ELSE 0 END) as in_progress,
            SUM(CASE WHEN status = 'Resolved' THEN 1 ELSE 0 END) as resolved,
            SUM(CASE WHEN priority = 'High' THEN 1 ELSE 0 END) as high_priority_count,
            SUM(CASE WHEN priority = 'Medium' THEN 1 ELSE 0 END) as medium_priority,
            SUM(CASE WHEN priority = 'Low' THEN 1 ELSE 0 END) as low_priority
        FROM complaints 
        WHERE DATE(created_at) BETWEEN '$start_date' AND '$end_date'";
echo "<p>SQL: " . $sql . "</p>";
$result = $conn->query($sql);
if ($result) {
    $row = $result->fetch_assoc();
    echo "<p style='color: green;'>Query successful!</p>";
    echo "<pre>" . print_r($row, true) . "</pre>";
} else {
    echo "<p style='color: red;'>Error: " . $conn->error . "</p>";
}

echo "<p><a href='admin_dashboard.php'>Back to Dashboard</a></p>";
?>
