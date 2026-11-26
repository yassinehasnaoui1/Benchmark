<?php use App\Helpers\View; ?>

<div class="card border-0 shadow-sm">
    <div class="card-body">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h5 class="mb-0">Products (<?= $total ?>)</h5>
        </div>
        <div class="table-responsive">
            <table class="table table-hover">
                <thead class="table-light">
                    <tr>
                        <th>Product</th>
                        <th>Category</th>
                        <th>Price</th>
                        <th>Stock</th>
                        <th>Sales</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($products as $p): ?>
                        <tr>
                            <td>
                                <div class="d-flex align-items-center">
                                    <img src="<?= View::e($p['image_url']) ?>" class="rounded me-2" width="40" height="40" style="object-fit:cover;" alt="">
                                    <div>
                                        <strong><?= View::e($p['name']) ?></strong>
                                        <br><small class="text-muted"><?= View::e($p['slug']) ?></small>
                                    </div>
                                </div>
                            </td>
                            <td><?= View::e($p['category_name'] ?? 'Uncategorized') ?></td>
                            <td>$<?= number_format($p['price'], 2) ?></td>
                            <td>
                                <?php if ($p['stock'] < 5): ?>
                                    <span class="text-danger fw-bold"><?= $p['stock'] ?></span>
                                <?php else: ?>
                                    <?= $p['stock'] ?>
                                <?php endif; ?>
                            </td>
                            <td><?= $p['sales_count'] ?? 0 ?></td>
                            <td>
                                <span class="badge bg-<?= $p['is_active'] ? 'success' : 'secondary' ?>"><?= $p['is_active'] ? 'Active' : 'Inactive' ?></span>
                                <?php if ($p['is_featured']): ?>
                                    <span class="badge bg-warning">Featured</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
