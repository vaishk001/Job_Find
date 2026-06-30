<?php
// admin/dashboard.php
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();

// Fix the path to include files - they should be relative to this file's location
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/db.php';

// Check if user is logged in and is admin
if (!is_logged_in()) {
    header("Location: admin_login.php");
    exit;
}

if (!is_admin()) {
    header("Location: candidate_dashboard.php");
    exit;
}

// Get stats for admin dashboard
$total_jobs = $conn->query("SELECT COUNT(*) as count FROM jobs")->fetch_assoc()['count'];
$total_users = $conn->query("SELECT COUNT(*) as count FROM users")->fetch_assoc()['count'];
$total_applications = $conn->query("SELECT COUNT(*) as count FROM applications")->fetch_assoc()['count'];
$pending_applications = $conn->query("SELECT COUNT(*) as count FROM applications WHERE status = 'submitted'")->fetch_assoc()['count'];

// Get recent jobs
$recent_jobs = $conn->query("SELECT j.*, c.name as category_name FROM jobs j 
                            LEFT JOIN job_categories c ON j.category_id = c.category_id 
                            ORDER BY j.created_at DESC LIMIT 5");

// Get recent applications
$recent_apps = $conn->query("SELECT a.*, j.title as job_title, u.name as user_name 
                            FROM applications a 
                            JOIN jobs j ON a.job_id = j.job_id 
                            JOIN users u ON a.user_id = u.user_id 
                            ORDER BY a.applied_at DESC LIMIT 5");

// Get applications for the grid
$applications = $conn->query("SELECT a.*, j.title as job_title, u.name as user_name, u.email as user_email, u.resume_path
                            FROM applications a 
                            JOIN jobs j ON a.job_id = j.job_id 
                            JOIN users u ON a.user_id = u.user_id 
                            ORDER BY a.applied_at DESC");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - JobFind</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
    <style>
    :root {
        --primary-color: #4361ee;
        --secondary-color: #4cc9f0;
        --accent-color: #f72585;
        --success-color: #06d6a0;
        --text-dark: #1f2937;
        --text-light: #6b7280;
        --background: #ffffff;
        --background-alt: #f8f9fa;
        --card-bg: rgba(255, 255, 255, 0.8);
        --header-bg: rgba(255, 255, 255, 0.95);
        --border-color: rgba(255, 255, 255, 0.2);
        --glass-bg: rgba(255, 255, 255, 0.1);
        --glass-border: rgba(255, 255, 255, 0.2);
        --shadow: 0 8px 32px 0 rgba(31, 38, 135, 0.1);
        --shadow-hover: 0 8px 32px 0 rgba(31, 38, 135, 0.2);
        --gradient-primary: linear-gradient(135deg, #4361ee 0%, #3a0ca3 100%);
        --gradient-secondary: linear-gradient(135deg, #4cc9f0 0%, #4895ef 100%);
        --gradient-accent: linear-gradient(135deg, #f72585 0%, #b5179e 100%);
    }

    .dark-mode {
        --primary-color: #4cc9f0;
        --secondary-color: #4895ef;
        --accent-color: #f72585;
        --text-dark: #f8f9fa;
        --text-light: #e9ecef;
        --background: #121212;
        --background-alt: #1e1e1e;
        --card-bg: rgba(30, 30, 30, 0.8);
        --header-bg: rgba(18, 18, 18, 0.95);
        --border-color: rgba(255, 255, 255, 0.1);
        --glass-bg: rgba(255, 255, 255, 0.05);
        --glass-border: rgba(255, 255, 255, 0.1);
        --shadow: 0 8px 32px 0 rgba(0, 0, 0, 0.2);
        --shadow-hover: 0 8px 32px 0 rgba(0, 0, 0, 0.3);
    }

    * {
        margin: 0;
        padding: 0;
        box-sizing: border-box;
        font-family: 'Inter', sans-serif;
        transition: background-color 0.3s, color 0.3s, border-color 0.3s, transform 0.3s, box-shadow 0.3s;
    }

    body {
        background: var(--background);
        color: var(--text-dark);
        line-height: 1.6;
        background-image: 
            radial-gradient(at 47% 33%, hsl(220, 80%, 90%) 0, transparent 59%),
            radial-gradient(at 82% 65%, hsl(200, 80%, 90%) 0, transparent 55%);
    }

    .dark-mode body {
        background-image: 
            radial-gradient(at 47% 33%, hsl(220, 30%, 15%) 0, transparent 59%),
            radial-gradient(at 82% 65%, hsl(200, 30%, 15%) 0, transparent 55%);
    }

    .admin-container {
        display: flex;
        min-height: 100vh;
    }

    /* Sidebar Styles */
    .sidebar {
        width: 280px;
        background: var(--card-bg);
        backdrop-filter: blur(10px);
        -webkit-backdrop-filter: blur(10px);
        border-right: 1px solid var(--border-color);
        box-shadow: var(--shadow);
        padding: 20px 0;
        display: flex;
        flex-direction: column;
    }

    .brand {
        font-size: 1.5rem;
        font-weight: 700;
        color: var(--primary-color);
        padding: 0 20px 20px;
        margin-bottom: 20px;
        border-bottom: 1px solid var(--border-color);
        font-family: 'Poppins', sans-serif;
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .brand i {
        color: var(--accent-color);
    }

    .sidebar nav ul {
        list-style: none;
        flex-grow: 1;
    }

    .sidebar nav li {
        margin-bottom: 5px;
    }

    .sidebar nav a {
        display: flex;
        align-items: center;
        padding: 12px 20px;
        color: var(--text-dark);
        text-decoration: none;
        border-radius: 0 12px 12px 0;
        margin: 0 10px;
        transition: all 0.3s ease;
    }

    .sidebar nav a:hover {
        background: var(--glass-bg);
        color: var(--primary-color);
    }

    .sidebar nav a.active {
        background: var(--gradient-primary);
        color: white;
        box-shadow: var(--shadow);
    }

    .sidebar nav .icon {
        margin-right: 12px;
        width: 20px;
        text-align: center;
    }

    .sidebar-footer {
        padding: 20px;
        margin-top: auto;
        border-top: 1px solid var(--border-color);
    }

    .user-info {
        display: flex;
        align-items: center;
        gap: 12px;
        margin-bottom: 15px;
    }

    .user-avatar {
        width: 40px;
        height: 40px;
        border-radius: 50%;
        background: var(--gradient-primary);
        display: flex;
        align-items: center;
        justify-content: center;
        color: white;
        font-weight: bold;
    }

    .user-details h4 {
        font-size: 0.9rem;
        margin-bottom: 4px;
    }

    .user-details p {
        font-size: 0.8rem;
        color: var(--text-light);
    }

    /* Main Content Styles */
    .admin-main {
        flex: 1;
        padding: 20px;
        overflow-y: auto;
    }

    .admin-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        margin-bottom: 30px;
        background: var(--card-bg);
        backdrop-filter: blur(10px);
        -webkit-backdrop-filter: blur(10px);
        padding: 20px;
        border-radius: 16px;
        border: 1px solid var(--border-color);
        box-shadow: var(--shadow);
    }

    .admin-header h1 {
        font-size: 1.8rem;
        font-weight: 700;
        color: var(--text-dark);
        font-family: 'Poppins', sans-serif;
        background: var(--gradient-primary);
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
        background-clip: text;
        margin-bottom: 5px;
    }

    .admin-header p {
        color: var(--text-light);
    }

    .header-actions {
        display: flex;
        align-items: center;
        gap: 15px;
    }

    .btn {
        padding: 10px 20px;
        border-radius: 10px;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.3s ease;
        border: none;
        outline: none;
        font-size: 0.9rem;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
    }

    .btn-primary {
        background: var(--gradient-primary);
        color: white;
        box-shadow: var(--shadow);
    }

    .btn-primary:hover {
        transform: translateY(-2px);
        box-shadow: var(--shadow-hover);
    }

    .btn-outline {
        background: transparent;
        border: 1.5px solid var(--primary-color);
        color: var(--primary-color);
    }

    .theme-toggle {
        background: var(--glass-bg);
        border-radius: 50%;
        width: 42px;
        height: 42px;
        display: flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        border: 1px solid var(--border-color);
        color: var(--text-dark);
        font-size: 1.1rem;
    }

    /* Stats Grid */
    .stats-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
        gap: 20px;
        margin-bottom: 30px;
    }

    .stat-card {
        background: var(--card-bg);
        backdrop-filter: blur(10px);
        -webkit-backdrop-filter: blur(10px);
        border-radius: 16px;
        padding: 20px;
        border: 1px solid var(--border-color);
        box-shadow: var(--shadow);
        display: flex;
        align-items: center;
        gap: 15px;
        transition: transform 0.3s ease;
    }

    .stat-card:hover {
        transform: translateY(-5px);
        box-shadow: var(--shadow-hover);
    }

    .stat-icon {
        width: 60px;
        height: 60px;
        border-radius: 12px;
        background: var(--gradient-primary);
        display: flex;
        align-items: center;
        justify-content: center;
        color: white;
        font-size: 1.5rem;
    }

    .stat-info h3 {
        font-size: 2rem;
        margin: 0;
        color: var(--text-dark);
        font-family: 'Poppins', sans-serif;
    }

    .stat-info p {
        margin: 5px 0 0;
        color: var(--text-light);
    }

    /* Section Styles */
    .admin-section {
        background: var(--card-bg);
        backdrop-filter: blur(10px);
        -webkit-backdrop-filter: blur(10px);
        border-radius: 16px;
        padding: 24px;
        border: 1px solid var(--border-color);
        box-shadow: var(--shadow);
        margin-bottom: 30px;
    }

    .section-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 20px;
    }

    .section-header h2 {
        font-size: 1.4rem;
        color: var(--text-dark);
        font-family: 'Poppins', sans-serif;
    }

    .view-all {
        color: var(--primary-color);
        text-decoration: none;
        font-weight: 500;
        display: flex;
        align-items: center;
        gap: 5px;
    }

    .view-all:hover {
        text-decoration: underline;
    }

    /* Table Styles */
    .table-responsive {
        overflow-x: auto;
    }

    .data-table {
        width: 100%;
        border-collapse: collapse;
    }

    .data-table th, .data-table td {
        padding: 12px 15px;
        text-align: left;
        border-bottom: 1px solid var(--border-color);
    }

    .data-table th {
        background-color: var(--glass-bg);
        font-weight: 600;
        color: var(--text-dark);
    }

    .data-table tr:hover {
        background-color: var(--glass-bg);
    }

    /* Status Badges */
    .status-badge {
        padding: 6px 12px;
        border-radius: 999px;
        font-size: 0.8rem;
        font-weight: 500;
        display: inline-block;
    }

    .status-submitted { background: #eef2ff; color: #3730a3; }
    .status-under_review { background: #fff7ed; color: #9a3412; }
    .status-shortlisted { background: #ecfeff; color: #155e75; }
    .status-rejected { background: #fee2e2; color: #991b1b; }
    .status-hired { background: #ecfdf5; color: #065f46; }
    .status-active { background: #ecfdf5; color: #065f46; }
    .status-inactive { background: #fee2e2; color: #991b1b; }

    /* Action Buttons */
    .action-buttons {
        display: flex;
        gap: 8px;
    }

    .btn-icon {
        padding: 8px;
        border-radius: 8px;
        color: var(--text-light);
        text-decoration: none;
        background: var(--glass-bg);
        border: 1px solid var(--glass-border);
        display: inline-flex;
        align-items: center;
        justify-content: center;
        transition: all 0.3s ease;
    }

    .btn-icon:hover {
        background: var(--primary-color);
        color: white;
        transform: translateY(-2px);
    }

    .delete-btn:hover {
        background: var(--accent-color);
    }

    /* Filters Bar */
    .filters-bar {
        display: flex;
        gap: 12px;
        align-items: center;
        flex-wrap: wrap;
        margin-bottom: 20px;
        padding: 15px;
        background: var(--glass-bg);
        border-radius: 12px;
        border: 1px solid var(--glass-border);
    }

    .filters-bar input, .filters-bar select {
        padding: 10px 15px;
        border-radius: 10px;
        border: 1px solid var(--glass-border);
        background: var(--card-bg);
        color: var(--text-dark);
        font-size: 0.9rem;
        min-width: 180px;
    }

    .filters-actions {
        margin-left: auto;
        display: flex;
        gap: 10px;
    }

    /* Applications Grid */
    .apps-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
        gap: 20px;
    }

    .app-card {
        background: var(--card-bg);
        backdrop-filter: blur(10px);
        -webkit-backdrop-filter: blur(10px);
        border-radius: 16px;
        padding: 20px;
        border: 1px solid var(--border-color);
        box-shadow: var(--shadow);
        transition: transform 0.3s ease;
        position: relative;
    }

    .app-card:hover {
        transform: translateY(-5px);
        box-shadow: var(--shadow-hover);
    }

    .app-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        margin-bottom: 15px;
        padding-bottom: 15px;
        border-bottom: 1px solid var(--border-color);
    }

    .app-candidate {
        display: flex;
        align-items: center;
        gap: 12px;
    }

    .candidate-avatar {
        width: 40px;
        height: 40px;
        border-radius: 50%;
        background: var(--gradient-primary);
        display: flex;
        align-items: center;
        justify-content: center;
        color: white;
        font-weight: bold;
        font-size: 1.1rem;
    }

    .candidate-info h4 {
        font-size: 1rem;
        margin-bottom: 4px;
        color: var(--text-dark);
    }

    .candidate-info p {
        font-size: 0.8rem;
        color: var(--text-light);
    }

    .app-job {
        font-weight: 600;
        color: var(--primary-color);
        margin-bottom: 10px;
    }

    .app-details {
        margin-bottom: 15px;
    }

    .app-detail {
        display: flex;
        align-items: center;
        gap: 8px;
        margin-bottom: 8px;
        font-size: 0.9rem;
    }

    .app-detail i {
        color: var(--primary-color);
        width: 16px;
    }

    .skills {
        display: flex;
        flex-wrap: wrap;
        gap: 6px;
        margin: 10px 0;
    }

    .skill {
        padding: 4px 10px;
        border-radius: 999px;
        background: rgba(76, 201, 240, 0.12);
        color: var(--primary-color);
        font-size: 0.8rem;
        border: 1px solid rgba(76, 201, 240, 0.2);
    }

    .app-actions {
        display: flex;
        gap: 8px;
        margin-top: 15px;
        flex-wrap: wrap;
    }

    .app-action {
        flex: 1;
        text-align: center;
        padding: 8px;
        border-radius: 8px;
        font-size: 0.85rem;
        font-weight: 500;
        cursor: pointer;
        transition: all 0.3s ease;
        border: 1px solid var(--glass-border);
    }

    .app-action.shortlist {
        background: rgba(6, 214, 160, 0.1);
        color: #065f46;
    }

    .app-action.shortlist:hover {
        background: #06d6a0;
        color: white;
    }

    .app-action.reject {
        background: rgba(247, 37, 133, 0.1);
        color: #b5179e;
    }

    .app-action.reject:hover {
        background: #f72585;
        color: white;
    }

    .app-action.pending {
        background: rgba(255, 196, 9, 0.1);
        color: #e67700;
    }

    .app-action.pending:hover {
        background: #ffd166;
        color: #7d4e00;
    }

    .app-action.resume {
        background: rgba(67, 97, 238, 0.1);
        color: #4361ee;
    }

    .app-action.resume:hover {
        background: #4361ee;
        color: white;
    }

    .checkbox {
        position: absolute;
        top: 15px;
        left: 15px;
        width: 20px;
        height: 20px;
        accent-color: var(--primary-color);
    }

    /* Notification Bell */
    .notif-bell {
        position: relative;
        cursor: pointer;
    }

    .notif-bell .badge {
        position: absolute;
        top: -6px;
        right: -6px;
        background: var(--accent-color);
        color: white;
        border-radius: 999px;
        font-size: 0.7rem;
        padding: 2px 6px;
        min-width: 18px;
        text-align: center;
    }

    /* Notification Panel */
    .notif-panel {
        position: fixed;
        right: 0;
        top: 0;
        height: 100%;
        width: 360px;
        background: var(--card-bg);
        backdrop-filter: blur(10px);
        -webkit-backdrop-filter: blur(10px);
        box-shadow: -8px 0 24px rgba(31, 38, 135, 0.15);
        border-left: 1px solid var(--border-color);
        transform: translateX(100%);
        transition: transform 0.3s ease;
        z-index: 1000;
        display: flex;
        flex-direction: column;
    }

    .notif-panel.open {
        transform: translateX(0);
    }

    .notif-header {
        padding: 20px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        border-bottom: 1px solid var(--border-color);
    }

    .notif-header h3 {
        font-size: 1.2rem;
        color: var(--text-dark);
    }

    .notif-list {
        padding: 15px;
        overflow-y: auto;
        flex: 1;
    }

    .notif-item {
        padding: 15px;
        border-radius: 12px;
        border: 1px solid var(--border-color);
        background: var(--glass-bg);
        margin-bottom: 10px;
        transition: all 0.3s ease;
    }

    .notif-item:hover {
        background: var(--card-bg);
        transform: translateX(-5px);
    }

    .notif-item h4 {
        font-size: 0.9rem;
        margin-bottom: 5px;
        color: var(--text-dark);
    }

    .notif-item p {
        font-size: 0.8rem;
        color: var(--text-light);
        margin-bottom: 5px;
    }

    .notif-item time {
        font-size: 0.7rem;
        color: var(--text-light);
    }

    /* Analytics Card */
    .analytics-card {
        padding: 20px;
        display: flex;
        justify-content: center;
        align-items: center;
        min-height: 200px;
    }

    /* Responsive Design */
    @media (max-width: 968px) {
        .admin-container {
            flex-direction: column;
        }
        
        .sidebar {
            width: 100%;
            border-right: none;
            border-bottom: 1px solid var(--border-color);
        }
        
        .apps-grid {
            grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
        }
        
        .filters-bar {
            flex-direction: column;
            align-items: stretch;
        }
        
        .filters-bar input, .filters-bar select {
            min-width: auto;
        }
        
        .filters-actions {
            margin-left: 0;
            justify-content: center;
        }
    }
    
    @media (max-width: 768px) {
        .stats-grid {
            grid-template-columns: 1fr;
        }
        
        .admin-header {
            flex-direction: column;
            text-align: center;
            gap: 15px;
        }
        
        .header-actions {
            flex-wrap: wrap;
            justify-content: center;
        }
    }
    </style>
</head>
<body>
    <div class="admin-container">
        <aside class="sidebar">
            <div class="brand">
                <i class="fas fa-briefcase"></i>
                JobFind Admin
            </div>
            
            <nav>
                <ul>
                    <li><a href="#" class="active"><span class="icon"><i class="fas fa-tachometer-alt"></i></span> Dashboard</a></li>
                    <li><a href="#"><span class="icon"><i class="fas fa-briefcase"></i></span> Manage Jobs</a></li>
                    <li><a href="#"><span class="icon"><i class="fas fa-file-alt"></i></span> Applications</a></li>
                    <li><a href="#"><span class="icon"><i class="fas fa-users"></i></span> Candidates</a></li>
                    <li><a href="#"><span class="icon"><i class="fas fa-chart-bar"></i></span> Analytics</a></li>
                    <li><a href="#"><span class="icon"><i class="fas fa-cog"></i></span> Settings</a></li>
                </ul>
            </nav>
            
            <div class="sidebar-footer">
                <div class="user-info">
                    <div class="user-avatar">
                        <?php echo strtoupper(substr($_SESSION['name'] ?? 'A', 0, 1)); ?>
                    </div>
                    <div class="user-details">
                        <h4><?php echo htmlspecialchars($_SESSION['name'] ?? 'Admin'); ?></h4>
                        <p>Administrator</p>
                    </div>
                </div>
                <a href="logout.php" class="btn btn-outline" style="width: 100%;">
                    <i class="fas fa-sign-out-alt"></i> Logout
                </a>
            </div>
        </aside>
        
        <main class="admin-main">
            <div class="admin-header">
                <div>
                    <h1>Admin Dashboard</h1>
                    <p>Welcome back, <?php echo htmlspecialchars($_SESSION['name'] ?? 'Admin'); ?>!</p>
                </div>
                <div class="header-actions">
                    <div class="notif-bell">
                        <i class="fas fa-bell"></i>
                        <span class="badge"><?php echo $pending_applications; ?></span>
                    </div>
                    <div class="theme-toggle" onclick="toggleDarkMode()">
                        <i class="fas fa-moon"></i>
                    </div>
                </div>
            </div>
            
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-briefcase"></i>
                    </div>
                    <div class="stat-info">
                        <h3><?php echo $total_jobs; ?></h3>
                        <p>Total Jobs</p>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-users"></i>
                    </div>
                    <div class="stat-info">
                        <h3><?php echo $total_users; ?></h3>
                        <p>Registered Users</p>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-file-alt"></i>
                    </div>
                    <div class="stat-info">
                        <h3><?php echo $total_applications; ?></h3>
                        <p>Total Applications</p>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-clock"></i>
                    </div>
                    <div class="stat-info">
                        <h3><?php echo $pending_applications; ?></h3>
                        <p>Pending Applications</p>
                    </div>
                </div>
            </div>

            <div class="admin-section">
                <div class="section-header">
                    <h2>Applications Review</h2>
                    <div class="filters-actions">
                        <button class="btn btn-primary"><i class="fas fa-download"></i> Export CSV</button>
                        <button class="btn btn-outline"><i class="fas fa-filter"></i> Filter</button>
                    </div>
                </div>
                
                <div class="filters-bar">
                    <input type="text" placeholder="Search by name, role, email...">
                    <input type="text" placeholder="Keyword in skills e.g. JavaScript">
                    <select>
                        <option value="">All Statuses</option>
                        <option value="submitted">Submitted</option>
                        <option value="under_review">Under Review</option>
                        <option value="shortlisted">Shortlisted</option>
                        <option value="rejected">Rejected</option>
                        <option value="hired">Hired</option>
                    </select>
                    <button class="btn btn-primary">Apply Filters</button>
                </div>
                
                <div class="apps-grid">
                    <?php while($app = $applications->fetch_assoc()): ?>
                    <div class="app-card">
                        <input type="checkbox" class="checkbox">
                        <div class="app-header">
                            <div class="app-candidate">
                                <div class="candidate-avatar">
                                    <?php echo strtoupper(substr($app['user_name'], 0, 1)); ?>
                                </div>
                                <div class="candidate-info">
                                    <h4><?php echo htmlspecialchars($app['user_name']); ?></h4>
                                    <p><?php echo htmlspecialchars($app['user_email']); ?></p>
                                </div>
                            </div>
                            <span class="status-badge status-<?php echo $app['status']; ?>"><?php echo ucfirst(str_replace('_', ' ', $app['status'])); ?></span>
                        </div>
                        
                        <div class="app-job"><?php echo htmlspecialchars($app['job_title']); ?></div>
                        
                        <div class="app-details">
                            <div class="app-detail">
                                <i class="fas fa-briefcase"></i>
                                <span>Experience: 3-5 years</span>
                            </div>
                            <div class="app-detail">
                                <i class="fas fa-map-marker-alt"></i>
                                <span>Location: Remote</span>
                            </div>
                            <div class="app-detail">
                                <i class="fas fa-calendar"></i>
                                <span>Applied: <?php echo date('M j, Y', strtotime($app['applied_at'])); ?></span>
                            </div>
                        </div>
                        
                        <div class="skills">
                            <span class="skill">PHP</span>
                            <span class="skill">JavaScript</span>
                            <span class="skill">MySQL</span>
                            <span class="skill">HTML/CSS</span>
                        </div>
                        
                        <div class="app-actions">
                            <div class="app-action shortlist">Shortlist</div>
                            <div class="app-action reject">Reject</div>
                            <div class="app-action pending">Pending</div>
                            <div class="app-action resume">Resume</div>
                        </div>
                    </div>
                    <?php endwhile; ?>
                </div>
            </div>

            <div class="admin-section">
                <div class="section-header">
                    <h2>Recent Job Postings</h2>
                    <a href="manage_jobs.php" class="view-all">View All <i class="fas fa-arrow-right"></i></a>
                </div>
                
                <div class="table-responsive">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Title</th>
                                <th>Company</th>
                                <th>Category</th>
                                <th>Status</th>
                                <th>Date Posted</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while($job = $recent_jobs->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($job['title']); ?></td>
                                <td><?php echo htmlspecialchars($job['company']); ?></td>
                                <td><?php echo htmlspecialchars($job['category_name']); ?></td>
                                <td>
                                    <span class="status-badge status-<?php echo $job['status']; ?>"><?php echo ucfirst($job['status']); ?></span>
                                </td>
                                <td><?php echo date('M j, Y', strtotime($job['created_at'])); ?></td>
                                <td>
                                    <div class="action-buttons">
                                        <a href="edit-job.php?id=<?php echo $job['job_id']; ?>" class="btn-icon"><i class="fas fa-edit"></i></a>
                                        <a href="?action=toggle_status&id=<?php echo $job['job_id']; ?>" class="btn-icon">
                                            <i class="fas fa-<?php echo $job['status'] == 'active' ? 'eye-slash' : 'eye'; ?>"></i>
                                        </a>
                                        <a href="?action=delete&id=<?php echo $job['job_id']; ?>" class="btn-icon delete-btn"><i class="fas fa-trash"></i></a>
                                    </div>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            
            <div class="admin-section">
                <div class="section-header">
                    <h2>Recent Applications</h2>
                    <a href="manage_applications.php" class="view-all">View All <i class="fas fa-arrow-right"></i></a>
                </div>
                
                <div class="table-responsive">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Job Title</th>
                                <th>Applicant</th>
                                <th>Status</th>
                                <th>Date Applied</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while($app = $recent_apps->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($app['job_title']); ?></td>
                                <td><?php echo htmlspecialchars($app['user_name']); ?></td>
                                <td><span class="status-badge status-<?php echo $app['status']; ?>"><?php echo ucfirst(str_replace('_', ' ', $app['status'])); ?></span></td>
                                <td><?php echo date('M j, Y', strtotime($app['applied_at'])); ?></td>
                                <td>
                                    <div class="action-buttons">
                                        <a href="view_application.php?id=<?php echo $app['application_id']; ?>" class="btn-icon"><i class="fas fa-eye"></i></a>
                                        <a href="?action=change_status&id=<?php echo $app['application_id']; ?>" class="btn-icon"><i class="fas fa-edit"></i></a>
                                    </div>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </main>
    </div>

    <script>
    // Dark Mode Toggle
    function toggleDarkMode() {
        document.body.classList.toggle('dark-mode');
        const themeToggle = document.querySelector('.theme-toggle i');
        if (document.body.classList.contains('dark-mode')) {
            themeToggle.classList.remove('fa-moon');
            themeToggle.classList.add('fa-sun');
            localStorage.setItem('theme', 'dark');
        } else {
            themeToggle.classList.remove('fa-sun');
            themeToggle.classList.add('fa-moon');
            localStorage.setItem('theme', 'light');
        }
    }

    // Check for saved theme preference
    if (localStorage.getItem('theme') === 'dark') {
        document.body.classList.add('dark-mode');
        const themeToggle = document.querySelector('.theme-toggle i');
        themeToggle.classList.remove('fa-moon');
        themeToggle.classList.add('fa-sun');
    }

    // Application status actions
    document.querySelectorAll('.app-action').forEach(action => {
        action.addEventListener('click', function() {
            const card = this.closest('.app-card');
            const statusBadge = card.querySelector('.status-badge');
            
            if (this.classList.contains('shortlist')) {
                statusBadge.className = 'status-badge status-shortlisted';
                statusBadge.textContent = 'Shortlisted';
                this.innerHTML = 'Undo <i class="fas fa-undo"></i>';
                this.classList.remove('shortlist');
                this.classList.add('undo');
            } else if (this.classList.contains('reject')) {
                statusBadge.className = 'status-badge status-rejected';
                statusBadge.textContent = 'Rejected';
                this.innerHTML = 'Undo <i class="fas fa-undo"></i>';
                this.classList.remove('reject');
                this.classList.add('undo');
            } else if (this.classList.contains('pending')) {
                statusBadge.className = 'status-badge status-under_review';
                statusBadge.textContent = 'Under Review';
            } else if (this.classList.contains('undo')) {
                statusBadge.className = 'status-badge status-submitted';
                statusBadge.textContent = 'Submitted';
                this.innerHTML = 'Shortlist';
                this.classList.remove('undo');
                this.classList.add('shortlist');
            } else if (this.classList.contains('resume')) {
                // Simulate resume download
                alert('Downloading resume...');
            }
        });
    });

    // Notification bell functionality
    const notifBell = document.querySelector('.notif-bell');
    notifBell.addEventListener('click', function() {
        alert('Notification panel would open here with ' + this.querySelector('.badge').textContent + ' notifications');
    });

    // Bulk selection
    const checkboxes = document.querySelectorAll('.checkbox');
    checkboxes.forEach(checkbox => {
        checkbox.addEventListener('change', function() {
            if (this.checked) {
                this.closest('.app-card').style.boxShadow = '0 0 0 2px var(--primary-color)';
            } else {
                this.closest('.app-card').style.boxShadow = 'var(--shadow)';
            }
        });
    });
    </script>
</body>
</html>