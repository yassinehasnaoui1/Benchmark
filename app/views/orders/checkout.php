<?php use App\Helpers\View; use App\Helpers\Session; ?>

<div class="container py-4">
    <h2 class="mb-4">Checkout</h2>

    <form method="POST" action="/checkout">
        <div class="row g-4">
            <div class="col-lg-8">
                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-body">
                        <h5 class="card-title mb-3">Shipping Information</h5>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label">Full Name</label>
                                <input type="text" name="shipping_name" class="form-control" required
                                       value="<?= View::e(Session::get('display_name', '')) ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Phone Number</label>
                                <input type="tel" name="shipping_phone" class="form-control" required>
                            </div>
                            <div class="col-12">
                                <label class="form-label">Address</label>
                                <input type="text" name="shipping_address" class="form-control" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">City</label>
                                <input type="text" name="shipping_city" class="form-control" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">State/Province</label>
                                <input type="text" name="shipping_state" class="form-control" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">ZIP Code</label>
                                <input type="text" name="shipping_zip" class="form-control" required>
                            </div>
                            <div class="col-12">
                                <label class="form-label">Order Notes (optional)</label>
                                <textarea name="notes" class="form-control" rows="2" placeholder="Special delivery instructions..."></textarea>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="card border-0 shadow-sm">
                    <div class="card-body">
                        <h5 class="card-title mb-3">Payment Method</h5>
                        <div class="form-check mb-3">
                            <input class="form-check-input" type="radio" name="payment_method" id="cod" value="cod" checked>
                            <label class="form-check-label" for="cod">
                                <strong>Cash on Delivery (COD)</strong>
                                <br><small class="text-muted">Pay when your order arrives</small>
                            </label>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="radio" name="payment_method" id="bank" value="bank_transfer">
                            <label class="form-check-label" for="bank">
                                <strong>Bank Transfer</strong>
                                <br><small class="text-muted">Transfer to our bank account. Order will be confirmed after payment verification.</small>
                            </label>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-4">
                <div class="card border-0 shadow-sm">
                    <div class="card-body">
                        <h5 class="card-title">Order Review</h5>
                        <hr>
                        <?php foreach ($items as $item): ?>
                            <div class="d-flex justify-content-between mb-2">
                                <span class="text-muted small"><?= View::e($item['name']) ?> x<?= $item['quantity'] ?></span>
                                <span class="small">$<?= number_format($item['price'] * $item['quantity'], 2) ?></span>
                            </div>
                        <?php endforeach; ?>
                        <hr>
                        <div class="d-flex justify-content-between mb-2">
                            <span>Subtotal</span>
                            <span>$<?= number_format($subtotal, 2) ?></span>
                        </div>
                        <div class="d-flex justify-content-between mb-2">
                            <span>Shipping</span>
                            <span><?= $subtotal >= 99 ? 'Free' : '$9.99' ?></span>
                        </div>
                        <?php if (!empty($discount) && $discount > 0): ?>
                            <div class="d-flex justify-content-between mb-2 text-success">
                                <span>Discount</span>
                                <span>-$<?= number_format($discount, 2) ?></span>
                            </div>
                        <?php endif; ?>
                        <hr>
                        <div class="d-flex justify-content-between fw-bold h5">
                            <span>Total</span>
                            <span>$<?= number_format($total, 2) ?></span>
                        </div>

                        <button type="submit" class="btn btn-primary w-100 btn-lg mt-3">Place Order</button>
                        <a href="/cart" class="btn btn-outline-secondary w-100 mt-2 btn-sm">Back to Cart</a>
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>
