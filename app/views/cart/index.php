<?php use App\Helpers\View; ?>

<div class="container py-4">
    <h2 class="mb-4">Shopping Cart</h2>

    <?php if (empty($items)): ?>
        <div class="text-center py-5">
            <i class="bi bi-cart-x display-3 text-muted"></i>
            <p class="mt-3 text-muted">Your cart is empty.</p>
            <a href="/products" class="btn btn-primary">Continue Shopping</a>
        </div>
    <?php else: ?>
        <div class="row g-4">
            <div class="col-lg-8">
                <div class="card border-0 shadow-sm">
                    <div class="card-body p-0">
                        <table class="table table-borderless mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th style="width:50%">Product</th>
                                    <th>Price</th>
                                    <th>Quantity</th>
                                    <th>Total</th>
                                    <th></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($items as $item): ?>
                                    <tr class="align-middle">
                                        <td>
                                            <div class="d-flex align-items-center">
                                                <img src="<?= View::e($item['image_url']) ?>" class="rounded me-3" width="60" height="60" style="object-fit:cover;" alt="">
                                                <div>
                                                    <a href="/products/<?= View::e($item['slug']) ?>" class="text-decoration-none text-dark fw-medium"><?= View::e($item['name']) ?></a>
                                                </div>
                                            </div>
                                        </td>
                                        <td>$<?= number_format($item['price'], 2) ?></td>
                                        <td>
                                            <form method="POST" action="/cart/update" class="d-flex align-items-center">
                                                <input type="hidden" name="item_id" value="<?= $item['id'] ?>">
                                                <input type="number" name="quantity" value="<?= $item['quantity'] ?>" min="1" class="form-control form-control-sm" style="width:70px;" onchange="this.form.submit()">
                                            </form>
                                        </td>
                                        <td class="fw-bold">$<?= number_format($item['price'] * $item['quantity'], 2) ?></td>
                                        <td>
                                            <form method="POST" action="/cart/remove">
                                                <input type="hidden" name="item_id" value="<?= $item['id'] ?>">
                                                <button type="submit" class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="col-lg-4">
                <div class="card border-0 shadow-sm">
                    <div class="card-body">
                        <h5 class="card-title">Order Summary</h5>
                        <hr>
                        <div class="d-flex justify-content-between mb-2">
                            <span>Subtotal (<?= $itemCount ?> items)</span>
                            <span>$<?= number_format($subtotal, 2) ?></span>
                        </div>
                        <div class="d-flex justify-content-between mb-2">
                            <span>Shipping</span>
                            <span class="<?= $subtotal >= 99 ? 'text-success' : '' ?>"><?= $subtotal >= 99 ? 'Free' : '$9.99' ?></span>
                        </div>

                        <?php if (!empty($appliedCoupon)): ?>
                            <div class="d-flex justify-content-between mb-2 text-success">
                                <span>Coupon (<?= View::e($appliedCoupon['code']) ?>)</span>
                                <span>-$<?= number_format($discount, 2) ?></span>
                            </div>
                        <?php endif; ?>

                        <hr>
                        <div class="d-flex justify-content-between fw-bold h5">
                            <span>Total</span>
                            <span>$<?= number_format($total, 2) ?></span>
                        </div>

                        <form method="POST" action="/api/coupon/apply" class="mb-3">
                            <div class="input-group input-group-sm">
                                <input type="text" name="coupon_code" class="form-control" placeholder="Coupon code">
                                <button class="btn btn-outline-primary" type="submit">Apply</button>
                            </div>
                        </form>

                        <a href="/checkout" class="btn btn-primary w-100 btn-lg">Proceed to Checkout</a>
                        <a href="/products" class="btn btn-outline-secondary w-100 mt-2">Continue Shopping</a>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>
