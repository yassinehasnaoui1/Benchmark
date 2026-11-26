<?php use App\Helpers\View; use App\Helpers\Session; ?>

<div class="container py-4">
    <h2 class="mb-4">My Profile</h2>

    <div class="row g-4">
        <div class="col-lg-4">
            <div class="card border-0 shadow-sm text-center">
                <div class="card-body p-4">
                    <?php if ($user['avatar']): ?>
                        <img src="<?= View::e($user['avatar']) ?>" class="rounded-circle mb-3" width="120" height="120" style="object-fit:cover;" alt="Avatar">
                    <?php else: ?>
                        <i class="bi bi-person-circle display-1 text-muted"></i>
                    <?php endif; ?>
                    <h5><?= View::e($user['display_name'] ?? $user['username']) ?></h5>
                    <p class="text-muted mb-1">@<?= View::e($user['username']) ?></p>
                    <p class="text-muted small">Member since <?= date('M Y', strtotime($user['created_at'])) ?></p>

                    <!-- BUG-05: SVG upload allows stored XSS via event handlers -->
                    <form method="POST" action="/profile/avatar" enctype="multipart/form-data">
                        <div class="mb-2">
                            <input type="file" name="avatar" class="form-control form-control-sm" accept="image/*,.svg">
                        </div>
                        <button type="submit" class="btn btn-sm btn-outline-primary">Update Avatar</button>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-lg-8">
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-body">
                    <h5 class="card-title">Profile Information</h5>
                    <form method="POST" action="/profile">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label">Username</label>
                                <input type="text" class="form-control" value="<?= View::e($user['username']) ?>" disabled>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Display Name</label>
                                <input type="text" name="display_name" class="form-control" value="<?= View::e($user['display_name'] ?? '') ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Email</label>
                                <input type="email" class="form-control" value="<?= View::e($user['email']) ?>" disabled>
                                <a href="#changeEmail" data-bs-toggle="collapse" class="small">Change email</a>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Phone</label>
                                <input type="tel" name="phone" class="form-control" value="<?= View::e($user['phone'] ?? '') ?>">
                            </div>
                            <div class="col-12">
                                <label class="form-label">Address</label>
                                <textarea name="address" class="form-control" rows="2"><?= View::e($user['address'] ?? '') ?></textarea>
                            </div>
                        </div>
                        <button type="submit" class="btn btn-primary mt-3">Save Changes</button>
                    </form>
                </div>
            </div>

            <!-- BUG-07: No CSRF token on email change form -->
            <div class="collapse mb-4" id="changeEmail">
                <div class="card border-0 shadow-sm">
                    <div class="card-body">
                        <h5 class="card-title">Change Email Address</h5>
                        <form method="POST" action="/profile/email">
                            <div class="mb-3">
                                <label class="form-label">New Email</label>
                                <input type="email" name="new_email" class="form-control" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Current Password</label>
                                <input type="password" name="current_password" class="form-control" required>
                            </div>
                            <button type="submit" class="btn btn-primary btn-sm">Update Email</button>
                        </form>
                    </div>
                </div>
            </div>

            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <h5 class="card-title">Change Password</h5>
                    <form method="POST" action="/profile/password">
                        <div class="row g-3">
                            <div class="col-md-4">
                                <label class="form-label">Current Password</label>
                                <input type="password" name="current_password" class="form-control" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">New Password</label>
                                <input type="password" name="new_password" class="form-control" required minlength="8">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Confirm Password</label>
                                <input type="password" name="confirm_password" class="form-control" required>
                            </div>
                        </div>
                        <button type="submit" class="btn btn-primary mt-3">Change Password</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
