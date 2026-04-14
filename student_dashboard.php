<?php
session_start();
require_once 'config.php';

// Check if user is logged in and is a student
if (!is_logged_in() || is_admin()) {
    redirect('index.php');
}

// Handle complaint submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_complaint'])) {
    $category_id = clean_input($_POST['category_id']);
    $title = clean_input($_POST['title']);
    $description = clean_input($_POST['description']);
    $priority = clean_input($_POST['priority']);
    
    // Validation
    if (empty($category_id) || empty($title) || empty($description)) {
        $error = "All required fields must be filled!";
    } else {
        try {
            // Handle file upload
            $image_path = handle_file_upload('complaint_image');
            
            // Insert complaint
            $sql = "INSERT INTO complaints (student_id, category_id, title, description, image_path, priority) 
                    VALUES (?, ?, ?, ?, ?, ?)";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("iissss", $_SESSION['user_id'], $category_id, $title, $description, $image_path, $priority);
            
            if ($stmt->execute()) {
                $success = "Complaint submitted successfully!";
            } else {
                $error = "Failed to submit complaint. Please try again.";
            }
        } catch (Exception $e) {
            $error = $e->getMessage();
        }
    }
}

// Get user's complaints
$complaints_result = get_user_complaints($_SESSION['user_id']);

// Get categories for dropdown
$categories_result = $conn->query("SELECT * FROM categories ORDER BY name");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo APP_NAME; ?> - Student Dashboard</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <header>
        <div class="container">
            <div class="header-content">
                <div class="logo"><?php echo APP_NAME; ?></div>
                <nav>
                    <ul>
                        <li><a href="student_dashboard.php">Dashboard</a></li>
                        <li><a href="logout.php">Logout</a></li>
                    </ul>
                </nav>
            </div>
        </div>
    </header>

    <main>
        <div class="container">
            <div class="dashboard-header">
                <h1>Welcome, <?php echo $_SESSION['full_name']; ?>!</h1>
                <p>Submit and track your complaints here.</p>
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
                <!-- Complaint Submission Form -->
                <div class="complaint-form">
                    <h2>Submit New Complaint</h2>
                    <form method="POST" enctype="multipart/form-data" id="complaintForm">
                        <div class="form-group">
                            <label for="category_id">Category *</label>
                            <select id="category_id" name="category_id" required>
                                <option value="">Select Category</option>
                                <?php while ($category = $categories_result->fetch_assoc()): ?>
                                    <option value="<?php echo $category['id']; ?>">
                                        <?php echo $category['name']; ?>
                                    </option>
                                <?php endwhile; ?>
                            </select>
                        </div>

                        <div class="form-group">
                            <label for="title">Complaint Title *</label>
                            <input type="text" id="title" name="title" required maxlength="200">
                        </div>

                        <div class="form-group">
                            <label for="priority">Priority</label>
                            <select id="priority" name="priority">
                                <option value="Low">Low</option>
                                <option value="Medium" selected>Medium</option>
                                <option value="High">High</option>
                            </select>
                        </div>

                        <div class="form-group">
                            <label for="description">Description *</label>
                            <textarea id="description" name="description" rows="5" required></textarea>
                        </div>

                        <div class="form-group">
                            <label for="complaint_image">Upload Image (Optional)</label>
                            <div class="file-upload">
                                <input type="file" id="complaint_image" name="complaint_image" accept="image/*">
                                <p>Click to upload or drag and drop</p>
                                <small>Supported formats: JPG, PNG, GIF (Max 5MB)</small>
                            </div>
                        </div>

                        <button type="submit" name="submit_complaint" class="btn">Submit Complaint</button>
                    </form>
                </div>

                <!-- My Complaints -->
                <div class="table-container" style="margin-top: 2rem;">
                    <h2>My Complaints</h2>
                    <?php if ($complaints_result->num_rows > 0): ?>
                        <table>
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Title</th>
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
                                                View Details
                                            </button>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    <?php else: ?>
                        <p style="text-align: center; padding: 2rem;">No complaints submitted yet.</p>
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

    <footer>
        <div class="container">
            <p>&copy; 2024 <?php echo APP_NAME; ?>. All rights reserved.</p>
        </div>
    </footer>

    <script>
        // Form validation
        document.getElementById('complaintForm').addEventListener('submit', function(e) {
            const category = document.getElementById('category_id').value;
            const title = document.getElementById('title').value.trim();
            const description = document.getElementById('description').value.trim();
            
            if (!category) {
                e.preventDefault();
                alert('Please select a category');
                return;
            }
            
            if (!title) {
                e.preventDefault();
                alert('Please enter complaint title');
                return;
            }
            
            if (title.length < 5) {
                e.preventDefault();
                alert('Title must be at least 5 characters long');
                return;
            }
            
            if (!description) {
                e.preventDefault();
                alert('Please enter complaint description');
                return;
            }
            
            if (description.length < 20) {
                e.preventDefault();
                alert('Description must be at least 20 characters long');
                return;
            }
        });

        // File upload preview
        document.getElementById('complaint_image').addEventListener('change', function(e) {
            const file = e.target.files[0];
            const uploadDiv = this.parentElement;
            
            if (file) {
                // Check file size
                if (file.size > 5 * 1024 * 1024) {
                    alert('File size must be less than 5MB');
                    this.value = '';
                    return;
                }
                
                // Check file type
                if (!file.type.match('image.*')) {
                    alert('Only image files are allowed');
                    this.value = '';
                    return;
                }
                
                uploadDiv.querySelector('p').textContent = file.name;
                uploadDiv.style.borderColor = '#667eea';
            }
        });

        // Modal functionality
        const modal = document.getElementById('complaintModal');
        const closeBtn = document.getElementsByClassName('close')[0];

        closeBtn.onclick = function() {
            modal.style.display = 'none';
        }

        window.onclick = function(event) {
            if (event.target == modal) {
                modal.style.display = 'none';
            }
        }

        function viewComplaint(complaintId) {
            // Create AJAX request to get complaint details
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
    </script>
</body>
</html>
