<?php
session_start();
require_once 'config.php';

// Check if user is logged in and is admin
if (!is_logged_in() || !is_admin()) {
    redirect('index.php');
}

// Get date range filters
$start_date = clean_input($_GET['start_date'] ?? date('Y-m-01')); // First day of current month
$end_date = clean_input($_GET['end_date'] ?? date('Y-m-d')); // Today

// Build date condition
$date_condition = "AND DATE(c.created_at) BETWEEN ? AND ?";
$params = [$start_date, $end_date];
$types = "ss";

// Get detailed statistics
$sql = "SELECT 
            COUNT(*) as total,
            SUM(CASE WHEN c.status = 'Pending' THEN 1 ELSE 0 END) as pending,
            SUM(CASE WHEN c.status = 'In Progress' THEN 1 ELSE 0 END) as in_progress,
            SUM(CASE WHEN c.status = 'Resolved' THEN 1 ELSE 0 END) as resolved,
            SUM(CASE WHEN c.priority = 'High' THEN 1 ELSE 0 END) as high_priority_count,
            SUM(CASE WHEN c.priority = 'Medium' THEN 1 ELSE 0 END) as medium_priority_count,
            SUM(CASE WHEN c.priority = 'Low' THEN 1 ELSE 0 END) as low_priority_count
        FROM complaints c 
        WHERE DATE(c.created_at) BETWEEN '$start_date' AND '$end_date'";

$overall_stats = $conn->query($sql)->fetch_assoc();

// Get category-wise statistics
$sql = "SELECT 
            cat.name as category_name,
            COUNT(*) as total,
            SUM(CASE WHEN c.status = 'Pending' THEN 1 ELSE 0 END) as pending,
            SUM(CASE WHEN c.status = 'In Progress' THEN 1 ELSE 0 END) as in_progress,
            SUM(CASE WHEN c.status = 'Resolved' THEN 1 ELSE 0 END) as resolved
        FROM complaints c 
        LEFT JOIN categories cat ON c.category_id = cat.id 
        WHERE 1=1 $date_condition
        GROUP BY c.category_id 
        ORDER BY total DESC";

$stmt = $conn->prepare($sql);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$category_stats = $stmt->get_result();

// Get daily complaint trends (last 30 days)
$sql = "SELECT 
            DATE(created_at) as date,
            COUNT(*) as count
        FROM complaints 
        WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
        GROUP BY DATE(created_at)
        ORDER BY date DESC";

$daily_trends = $conn->query($sql);

// Get department performance
$sql = "SELECT 
            d.name as department_name,
            COUNT(*) as total_assigned,
            SUM(CASE WHEN c.status = 'Resolved' THEN 1 ELSE 0 END) as resolved,
            ROUND((SUM(CASE WHEN c.status = 'Resolved' THEN 1 ELSE 0 END) / COUNT(*)) * 100, 2) as resolution_rate
        FROM complaints c 
        LEFT JOIN departments d ON c.department_id = d.id 
        WHERE c.department_id IS NOT NULL $date_condition
        GROUP BY c.department_id 
        ORDER BY total_assigned DESC";

$stmt = $conn->prepare($sql);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$department_stats = $stmt->get_result();

// Get recent complaints for detailed view
$sql = "SELECT c.*, u.full_name as student_name, u.roll_number,
        cat.name as category_name, d.name as department_name 
        FROM complaints c 
        LEFT JOIN users u ON c.student_id = u.id 
        LEFT JOIN categories cat ON c.category_id = cat.id 
        LEFT JOIN departments d ON c.department_id = d.id 
        WHERE DATE(c.created_at) BETWEEN ? AND ?
        ORDER BY c.created_at DESC 
        LIMIT 50";

$stmt = $conn->prepare($sql);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$recent_complaints = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo APP_NAME; ?> - Reports</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .chart-container {
            background: white;
            padding: 2rem;
            border-radius: 10px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
            margin-bottom: 2rem;
        }
        
        .progress-bar {
            background: #e9ecef;
            border-radius: 10px;
            overflow: hidden;
            height: 20px;
            margin: 0.5rem 0;
        }
        
        .progress-fill {
            height: 100%;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            transition: width 0.3s ease;
        }
        
        .report-section {
            margin-bottom: 3rem;
        }
        
        .metric-card {
            background: white;
            padding: 1.5rem;
            border-radius: 10px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
            text-align: center;
        }
        
        .metric-value {
            font-size: 2.5rem;
            font-weight: bold;
            color: #667eea;
        }
        
        .metric-label {
            color: #666;
            margin-top: 0.5rem;
        }
        
        .trend-chart {
            display: flex;
            align-items: flex-end;
            justify-content: space-between;
            height: 200px;
            margin-top: 1rem;
        }
        
        .trend-bar {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            width: 20px;
            border-radius: 5px 5px 0 0;
            transition: height 0.3s ease;
        }
        
        @media print {
            .no-print {
                display: none !important;
            }
        }
    </style>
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
                <h1>Reports & Analytics</h1>
                <p>Comprehensive complaint management reports</p>
            </div>

            <div class="dashboard">
                <!-- Date Filter -->
                <div class="filter-section no-print">
                    <h3>Filter by Date Range</h3>
                    <form method="GET" class="filter-group">
                        <div class="form-group">
                            <label for="start_date">Start Date</label>
                            <input type="date" id="start_date" name="start_date" value="<?php echo $start_date; ?>" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="end_date">End Date</label>
                            <input type="date" id="end_date" name="end_date" value="<?php echo $end_date; ?>" required>
                        </div>
                        
                        <button type="submit" class="btn">Apply Filter</button>
                        <button type="button" class="btn btn-secondary" onclick="window.print()">Print Report</button>
                    </form>
                </div>

                <!-- Overview Statistics -->
                <div class="report-section">
                    <h2>Overview Statistics</h2>
                    <div class="stats-grid">
                        <div class="metric-card">
                            <div class="metric-value"><?php echo $overall_stats['total']; ?></div>
                            <div class="metric-label">Total Complaints</div>
                        </div>
                        <div class="metric-card">
                            <div class="metric-value"><?php echo $overall_stats['pending']; ?></div>
                            <div class="metric-label">Pending</div>
                        </div>
                        <div class="metric-card">
                            <div class="metric-value"><?php echo $overall_stats['in_progress']; ?></div>
                            <div class="metric-label">In Progress</div>
                        </div>
                        <div class="metric-card">
                            <div class="metric-value"><?php echo $overall_stats['resolved']; ?></div>
                            <div class="metric-label">Resolved</div>
                        </div>
                    </div>
                </div>

                <!-- Priority Distribution -->
                <div class="report-section">
                    <h2>Priority Distribution</h2>
                    <div class="stats-grid">
                        <div class="metric-card">
                            <div class="metric-value"><?php echo $overall_stats['high_priority_count']; ?></div>
                            <div class="metric-label">High Priority</div>
                            <?php if ($overall_stats['total'] > 0): ?>
                                <div class="progress-bar">
                                    <div class="progress-fill" style="width: <?php echo ($overall_stats['high_priority_count'] / $overall_stats['total']) * 100; ?>%; background: #dc3545;"></div>
                                </div>
                            <?php endif; ?>
                        </div>
                        <div class="metric-card">
                            <div class="metric-value" style="color: #ffc107;"><?php echo $overall_stats['medium_priority_count']; ?></div>
                            <div class="metric-label">Medium Priority</div>
                            <?php if ($overall_stats['total'] > 0): ?>
                                <div class="progress-bar">
                                    <div class="progress-fill" style="width: <?php echo ($overall_stats['medium_priority_count'] / $overall_stats['total']) * 100; ?>%; background: #ffc107;"></div>
                                </div>
                            <?php endif; ?>
                        </div>
                        <div class="metric-card">
                            <div class="metric-value" style="color: #17a2b8;"><?php echo $overall_stats['low_priority_count']; ?></div>
                            <div class="metric-label">Low Priority</div>
                            <?php if ($overall_stats['total'] > 0): ?>
                                <div class="progress-bar">
                                    <div class="progress-fill" style="width: <?php echo ($overall_stats['low_priority_count'] / $overall_stats['total']) * 100; ?>%; background: #17a2b8;"></div>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- Category-wise Analysis -->
                <div class="report-section">
                    <h2>Category-wise Analysis</h2>
                    <div class="table-container">
                        <table>
                            <thead>
                                <tr>
                                    <th>Category</th>
                                    <th>Total</th>
                                    <th>Pending</th>
                                    <th>In Progress</th>
                                    <th>Resolved</th>
                                    <th>Resolution Rate</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while ($category = $category_stats->fetch_assoc()): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($category['category_name']); ?></td>
                                        <td><?php echo $category['total']; ?></td>
                                        <td><?php echo $category['pending']; ?></td>
                                        <td><?php echo $category['in_progress']; ?></td>
                                        <td><?php echo $category['resolved']; ?></td>
                                        <td>
                                            <?php 
                                            $resolution_rate = $category['total'] > 0 ? 
                                                round(($category['resolved'] / $category['total']) * 100, 2) : 0;
                                            echo $resolution_rate . '%';
                                            ?>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Department Performance -->
                <div class="report-section">
                    <h2>Department Performance</h2>
                    <div class="table-container">
                        <table>
                            <thead>
                                <tr>
                                    <th>Department</th>
                                    <th>Total Assigned</th>
                                    <th>Resolved</th>
                                    <th>Resolution Rate</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while ($department = $department_stats->fetch_assoc()): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($department['department_name']); ?></td>
                                        <td><?php echo $department['total_assigned']; ?></td>
                                        <td><?php echo $department['resolved']; ?></td>
                                        <td>
                                            <div class="progress-bar">
                                                <div class="progress-fill" style="width: <?php echo $department['resolution_rate']; ?>%;"></div>
                                            </div>
                                            <?php echo $department['resolution_rate']; ?>%
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Daily Trends -->
                <div class="report-section">
                    <h2>Daily Complaint Trends (Last 30 Days)</h2>
                    <div class="chart-container">
                        <div class="trend-chart">
                            <?php 
                            $max_count = 0;
                            $trend_data = [];
                            while ($trend = $daily_trends->fetch_assoc()) {
                                $trend_data[] = $trend;
                                if ($trend['count'] > $max_count) {
                                    $max_count = $trend['count'];
                                }
                            }
                            
                            // Display last 14 days
                            $display_data = array_slice($trend_data, 0, 14);
                            foreach ($display_data as $trend):
                            ?>
                                <div class="trend-bar" 
                                     style="height: <?php echo $max_count > 0 ? ($trend['count'] / $max_count) * 100 : 0; ?>%;"
                                     title="<?php echo date('M d', strtotime($trend['date'])) . ': ' . $trend['count'] . ' complaints'; ?>">
                                </div>
                            <?php endforeach; ?>
                        </div>
                        <p style="text-align: center; margin-top: 1rem; color: #666;">
                            Showing last 14 days. Hover over bars for details.
                        </p>
                    </div>
                </div>

                <!-- Recent Complaints -->
                <div class="report-section">
                    <h2>Recent Complaints</h2>
                    <div class="table-container">
                        <table>
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Title</th>
                                    <th>Student</th>
                                    <th>Category</th>
                                    <th>Status</th>
                                    <th>Date</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while ($complaint = $recent_complaints->fetch_assoc()): ?>
                                    <tr>
                                        <td>#<?php echo $complaint['id']; ?></td>
                                        <td><?php echo htmlspecialchars($complaint['title']); ?></td>
                                        <td><?php echo htmlspecialchars($complaint['student_name']); ?></td>
                                        <td><?php echo htmlspecialchars($complaint['category_name']); ?></td>
                                        <td>
                                            <span class="status-badge status-<?php echo strtolower(str_replace(' ', '-', $complaint['status'])); ?>">
                                                <?php echo $complaint['status']; ?>
                                            </span>
                                        </td>
                                        <td><?php echo date('M d, Y', strtotime($complaint['created_at'])); ?></td>
                                    </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <footer>
        <div class="container">
            <p>&copy; 2024 <?php echo APP_NAME; ?>. All rights reserved.</p>
        </div>
    </footer>

    <script>
        // Set max date to today
        document.getElementById('end_date').max = new Date().toISOString().split('T')[0];
        
        // Set min date for start date to be before end date
        document.getElementById('start_date').max = document.getElementById('end_date').value;
        
        // Update start date max when end date changes
        document.getElementById('end_date').addEventListener('change', function() {
            document.getElementById('start_date').max = this.value;
        });
        
        // Update end date min when start date changes
        document.getElementById('start_date').addEventListener('change', function() {
            document.getElementById('end_date').min = this.value;
        });
    </script>
</body>
</html>
