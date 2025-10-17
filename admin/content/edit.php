<?php
define('BASE_PATH', dirname(dirname(__DIR__)));
require_once __DIR__ . '/../includes/config.php';

// Initialize auth and check login
$auth = new Auth($db);
$auth->requireLogin('login.php');

// Initialize variables
$isEdit = isset($_GET['id']);
$section = null;
$pageTitle = $isEdit ? 'Edit Content Section' : 'Add New Content Section';
$successMsg = '';
$errorMsg = '';

// Process form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $id = $_POST['id'] ?? null;
        $sectionKey = trim($_POST['section_key']);
        $sectionName = trim($_POST['section_name']);
        $contentText = $_POST['content_text'];
        
        // Validate input
        if (empty($sectionKey) || empty($sectionName)) {
            throw new Exception('Section key and name are required');
        }
        
        // Check if section key is valid
        if (!preg_match('/^[a-z0-9_]+$/', $sectionKey)) {
            throw new Exception('Section key can only contain lowercase letters, numbers, and underscores');
        }
        
        if ($isEdit) {
            // Update existing section
            $stmt = $db->prepare("UPDATE content_sections SET section_key = ?, section_name = ?, content_text = ? WHERE id = ?");
            $stmt->execute([$sectionKey, $sectionName, $contentText, $id]);
            $successMsg = 'Content section updated successfully';
            
            // Log the update
            logActivity('update', 'content', $id, "Updated content section: $sectionName");
        } else {
            // Check if section key already exists
            $stmt = $db->prepare("SELECT id FROM content_sections WHERE section_key = ?");
            $stmt->execute([$sectionKey]);
            
            if ($stmt->rowCount() > 0) {
                throw new Exception('A section with this key already exists');
            }
            
            // Insert new section
            $stmt = $db->prepare("INSERT INTO content_sections (section_key, section_name, content_text) VALUES (?, ?, ?)");
            $stmt->execute([$sectionKey, $sectionName, $contentText]);
            $newId = $db->lastInsertId();
            $successMsg = 'Content section created successfully';
            
            // Log the creation
            logActivity('create', 'content', $newId, "Created new content section: $sectionName");
            
            // Redirect to edit mode
            header("Location: edit.php?id=$newId&saved=1");
            exit();
        }
    } catch (Exception $e) {
        $errorMsg = $e->getMessage();
    }
}

// If editing, load the section data
if ($isEdit) {
    $id = $_GET['id'];
    
    try {
        $stmt = $db->prepare("SELECT * FROM content_sections WHERE id = ?");
        $stmt->execute([$id]);
        $section = $stmt->fetch();
        
        if (!$section) {
            throw new Exception('Content section not found');
        }
        
        // Check if this is a redirect after save
        if (isset($_GET['saved'])) {
            $successMsg = 'Content section saved successfully';
        }
    } catch (Exception $e) {
        $errorMsg = $e->getMessage();
    }
}

// Include header
include __DIR__ . '/../includes/header.php';
?>

<div class="container">
    <div class="mb-6">
        <h1 class="text-2xl font-bold"><?php echo $pageTitle; ?></h1>
        <nav class="flex" aria-label="Breadcrumb">
            <ol class="flex items-center space-x-2 text-sm">
                <li><a href="../" class="text-blue-600 hover:underline">Dashboard</a></li>
                <li class="text-gray-500">/</li>
                <li><a href="./" class="text-blue-600 hover:underline">Content</a></li>
                <li class="text-gray-500">/</li>
                <li class="text-gray-600"><?php echo $isEdit ? 'Edit' : 'Add'; ?></li>
            </ol>
        </nav>
    </div>
    
    <?php if ($successMsg): ?>
        <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded relative mb-6" role="alert">
            <span class="block sm:inline"><?php echo $successMsg; ?></span>
        </div>
    <?php endif; ?>
    
    <?php if ($errorMsg): ?>
        <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded relative mb-6" role="alert">
            <span class="block sm:inline"><?php echo $errorMsg; ?></span>
        </div>
    <?php endif; ?>
    
    <div class="bg-white rounded-lg shadow overflow-hidden">
        <form method="POST" action="" class="p-6">
            <input type="hidden" name="id" value="<?php echo $section['id'] ?? ''; ?>">
            
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div class="form-group">
                    <label for="section_key" class="block text-sm font-medium text-gray-700 mb-1">
                        Section Key <span class="text-red-500">*</span>
                    </label>
                    <input type="text" id="section_key" name="section_key" 
                           class="form-control w-full" 
                           value="<?php echo htmlspecialchars($section['section_key'] ?? ''); ?>"
                           required
                           <?php echo $isEdit ? 'readonly' : ''; ?>>
                    <p class="mt-1 text-xs text-gray-500">
                        A unique identifier for this section (lowercase letters, numbers, and underscores only)
                    </p>
                </div>
                
                <div class="form-group">
                    <label for="section_name" class="block text-sm font-medium text-gray-700 mb-1">
                        Section Name <span class="text-red-500">*</span>
                    </label>
                    <input type="text" id="section_name" name="section_name" 
                           class="form-control w-full" 
                           value="<?php echo htmlspecialchars($section['section_name'] ?? ''); ?>"
                           required>
                    <p class="mt-1 text-xs text-gray-500">
                        A human-readable name for this section
                    </p>
                </div>
            </div>
            
            <div class="form-group mt-6">
                <label for="content_text" class="block text-sm font-medium text-gray-700 mb-1">
                    Content
                </label>
                <textarea id="content_text" name="content_text" class="wysiwyg-editor" rows="10">
                    <?php echo htmlspecialchars($section['content_text'] ?? ''); ?>
                </textarea>
            </div>
            
            <div class="flex justify-end space-x-3 mt-8 pt-4 border-t border-gray-200">
                <a href="./" class="btn btn-outline">
                    <i class="fas fa-arrow-left mr-2"></i> Cancel
                </a>
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save mr-2"></i> Save Changes
                </button>
            </div>
        </form>
    </div>
    
    <?php if ($isEdit): ?>
    <div class="mt-8 bg-white rounded-lg shadow overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-200">
            <h3 class="text-lg font-medium text-gray-900">Content History</h3>
        </div>
        <div class="p-6">
            <?php
            try {
                $stmt = $db->prepare("
                    SELECT ch.*, a.username 
                    FROM content_history ch 
                    LEFT JOIN admins a ON ch.changed_by = a.id 
                    WHERE ch.section_id = ? 
                    ORDER BY ch.changed_at DESC
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
