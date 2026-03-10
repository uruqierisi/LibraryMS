<?php
/**
 * Authentication Helper Functions
 * 
 * 
 */

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Check if user is logged in
 * Redirects to login page if not
 */
function requireLogin(): void {
    if (!isset($_SESSION['user_id'])) {
        header('Location: ' . APP_URL . '/auth/login.php');
        exit();
    }
}

/**
 * Check if current user has a specific role
 * 
 * @param string|array $roles  Role name(s) to check
 * @return bool
 */
function hasRole($roles): bool {
    if (!isset($_SESSION['role'])) return false;
    
    if (is_array($roles)) {
        return in_array($_SESSION['role'], $roles);
    }
    return $_SESSION['role'] === $roles;
}

/**
 * Require a specific role - redirect if user doesn't have it
 * 
 * @param string|array $roles
 */
function requireRole($roles): void {
    requireLogin();
    if (!hasRole($roles)) {
        header('Location: ' . APP_URL . '/index.php?error=unauthorized');
        exit();
    }
}

/**
 * Get current user's ID
 * 
 * @return int|null
 */
function getCurrentUserId(): ?int {
    return $_SESSION['user_id'] ?? null;
}

/**
 * Get current user's full data from DB
 * 
 * @return array|null
 */
function getCurrentUser(): ?array {
    if (!isset($_SESSION['user_id'])) return null;
    
    $pdo = getDB();
    $stmt = $pdo->prepare(
        "SELECT u.*, r.name as role_name 
         FROM users u 
         JOIN roles r ON u.role_id = r.id 
         WHERE u.id = ?"
    );
    $stmt->execute([$_SESSION['user_id']]);
    return $stmt->fetch() ?: null;
}

/**
 * Sanitize output to prevent XSS attacks
 * Always use this when outputting user data in HTML
 * 
 * @param string $value
 * @return string
 */
function e(string $value): string {
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

/**
 * Generate a CSRF token and store in session
 * 
 * @return string
 */
function getCsrfToken(): string {
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Validate CSRF token from form submission
 * 
 * @param string $token
 * @return bool
 */
function validateCsrfToken(string $token): bool {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Redirect with a flash message
 * 
 * @param string $url
 * @param string $type   'success' or 'error'
 * @param string $message
 */
function redirectWithMessage(string $url, string $type, string $message): void {
    $_SESSION['flash_type'] = $type;
    $_SESSION['flash_message'] = $message;
    header('Location: ' . $url);
    exit();
}

/**
 * Get and clear flash message
 * 
 * @return array|null  ['type' => '...', 'message' => '...']
 */
function getFlashMessage(): ?array {
    if (isset($_SESSION['flash_message'])) {
        $flash = [
            'type'    => $_SESSION['flash_type'] ?? 'info',
            'message' => $_SESSION['flash_message']
        ];
        unset($_SESSION['flash_type'], $_SESSION['flash_message']);
        return $flash;
    }
    return null;
}
