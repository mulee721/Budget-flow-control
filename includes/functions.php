<?php
// includes/functions.php

/**
 * Sanitize input data (for database storage).
 * Note: htmlspecialchars is intentionally NOT applied here — it should be applied on output (echo) to avoid double-encoding.
 */
function clean_input($data) {
    $data = trim($data);
    $data = stripslashes($data);
    return $data;
}

/**
 * Redirect to a specific page
 */
function redirect($url) {
    header("Location: $url");
    exit();
}

/**
 * Display specific error message if it exists in the errors array
 */
function display_error($errors, $field) {
    if (isset($errors[$field])) {
        return '<span class="error-msg">' . $errors[$field] . '</span>';
    }
    return '';
}

/**
 * Generate a CSRF token and store it in the session
 */
function generate_csrf_token() {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Validate a CSRF token from the request
 */
function validate_csrf_token($token) {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    if (empty($token) || empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $token)) {
        return false;
    }
    return true;
}

/**
 * Output a CSRF hidden input field
 */
function csrf_field() {
    $token = generate_csrf_token();
    echo '<input type="hidden" name="csrf_token" value="' . htmlspecialchars($token, ENT_QUOTES) . '">';
}

/**
 * Validate username:
 *  - 3–30 characters
 *  - Only letters, numbers, underscores, hyphens
 */
function validate_username($username) {
    $username = trim($username);
    if (empty($username)) {
        return "Username is required.";
    }
    if (strlen($username) < 3) {
        return "Username must be at least 3 characters.";
    }
    if (strlen($username) > 30) {
        return "Username must not exceed 30 characters.";
    }
    if (!preg_match('/^[a-zA-Z0-9_\-]+$/', $username)) {
        return "Username can only contain letters, numbers, underscores, and hyphens.";
    }
    return null; // No error
}

/**
 * Validate password strength:
 *  - At least 8 characters
 *  - At least one uppercase letter
 *  - At least one lowercase letter
 *  - At least one digit
 *  - At least one special character
 */
function validate_password_strength($password) {
    if (empty($password)) {
        return "Password is required.";
    }
    if (strlen($password) < 8) {
        return "Password must be at least 8 characters.";
    }
    if (!preg_match('/[A-Z]/', $password)) {
        return "Password must contain at least one uppercase letter.";
    }
    if (!preg_match('/[a-z]/', $password)) {
        return "Password must contain at least one lowercase letter.";
    }
    if (!preg_match('/[0-9]/', $password)) {
        return "Password must contain at least one number.";
    }
    if (!preg_match('/[\W_]/', $password)) {
        return "Password must contain at least one special character (e.g. !@#\$%).";
    }
    return null; // No error
}

/**
 * Calculate password strength score (0–4) for the strength meter.
 * Returns an integer from 0 (very weak) to 4 (strong).
 */
function password_strength_score($password) {
    $score = 0;
    if (strlen($password) >= 8)          $score++;
    if (preg_match('/[A-Z]/', $password)) $score++;
    if (preg_match('/[0-9]/', $password)) $score++;
    if (preg_match('/[\W_]/', $password)) $score++;
    return $score;
}
?>
