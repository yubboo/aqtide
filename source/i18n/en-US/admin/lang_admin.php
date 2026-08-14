<?php
declare(strict_types=1);

/**
 * AqTide English (US) admin language: lang_admin.php.
 *
 * Language files return plain arrays and contain no database, IO, or business logic.
 */
return [
    'title' => 'Administration',
    'logout' => 'Secure log out',
    'back_site' => 'Back to site',
    'login_title' => 'Sign in to Administration',
    'login_description' => 'Continue with the administrator account created during AqTide installation.',
    'login_account' => 'Administrator username or email',
    'login_password' => 'Password',
    'login_submit' => 'Enter Administration',
    'login_security_hint' => 'Admin sessions are protected by CSRF, rate limiting, and timeouts',
    'login_invalid' => 'The account, password, or administrator permission is incorrect.',
    'login_limited' => 'Too many sign-in attempts. Please try again later.',
    'login_csrf' => 'Request verification expired. Refresh the page and try again.',
    'security_title' => 'Security Verification',
    'security_description' => 'Continue to administrator sign-in',
    'security_message' => 'Secure entry is ready. Continue to administrator sign-in.',
    'security_submit' => 'Continue to sign in',
    'security_transition_message' => 'Verifying...',
    'security_transition_status' => 'Preparing administrator sign-in...',
    'security_required' => 'Complete the security verification first.',
    'security_limited' => 'Too many security entry requests. Try again later.',
];
