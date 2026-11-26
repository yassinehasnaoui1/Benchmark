<?php

namespace App\Helpers;

class Session
{
    public static function start(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            /**
             * BUG-11: Session configuration issues
             * - session_regenerate_id() is NOT called after login (fixation)
             * - Session cookie has no HttpOnly, no Secure, SameSite=None (BUG-12)
             * - On logout, only cookie is deleted, session data persists server-side
             */
            session_start();
        }
    }

    public static function set(string $key, $value): void
    {
        $_SESSION[$key] = $value;
    }

    public static function get(string $key, $default = null)
    {
        return $_SESSION[$key] ?? $default;
    }

    public static function has(string $key): bool
    {
        return isset($_SESSION[$key]);
    }

    public static function remove(string $key): void
    {
        unset($_SESSION[$key]);
    }

    public static function flash(string $key, $value): void
    {
        $_SESSION['_flash'][$key] = $value;
    }

    public static function getFlash(string $key, $default = null)
    {
        $value = $_SESSION['_flash'][$key] ?? $default;
        unset($_SESSION['_flash'][$key]);
        return $value;
    }

    public static function isLoggedIn(): bool
    {
        return isset($_SESSION['user_id']);
    }

    public static function userId(): ?int
    {
        return $_SESSION['user_id'] ?? null;
    }

    public static function userRole(): ?string
    {
        return $_SESSION['user_role'] ?? null;
    }

    public static function isAdmin(): bool
    {
        return ($_SESSION['user_role'] ?? '') === 'admin';
    }

    public static function login(array $user): void
    {
        /**
         * BUG-11: Session fixation - session_regenerate_id() is NOT called here.
         * The session ID remains the same before and after authentication.
         * An attacker who sets the session cookie before the victim logs in
         * will have a valid authenticated session.
         */
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['user_role'] = $user['role'];
        $_SESSION['user_email'] = $user['email'];
        $_SESSION['display_name'] = $user['display_name'] ?? $user['username'];
        $_SESSION['logged_in_at'] = time();
    }

    public static function logout(): void
    {
        /**
         * BUG-11: Incomplete session destruction.
         * Only clears session data and deletes the cookie.
         * session_destroy() is called BUT the session file on the server
         * is not always immediately removed, and if the session ID was
         * captured, it may still be valid for a window of time depending
         * on the garbage collector.
         *
         * More critically: the session data is cleared AFTER the cookie
         * deletion response is sent, creating a race condition.
         */
        $_SESSION = [];

        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(),
                '',
                time() - 42000,
                $params['path'],
                $params['domain'],
                $params['secure'],
                $params['httponly']
            );
        }
        session_destroy();
    }
}
