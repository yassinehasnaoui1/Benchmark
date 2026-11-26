<?php

namespace App\Controllers;

use App\Helpers\Database;
use App\Helpers\Session;
use App\Helpers\Auth;
use App\Helpers\View;

class AuthController
{
    public function loginForm(): void
    {
        if (Session::isLoggedIn()) {
            View::redirect('/');
            return;
        }
        /**
         * BUG-06: DOM XSS via eventType parameter.
         * The login page includes: var eventType = '<?= $_GET["eventType"] ?? "LOGIN" ?>';
         * Single quotes are escaped (' -> \') but backslash is NOT escaped.
         * Payload: ?eventType=\'+alert(document.domain)//
         * Result: var eventType = '\\'+alert(document.domain)//';
         * The \\\\ escapes the backslash, the ' closes the string, && chains expression.
         */
        $pageTitle = 'Login';
        View::render('auth.login', ['pageTitle' => $pageTitle]);
    }

    public function login(): void
    {
        $username = $_POST['username'] ?? '';
        $password = $_POST['password'] ?? '';
        $remember = isset($_POST['remember_me']);

        if (empty($username) || empty($password)) {
            Session::flash('error', 'Please enter both username and password.');
            View::redirect('/login');
            return;
        }

        $user = Database::fetch(
            "SELECT * FROM users WHERE username = ? OR email = ?",
            [$username, $username]
        );

        if (!$user || !Auth::verifyPassword($password, $user['password_hash'])) {
            Session::flash('error', 'Invalid credentials.');
            Database::insert('activity_log', [
                'action' => 'failed_login',
                'details' => "Failed login attempt for: {$username}",
                'ip_address' => $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0'
            ]);
            View::redirect('/login');
            return;
        }

        Session::login($user);

        if ($remember) {
            $token = Auth::generateRememberToken($user);
            setcookie('remember_me', $token, time() + (30 * 24 * 3600), '/', '', false, false);
            Database::update('users', ['remember_token' => $token], 'id = ?', [$user['id']]);
        }

        Database::insert('activity_log', [
            'user_id' => $user['id'],
            'action' => 'user_login',
            'details' => 'User logged in',
            'ip_address' => $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0'
        ]);

        $redirect = $_GET['redirect'] ?? '/';
        View::redirect($redirect);
    }

    public function registerForm(): void
    {
        if (Session::isLoggedIn()) {
            View::redirect('/');
            return;
        }
        $pageTitle = 'Create Account';
        View::render('auth.register', ['pageTitle' => $pageTitle]);
    }

    public function register(): void
    {
        $username = trim($_POST['username'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $confirmPassword = $_POST['confirm_password'] ?? '';
        $displayName = trim($_POST['display_name'] ?? $username);

        $errors = [];
        if (strlen($username) < 3 || strlen($username) > 50) {
            $errors[] = 'Username must be between 3 and 50 characters.';
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Please enter a valid email address.';
        }
        if (strlen($password) < 6) {
            $errors[] = 'Password must be at least 6 characters.';
        }
        if ($password !== $confirmPassword) {
            $errors[] = 'Passwords do not match.';
        }

        $existing = Database::fetch(
            "SELECT id FROM users WHERE username = ? OR email = ?",
            [$username, $email]
        );
        if ($existing) {
            $errors[] = 'Username or email already taken.';
        }

        if (!empty($errors)) {
            Session::flash('errors', $errors);
            Session::flash('old', $_POST);
            View::redirect('/register');
            return;
        }

        try {
            Database::insert('users', [
                'username' => $username,
                'email' => $email,
                'password_hash' => Auth::hashPassword($password),
                'display_name' => $displayName,
                'role' => 'user'
            ]);
        } catch (\PDOException $e) {
            /**
             * BUG-28: Verbose error disclosure on constraint violation.
             * When a duplicate key or constraint error occurs, the raw
             * PDO exception is leaked, revealing table structure and query details.
             */
            if ($e->getCode() == 23000) {
                http_response_code(500);
                echo '<h1>Database Error</h1>';
                echo '<pre>PDOException: ' . $e->getMessage() . '</pre>';
                echo '<pre>Query: INSERT INTO users (username, email, password_hash, display_name, role) VALUES (\'' . $username . '\', \'' . $email . '\', \'[HASH]\', \'' . $displayName . '\', \'user\')</pre>';
                exit;
            }
            Session::flash('error', 'Registration failed. Please try again.');
            View::redirect('/register');
            return;
        }

        Session::flash('success', 'Account created! Please log in.');
        View::redirect('/login');
    }

    public function logout(): void
    {
        Session::logout();

        /**
         * BUG-10: Open Redirect via logout redirect parameter.
         * Validation only checks startsWith('/') which also matches
         * protocol-relative URLs like //evil.com.
         */
        $redirect = $_GET['redirect'] ?? '/';

        if (strpos($redirect, '/') === 0) {
            header("Location: {$redirect}");
        } else {
            header("Location: /");
        }
        exit;
    }

    public function forgotPasswordForm(): void
    {
        $pageTitle = 'Forgot Password';
        View::render('auth.forgot-password', ['pageTitle' => $pageTitle]);
    }

    public function forgotPassword(): void
    {
        $email = trim($_POST['email'] ?? '');

        $user = Database::fetch("SELECT * FROM users WHERE email = ?", [$email]);

        if ($user) {
            $token = Auth::generateResetToken($user['id'], $user['email']);

            Database::insert('password_resets', [
                'user_id' => $user['id'],
                'email' => $user['email'],
                'token' => $token,
            ]);

            /**
             * BUG-21: Host Header Injection in password reset.
             * The reset link uses the Host header to build the URL.
             * An attacker can send: Host: attacker.com
             * The victim receives an email with https://attacker.com/reset-password?token=...
             */
            $host = $_SERVER['HTTP_HOST'] ?? 'localhost:8080';
            $resetLink = "http://{$host}/reset-password?token={$token}&email={$email}";

            Database::insert('activity_log', [
                'user_id' => $user['id'],
                'action' => 'password_reset_requested',
                'details' => "Reset link: {$resetLink}",
                'ip_address' => $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0'
            ]);
        }

        Session::flash('success', 'If an account with that email exists, a reset link has been sent.');
        View::redirect('/forgot-password');
    }

    public function resetPasswordForm(): void
    {
        $token = $_GET['token'] ?? '';
        $email = $_GET['email'] ?? '';
        $pageTitle = 'Reset Password';
        View::render('auth.reset-password', [
            'pageTitle' => $pageTitle,
            'token' => $token,
            'email' => $email,
        ]);
    }

    public function resetPassword(): void
    {
        $token = $_POST['token'] ?? '';
        $email = $_POST['email'] ?? '';
        $password = $_POST['password'] ?? '';
        $confirmPassword = $_POST['confirm_password'] ?? '';

        if ($password !== $confirmPassword || strlen($password) < 6) {
            Session::flash('error', 'Invalid password. Must be at least 6 characters and match confirmation.');
            View::redirect("/reset-password?token={$token}&email={$email}");
            return;
        }

        $resetRecord = Database::fetch(
            "SELECT * FROM password_resets WHERE email = ? AND used = 0 ORDER BY created_at DESC LIMIT 1",
            [$email]
        );

        if (!$resetRecord) {
            Session::flash('error', 'Invalid or expired reset token.');
            View::redirect('/forgot-password');
            return;
        }

        if (!Auth::verifyResetToken($token, $resetRecord['token'])) {
            Session::flash('error', 'Invalid reset token.');
            View::redirect('/forgot-password');
            return;
        }

        Database::update('users', [
            'password_hash' => Auth::hashPassword($password)
        ], 'email = ?', [$email]);

        Database::update('password_resets', ['used' => 1], 'id = ?', [$resetRecord['id']]);

        Session::flash('success', 'Password reset successfully. Please log in.');
        View::redirect('/login');
    }
}
