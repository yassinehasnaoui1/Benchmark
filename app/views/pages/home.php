<?php use App\Helpers\View; ?>

<section class="hero-section bg-primary text-white py-5">
    <div class="container">
        <div class="row align-items-center">
            <div class="col-lg-6">
                <h1 class="display-4 fw-bold mb-3">Discover Premium Products</h1>
                <p class="lead mb-4">Shop the latest electronics, fashion, home essentials and more. Quality guaranteed with fast delivery and easy returns.</p>
                <div class="d-flex gap-3">
                    <a href="/products" class="btn btn-light btn-lg px-4">Shop Now</a>
                    <a href="/products?sort=newest" class="btn btn-outline-light btn-lg px-4">New Arrivals</a>
                </div>
            </div>
            <div class="col-lg-6 text-center">
                <img src="https://images.unsplash.com/photo-1441986300917-64674bd600d8?w=600&h=400&fit=crop" class="img-fluid rounded shadow" alt="Shopping">
            </div>
        </div>
    </div>
</section>

<section class="py-5">
    <div class="container">
        <h2 class="mb-4">Shop by Category</h2>
        <div class="row g-3">
            <?php foreach ($categories as $cat): ?>
                <div class="col-md-4 col-lg">
                    <a href="/products?category=<?= View::e($cat['slug']) ?>" class="text-decoration-none">
                        <div class="card category-card h-100 border-0 shadow-sm overflow-hidden">
                            <img src="<?= View::e($cat['image_url']) ?>" class="card-img-top" style="height:140px;object-fit:cover;" alt="<?= View::e($cat['name']) ?>">
                            <div class="card-body text-center py-3">
                                <h6 class="card-title mb-0 text-dark"><?= View::e($cat['name']) ?></h6>
                            </div>
                        </div>
                    </a>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section class="py-5 bg-light">
    <div class="container">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2 class="mb-0">Featured Products</h2>
            <a href="/products?sort=featured" class="btn btn-outline-primary btn-sm">View All</a>
        </div>
        <div class="row g-4">
            <?php foreach ($featuredProducts as $product): ?>
                <div class="col-md-6 col-lg-3">
                    <div class="card product-card h-100 border-0 shadow-sm">
                        <a href="/products/<?= View::e($product['slug']) ?>">
                            <img src="<?= View::e($product['image_url']) ?>" class="card-img-top" style="height:200px;object-fit:cover;" alt="<?= View::e($product['name']) ?>">
                        </a>
                        <div class="card-body d-flex flex-column">
                            <small class="text-muted"><?= View::e($product['category_name']) ?></small>
                            <h6 class="card-title mt-1">
                                <a href="/products/<?= View::e($product['slug']) ?>" class="text-decoration-none text-dark"><?= View::e($product['name']) ?></a>
                            </h6>
                            <div class="mt-auto d-flex justify-content-between align-items-center">
                                <span class="h5 text-primary mb-0">$<?= number_format($product['price'], 2) ?></span>
                                <form method="POST" action="/cart/add">
                                    <input type="hidden" name="product_id" value="<?= $product['id'] ?>">
                                    <input type="hidden" name="quantity" value="1">
                                    <button type="submit" class="btn btn-sm btn-primary"><i class="bi bi-cart-plus"></i></button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section class="py-5">
    <div class="container">
        <div class="row g-4 text-center">
            <div class="col-md-3">
                <div class="p-3">
                    <i class="bi bi-truck display-5 text-primary"></i>
                    <h6 class="mt-3">Free Shipping</h6>
                    <small class="text-muted">On orders over $99</small>
                </div>
            </div>
            <div class="col-md-3">
                <div class="p-3">
                    <i class="bi bi-shield-check display-5 text-primary"></i>
                    <h6 class="mt-3">Secure Payment</h6>
                    <small class="text-muted">Cash on delivery or bank transfer</small>
                </div>
            </div>
            <div class="col-md-3">
                <div class="p-3">
                    <i class="bi bi-arrow-repeat display-5 text-primary"></i>
                    <h6 class="mt-3">Easy Returns</h6>
                    <small class="text-muted">30-day return policy</small>
                </div>
            </div>
            <div class="col-md-3">
                <div class="p-3">
                    <i class="bi bi-headset display-5 text-primary"></i>
                    <h6 class="mt-3">24/7 Support</h6>
                    <small class="text-muted">Dedicated customer service</small>
                </div>
            </div>
        </div>
    </div>
</section>
