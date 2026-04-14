<?php
session_start();
require_once 'config.php';

// Check if user is logged in
if (!is_logged_in()) {
    redirect('index.php');
}

// Get complaint ID
$complaint_id = clean_input($_GET['id']);

// Verify complaint belongs to current user (for students) or get all complaints (for admin)
if (is_admin()) {
    $sql = "SELECT c.*, u.full_name as student_name, u.roll_number, u.email, u.phone_number,
            cat.name as category_name, d.name as department_name 
            FROM complaints c 
            LEFT JOIN users u ON c.student_id = u.id 
            LEFT JOIN categories cat ON c.category_id = cat.id 
            LEFT JOIN departments d ON c.department_id = d.id 
            WHERE c.id = ?";
} else {
    $sql = "SELECT c.*, cat.name as category_name, d.name as department_name 
            FROM complaints c 
            LEFT JOIN categories cat ON c.category_id = cat.id 
            LEFT JOIN departments d ON c.department_id = d.id 
            WHERE c.id = ? AND c.student_id = ?";
}

$stmt = $conn->prepare($sql);
if (is_admin()) {
    $stmt->bind_param("i", $complaint_id);
} else {
    $stmt->bind_param("ii", $complaint_id, $_SESSION['user_id']);
}
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    echo "<p>Complaint not found.</p>";
    exit;
}

$complaint = $result->fetch_assoc();
?>

<div style="padding: 1rem;">
    <h2>Complaint Details</h2>
    
    <div style="margin-bottom: 1rem;">
        <strong>Complaint ID:</strong> #<?php echo $complaint['id']; ?>
    </div>
    
    <div style="margin-bottom: 1rem;">
        <strong>Title:</strong> <?php echo htmlspecialchars($complaint['title']); ?>
    </div>
    
    <div style="margin-bottom: 1rem;">
        <strong>Category:</strong> <?php echo htmlspecialchars($complaint['category_name']); ?>
    </div>
    
    <div style="margin-bottom: 1rem;">
        <strong>Priority:</strong> 
        <span class="status-badge priority-<?php echo strtolower($complaint['priority']); ?>">
            <?php echo $complaint['priority']; ?>
        </span>
    </div>
    
    <div style="margin-bottom: 1rem;">
        <strong>Status:</strong> 
        <span class="status-badge status-<?php echo strtolower(str_replace(' ', '-', $complaint['status'])); ?>">
            <?php echo $complaint['status']; ?>
        </span>
    </div>
    
    <div style="margin-bottom: 1rem;">
        <strong>Description:</strong><br>
        <?php echo nl2br(htmlspecialchars($complaint['description'])); ?>
    </div>
    
    <?php if ($complaint['image_path']): ?>
        <div style="margin-bottom: 1rem;">
            <strong>Attached Image:</strong><br>
            <img src="<?php echo $complaint['image_path']; ?>" alt="Complaint Image" 
                 style="max-width: 100%; height: auto; border-radius: 5px; margin-top: 0.5rem;">
        </div>
    <?php endif; ?>
    
    <?php if ($complaint['department_name']): ?>
        <div style="margin-bottom: 1rem;">
            <strong>Assigned Department:</strong> <?php echo htmlspecialchars($complaint['department_name']); ?>
        </div>
    <?php endif; ?>
    
    <?php if ($complaint['assigned_to']): ?>
        <div style="margin-bottom: 1rem;">
            <strong>Assigned To:</strong> <?php echo htmlspecialchars($complaint['assigned_to']); ?>
        </div>
    <?php endif; ?>
    
    <?php if ($complaint['admin_notes']): ?>
        <div style="margin-bottom: 1rem;">
            <strong>Admin Notes:</strong><br>
            <?php echo nl2br(htmlspecialchars($complaint['admin_notes'])); ?>
        </div>
    <?php endif; ?>
    
    <div style="margin-bottom: 1rem;">
        <strong>Submitted:</strong> <?php echo date('M d, Y h:i A', strtotime($complaint['created_at'])); ?>
    </div>
    
    <?php if ($complaint['updated_at'] !== $complaint['created_at']): ?>
        <div style="margin-bottom: 1rem;">
            <strong>Last Updated:</strong> <?php echo date('M d, Y h:i A', strtotime($complaint['updated_at'])); ?>
        </div>
    <?php endif; ?>
    
    <?php if (is_admin()): ?>
        <div style="margin-bottom: 1rem;">
            <strong>Submitted By:</strong> <?php echo htmlspecialchars($complaint['student_name']); ?>
        </div>
        
        <div style="margin-bottom: 1rem;">
            <strong>Roll Number:</strong> <?php echo htmlspecialchars($complaint['roll_number']); ?>
        </div>
        
        <div style="margin-bottom: 1rem;">
            <strong>Email:</strong> <?php echo htmlspecialchars($complaint['email']); ?>
        </div>
        
        <div style="margin-bottom: 1rem;">
            <strong>Phone:</strong> <?php echo htmlspecialchars($complaint['phone_number']); ?>
        </div>
    <?php endif; ?>
    
    <!-- Complaint Updates History -->
    <?php
    $update_sql = "SELECT cu.*, u.full_name as updated_by_name 
                   FROM complaint_updates cu 
                   LEFT JOIN users u ON cu.updated_by = u.id 
                   WHERE cu.complaint_id = ? 
                   ORDER BY cu.created_at DESC";
    $update_stmt = $conn->prepare($update_sql);
    $update_stmt->bind_param("i", $complaint_id);
    $update_stmt->execute();
    $updates_result = $update_stmt->get_result();
    
    if ($updates_result->num_rows > 0):
    ?>
        <div style="margin-top: 2rem;">
            <h3>Status Updates</h3>
            <?php while ($update = $updates_result->fetch_assoc()): ?>
                <div style="border-left: 3px solid #667eea; padding-left: 1rem; margin-bottom: 1rem;">
                    <div style="font-weight: 600;">
                        Status changed from <?php echo htmlspecialchars($update['old_status'] ?: 'New'); ?> 
                        to <?php echo htmlspecialchars($update['new_status']); ?>
                    </div>
                    <div style="color: #666; font-size: 0.875rem;">
                        By <?php echo htmlspecialchars($update['updated_by_name']); ?> 
                        on <?php echo date('M d, Y h:i A', strtotime($update['created_at'])); ?>
                    </div>
                    <?php if ($update['notes']): ?>
                        <div style="margin-top: 0.5rem;">
                            <?php echo nl2br(htmlspecialchars($update['notes'])); ?>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endwhile; ?>
        </div>
    <?php endif; ?>
</div>
