<?php
// ============================================================
//  security.php — CSRF protection + role-based access guards
//  Include this file at the top of any page that needs it
//  Usage:  require 'security.php';
// ============================================================

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// ── Session hardening ────────────────────────────────────────
// Regenerate session ID every 30 minutes to prevent fixation
if (!isset($_SESSION['last_regenerated'])) {
    $_SESSION['last_regenerated'] = time();
} elseif (time() - $_SESSION['last_regenerated'] > 1800) {
    session_regenerate_id(true);
    $_SESSION['last_regenerated'] = time();
}


// ============================================================
//  CSRF PROTECTION
// ============================================================

/**
 * Generate (or reuse) a CSRF token for this session.
 * Call csrf_token() to get the token value.
 */
function csrf_token(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Output a hidden CSRF input field.
 * Drop <?= csrf_field() ?> inside every <form> tag.
 */
function csrf_field(): string {
    return '<input type="hidden" name="csrf_token" value="' . csrf_token() . '">';
}

/**
 * Verify the CSRF token on POST requests.
 * Call csrf_verify() at the top of any page that processes a form.
 * Kills the request with 403 if the token is missing or wrong.
 */
function csrf_verify(): void {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $token = $_POST['csrf_token'] ?? '';
        if (!hash_equals(csrf_token(), $token)) {
            http_response_code(403);
            die("Invalid or expired form token. Please go back and try again.");
        }
    }
}


// ============================================================
//  ROLE-BASED ACCESS GUARDS
// ============================================================

/**
 * Require the user to be logged in.
 * Redirects to login.php if not authenticated.
 */
function require_login(): void {
    if (empty($_SESSION['user_id'])) {
        header('Location: login.php');
        exit;
    }

    // Extra check — make sure account is still active
    // (guards against suspended users who still have a session)
    if (isset($_SESSION['is_active']) && !$_SESSION['is_active']) {
        session_destroy();
        header('Location: login.php?reason=suspended');
        exit;
    }
}

/**
 * Require the user to have one of the allowed roles.
 * Call after require_login().
 *
 * Usage:
 *   require_role('admin');
 *   require_role(['admin', 'staff']);
 *
 * @param string|array $roles  One role string or array of allowed roles
 */
function require_role(string|array $roles): void {
    $roles       = (array) $roles;
    $currentRole = $_SESSION['role'] ?? '';

    if (!in_array($currentRole, $roles, true)) {
        http_response_code(403);
        // Show a friendly page instead of a blank 403
        include __DIR__ . '/errors/403.php';
        exit;
    }
}

/**
 * Check if the current user has a given role (non-blocking).
 * Useful for showing/hiding UI elements in templates.
 *
 * Usage:  <?php if (has_role('admin')): ?> ... <?php endif; ?>
 *
 * @param string|array $roles
 */
function has_role(string|array $roles): bool {
    $roles = (array) $roles;
    return in_array($_SESSION['role'] ?? '', $roles, true);
}

/**
 * Safely escape output to prevent XSS.
 * Use this instead of echo everywhere in your templates.
 *
 * Usage:  <?= e($user['full_name']) ?>
 */
function e(string $value): string {
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
