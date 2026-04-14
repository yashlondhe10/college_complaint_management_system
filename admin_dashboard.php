<?php
session_start();
require_once 'config.php';

// Check if user is logged in and is admin
if (!is_logged_in() || !is_admin()) {
    redirect('index.php');
}

// Handle complaint status update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_complaint'])) {
    $complaint_id = clean_input($_POST['complaint_id']);
    $status = clean_input($_POST['status']);
    $department_id = clean_input($_POST['department_id']);
    $assigned_to = clean_input($_POST['assigned_to']);
    $admin_notes = clean_input($_POST['admin_notes']);
    
    // Get current status for tracking
    $current_sql = "SELECT status FROM complaints WHERE id = ?";
    $current_stmt = $conn->prepare($current_sql);
    $current_stmt->bind_param("i", $complaint_id);
    $current_stmt->execute();
    $current_result = $current_stmt->get_result();
    $current_complaint = $current_result->fetch_assoc();
    
    // Update complaint
    $sql = "UPDATE complaints SET status = ?, department_id = ?, assigned_to = ?, admin_notes = ? 
            WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("sisis", $status, $department_id, $assigned_to, $admin_notes, $complaint_id);
    
    if ($stmt->execute()) {
        // Add update record
        if ($current_complaint['status'] !== $status) {
            $update_sql = "INSERT INTO complaint_updates (complaint_id, updated_by, old_status, new_status, notes) 
                          VALUES (?, ?, ?, ?, ?)";
            $update_stmt = $conn->prepare($update_sql);
            $update_stmt->bind_param("iisss", $complaint_id, $_SESSION['user_id'], 
                                    $current_complaint['status'], $status, $admin_notes);
            $update_stmt->execute();
        }
        
        $success = "Complaint updated successfully!";
    } else {
        $error = "Failed to update complaint. Please try again.";
    }
}

// Get filter parameters
$category_filter = clean_input($_GET['category'] ?? '');
$status_filter = clean_input($_GET['status'] ?? '');
$priority_filter = clean_input($_GET['priority'] ?? '');

// Build query with filters
$where_conditions = [];
$params = [];
$types = "";

if ($category_filter) {
    $where_conditions[] = "c.category_id = ?";
    $params[] = $category_filter;
    $types .= "i";
}

if ($status_filter) {
    $where_conditions[] = "c.status = ?";
    $params[] = $status_filter;
    $types .= "s";
}

if ($priority_filter) {
    $where_conditions[] = "c.priority = ?";
    $params[] = $priority_filter;
    $types .= "s";
}

$where_clause = !empty($where_conditions) ? "WHERE " . implode(" AND ", $where_conditions) : "";

// Get complaints with filters
$sql = "SELECT c.*, u.full_name as student_name, u.roll_number, u.email, u.phone_number,
        cat.name as category_name, d.name as department_name 
        FROM complaints c 
        LEFT JOIN users u ON c.student_id = u.id 
        LEFT JOIN categories cat ON c.category_id = cat.id 
        LEFT JOIN departments d ON c.department_id = d.id 
        $where_clause
        ORDER BY c.created_at DESC";

if (!empty($params)) {
    $stmt = $conn->prepare($sql);
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $complaints_result = $stmt->get_result();
} else {
    $complaints_result = $conn->query($sql);
}

// Get statistics
$stats = get_complaint_stats();

// Get categories and departments for filters and forms
$categories_result = $conn->query("SELECT * FROM categories ORDER BY name");
$departments_result = $conn->query("SELECT * FROM departments ORDER BY name");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo APP_NAME; ?> - Admin Dashboard</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <header>
        <div class="container">
            <div class="header-content">
                <div class="logo"><?php echo APP_NAME; ?></div>
                <nav>
                    <ul>
                        <li><a href="admin_dashboard.php">Dashboard</a></li>
                        <li><a href="reports.php">Reports</a></li>
                        <li><a href="logout.php">Logout</a></li>
                    </ul>
                </nav>
            </div>
        </div>
    </header>

    <main>
        <div class="container">
            <div class="dashboard-header">
                <h1>Admin Dashboard</h1>
                <p>Manage and track all student complaints</p>
            </div>

            <?php if (isset($error)): ?>
                <div class="alert alert-error">
                    <?php echo $error; ?>
                </div>
            <?php endif; ?>

            <?php if (isset($success)): ?>
                <div class="alert alert-success">
                    <?php echo $success; ?>
                </div>
            <?php endif; ?>

            <div class="dashboard">
                <!-- Statistics Cards -->
                <div class="stats-grid">
                    <div class="stat-card">
                        <div class="stat-number"><?php echo $stats['total']; ?></div>
                        <div class="stat-label">Total Complaints</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-number"><?php echo $stats['status']['Pending'] ?? 0; ?></div>
                        <div class="stat-label">Pending</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-number"><?php echo $stats['status']['In Progress'] ?? 0; ?></div>
                        <div class="stat-label">In Progress</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-number"><?php echo $stats['status']['Resolved'] ?? 0; ?></div>
                        <div class="stat-label">Resolved</div>
                    </div>
                </div>

                <!-- Filters -->
                <div class="filter-section">
                    <h3>Filter Complaints</h3>
                    <form method="GET" class="filter-group">
                        <div class="form-group">
                            <label for="category">Category</label>
                            <select id="category" name="category">
                                <option value="">All Categories</option>
                                <?php while ($category = $categories_result->fetch_assoc()): ?>
                                    <option value="<?php echo $category['id']; ?>" 
                                            <?php echo $category_filter == $category['id'] ? 'selected' : ''; ?>>
                                        <?php echo $category['name']; ?>
                                    </option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label for="status">Status</label>
                            <select id="status" name="status">
                                <option value="">All Status</option>
                                <option value="Pending" <?php echo $status_filter == 'Pending' ? 'selected' : ''; ?>>Pending</option>
                                <option value="In Progress" <?php echo $status_filter == 'In Progress' ? 'selected' : ''; ?>>In Progress</option>
                                <option value="Resolved" <?php echo $status_filter == 'Resolved' ? 'selected' : ''; ?>>Resolved</option>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label for="priority">Priority</label>
                            <select id="priority" name="priority">
                                <option value="">All Priority</option>
                                <option value="High" <?php echo $priority_filter == 'High' ? 'selected' : ''; ?>>High</option>
                                <option value="Medium" <?php echo $priority_filter == 'Medium' ? 'selected' : ''; ?>>Medium</option>
                                <option value="Low" <?php echo $priority_filter == 'Low' ? 'selected' : ''; ?>>Low</option>
                            </select>
                        </div>
                        
                        <button type="submit" class="btn">Apply Filters</button>
                        <a href="admin_dashboard.php" class="btn btn-secondary">Clear</a>
                    </form>
                </div>

                <!-- Complaints Table -->
                <div class="table-container">
                    <h2>All Complaints</h2>
                    <?php if ($complaints_result->num_rows > 0): ?>
                        <table>
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Title</th>
                                    <th>Student</th>
                                    <th>Category</th>
                                    <th>Priority</th>
                                    <th>Status</th>
                                    <th>Date</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while ($complaint = $complaints_result->fetch_assoc()): ?>
                                    <tr>
                                        <td>#<?php echo $complaint['id']; ?></td>
                                        <td><?php echo htmlspecialchars($complaint['title']); ?></td>
                                        <td><?php echo htmlspecialchars($complaint['student_name']); ?></td>
                                        <td><?php echo htmlspecialchars($complaint['category_name']); ?></td>
                                        <td>
                                            <span class="status-badge priority-<?php echo strtolower($complaint['priority']); ?>">
                                                <?php echo $complaint['priority']; ?>
                                            </span>
                                        </td>
                                        <td>
                                            <span class="status-badge status-<?php echo strtolower(str_replace(' ', '-', $complaint['status'])); ?>">
                                                <?php echo $complaint['status']; ?>
                                            </span>
                                        </td>
                                        <td><?php echo date('M d, Y', strtotime($complaint['created_at'])); ?></td>
                                        <td>
                                            <button class="btn btn-secondary" onclick="viewComplaint(<?php echo $complaint['id']; ?>)">
                                                View
                                            </button>
                                            <button class="btn btn-warning" onclick="editComplaint(<?php echo $complaint['id']; ?>)">
                                                Edit
                                            </button>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    <?php else: ?>
                        <p style="text-align: center; padding: 2rem;">No complaints found matching the selected filters.</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </main>

    <!-- Complaint Details Modal -->
    <div id="complaintModal" class="modal">
        <div class="modal-content">
            <span class="close">&times;</span>
            <div id="modalContent"></div>
        </div>
    </div>

    <!-- Edit Complaint Modal -->
    <div id="editModal" class="modal">
        <div class="modal-content">
            <span class="close-edit">&times;</span>
            <h2>Edit Complaint</h2>
            <form id="editForm" method="POST">
                <input type="hidden" id="edit_complaint_id" name="complaint_id">
                
                <div class="form-group">
                    <label for="edit_status">Status</label>
                    <select id="edit_status" name="status" required>
                        <option value="Pending">Pending</option>
                        <option value="In Progress">In Progress</option>
                        <option value="Resolved">Resolved</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="edit_department">Assign Department</label>
                    <select id="edit_department" name="department_id">
                        <option value="">Select Department</option>
                        <?php 
                        $departments_result->data_seek(0);
                        while ($department = $departments_result->fetch_assoc()): 
                        ?>
                            <option value="<?php echo $department['id']; ?>">
                                <?php echo $department['name']; ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="edit_assigned_to">Assigned To</label>
                    <input type="text" id="edit_assigned_to" name="assigned_to" placeholder="Staff member name">
                </div>
                
                <div class="form-group">
                    <label for="edit_admin_notes">Admin Notes</label>
                    <textarea id="edit_admin_notes" name="admin_notes" rows="4"></textarea>
                </div>
                
                <button type="submit" name="update_complaint" class="btn">Update Complaint</button>
            </form>
        </div>
    </div>

    <footer>
        <div class="container">
            <p>&copy; 2024 <?php echo APP_NAME; ?>. All rights reserved.</p>
        </div>
    </footer>

    <script>
        // Modal functionality
        const modal = document.getElementById('complaintModal');
        const editModal = document.getElementById('editModal');
        const closeBtn = document.getElementsByClassName('close')[0];
        const closeEditBtn = document.getElementsByClassName('close-edit')[0];

        closeBtn.onclick = function() {
            modal.style.display = 'none';
        }

        closeEditBtn.onclick = function() {
            editModal.style.display = 'none';
        }

        window.onclick = function(event) {
            if (event.target == modal) {
                modal.style.display = 'none';
            }
            if (event.target == editModal) {
                editModal.style.display = 'none';
            }
        }

        function viewComplaint(complaintId) {
            const xhr = new XMLHttpRequest();
            xhr.open('GET', 'get_complaint_details.php?id=' + complaintId, true);
            xhr.onload = function() {
                if (this.status === 200) {
                    document.getElementById('modalContent').innerHTML = this.responseText;
                    modal.style.display = 'block';
                }
            };
            xhr.send();
        }

        function editComplaint(complaintId) {
            // Get current complaint data
            const xhr = new XMLHttpRequest();
            xhr.open('GET', 'get_complaint_details.php?id=' + complaintId, true);
            xhr.onload = function() {
                if (this.status === 200) {
                    // Parse the response to get current values
                    const parser = new DOMParser();
                    const doc = parser.parseFromString(this.responseText, 'text/html');
                    
                    // Set form values
                    document.getElementById('edit_complaint_id').value = complaintId;
                    
                    // Extract current values from the details
                    const statusElement = doc.querySelector('.status-badge[class*="status-"]');
                    if (statusElement) {
                        const currentStatus = statusElement.textContent.trim();
                        document.getElementById('edit_status').value = currentStatus;
                    }
                    
                    editModal.style.display = 'block';
                }
            };
            xhr.send();
        }

        // Form validation for edit form
        document.getElementById('editForm').addEventListener('submit', function(e) {
            const status = document.getElementById('edit_status').value;
            
            if (!status) {
                e.preventDefault();
                alert('Please select a status');
                return;
            }
        });
    </script>
</body>
</html>
