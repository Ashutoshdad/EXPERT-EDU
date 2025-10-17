<?php 
// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Ensure BASE_PATH is defined
if (!defined('BASE_PATH')) {
    define('BASE_PATH', dirname(dirname(dirname(__FILE__))));
}

// Debug paths
// echo 'BASE_PATH: ' . BASE_PATH . '<br>';
// echo 'Current file: ' . __FILE__ . '<br>';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($pageTitle ?? 'Admin Panel'); ?> - ExpertEdu CMS</title>
    
    <!-- Favicon -->
    <link rel="icon" type="image/x-icon" href="../assets/img/favicon.ico">
    
    <!-- Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <!-- Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Styles -->
    <link rel="stylesheet" href="<?php echo str_replace('\\', '/', dirname(dirname($_SERVER['PHP_SELF']))) . '/css/styles.css'; ?>">
    <link rel="stylesheet" href="<?php echo str_replace('\\', '/', dirname(dirname($_SERVER['PHP_SELF']))) . '/assets/css/admin.css'; ?>">
    
    <!-- Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="https://cdn.tiny.cloud/1/YOUR-TINYMCE-API-KEY/tinymce/6/tinymce.min.js" referrerpolicy="origin"></script>
</head>
<body class="bg-gray-100">
    <!-- Sidebar -->
    <aside class="sidebar">
        <div class="sidebar-header">
            <h2>ExpertEdu CMS</h2>
            <p>Admin Panel</p>
        </div>
        
        <nav class="sidebar-nav">
            <ul>
                <li class="nav-item <?php echo ($pageTitle ?? '') === 'Dashboard' ? 'active' : ''; ?>">
                    <a href="index.php">
                        <i class="fas fa-tachometer-alt"></i>
                        <span>Dashboard</span>
                    </a>
                </li>
                
                <li class="nav-section">Content</li>
                
                <li class="nav-item <?php echo ($pageTitle ?? '') === 'Pages' ? 'active' : ''; ?>">
                    <a href="pages/">
                        <i class="fas fa-file-alt"></i>
                        <span>Pages</span>
                    </a>
                </li>
                
                <li class="nav-item <?php echo ($pageTitle ?? '') === 'Media' ? 'active' : ''; ?>">
                    <a href="media/">
                        <i class="fas fa-images"></i>
                        <span>Media Library</span>
                    </a>
                </li>
                
                <li class="nav-section">Settings</li>
                
                <li class="nav-item <?php echo ($pageTitle ?? '') === 'Users' ? 'active' : ''; ?>">
                    <a href="users/">
                        <i class="fas fa-users"></i>
                        <span>Users</span>
                    </a>
                </li>
                
                <li class="nav-item <?php echo ($pageTitle ?? '') === 'Settings' ? 'active' : ''; ?>">
                    <a href="settings/">
                        <i class="fas fa-cog"></i>
                        <span>Settings</span>
                    </a>
                </li>
            </ul>
        </nav>
        
        <div class="sidebar-footer">
            <a href="../" class="btn btn-sm btn-outline" target="_blank">
                <i class="fas fa-external-link-alt"></i> View Site
            </a>
        </div>
    </aside>
    
    <!-- Main Content -->
    <div class="main-content">
        <!-- Top Navigation -->
        <header class="top-nav">
            <div class="nav-left">
                <button id="sidebar-toggle" class="btn btn-icon">
                    <i class="fas fa-bars"></i>
                </button>
                <h1><?php echo htmlspecialchars($pageTitle ?? 'Dashboard'); ?></h1>
            </div>
            
            <div class="nav-right">
                <div class="dropdown">
                    <button class="btn btn-icon" id="notifications-dropdown">
                        <i class="far fa-bell"></i>
                        <span class="badge">3</span>
                    </button>
                    <div class="dropdown-menu dropdown-menu-right">
                        <div class="dropdown-header">Notifications</div>
                        <div class="dropdown-divider"></div>
                        <a href="#" class="dropdown-item">
                            <div class="dropdown-item-icon">
                                <i class="fas fa-user-plus text-success"></i>
                            </div>
                            <div class="dropdown-item-content">
                                <div class="dropdown-item-title">New user registered</div>
                                <div class="dropdown-item-text">5 minutes ago</div>
                            </div>
                        </a>
                        <div class="dropdown-divider"></div>
                        <a href="#" class="dropdown-item text-center">View all notifications</a>
                    </div>
                </div>
                
                <div class="dropdown">
                    <button class="btn btn-avatar" id="user-dropdown">
                        <img src="https://ui-avatars.com/api/?name=<?php echo urlencode($currentUser['full_name']); ?>" alt="User Avatar" class="avatar">
                        <span><?php echo htmlspecialchars($currentUser['full_name']); ?></span>
                        <i class="fas fa-chevron-down"></i>
                    </button>
                    <div class="dropdown-menu dropdown-menu-right">
                        <div class="dropdown-header">
                            <h6><?php echo htmlspecialchars($currentUser['full_name']); ?></h6>
                            <small>Administrator</small>
                        </div>
                        <div class="dropdown-divider"></div>
                        <a href="profile.php" class="dropdown-item">
                            <i class="fas fa-user"></i> My Profile
                        </a>
                        <a href="settings/" class="dropdown-item">
                            <i class="fas fa-cog"></i> Settings
                        </a>
                        <div class="dropdown-divider"></div>
                        <a href="logout.php" class="dropdown-item">
                            <i class="fas fa-sign-out-alt"></i> Logout
                        </a>
                    </div>
                </div>
            </div>
        </header>
        
        <!-- Page Content -->
        <main class="page-content">
