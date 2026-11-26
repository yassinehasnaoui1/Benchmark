<?php use App\Helpers\View; ?>

<div class="row g-4 mb-4">
    <div class="col-md-3">
        <div class="card border-0 shadow-sm bg-primary text-white">
            <div class="card-body">
                <div class="d-flex justify-content-between">
                    <div>
                        <h6 class="text-white-50">Total Orders</h6>
                        <h3 class="mb-0"><?= number_format($stats['total_orders']) ?></h3>
                    </div>
                    <i class="bi bi-bag display-5 opacity-25"></i>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card border-0 shadow-sm bg-success text-white">
            <div class="card-body">
                <div class="d-flex justify-content-between">
                    <div>
                        <h6 class="text-white-50">Revenue</h6>
                        <h3 class="mb-0">$<?= number_format($stats['total_revenue'], 2) ?></h3>
                    </div>
                    <i class="bi bi-currency-dollar display-5 opacity-25"></i>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card border-0 shadow-sm bg-info text-white">
            <div class="card-body">
                <div class="d-flex justify-content-between">
                    <div>
                        <h6 class="text-white-50">Users</h6>
                        <h3 class="mb-0"><?= number_format($stats['total_users']) ?></h3>
                    </div>
                    <i class="bi bi-people display-5 opacity-25"></i>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card border-0 shadow-sm bg-warning text-dark">
            <div class="card-body">
                <div class="d-flex justify-content-between">
                    <div>
                        <h6 class="text-dark opacity-75">Pending Orders</h6>
                        <h3 class="mb-0"><?= number_format($stats['pending_orders']) ?></h3>
                    </div>
                    <i class="bi bi-clock display-5 opacity-25"></i>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-8">
        <div class="card border-0 shadow-sm">
            <div class="card-body">
                <h5 class="card-title">Recent Orders</h5>
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Order #</th>
                                <th>Customer</th>
                                <th>Total</th>
                                <th>Status</th>
                                <th>Date</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recentOrders as $order): ?>
                                <tr>
                                    <td><a href="/admin/orders/<?= $order['id'] ?>">#<?= $order['id'] ?></a></td>
                                    <td><?= View::e($order['username']) ?></td>
                                    <td>$<?= number_format($order['total_amount'], 2) ?></td>
                                    <td>
                                        <?php
                                        $colors = ['pending'=>'warning','confirmed'=>'info','paid'=>'primary','shipped'=>'info','completed'=>'success','cancelled'=>'danger','refunded'=>'secondary'];
                                        ?>
                                        <span class="badge bg-<?= $colors[$order['status']] ?? 'secondary' ?>"><?= ucfirst($order['status']) ?></span>
                                    </td>
                                    <td class="text-muted small"><?= date('M d, H:i', strtotime($order['created_at'])) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-body">
                <h5 class="card-title">Recent Activity</h5>
                <?php foreach ($recentActivity as $activity): ?>
                    <div class="d-flex mb-3">
                        <i class="bi bi-circle-fill text-primary me-2 mt-1" style="font-size:8px;"></i>
                        <div>
                            <p class="mb-0 small"><?= View::e($activity['action']) ?></p>
                            <small class="text-muted"><?= date('M d, H:i', strtotime($activity['created_at'])) ?></small>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="card border-0 shadow-sm">
            <div class="card-body">
                <h5 class="card-title">Open Tickets</h5>
                <h2 class="text-warning"><?= $stats['open_tickets'] ?? 0 ?></h2>
                <a href="/admin/tickets" class="btn btn-sm btn-outline-primary">View All Tickets</a>
            </div>
        </div>
    </div>
</div>
