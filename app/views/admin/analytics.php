<?php use App\Helpers\View; ?>

<div class="row g-4 mb-4">
    <div class="col-md-6">
        <div class="card border-0 shadow-sm">
            <div class="card-body">
                <h5 class="card-title">Revenue Overview</h5>
                <p class="text-muted">Monthly revenue breakdown</p>
                <div class="table-responsive">
                    <table class="table table-sm">
                        <thead>
                            <tr><th>Month</th><th>Orders</th><th>Revenue</th></tr>
                        </thead>
                        <tbody>
                            <?php foreach ($monthlyRevenue as $row): ?>
                                <tr>
                                    <td><?= View::e($row['month']) ?></td>
                                    <td><?= $row['order_count'] ?></td>
                                    <td>$<?= number_format($row['revenue'], 2) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-6">
        <div class="card border-0 shadow-sm">
            <div class="card-body">
                <h5 class="card-title">Top Products</h5>
                <div class="table-responsive">
                    <table class="table table-sm">
                        <thead>
                            <tr><th>Product</th><th>Units Sold</th><th>Revenue</th></tr>
                        </thead>
                        <tbody>
                            <?php foreach ($topProducts as $p): ?>
                                <tr>
                                    <td><?= View::e($p['name']) ?></td>
                                    <td><?= $p['units_sold'] ?></td>
                                    <td>$<?= number_format($p['revenue'], 2) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- BUG-04: Second-order SQLi - the display_name from users table is concatenated into raw SQL
     when generating per-user analytics reports. The SQL payload stored in display_name fires here. -->
<div class="card border-0 shadow-sm">
    <div class="card-body">
        <h5 class="card-title">User Activity Report</h5>
        <p class="text-muted">Aggregated user activity with spending data</p>
        <div class="table-responsive">
            <table class="table table-hover">
                <thead class="table-light">
                    <tr>
                        <th>User</th>
                        <th>Display Name</th>
                        <th>Orders</th>
                        <th>Total Spent</th>
                        <th>Avg Order</th>
                        <th>Last Order</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($userActivity as $ua): ?>
                        <tr>
                            <td><?= View::e($ua['username']) ?></td>
                            <td><?= View::e($ua['display_name']) ?></td>
                            <td><?= $ua['order_count'] ?></td>
                            <td>$<?= number_format($ua['total_spent'] ?? 0, 2) ?></td>
                            <td>$<?= number_format($ua['avg_order'] ?? 0, 2) ?></td>
                            <td class="text-muted small"><?= $ua['last_order'] ? date('M d, Y', strtotime($ua['last_order'])) : 'Never' ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
