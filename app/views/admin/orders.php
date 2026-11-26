<?php use App\Helpers\View; ?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <form class="d-flex gap-2" method="GET" action="/admin/orders">
            <select name="status" class="form-select form-select-sm" style="width:auto;" onchange="this.form.submit()">
                <option value="">All Status</option>
                <?php foreach (['pending','confirmed','paid','shipped','completed','cancelled','refunded'] as $s): ?>
                    <option value="<?= $s ?>" <?= ($filterStatus ?? '') === $s ? 'selected' : '' ?>><?= ucfirst($s) ?></option>
                <?php endforeach; ?>
            </select>
            <input type="text" name="search" class="form-control form-control-sm" placeholder="Search by order # or customer..." value="<?= View::e($search ?? '') ?>" style="width:250px;">
            <button type="submit" class="btn btn-sm btn-primary">Filter</button>
        </form>
    </div>
    <a href="/api/export?type=orders&format=csv" class="btn btn-sm btn-outline-secondary"><i class="bi bi-download"></i> Export CSV</a>
</div>

<div class="card border-0 shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead class="table-light">
                <tr>
                    <th>Order #</th>
                    <th>Customer</th>
                    <th>Items</th>
                    <th>Total</th>
                    <th>Payment</th>
                    <th>Status</th>
                    <th>Date</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($orders as $order): ?>
                    <tr>
                        <td class="fw-bold">#<?= $order['id'] ?></td>
                        <td>
                            <span><?= View::e($order['username']) ?></span>
                            <?php if (!empty($order['display_name'])): ?>
                                <br><small class="text-muted"><?= View::e($order['display_name']) ?></small>
                            <?php endif; ?>
                        </td>
                        <td><?= $order['item_count'] ?></td>
                        <td>$<?= number_format($order['total_amount'], 2) ?></td>
                        <td><small><?= $order['payment_method'] === 'cod' ? 'COD' : 'Bank' ?></small></td>
                        <td>
                            <?php
                            $colors = ['pending'=>'warning','confirmed'=>'info','paid'=>'primary','shipped'=>'info','completed'=>'success','cancelled'=>'danger','refunded'=>'secondary'];
                            ?>
                            <span class="badge bg-<?= $colors[$order['status']] ?? 'secondary' ?>"><?= ucfirst($order['status']) ?></span>
                        </td>
                        <td class="text-muted small"><?= date('M d, Y', strtotime($order['created_at'])) ?></td>
                        <td>
                            <a href="/admin/orders/<?= $order['id'] ?>" class="btn btn-sm btn-outline-primary">View</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php if (!empty($totalPages) && $totalPages > 1): ?>
    <nav class="mt-4">
        <ul class="pagination justify-content-center">
            <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                <li class="page-item <?= $i === ($page ?? 1) ? 'active' : '' ?>">
                    <a class="page-link" href="?page=<?= $i ?>&status=<?= View::e($filterStatus ?? '') ?>&search=<?= View::e($search ?? '') ?>"><?= $i ?></a>
                </li>
            <?php endfor; ?>
        </ul>
    </nav>
<?php endif; ?>
