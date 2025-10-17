<?php
class Auth {
    private $db;
    private $sessionName = 'admin_auth';
    
    public function __construct($db) {
        $this->db = $db;
    }
    
    public function login($username, $password) {
        try {
            // Start session if not already started
            if (session_status() === PHP_SESSION_NONE) {
                session_start();
            }

            $stmt = $this->db->prepare("SELECT * FROM admins WHERE username = ? AND is_active = 1 LIMIT 1");
            if (!$stmt) {
                error_log('Database prepare failed: ' . print_r($this->db->errorInfo(), true));
                return ['success' => false, 'message' => 'Database error'];
            }
            
            $result = $stmt->execute([$username]);
            if (!$result) {
                error_log('Database execute failed: ' . print_r($stmt->errorInfo(), true));
                return ['success' => false, 'message' => 'Database error'];
            }
            
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($user && password_verify($password, $user['password_hash'])) {
                // Regenerate session ID for security
                session_regenerate_id(true);
                
                // Clear any existing session data
                $_SESSION = [];
                
                // Set session data
                $_SESSION['admin_id'] = (int)$user['id'];
                $_SESSION['admin_username'] = $user['username'];
                $_SESSION['admin_fullname'] = $user['full_name'];
                $_SESSION['admin_email'] = $user['email'];
                $_SESSION['last_activity'] = time();
                
                // Write session data immediately
                session_write_close();
                
                // Update last login
                $this->updateLastLogin($user['id']);
                
                // Log the login
                logActivity('login', 'admin', $user['id'], 'Admin logged in');
                
                error_log('Session data after login: ' . print_r($_SESSION, true));
                
                return ['success' => true, 'user' => $user];
            }
            
            return ['success' => false, 'message' => 'Invalid username or password'];
            
        } catch (PDOException $e) {
            error_log("Login error: " . $e->getMessage());
            return ['success' => false, 'message' => 'An error occurred during login'];
        }
    }
    
    public function logout() {
        // Log the logout
        if (isset($_SESSION['admin_id'])) {
            logActivity('logout', 'admin', $_SESSION['admin_id'], 'Admin logged out');
        }
        
        // Unset all session variables
        $_SESSION = [];
        
        // Delete the session cookie
        if (ini_get("session.use_cookies")) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000,
                $params["path"], $params["domain"],
                $params["secure"], $params["httponly"]
            );
        }
        
        // Destroy the session
        session_destroy();
    }
    
    public function isLoggedIn() {
        // Check if session is active
        if (session_status() !== PHP_SESSION_ACTIVE) {
            error_log('Session is not active in isLoggedIn()');
            return false;
        }
        
        // Check if admin_id exists and is valid
        if (!isset($_SESSION['admin_id']) || empty($_SESSION['admin_id'])) {
            error_log('No admin_id in session');
            return false;
        }
        
        // Verify session data integrity
        $requiredKeys = ['admin_id', 'admin_username', 'admin_email', 'last_activity'];
        foreach ($requiredKeys as $key) {
            if (!array_key_exists($key, $_SESSION)) {
                error_log("Missing required session key: $key");
                return false;
            }
        }
        
        // Check for session timeout (30 minutes)
        $inactiveTimeout = 1800; // 30 minutes in seconds
        if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity'] > $inactiveTimeout)) {
            error_log('Session expired due to inactivity');
            $this->logout();
            return false;
        }
        
        // Update last activity time
        $_SESSION['last_activity'] = time();
        
        return true;
    }
    
    public function requireLogin($redirect = 'login.php') {
        // Ensure session is started
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        
        // Debug: Log the current session status
        error_log('requireLogin() - Session ID: ' . session_id());
        error_log('requireLogin() - Session data: ' . print_r($_SESSION, true));
        
        if (!$this->isLoggedIn()) {
            // Store the current URL for redirection after login
            $_SESSION['redirect_after_login'] = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https://' : 'http://') . 
                                              $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI'];
            
            // Clear any output buffers
            while (ob_get_level() > 0) {
                ob_end_clean();
            }
            
            // Set cache control headers
            header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
            header('Cache-Control: post-check=0, pre-check=0', false);
            header('Pragma: no-cache');
            
            // Perform the redirect
            header('Location: ' . $redirect, true, 302);
            exit();
        }
        
        // Update last activity time on each request
        $_SESSION['last_activity'] = time();
    }
    
    public function getCurrentUser() {
        if (!$this->isLoggedIn()) {
            return null;
        }
        
        try {
            $stmt = $this->db->prepare("SELECT id, username, full_name, email, created_at, last_login FROM admins WHERE id = ?");
            $stmt->execute([$_SESSION['admin_id']]);
            return $stmt->fetch();
        } catch (PDOException $e) {
            error_log("Error getting current user: " . $e->getMessage());
            return null;
        }
    }
    
    public function changePassword($adminId, $currentPassword, $newPassword) {
        try {
            // Verify current password
            $stmt = $this->db->prepare("SELECT password_hash FROM admins WHERE id = ?");
            $stmt->execute([$adminId]);
            $user = $stmt->fetch();
            
            if (!$user || !password_verify($currentPassword, $user['password_hash'])) {
                return ['success' => false, 'message' => 'Current password is incorrect'];
            }
            
            // Update to new password
            $newHash = password_hash($newPassword, PASSWORD_DEFAULT);
            $updateStmt = $this->db->prepare("UPDATE admins SET password_hash = ? WHERE id = ?");
            $updateStmt->execute([$newHash, $adminId]);
            
            // Log the password change
            logActivity('password_change', 'admin', $adminId, 'Password changed');
            
            return ['success' => true, 'message' => 'Password changed successfully'];
            
        } catch (PDOException $e) {
            error_log("Password change error: " . $e->getMessage());
            return ['success' => false, 'message' => 'An error occurred while changing password'];
        }
    }
    
    private function updateLastLogin($adminId) {
        try {
            $stmt = $this->db->prepare("UPDATE admins SET last_login = NOW() WHERE id = ?");
            $stmt->execute([$adminId]);
            return true;
        } catch (PDOException $e) {
            error_log("Error updating last login: " . $e->getMessage());
            return false;
        }
    }
    
    public function validateSession() {
        if (!$this->isLoggedIn()) {
            return false;
        }
        
        // Additional validation can be added here (e.g., IP check, user agent check)
        return true;
    }
}
