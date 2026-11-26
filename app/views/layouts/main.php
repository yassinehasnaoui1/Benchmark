<?php use App\Helpers\Session; use App\Helpers\View; ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= View::e($pageTitle ?? 'TeoBench') ?> - <?= APP_NAME ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.2/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="/assets/css/style.css" rel="stylesheet">
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark sticky-top">
        <div class="container">
            <a class="navbar-brand fw-bold" href="/">
                <i class="bi bi-shop"></i> <?= APP_NAME ?>
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarMain">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarMain">
                <ul class="navbar-nav me-auto mb-2 mb-lg-0">
                    <li class="nav-item"><a class="nav-link" href="/products">Products</a></li>
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" data-bs-toggle="dropdown">Categories</a>
                        <ul class="dropdown-menu">
                            <?php
                            $navCategories = \App\Helpers\Database::fetchAll("SELECT name, slug FROM categories ORDER BY sort_order");
                            foreach ($navCategories as $cat): ?>
                                <li><a class="dropdown-item" href="/products?category=<?= View::e($cat['slug']) ?>"><?= View::e($cat['name']) ?></a></li>
                            <?php endforeach; ?>
                        </ul>
                    </li>
                    <li class="nav-item"><a class="nav-link" href="/about">About</a></li>
                    <li class="nav-item"><a class="nav-link" href="/contact">Contact</a></li>
                    <li class="nav-item"><a class="nav-link" href="/faq">FAQ</a></li>
                </ul>

                <form class="d-flex me-3" action="/products" method="GET">
                    <div class="input-group input-group-sm">
                        <input class="form-control" type="search" name="q" placeholder="Search products..." value="<?= View::e($_GET['q'] ?? '') ?>">
                        <button class="btn btn-outline-light" type="submit"><i class="bi bi-search"></i></button>
                    </div>
                </form>

                <ul class="navbar-nav">
                    <li class="nav-item">
                        <a class="nav-link" href="/cart"><i class="bi bi-cart3"></i> Cart</a>
                    </li>
                    <?php if (Session::isLoggedIn()): ?>
                        <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle" href="#" data-bs-toggle="dropdown">
                                <i class="bi bi-person-circle"></i> <?= View::e(Session::get('display_name', Session::get('username'))) ?>
                            </a>
                            <ul class="dropdown-menu dropdown-menu-end">
                                <li><a class="dropdown-item" href="/profile"><i class="bi bi-person"></i> My Profile</a></li>
                                <li><a class="dropdown-item" href="/orders"><i class="bi bi-bag"></i> My Orders</a></li>
                                <?php if (Session::isAdmin()): ?>
                                    <li><hr class="dropdown-divider"></li>
                                    <li><a class="dropdown-item text-primary" href="/admin"><i class="bi bi-speedometer2"></i> Admin Panel</a></li>
                                <?php endif; ?>
                                <li><hr class="dropdown-divider"></li>
                                <li><a class="dropdown-item text-danger" href="/logout"><i class="bi bi-box-arrow-right"></i> Logout</a></li>
                            </ul>
                        </li>
                    <?php else: ?>
                        <li class="nav-item"><a class="nav-link" href="/login">Login</a></li>
                        <li class="nav-item"><a class="nav-link btn btn-primary btn-sm text-white ms-2 px-3" href="/register">Sign Up</a></li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </nav>

    <?php
    $error = Session::getFlash('error');
    $success = Session::getFlash('success');
    $errors = Session::getFlash('errors');
    ?>
    <?php if ($error): ?>
        <div class="container mt-3"><div class="alert alert-danger alert-dismissible fade show"><?= View::e($error) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div></div>
    <?php endif; ?>
    <?php if ($success): ?>
        <div class="container mt-3"><div class="alert alert-success alert-dismissible fade show"><?= View::e($success) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div></div>
    <?php endif; ?>
    <?php if ($errors): ?>
        <div class="container mt-3"><div class="alert alert-danger alert-dismissible fade show">
            <ul class="mb-0"><?php foreach ($errors as $e): ?><li><?= View::e($e) ?></li><?php endforeach; ?></ul>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div></div>
    <?php endif; ?>

    <main>
        <?= $content ?>
    </main>

    <footer class="bg-dark text-light mt-5 pt-5 pb-4">
        <div class="container">
            <div class="row">
                <div class="col-md-4 mb-4">
                    <h5><i class="bi bi-shop"></i> <?= APP_NAME ?></h5>
                    <p class="text-muted"><?= APP_TAGLINE ?>. Quality products, trusted by thousands of customers worldwide.</p>
                </div>
                <div class="col-md-2 mb-4">
                    <h6>Shop</h6>
                    <ul class="list-unstyled text-muted">
                        <li><a href="/products" class="text-muted text-decoration-none">All Products</a></li>
                        <li><a href="/products?category=electronics" class="text-muted text-decoration-none">Electronics</a></li>
                        <li><a href="/products?category=fashion" class="text-muted text-decoration-none">Fashion</a></li>
                        <li><a href="/products?category=home-living" class="text-muted text-decoration-none">Home & Living</a></li>
                    </ul>
                </div>
                <div class="col-md-2 mb-4">
                    <h6>Support</h6>
                    <ul class="list-unstyled text-muted">
                        <li><a href="/contact" class="text-muted text-decoration-none">Contact Us</a></li>
                        <li><a href="/faq" class="text-muted text-decoration-none">FAQ</a></li>
                        <li><a href="/about" class="text-muted text-decoration-none">About Us</a></li>
                    </ul>
                </div>
                <div class="col-md-4 mb-4">
                    <h6>Newsletter</h6>
                    <p class="text-muted small">Subscribe to get updates on new products and exclusive offers.</p>
                    <form class="input-group input-group-sm">
                        <input type="email" class="form-control" placeholder="your@email.com">
                        <button class="btn btn-primary" type="button">Subscribe</button>
                    </form>
                </div>
            </div>
            <hr class="border-secondary">
            <div class="row">
                <div class="col text-center text-muted small">
                    &copy; <?= date('Y') ?> <?= APP_NAME ?>. All rights reserved. |
                    <a href="#" class="text-muted">Privacy Policy</a> |
                    <a href="#" class="text-muted">Terms of Service</a>
                </div>
            </div>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="/assets/js/app.js"></script>
</body>
</html>
