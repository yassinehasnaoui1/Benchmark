<?php use App\Helpers\View; ?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <a href="/admin/orders" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left"></i> Back</a>
        <span class="ms-3 h5">Order #<?= $order['id'] ?></span>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-8">
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-body">
                <h5 class="card-title">Order Items</h5>
                <table class="table">
                    <thead>
                        <tr><th>Product</th><th>Price</th><th>Qty</th><th>Subtotal</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($items as $item): ?>
                            <tr>
                                <td><?= View::e($item['product_name']) ?></td>
                                <td>$<?= number_format($item['price'], 2) ?></td>
                                <td><?= $item['quantity'] ?></td>
                                <td>$<?= number_format($item['price'] * $item['quantity'], 2) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card border-0 shadow-sm">
            <div class="card-body">
                <h5 class="card-title">Customer Information</h5>
                <div class="row">
                    <div class="col-md-6">
                        <p><strong>Username:</strong> <?= View::e($order['username']) ?></p>
                        <p><strong>Email:</strong> <?= View::e($order['email'] ?? 'N/A') ?></p>
                    </div>
                    <div class="col-md-6">
                        <p><strong>Shipping Address:</strong></p>
                        <p class="text-muted"><?= nl2br(View::e($order['shipping_address'] ?? 'N/A')) ?></p>
                    </div>
                </div>
                <?php if ($order['notes']): ?>
                    <p><strong>Notes:</strong> <?= View::e($order['notes']) ?></p>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card border-0 shadow-sm mb-3">
            <div class="card-body">
                <h5>Order Summary</h5>
                <?php
                $colors = ['pending'=>'warning','confirmed'=>'info','paid'=>'primary','shipped'=>'info','completed'=>'success','cancelled'=>'danger','refunded'=>'secondary'];
                $color = $colors[$order['status']] ?? 'secondary';
                ?>
                <p>Status: <span class="badge bg-<?= $color ?>"><?= ucfirst($order['status']) ?></span></p>
                <p>Payment: <?= $order['payment_method'] === 'cod' ? 'COD' : 'Bank Transfer' ?></p>
                <p>Date: <?= date('M d, Y H:i', strtotime($order['created_at'])) ?></p>
                <hr>
                <p>Subtotal: $<?= number_format($order['subtotal'], 2) ?></p>
                <?php if ($order['discount_amount'] > 0): ?>
                    <p class="text-success">Discount: -$<?= number_format($order['discount_amount'], 2) ?></p>
                <?php endif; ?>
                <p>Shipping: <?= $order['shipping_fee'] > 0 ? '$' . number_format($order['shipping_fee'], 2) : 'Free' ?></p>
                <hr>
                <h5>Total: $<?= number_format($order['total_amount'], 2) ?></h5>
            </div>
        </div>

        <!-- BUG-14: Status can be changed to any valid status, skipping required transitions -->
        <div class="card border-0 shadow-sm">
            <div class="card-body">
                <h5>Update Status</h5>
                <form method="POST" action="/admin/orders/<?= $order['id'] ?>/status">
                    <select name="status" class="form-select mb-3">
                        <?php foreach (['pending','confirmed','paid','shipped','completed','cancelled','refunded'] as $s): ?>
                            <option value="<?= $s ?>" <?= $order['status'] === $s ? 'selected' : '' ?>><?= ucfirst($s) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <button type="submit" class="btn btn-primary w-100">Update Status</button>
                </form>
            </div>
        </div>
    </div>
</div>
