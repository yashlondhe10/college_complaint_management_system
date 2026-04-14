<?php
require_once 'config.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo APP_NAME; ?> - About</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <header>
        <div class="container">
            <div class="header-content">
                <div class="logo"><?php echo APP_NAME; ?></div>
                <nav>
                    <ul>
                        <li><a href="index.php">Home</a></li>
                        <li><a href="register.php">Register</a></li>
                        <li><a href="about.php">About</a></li>
                    </ul>
                </nav>
            </div>
        </div>
    </header>

    <main>
        <div class="container">
            <div class="dashboard-header">
                <h1>About Smart College Complaint Management System</h1>
                <p>A comprehensive solution for managing student complaints efficiently</p>
            </div>

            <div class="dashboard">
                <div class="complaint-form">
                    <h2>System Overview</h2>
                    <p>The Smart College Complaint Management System is a web-based application designed to streamline the process of submitting, tracking, and resolving student complaints in educational institutions. This system provides an efficient platform for students to voice their concerns and for administrators to manage and resolve issues promptly.</p>
                    
                    <h3>Key Features</h3>
                    <ul style="line-height: 2; margin-left: 2rem;">
                        <li><strong>Student Registration & Login:</strong> Secure authentication system for students</li>
                        <li><strong>Complaint Submission:</strong> Easy-to-use form with category selection and image upload</li>
                        <li><strong>Status Tracking:</strong> Real-time tracking of complaint status (Pending, In Progress, Resolved)</li>
                        <li><strong>Admin Dashboard:</strong> Comprehensive management interface for administrators</li>
                        <li><strong>Department Assignment:</strong> Assign complaints to specific departments for resolution</li>
                        <li><strong>Advanced Filtering:</strong> Filter complaints by category, status, and priority</li>
                        <li><strong>Reporting & Analytics:</strong> Generate detailed reports and insights</li>
                        <li><strong>Responsive Design:</strong> Works seamlessly on desktop, tablet, and mobile devices</li>
                    </ul>

                    <h3>Complaint Categories</h3>
                    <p>The system supports the following complaint categories:</p>
                    <ul style="line-height: 2; margin-left: 2rem;">
                        <li><strong>Water:</strong> Issues related to water supply, plumbing, and water facilities</li>
                        <li><strong>Electricity:</strong> Power supply issues, electrical problems, lighting</li>
                        <li><strong>Wifi:</strong> Internet connectivity, WiFi issues, network problems</li>
                        <li><strong>Classroom:</strong> Classroom maintenance, furniture, equipment issues</li>
                        <li><strong>Hostel:</strong> Hostel facilities, room maintenance, hostel services</li>
                        <li><strong>Library:</strong> Library facilities, book issues, study area problems</li>
                    </ul>

                    <h3>System Architecture</h3>
                    <p>This application is built using modern web technologies:</p>
                    <ul style="line-height: 2; margin-left: 2rem;">
                        <li><strong>Frontend:</strong> HTML5, CSS3, JavaScript</li>
                        <li><strong>Backend:</strong> PHP with MySQL database</li>
                        <li><strong>Database:</strong> MySQL with well-structured relational schema</li>
                        <li><strong>Security:</strong> Password hashing, session management, input validation</li>
                        <li><strong>File Upload:</strong> Secure image upload with validation</li>
                    </ul>

                    <h3>Target Users</h3>
                    <ul style="line-height: 2; margin-left: 2rem;">
                        <li><strong>Students:</strong> Submit and track their complaints</li>
                        <li><strong>Administrators:</strong> Manage complaints, assign to departments, generate reports</li>
                        <li><strong>Department Staff:</strong> View assigned complaints and update status</li>
                    </ul>

                    <h3>Benefits</h3>
                    <ul style="line-height: 2; margin-left: 2rem;">
                        <li>Improved transparency in complaint handling</li>
                        <li>Faster resolution times through proper tracking</li>
                        <li>Reduced paperwork and manual processes</li>
                        <li>Better communication between students and administration</li>
                        <li>Data-driven insights for improving college facilities</li>
                        <li>Centralized record-keeping for audit purposes</li>
                    </ul>

                    <h3>Technical Requirements</h3>
                    <ul style="line-height: 2; margin-left: 2rem;">
                        <li><strong>Web Server:</strong> Apache (XAMPP/WAMP recommended)</li>
                        <li><strong>PHP Version:</strong> PHP 7.4 or higher</li>
                        <li><strong>Database:</strong> MySQL 5.7 or higher</li>
                        <li><strong>Browser:</strong> Modern web browser (Chrome, Firefox, Safari, Edge)</li>
                    </ul>

                    <h3>Installation Instructions</h3>
                    <ol style="line-height: 2; margin-left: 2rem;">
                        <li>Install XAMPP/WAMP on your system</li>
                        <li>Copy the project files to htdocs (XAMPP) or www (WAMP) folder</li>
                        <li>Import the database.sql file into MySQL using phpMyAdmin</li>
                        <li>Update database credentials in config.php if needed</li>
                        <li>Create an 'uploads' directory in the project root with write permissions</li>
                        <li>Access the application via http://localhost/project-name</li>
                    </ol>

                    <h3>Default Login Credentials</h3>
                    <div style="background: #f8f9fa; padding: 1rem; border-radius: 5px; margin: 1rem 0;">
                        <p><strong>Admin Login:</strong></p>
                        <p>Username: admin<br>
                        Password: admin123</p>
                    </div>

                    <h3>Project Information</h3>
                    <p>This project is suitable for college final-year submission and demonstrates proficiency in:</p>
                    <ul style="line-height: 2; margin-left: 2rem;">
                        <li>Full-stack web development</li>
                        <li>Database design and management</li>
                        <li>User authentication and security</li>
                        <li>Responsive web design</li>
                        <li>Form validation and error handling</li>
                        <li>File upload and management</li>
                        <li>Reporting and data visualization</li>
                    </ul>
                </div>
            </div>
        </div>
    </main>

    <footer>
        <div class="container">
            <p>&copy; 2024 <?php echo APP_NAME; ?>. All rights reserved.</p>
        </div>
    </footer>
</body>
</html>
