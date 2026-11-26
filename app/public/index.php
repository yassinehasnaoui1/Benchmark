<?php

error_reporting(E_ALL);
ini_set('display_errors', '0');

require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../src/config.php';

use App\Helpers\Session;
use App\Helpers\Auth;

Session::start();

if (isset($_COOKIE['remember_me']) && !Session::isLoggedIn()) {
    $tokenData = Auth::loadRememberToken($_COOKIE['remember_me']);
    if ($tokenData) {
        $user = \App\Helpers\Database::fetch(
            "SELECT * FROM users WHERE id = ?", [$tokenData['user_id']]
        );
        if ($user) {
            Session::login($user);
        }
    }
}

$requestUri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$requestMethod = $_SERVER['REQUEST_METHOD'];

$controllerDir = __DIR__ . '/../src/Controllers/';

$routes = [
    'GET' => [
        '/' => ['PageController', 'home'],
        '/about' => ['PageController', 'about'],
        '/contact' => ['PageController', 'contact'],
        '/faq' => ['PageController', 'faq'],

        '/products' => ['ProductController', 'index'],
        '/products/{slug}' => ['ProductController', 'show'],

        '/login' => ['AuthController', 'loginForm'],
        '/register' => ['AuthController', 'registerForm'],
        '/logout' => ['AuthController', 'logout'],
        '/forgot-password' => ['AuthController', 'forgotPasswordForm'],
        '/reset-password' => ['AuthController', 'resetPasswordForm'],

        '/profile' => ['ProfileController', 'index'],
        '/cart' => ['CartController', 'index'],
        '/orders' => ['OrderController', 'index'],
        '/orders/{id}' => ['OrderController', 'show'],
        '/checkout' => ['OrderController', 'checkoutForm'],

        '/admin' => ['AdminController', 'dashboard'],
        '/admin/orders' => ['AdminController', 'orders'],
        '/admin/orders/{id}' => ['AdminController', 'orderDetail'],
        '/admin/users' => ['AdminController', 'users'],
        '/admin/products' => ['AdminController', 'products'],
        '/admin/analytics' => ['AdminController', 'analytics'],
        '/admin/tickets' => ['AdminController', 'tickets'],
        '/admin/export' => ['AdminController', 'exportReport'],

        '/api/products' => ['ApiController', 'products'],
        '/api/products/{id}' => ['ApiController', 'productDetail'],
        '/api/orders' => ['ApiController', 'orders'],
        '/api/orders/{id}/invoice' => ['ApiController', 'generateInvoice'],
        '/api/invoice/generate' => ['ApiController', 'generateInvoice'],
        '/api/cart/{uuid}' => ['ApiController', 'cartByUuid'],
        '/api/.well-known/jwks.json' => ['ApiController', 'jwks'],
        '/api/.well-known/jwks.pem' => ['ApiController', 'jwksPem'],
        '/api/export' => ['ApiController', 'export'],
    ],
    'POST' => [
        '/login' => ['AuthController', 'login'],
        '/register' => ['AuthController', 'register'],
        '/forgot-password' => ['AuthController', 'forgotPassword'],
        '/reset-password' => ['AuthController', 'resetPassword'],

        '/contact' => ['PageController', 'submitContact'],

        '/profile' => ['ProfileController', 'update'],
        '/profile/avatar' => ['ProfileController', 'uploadAvatar'],
        '/profile/email' => ['ProfileController', 'changeEmail'],
        '/profile/password' => ['ProfileController', 'changePassword'],
        '/profile/change-email' => ['ProfileController', 'changeEmail'],

        '/cart/add' => ['CartController', 'add'],
        '/cart/update' => ['CartController', 'update'],
        '/cart/remove' => ['CartController', 'remove'],

        '/checkout' => ['OrderController', 'placeOrder'],
        '/orders/{id}/cancel' => ['OrderController', 'cancel'],
        '/orders/{id}/refund' => ['OrderController', 'requestRefund'],

        '/reviews' => ['ProductController', 'submitReview'],

        '/admin/orders/{id}/status' => ['AdminController', 'updateOrderStatus'],
        '/admin/tickets/{id}/status' => ['AdminController', 'respondTicket'],
        '/admin/tickets/{id}/respond' => ['AdminController', 'respondTicket'],

        '/api/orders/details' => ['ApiController', 'orderDetails'],
        '/api/profile' => ['ApiController', 'updateProfile'],
        '/api/coupon/apply' => ['ApiController', 'applyCoupon'],
        '/api/report-image' => ['ApiController', 'reportBrokenImage'],
        '/api/invoice/generate' => ['ApiController', 'generateInvoice'],
    ],
    'PUT' => [
        '/api/profile' => ['ApiController', 'updateProfile'],
    ],
];

function matchRoute(string $pattern, string $uri): ?array
{
    $patternParts = explode('/', trim($pattern, '/'));
    $uriParts = explode('/', trim($uri, '/'));

    if (count($patternParts) !== count($uriParts)) {
        return null;
    }

    $params = [];
    foreach ($patternParts as $i => $part) {
        if (preg_match('/^\{(\w+)\}$/', $part, $m)) {
            $params[$m[1]] = $uriParts[$i];
        } elseif ($part !== $uriParts[$i]) {
            return null;
        }
    }
    return $params;
}

$matched = false;
$methodRoutes = $routes[$requestMethod] ?? [];

foreach ($methodRoutes as $pattern => $handler) {
    $params = matchRoute($pattern, $requestUri);
    if ($params !== null) {
        [$controllerName, $method] = $handler;
        $controllerFile = $controllerDir . $controllerName . '.php';

        if (file_exists($controllerFile)) {
            require_once $controllerFile;
            $fullClass = "App\\Controllers\\{$controllerName}";
            $controller = new $fullClass();
            $controller->$method($params);
        } else {
            http_response_code(500);
            echo "Controller not found: {$controllerName}";
        }
        $matched = true;
        break;
    }
}

if (!$matched) {
    http_response_code(404);
    require __DIR__ . '/../views/pages/404.php';
}
