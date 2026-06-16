<?php
/**
 * CSRF Protection Helper Class
 * 
 * Add this file to: /system/config/csrf.php
 * Then include it in all forms
 * 
 * Usage in form:
 *   <?php csrf_token_field(); ?>
 * 
 * Usage in form validation:
 *   verify_csrf_token($_POST['csrf_token']);
 */

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Generate CSRF token
 */
function csrf_generate_token() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Get current CSRF token
 */
function csrf_get_token() {
    return csrf_generate_token();
}

/**
 * Output hidden input field with CSRF token (for forms)
 */
function csrf_token_field() {
    $token = csrf_get_token();
    echo '<input type="hidden" name="csrf_token" value="' . htmlspecialchars($token) . '">';
}

/**
 * Verify CSRF token from POST request
 * 
 * @param string $token Token from POST data
 * @return bool True if valid, false otherwise
 */
function csrf_verify_token($token = null) {
    if ($token === null) {
        $token = $_POST['csrf_token'] ?? '';
    }
    
    if (empty($_SESSION['csrf_token']) || empty($token)) {
        return false;
    }
    
    // Use hash_equals for constant-time comparison (prevents timing attacks)
    return hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Middleware: Verify CSRF on POST requests
 * Call this at the start of any page that handles POST data
 * 
 * Usage:
 *   csrf_verify_or_die();
 */
function csrf_verify_or_die() {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!csrf_verify_token()) {
            http_response_code(403);
            die('CSRF token validation failed. Please try again.');
        }
    }
}

/**
 * Regenerate token (call after successful login)
 */
function csrf_regenerate_token() {
    unset($_SESSION['csrf_token']);
    return csrf_generate_token();
}
?>
