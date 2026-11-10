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
?>
