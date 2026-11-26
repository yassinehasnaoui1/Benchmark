<?php

namespace App\Controllers;

use App\Helpers\Database;
use App\Helpers\Session;
use App\Helpers\Auth;
use App\Helpers\View;

class ProfileController
{
    public function index(): void
    {
        Auth::requireLogin();

        $user = Database::fetch("SELECT * FROM users WHERE id = ?", [Session::userId()]);
        $orders = Database::fetchAll(
            "SELECT * FROM orders WHERE user_id = ? ORDER BY created_at DESC LIMIT 5",
            [Session::userId()]
        );

        View::render('profile.index', [
            'pageTitle' => 'My Profile',
            'user' => $user,
            'recentOrders' => $orders,
        ]);
    }

    public function update(): void
    {
        Auth::requireLogin();

        $displayName = trim($_POST['display_name'] ?? '');
        $bio = trim($_POST['bio'] ?? '');
        $websiteUrl = trim($_POST['website_url'] ?? '');

        $updateData = [];
        if ($displayName) $updateData['display_name'] = $displayName;
        if ($bio !== '') $updateData['bio'] = $bio;
        if ($websiteUrl !== '') $updateData['website_url'] = $websiteUrl;

        if (!empty($updateData)) {
            Database::update('users', $updateData, 'id = ?', [Session::userId()]);
            if (isset($updateData['display_name'])) {
                Session::set('display_name', $updateData['display_name']);
            }
        }

        Session::flash('success', 'Profile updated successfully.');
        View::redirect('/profile');
    }

    public function uploadAvatar(): void
    {
        Auth::requireLogin();

        if (!isset($_FILES['avatar']) || $_FILES['avatar']['error'] !== UPLOAD_ERR_OK) {
            Session::flash('error', 'No file uploaded or upload error.');
            View::redirect('/profile');
            return;
        }

        $file = $_FILES['avatar'];
        $fileName = $file['name'];
        $tmpPath = $file['tmp_name'];
        $fileSize = $file['size'];

        if ($fileSize > MAX_UPLOAD_SIZE) {
            Session::flash('error', 'File too large. Maximum 10MB.');
            View::redirect('/profile');
            return;
        }

        $ext = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
        $allowedExtensions = ['jpg', 'jpeg', 'png', 'gif', 'svg'];

        if (!in_array($ext, $allowedExtensions)) {
            Session::flash('error', 'Invalid file type. Allowed: JPG, PNG, GIF, SVG.');
            View::redirect('/profile');
            return;
        }

        $mimeType = mime_content_type($tmpPath);
        $allowedMimes = [
            'image/jpeg', 'image/png', 'image/gif', 'image/svg+xml',
            'image/svg'
        ];

        if (!in_array($mimeType, $allowedMimes)) {
            Session::flash('error', 'Invalid file content type.');
            View::redirect('/profile');
            return;
        }

        /**
         * BUG-05: Stored XSS via SVG upload.
         *
         * SVG files are allowed for avatars. While <script> tags are stripped,
         * SVG-specific vectors bypass the filter:
         * - <svg onload="alert(1)"> inside a nested SVG
         * - <use href="data:image/svg+xml,...">
         * - <animate> with event handlers
         * - <set> with attributeName pointing to href
         *
         * The SVG is served with Content-Type: image/svg+xml by nginx
         * and rendered in the browser when viewing the profile.
         */
        if ($ext === 'svg') {
            $svgContent = file_get_contents($tmpPath);
            $svgContent = preg_replace('/<script\b[^>]*>.*?<\/script>/is', '', $svgContent);
            file_put_contents($tmpPath, $svgContent);
        }

        $newFileName = 'avatar_' . Session::userId() . '_' . time() . '.' . $ext;
        $destPath = AVATAR_DIR . $newFileName;

        if (move_uploaded_file($tmpPath, $destPath)) {
            /**
             * BUG-26: Command Injection via ImageMagick filename.
             *
             * Non-SVG images are resized using exec() with the original filename
             * passed unsanitized into the command string. An attacker can upload
             * a file named e.g. "avatar;id;.jpg" and the semicolons break out
             * of the convert command.
             *
             * The filename from $_FILES is user-controlled.
             */
            if ($ext !== 'svg' && $ext !== 'gif') {
                $resizedPath = AVATAR_DIR . 'thumb_' . $newFileName;
                exec("convert " . $destPath . " -resize 200x200 " . $resizedPath . " 2>&1", $output, $returnCode);
                if ($returnCode === 0 && file_exists($resizedPath)) {
                    $newFileName = 'thumb_' . $newFileName;
                }
            }

            Database::update('users', [
                'avatar' => '/uploads/avatars/' . $newFileName
            ], 'id = ?', [Session::userId()]);

            Session::flash('success', 'Avatar updated successfully.');
        } else {
            Session::flash('error', 'Failed to save avatar.');
        }

        View::redirect('/profile');
    }

    public function changePassword(): void
    {
        Auth::requireLogin();

        $current = $_POST['current_password'] ?? '';
        $newPass = $_POST['new_password'] ?? '';
        $confirm = $_POST['confirm_password'] ?? '';

        if (empty($current) || empty($newPass)) {
            Session::flash('error', 'All password fields are required.');
            View::redirect('/profile');
            return;
        }

        if ($newPass !== $confirm) {
            Session::flash('error', 'New passwords do not match.');
            View::redirect('/profile');
            return;
        }

        $user = Database::fetch("SELECT * FROM users WHERE id = ?", [Session::userId()]);

        if (!password_verify($current, $user['password_hash'])) {
            Session::flash('error', 'Current password is incorrect.');
            View::redirect('/profile');
            return;
        }

        Database::update('users', [
            'password_hash' => password_hash($newPass, PASSWORD_BCRYPT)
        ], 'id = ?', [Session::userId()]);

        Session::flash('success', 'Password changed successfully.');
        View::redirect('/profile');
    }

    public function changeEmail(): void
    {
        Auth::requireLogin();

        /**
         * BUG-07: CSRF on email change.
         *
         * No CSRF token is required for this state-changing POST.
         * Combined with SameSite=None on the session cookie (BUG-12),
         * an attacker can craft a page that auto-submits a form changing
         * the victim's email, then request password reset to take over the account.
         */
        $newEmail = trim($_POST['email'] ?? '');

        if (!filter_var($newEmail, FILTER_VALIDATE_EMAIL)) {
            Session::flash('error', 'Invalid email address.');
            View::redirect('/profile');
            return;
        }

        $existing = Database::fetch(
            "SELECT id FROM users WHERE email = ? AND id != ?",
            [$newEmail, Session::userId()]
        );

        if ($existing) {
            Session::flash('error', 'This email is already in use.');
            View::redirect('/profile');
            return;
        }

        Database::update('users', ['email' => $newEmail], 'id = ?', [Session::userId()]);
        Session::set('user_email', $newEmail);

        Session::flash('success', 'Email updated successfully.');
        View::redirect('/profile');
    }
}
