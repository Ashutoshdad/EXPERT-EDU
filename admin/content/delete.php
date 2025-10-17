<?php
define('BASE_PATH', dirname(dirname(__DIR__)));
require_once __DIR__ . '/../includes/config.php';

// Initialize auth and check login
$auth = new Auth($db);
$auth->requireLogin('login.php');

// Set JSON content type
header('Content-Type: application/json');

// Check if this is a POST request
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405); // Method Not Allowed
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit();
}

// Get section ID from query string
$sectionId = $_GET['id'] ?? null;

if (!$sectionId) {
    http_response_code(400); // Bad Request
    echo json_encode(['success' => false, 'message' => 'Section ID is required']);
    exit();
}

try {
    // Begin transaction
    $db->beginTransaction();
    
    // First, get section info for logging
    $stmt = $db->prepare("SELECT section_name FROM content_sections WHERE id = ?");
    $stmt->execute([$sectionId]);
    $section = $stmt->fetch();
    
    if (!$section) {
        throw new Exception('Section not found');
    }
    
    // Delete the section
    $stmt = $db->prepare("DELETE FROM content_sections WHERE id = ?");
    $stmt->execute([$sectionId]);
    
    // Also delete related history
    $stmt = $db->prepare("DELETE FROM content_history WHERE section_id = ?");
    $stmt->execute([$sectionId]);
    
    // Commit transaction
    $db->commit();
    
    // Log the deletion
    logActivity('delete', 'content', $sectionId, "Deleted content section: {$section['section_name']}");
    
    // Return success response
    echo json_encode([
        'success' => true,
        'message' => 'Section deleted successfully',
        'redirect' => 'index.php'
    ]);
    
} catch (Exception $e) {
    // Rollback transaction on error
    if ($db->inTransaction()) {
        $db->rollBack();
    }
    
    http_response_code(500); // Internal Server Error
    echo json_encode([
        'success' => false,
        'message' => 'Error deleting section: ' . $e->getMessage()
    ]);
}
