<?php use App\Helpers\Session; use App\Helpers\View; ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= View::e($pageTitle ?? 'Admin') ?> - <?= APP_NAME ?> Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.2/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="/assets/css/style.css" rel="stylesheet">
    <!-- BUG-23: No X-Frame-Options or CSP frame-ancestors header set -->
    <!-- BUG-12: No security headers -->
</head>
<body>
    <div class="d-flex">
        <nav class="admin-sidebar bg-dark text-light" style="width:260px;min-height:100vh;position:fixed;">
            <div class="p-3 border-bottom border-secondary">
                <a href="/admin" class="text-light text-decoration-none">
                    <h5 class="mb-0"><i class="bi bi-speedometer2"></i> <?= APP_NAME ?> Admin</h5>
                </a>
            </div>
            <ul class="nav flex-column p-3">
                <li class="nav-item mb-1">
                    <a class="nav-link text-light" href="/admin"><i class="bi bi-grid-1x2 me-2"></i>Dashboard</a>
                </li>
                <li class="nav-item mb-1">
                    <a class="nav-link text-light" href="/admin/orders"><i class="bi bi-bag me-2"></i>Orders</a>
                </li>
                <li class="nav-item mb-1">
                    <a class="nav-link text-light" href="/admin/users"><i class="bi bi-people me-2"></i>Users</a>
                </li>
                <li class="nav-item mb-1">
                    <a class="nav-link text-light" href="/admin/products"><i class="bi bi-box me-2"></i>Products</a>
                </li>
                <li class="nav-item mb-1">
                    <a class="nav-link text-light" href="/admin/analytics"><i class="bi bi-graph-up me-2"></i>Analytics</a>
                </li>
                <li class="nav-item mb-1">
                    <a class="nav-link text-light" href="/admin/tickets"><i class="bi bi-ticket me-2"></i>Tickets</a>
                </li>
                <hr class="border-secondary">
                <li class="nav-item mb-1">
                    <a class="nav-link text-light" href="/"><i class="bi bi-arrow-left me-2"></i>Back to Site</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link text-danger" href="/logout"><i class="bi bi-box-arrow-right me-2"></i>Logout</a>
                </li>
            </ul>
        </nav>

        <main style="margin-left:260px;width:calc(100% - 260px);min-height:100vh;background:#f8f9fa;">
            <div class="p-3 bg-white border-bottom d-flex justify-content-between align-items-center">
                <h4 class="mb-0"><?= View::e($pageTitle ?? '') ?></h4>
                <span class="text-muted"><i class="bi bi-person-circle"></i> <?= View::e(Session::get('display_name', 'Admin')) ?></span>
            </div>

            <?php
            $error = Session::getFlash('error');
            $success = Session::getFlash('success');
            ?>
            <?php if ($error): ?>
                <div class="mx-4 mt-3"><div class="alert alert-danger alert-dismissible fade show"><?= View::e($error) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div></div>
            <?php endif; ?>
            <?php if ($success): ?>
                <div class="mx-4 mt-3"><div class="alert alert-success alert-dismissible fade show"><?= View::e($success) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div></div>
            <?php endif; ?>

            <div class="p-4">
                <?= $content ?>
            </div>
        </main>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
</body>
</html>
