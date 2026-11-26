<?php use App\Helpers\View; use App\Helpers\Session; ?>

<div class="container py-4">
    <nav aria-label="breadcrumb">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="/">Home</a></li>
            <li class="breadcrumb-item"><a href="/products">Products</a></li>
            <li class="breadcrumb-item"><a href="/products?category=<?= View::e($product['category_slug']) ?>"><?= View::e($product['category_name']) ?></a></li>
            <li class="breadcrumb-item active"><?= View::e($product['name']) ?></li>
        </ol>
    </nav>

    <div class="row g-4">
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm">
                <img src="<?= View::e($product['image_url']) ?>" class="card-img-top" style="max-height:500px;object-fit:contain;background:#f8f9fa;" alt="<?= View::e($product['name']) ?>">
            </div>
        </div>
        <div class="col-lg-6">
            <span class="badge bg-primary mb-2"><?= View::e($product['category_name']) ?></span>
            <h1 class="h2 mb-3"><?= View::e($product['name']) ?></h1>

            <?php if ($reviewCount > 0): ?>
                <div class="mb-3">
                    <?php for ($i = 1; $i <= 5; $i++): ?>
                        <i class="bi bi-star<?= $i <= round($avgRating) ? '-fill' : '' ?> text-warning"></i>
                    <?php endfor; ?>
                    <span class="ms-2 text-muted"><?= $avgRating ?> (<?= $reviewCount ?> reviews)</span>
                </div>
            <?php endif; ?>

            <h3 class="text-primary mb-3">$<?= number_format($product['price'], 2) ?></h3>

            <p class="text-muted"><?= nl2br(View::e($product['description'])) ?></p>

            <div class="mb-3">
                <?php if ($product['stock'] > 0): ?>
                    <span class="badge bg-success"><i class="bi bi-check-circle"></i> In Stock (<?= $product['stock'] ?> available)</span>
                <?php else: ?>
                    <span class="badge bg-danger"><i class="bi bi-x-circle"></i> Out of Stock</span>
                <?php endif; ?>
            </div>

            <?php if ($product['stock'] > 0): ?>
                <form method="POST" action="/cart/add" class="mb-4">
                    <input type="hidden" name="product_id" value="<?= $product['id'] ?>">
                    <div class="d-flex align-items-center gap-3">
                        <div class="input-group" style="width:120px;">
                            <button class="btn btn-outline-secondary qty-minus" type="button">-</button>
                            <input type="number" name="quantity" value="1" min="1" max="<?= $product['stock'] ?>" class="form-control text-center">
                            <button class="btn btn-outline-secondary qty-plus" type="button">+</button>
                        </div>
                        <button type="submit" class="btn btn-primary btn-lg flex-grow-1">
                            <i class="bi bi-cart-plus"></i> Add to Cart
                        </button>
                    </div>
                </form>
            <?php endif; ?>

            <div class="border-top pt-3 mt-3">
                <div class="row text-muted small">
                    <div class="col-6"><i class="bi bi-truck"></i> Free shipping on orders over $99</div>
                    <div class="col-6"><i class="bi bi-arrow-repeat"></i> 30-day easy returns</div>
                </div>
            </div>
        </div>
    </div>

    <section class="mt-5">
        <h4>Customer Reviews</h4>
        <hr>

        <?php if (Session::isLoggedIn()): ?>
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-body">
                    <h6>Write a Review</h6>
                    <form method="POST" action="/reviews">
                        <input type="hidden" name="product_id" value="<?= $product['id'] ?>">
                        <div class="mb-3">
                            <label class="form-label">Rating</label>
                            <select name="rating" class="form-select" style="width:auto;" required>
                                <option value="5">5 - Excellent</option>
                                <option value="4">4 - Good</option>
                                <option value="3">3 - Average</option>
                                <option value="2">2 - Below Average</option>
                                <option value="1">1 - Poor</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <textarea name="comment" class="form-control" rows="3" placeholder="Share your experience..."></textarea>
                        </div>
                        <button type="submit" class="btn btn-primary btn-sm">Submit Review</button>
                    </form>
                </div>
            </div>
        <?php endif; ?>

        <?php if (empty($reviews)): ?>
            <p class="text-muted">No reviews yet. Be the first to review this product!</p>
        <?php else: ?>
            <?php foreach ($reviews as $review): ?>
                <div class="mb-4 pb-3 border-bottom">
                    <div class="d-flex align-items-center mb-2">
                        <?php if ($review['avatar']): ?>
                            <img src="<?= View::e($review['avatar']) ?>" class="rounded-circle me-2" width="32" height="32" alt="">
                        <?php else: ?>
                            <i class="bi bi-person-circle me-2 fs-4"></i>
                        <?php endif; ?>
                        <strong><?= View::e($review['display_name'] ?? $review['username']) ?></strong>
                        <span class="ms-3">
                            <?php for ($i = 1; $i <= 5; $i++): ?>
                                <i class="bi bi-star<?= $i <= $review['rating'] ? '-fill' : '' ?> text-warning small"></i>
                            <?php endfor; ?>
                        </span>
                        <small class="text-muted ms-auto"><?= date('M d, Y', strtotime($review['created_at'])) ?></small>
                    </div>
                    <p class="mb-0 text-muted"><?= nl2br(View::e($review['comment'])) ?></p>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </section>

    <?php if (!empty($relatedProducts)): ?>
        <section class="mt-5">
            <h4>Related Products</h4>
            <div class="row g-4 mt-2">
                <?php foreach ($relatedProducts as $rp): ?>
                    <div class="col-md-3">
                        <div class="card product-card h-100 border-0 shadow-sm">
                            <a href="/products/<?= View::e($rp['slug']) ?>">
                                <img src="<?= View::e($rp['image_url']) ?>" class="card-img-top" style="height:160px;object-fit:cover;" alt="<?= View::e($rp['name']) ?>">
                            </a>
                            <div class="card-body">
                                <h6><a href="/products/<?= View::e($rp['slug']) ?>" class="text-decoration-none text-dark"><?= View::e($rp['name']) ?></a></h6>
                                <span class="text-primary fw-bold">$<?= number_format($rp['price'], 2) ?></span>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endif; ?>
</div>
