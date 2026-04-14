<?php
// Database Configuration
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'college_complaint_system');

// Create database connection
$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Session configuration
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Application settings
define('APP_NAME', 'Smart College Complaint Management System');
define('UPLOAD_DIR', 'uploads/');
define('MAX_FILE_SIZE', 5 * 1024 * 1024); // 5MB

// Allowed file types for upload
define('ALLOWED_FILE_TYPES', ['jpg', 'jpeg', 'png', 'gif']);

// Error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Helper functions
function clean_input($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data);
    return $data;
}

function is_logged_in() {
    return isset($_SESSION['user_id']);
}

function is_admin() {
    return isset($_SESSION['user_type']) && $_SESSION['user_type'] === 'admin';
}

function redirect($url) {
    header("Location: $url");
    exit();
}

function get_user_complaints($user_id) {
    global $conn;
    $sql = "SELECT c.*, cat.name as category_name, d.name as department_name 
            FROM complaints c 
            LEFT JOIN categories cat ON c.category_id = cat.id 
            LEFT JOIN departments d ON c.department_id = d.id 
            WHERE c.student_id = ? 
            ORDER BY c.created_at DESC";
    
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    return $stmt->get_result();
}

function get_all_complaints() {
    global $conn;
    $sql = "SELECT c.*, u.full_name as student_name, u.roll_number, 
            cat.name as category_name, d.name as department_name 
            FROM complaints c 
            LEFT JOIN users u ON c.student_id = u.id 
            LEFT JOIN categories cat ON c.category_id = cat.id 
            LEFT JOIN departments d ON c.department_id = d.id 
            ORDER BY c.created_at DESC";
    
    return $conn->query($sql);
}

function get_complaint_stats() {
    global $conn;
    $stats = [];
    
    $sql = "SELECT status, COUNT(*) as count FROM complaints GROUP BY status";
    $result = $conn->query($sql);
    while ($row = $result->fetch_assoc()) {
        $stats['status'][$row['status']] = $row['count'];
    }
    
    $sql = "SELECT cat.name, COUNT(*) as count 
            FROM complaints c 
            LEFT JOIN categories cat ON c.category_id = cat.id 
            GROUP BY c.category_id";
    $result = $conn->query($sql);
    while ($row = $result->fetch_assoc()) {
        $stats['category'][$row['name']] = $row['count'];
    }
    
    $stats['total'] = array_sum($stats['status'] ?? []);
    
    return $stats;
}

function handle_file_upload($file_input_name, $upload_dir = UPLOAD_DIR) {
    if (!isset($_FILES[$file_input_name]) || $_FILES[$file_input_name]['error'] !== UPLOAD_ERR_OK) {
        return null;
    }
    
    $file = $_FILES[$file_input_name];
    $file_size = $file['size'];
    $file_tmp = $file['tmp_name'];
    $file_type = pathinfo($file['name'], PATHINFO_EXTENSION);
    
    // Validate file
    if ($file_size > MAX_FILE_SIZE) {
        throw new Exception("File size must be less than 5MB");
    }
    
    if (!in_array(strtolower($file_type), ALLOWED_FILE_TYPES)) {
        throw new Exception("Only JPG, JPEG, PNG & GIF files are allowed");
    }
    
    // Generate unique filename
    $new_filename = uniqid() . '.' . $file_type;
    $upload_path = $upload_dir . $new_filename;
    
    // Create upload directory if it doesn't exist
    if (!file_exists($upload_dir)) {
        mkdir($upload_dir, 0777, true);
    }
    
    // Move file
    if (!move_uploaded_file($file_tmp, $upload_path)) {
        throw new Exception("Failed to upload file");
    }
    
    return $upload_path;
}
?>
