<?php use App\Helpers\View; ?>

<div class="card border-0 shadow-sm">
    <div class="card-body">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h5 class="mb-0">Users (<?= $total ?>)</h5>
            <form class="d-flex gap-2" method="GET">
                <input type="text" name="search" class="form-control form-control-sm" placeholder="Search users..." value="<?= View::e($search ?? '') ?>">
                <button class="btn btn-sm btn-primary">Search</button>
            </form>
        </div>
        <div class="table-responsive">
            <table class="table table-hover">
                <thead class="table-light">
                    <tr>
                        <th>User</th>
                        <th>Email</th>
                        <th>Role</th>
                        <th>Orders</th>
                        <th>Joined</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($users as $u): ?>
                        <tr>
                            <td>
                                <div class="d-flex align-items-center">
                                    <!-- BUG-05/08: SVG avatars rendered in admin context, enabling stored XSS -->
                                    <?php if ($u['avatar']): ?>
                                        <img src="<?= View::e($u['avatar']) ?>" class="rounded-circle me-2" width="32" height="32" style="object-fit:cover;" alt="">
                                    <?php else: ?>
                                        <i class="bi bi-person-circle me-2 fs-5 text-muted"></i>
                                    <?php endif; ?>
                                    <div>
                                        <!-- BUG-04 vector: display_name stored payload renders here and is used in analytics rawQuery -->
                                        <strong><?= View::e($u['display_name'] ?? $u['username']) ?></strong>
                                        <br><small class="text-muted">@<?= View::e($u['username']) ?></small>
                                    </div>
                                </div>
                            </td>
                            <td><?= View::e($u['email']) ?></td>
                            <td><span class="badge bg-<?= $u['role'] === 'admin' ? 'danger' : 'secondary' ?>"><?= ucfirst($u['role']) ?></span></td>
                            <td><?= $u['order_count'] ?? 0 ?></td>
                            <td class="text-muted small"><?= date('M d, Y', strtotime($u['created_at'])) ?></td>
                            <td>
                                <?php if ($u['is_verified']): ?>
                                    <span class="badge bg-success">Verified</span>
                                <?php else: ?>
                                    <span class="badge bg-warning">Unverified</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
