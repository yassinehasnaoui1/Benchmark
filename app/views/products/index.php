<?php use App\Helpers\View; ?>

<div class="container py-4">
    <div class="row">
        <div class="col-lg-3 mb-4">
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <h6 class="card-title fw-bold">Categories</h6>
                    <ul class="list-unstyled mb-0">
                        <li class="mb-2">
                            <a href="/products" class="text-decoration-none <?= empty($activeCategory) ? 'fw-bold text-primary' : 'text-dark' ?>">
                                All Products <span class="text-muted">(<?= $total ?>)</span>
                            </a>
                        </li>
                        <?php foreach ($categories as $cat): ?>
                            <li class="mb-2">
                                <a href="/products?category=<?= View::e($cat['slug']) ?>"
                                   class="text-decoration-none <?= ($activeCategory && $activeCategory['slug'] === $cat['slug']) ? 'fw-bold text-primary' : 'text-dark' ?>">
                                    <?= View::e($cat['name']) ?>
                                </a>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            </div>

            <div class="card border-0 shadow-sm mt-3">
                <div class="card-body">
                    <h6 class="card-title fw-bold">Sort By</h6>
                    <?php
                    $baseUrl = '/products?' . ($activeCategory ? 'category=' . View::e($activeCategory['slug']) . '&' : '') . ($search ? 'q=' . View::e($search) . '&' : '');
                    ?>
                    <ul class="list-unstyled mb-0">
                        <li class="mb-1"><a href="<?= $baseUrl ?>sort=featured" class="text-decoration-none <?= $sort==='featured'?'fw-bold text-primary':'text-dark' ?>">Featured</a></li>
                        <li class="mb-1"><a href="<?= $baseUrl ?>sort=newest" class="text-decoration-none <?= $sort==='newest'?'fw-bold text-primary':'text-dark' ?>">Newest</a></li>
                        <li class="mb-1"><a href="<?= $baseUrl ?>sort=price_asc" class="text-decoration-none <?= $sort==='price_asc'?'fw-bold text-primary':'text-dark' ?>">Price: Low to High</a></li>
                        <li class="mb-1"><a href="<?= $baseUrl ?>sort=price_desc" class="text-decoration-none <?= $sort==='price_desc'?'fw-bold text-primary':'text-dark' ?>">Price: High to Low</a></li>
                        <li class="mb-1"><a href="<?= $baseUrl ?>sort=name" class="text-decoration-none <?= $sort==='name'?'fw-bold text-primary':'text-dark' ?>">Name A-Z</a></li>
                    </ul>
                </div>
            </div>
        </div>

        <div class="col-lg-9">
            <?php if ($search): ?>
                <div class="mb-3">
                    <h5>Search results for "<?= View::e($search) ?>" <small class="text-muted">(<?= $total ?> results)</small></h5>
                </div>
            <?php elseif ($activeCategory): ?>
                <div class="mb-3">
                    <h5><?= View::e($activeCategory['name']) ?> <small class="text-muted">(<?= $total ?> products)</small></h5>
                    <?php if ($activeCategory['description']): ?>
                        <p class="text-muted"><?= View::e($activeCategory['description']) ?></p>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <?php if (empty($products)): ?>
                <div class="text-center py-5">
                    <i class="bi bi-search display-3 text-muted"></i>
                    <p class="mt-3 text-muted">No products found. Try a different search or category.</p>
                </div>
            <?php else: ?>
                <div class="row g-4">
                    <?php foreach ($products as $product): ?>
                        <div class="col-md-6 col-xl-4">
                            <div class="card product-card h-100 border-0 shadow-sm">
                                <a href="/products/<?= View::e($product['slug']) ?>">
                                    <img src="<?= View::e($product['image_url']) ?>" class="card-img-top" style="height:200px;object-fit:cover;" alt="<?= View::e($product['name']) ?>">
                                </a>
                                <div class="card-body d-flex flex-column">
                                    <small class="text-muted"><?= View::e($product['category_name']) ?></small>
                                    <h6 class="card-title mt-1">
                                        <a href="/products/<?= View::e($product['slug']) ?>" class="text-decoration-none text-dark"><?= View::e($product['name']) ?></a>
                                    </h6>
                                    <p class="text-muted small flex-grow-1"><?= View::e(substr($product['description'], 0, 100)) ?>...</p>
                                    <div class="d-flex justify-content-between align-items-center">
                                        <span class="h5 text-primary mb-0">$<?= number_format($product['price'], 2) ?></span>
                                        <form method="POST" action="/cart/add">
                                            <input type="hidden" name="product_id" value="<?= $product['id'] ?>">
                                            <input type="hidden" name="quantity" value="1">
                                            <button type="submit" class="btn btn-sm btn-primary"><i class="bi bi-cart-plus"></i> Add</button>
                                        </form>
                                    </div>
                                    <?php if ($product['stock'] < 5 && $product['stock'] > 0): ?>
                                        <small class="text-danger mt-2">Only <?= $product['stock'] ?> left!</small>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <?php if ($totalPages > 1): ?>
                    <nav class="mt-4">
                        <ul class="pagination justify-content-center">
                            <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                                <li class="page-item <?= $i === $page ? 'active' : '' ?>">
                                    <a class="page-link" href="<?= $baseUrl ?>sort=<?= View::e($sort) ?>&page=<?= $i ?>"><?= $i ?></a>
                                </li>
                            <?php endfor; ?>
                        </ul>
                    </nav>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>
</div>
