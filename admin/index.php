<?php
define('BASE_PATH', dirname(dirname(__DIR__)));
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/classes/Auth.class.php';

// Initialize auth and check login
$auth = new Auth($db);
$auth->requireLogin('login.php');

// Get current user
$currentUser = $auth->getCurrentUser();

// Get stats for dashboard
$stats = [
    'content_sections' => 0,
    'images' => 0,
    'recent_activities' => []
];

try {
    // Get content sections count
    $stmt = $db->query("SELECT COUNT(*) as count FROM content_sections");
    $stats['content_sections'] = $stmt->fetch()['count'];
    
    // Get images count
    $stmt = $db->query("SELECT COUNT(*) as count FROM images");
    $stats['images'] = $stmt->fetch()['count'];
    
    // Get recent activities
    $stmt = $db->query("SELECT * FROM activity_logs ORDER BY created_at DESC LIMIT 5");
    $stats['recent_activities'] = $stmt->fetchAll();
    
} catch (PDOException $e) {
    error_log("Error fetching dashboard stats: " . $e->getMessage());
}

// Set page title
$pageTitle = 'Dashboard';

// Include header
include __DIR__ . '/includes/header.php';
?>

<div class="container">
    <h1>Welcome, <?php echo htmlspecialchars($currentUser['full_name']); ?>!</h1>
    
    <!-- Stats Cards -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">
        <div class="bg-white p-4 rounded shadow">
            <h3>Content Sections</h3>
            <p class="text-2xl font-bold"><?php echo $stats['content_sections']; ?></p>
            <a href="content/" class="text-blue-600">Manage</a>
        </div>
        
        <div class="bg-white p-4 rounded shadow">
            <h3>Media Files</h3>
            <p class="text-2xl font-bold"><?php echo $stats['images']; ?></p>
            <a href="media/" class="text-blue-600">Manage</a>
        </div>
        
        <div class="bg-white p-4 rounded shadow">
            <h3>Recent Activity</h3>
            <p class="text-2xl font-bold"><?php echo count($stats['recent_activities']); ?></p>
            <a href="activity/" class="text-blue-600">View All</a>
        </div>
    </div>
    
    <!-- Recent Activity -->
    <div class="bg-white p-4 rounded shadow mb-6">
        <h2>Recent Activity</h2>
        <?php if (empty($stats['recent_activities'])): ?>
            <p>No recent activities found.</p>
        <?php else: ?>
            <ul class="divide-y">
                <?php foreach ($stats['recent_activities'] as $activity): ?>
                    <li class="py-2">
                        <div class="text-sm">
                            <span class="font-medium"><?php echo htmlspecialchars($activity['action_type']); ?></span>
                            <span class="text-gray-500"><?php echo date('M j, Y g:i A', strtotime($activity['created_at'])); ?></span>
                        </div>
                        <div class="text-gray-600"><?php echo htmlspecialchars($activity['description']); ?></div>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </div>
    
    <!-- Quick Actions -->
    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <div class="bg-white p-4 rounded shadow">
            <h3>Quick Links</h3>
            <ul class="space-y-2 mt-2">
                <li><a href="content/edit.php?section=home_hero_title" class="text-blue-600 hover:underline">Edit Homepage</a></li>
                <li><a href="media/upload.php" class="text-blue-600 hover:underline">Upload New Media</a></li>
                <li><a href="content/" class="text-blue-600 hover:underline">Manage All Content</a></li>
            </ul>
        </div>
        
        <div class="bg-white p-4 rounded shadow">
            <h3>System Status</h3>
            <div class="mt-2 space-y-2">
                <p>PHP: <?php echo phpversion(); ?></p>
                <p>MySQL: <?php echo $db->getAttribute(PDO::ATTR_SERVER_VERSION); ?></p>
                <p>Server: <?php echo $_SERVER['SERVER_SOFTWARE']; ?></p>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
