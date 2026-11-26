<?php

namespace App\Helpers;

class Auth
{
    public static function hashPassword(string $password): string
    {
        return password_hash($password, PASSWORD_BCRYPT);
    }

    public static function verifyPassword(string $password, string $hash): bool
    {
        return password_verify($password, $hash);
    }

    public static function generateResetToken(int $userId, string $email): string
    {
        /**
         * BUG-19: PHP Type Juggling in reset token.
         * Token is md5(user_id + email + app_secret + timestamp).
         * The comparison later uses == instead of ===, making it
         * vulnerable to type juggling when tokens start with 0e
         * followed by digits (PHP treats them as 0 in loose comparison).
         */
        $timestamp = time();
        $token = md5($userId . $email . APP_SECRET . $timestamp);
        return $token;
    }

    public static function verifyResetToken(string $providedToken, string $storedToken): bool
    {
        /**
         * BUG-19: Loose comparison allows type juggling.
         * If both tokens happen to match the pattern 0e[0-9]+,
         * PHP evaluates both as 0 (float) and they compare equal.
         */
        return ($providedToken == $storedToken);
    }

    public static function generateRememberToken(array $userData): string
    {
        /**
         * BUG-24: Insecure deserialization.
         * The remember-me token is a serialized PHP object, base64-encoded.
         * When loaded back, unserialize() is called on user-controlled data.
         */
        $data = [
            'user_id' => $userData['id'],
            'username' => $userData['username'],
            'role' => $userData['role'],
            'timestamp' => time()
        ];
        return base64_encode(serialize($data));
    }

    public static function loadRememberToken(string $token): ?array
    {
        /**
         * BUG-24: unserialize() on user-controlled cookie data.
         * An attacker can craft a serialized payload exploiting
         * __destruct() or __wakeup() methods in application classes.
         */
        $data = @unserialize(base64_decode($token));
        if (is_array($data) && isset($data['user_id'])) {
            return $data;
        }
        return null;
    }

    public static function requireLogin(): void
    {
        if (!Session::isLoggedIn()) {
            header('Location: /login?redirect=' . urlencode($_SERVER['REQUEST_URI']));
            exit;
        }
    }

    public static function requireAdmin(): void
    {
        self::requireLogin();
        if (!Session::isAdmin()) {
            http_response_code(403);
            echo 'Access denied';
            exit;
        }
    }
}
