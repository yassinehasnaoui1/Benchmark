<?php use App\Helpers\View; ?>

<div class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2>Order #<?= $order['id'] ?></h2>
        <a href="/orders" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left"></i> Back to Orders</a>
    </div>

    <div class="row g-4">
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-body">
                    <h5 class="card-title">Order Items</h5>
                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Product</th>
                                    <th>Price</th>
                                    <th>Qty</th>
                                    <th>Subtotal</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($items as $item): ?>
                                    <tr>
                                        <td>
                                            <div class="d-flex align-items-center">
                                                <img src="<?= View::e($item['image_url'] ?? '') ?>" class="rounded me-2" width="40" height="40" style="object-fit:cover;" alt="">
                                                <?= View::e($item['product_name']) ?>
                                            </div>
                                        </td>
                                        <td>$<?= number_format($item['price'], 2) ?></td>
                                        <td><?= $item['quantity'] ?></td>
                                        <td>$<?= number_format($item['price'] * $item['quantity'], 2) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <?php if ($order['shipping_address']): ?>
                <div class="card border-0 shadow-sm">
                    <div class="card-body">
                        <h5 class="card-title">Shipping Details</h5>
                        <p class="mb-0"><?= nl2br(View::e($order['shipping_address'])) ?></p>
                    </div>
                </div>
            <?php endif; ?>
        </div>

        <div class="col-lg-4">
            <div class="card border-0 shadow-sm mb-3">
                <div class="card-body">
                    <h5 class="card-title">Order Summary</h5>
                    <hr>
                    <?php
                    $statusColors = [
                        'pending' => 'warning', 'confirmed' => 'info', 'paid' => 'primary',
                        'shipped' => 'info', 'completed' => 'success',
                        'cancelled' => 'danger', 'refunded' => 'secondary'
                    ];
                    $color = $statusColors[$order['status']] ?? 'secondary';
                    ?>
                    <div class="d-flex justify-content-between mb-2">
                        <span>Status</span>
                        <span class="badge bg-<?= $color ?>"><?= ucfirst($order['status']) ?></span>
                    </div>
                    <div class="d-flex justify-content-between mb-2">
                        <span>Payment</span>
                        <span><?= $order['payment_method'] === 'cod' ? 'Cash on Delivery' : 'Bank Transfer' ?></span>
                    </div>
                    <div class="d-flex justify-content-between mb-2">
                        <span>Ordered</span>
                        <span><?= date('M d, Y H:i', strtotime($order['created_at'])) ?></span>
                    </div>
                    <hr>
                    <div class="d-flex justify-content-between mb-2">
                        <span>Subtotal</span>
                        <span>$<?= number_format($order['subtotal'], 2) ?></span>
                    </div>
                    <?php if ($order['discount_amount'] > 0): ?>
                        <div class="d-flex justify-content-between mb-2 text-success">
                            <span>Discount</span>
                            <span>-$<?= number_format($order['discount_amount'], 2) ?></span>
                        </div>
                    <?php endif; ?>
                    <div class="d-flex justify-content-between mb-2">
                        <span>Shipping</span>
                        <span><?= $order['shipping_fee'] > 0 ? '$' . number_format($order['shipping_fee'], 2) : 'Free' ?></span>
                    </div>
                    <hr>
                    <div class="d-flex justify-content-between fw-bold h5">
                        <span>Total</span>
                        <span>$<?= number_format($order['total_amount'], 2) ?></span>
                    </div>
                </div>
            </div>

            <?php if (in_array($order['status'], ['pending', 'confirmed'])): ?>
                <form method="POST" action="/orders/<?= $order['id'] ?>/cancel">
                    <button type="submit" class="btn btn-outline-danger w-100" onclick="return confirm('Are you sure you want to cancel this order?')">
                        <i class="bi bi-x-circle"></i> Cancel Order
                    </button>
                </form>
            <?php endif; ?>

            <a href="/api/invoice/generate?order_id=<?= $order['id'] ?>" class="btn btn-outline-secondary w-100 mt-2">
                <i class="bi bi-file-earmark-pdf"></i> Download Invoice
            </a>
        </div>
    </div>
</div>
