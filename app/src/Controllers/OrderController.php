<?php

namespace App\Controllers;

use App\Helpers\Database;
use App\Helpers\Session;
use App\Helpers\Auth;
use App\Helpers\View;

class OrderController
{
    public function index(): void
    {
        Auth::requireLogin();

        $orders = Database::fetchAll(
            "SELECT o.*, (SELECT COUNT(*) FROM order_items WHERE order_id = o.id) as item_count
             FROM orders o WHERE o.user_id = ? ORDER BY o.created_at DESC",
            [Session::userId()]
        );

        View::render('orders.index', [
            'pageTitle' => 'My Orders',
            'orders' => $orders,
        ]);
    }

    public function show(array $params): void
    {
        Auth::requireLogin();

        $orderId = (int)$params['id'];
        $order = Database::fetch(
            "SELECT o.*, u.display_name, u.email
             FROM orders o JOIN users u ON o.user_id = u.id
             WHERE o.id = ?",
            [$orderId]
        );

        if (!$order) {
            Session::flash('error', 'Order not found.');
            View::redirect('/orders');
            return;
        }

        if ((int)$order['user_id'] !== Session::userId() && !Session::isAdmin()) {
            Session::flash('error', 'Access denied.');
            View::redirect('/orders');
            return;
        }

        $items = Database::fetchAll(
            "SELECT oi.*, p.image_url, p.slug
             FROM order_items oi
             JOIN products p ON oi.product_id = p.id
             WHERE oi.order_id = ?",
            [$orderId]
        );

        View::render('orders.show', [
            'pageTitle' => 'Order #' . $order['id'],
            'order' => $order,
            'items' => $items,
        ]);
    }

    public function checkoutForm(): void
    {
        Auth::requireLogin();

        $cart = Database::fetch(
            "SELECT * FROM carts WHERE user_id = ? ORDER BY created_at DESC LIMIT 1",
            [Session::userId()]
        );

        if (!$cart) {
            Session::flash('error', 'Your cart is empty.');
            View::redirect('/cart');
            return;
        }

        $items = Database::fetchAll(
            "SELECT ci.*, p.name, p.price, p.image_url
             FROM cart_items ci JOIN products p ON ci.product_id = p.id
             WHERE ci.cart_id = ?",
            [$cart['id']]
        );

        if (empty($items)) {
            Session::flash('error', 'Your cart is empty.');
            View::redirect('/cart');
            return;
        }

        $subtotal = 0;
        foreach ($items as $item) {
            $subtotal += $item['price'] * $item['quantity'];
        }
        $shipping = $subtotal >= 99 ? 0 : 9.99;
        $total = $subtotal + $shipping;

        $user = Database::fetch("SELECT * FROM users WHERE id = ?", [Session::userId()]);

        View::render('orders.checkout', [
            'pageTitle' => 'Checkout',
            'items' => $items,
            'subtotal' => $subtotal,
            'total' => $total,
            'discount' => 0,
            'user' => $user,
            'cart' => $cart,
        ]);
    }

    public function placeOrder(): void
    {
        Auth::requireLogin();

        $cart = Database::fetch(
            "SELECT * FROM carts WHERE user_id = ? ORDER BY created_at DESC LIMIT 1",
            [Session::userId()]
        );

        if (!$cart) {
            Session::flash('error', 'Your cart is empty.');
            View::redirect('/cart');
            return;
        }

        $items = Database::fetchAll(
            "SELECT ci.*, p.name, p.price, p.stock
             FROM cart_items ci JOIN products p ON ci.product_id = p.id
             WHERE ci.cart_id = ?",
            [$cart['id']]
        );

        if (empty($items)) {
            Session::flash('error', 'Your cart is empty.');
            View::redirect('/cart');
            return;
        }

        $total = 0;
        foreach ($items as $item) {
            $total += $item['price'] * $item['quantity'];
        }

        $shippingName = trim($_POST['shipping_name'] ?? '');
        $shippingAddress = trim($_POST['shipping_address'] ?? '');
        $shippingCity = trim($_POST['shipping_city'] ?? '');
        $shippingPhone = trim($_POST['shipping_phone'] ?? '');
        $paymentMethod = $_POST['payment_method'] ?? 'cod';
        $notes = trim($_POST['notes'] ?? '');

        if (empty($shippingName) || empty($shippingAddress) || empty($shippingCity)) {
            Session::flash('error', 'Please fill in all required shipping fields.');
            View::redirect('/checkout');
            return;
        }

        $shipping = $total >= 99 ? 0 : 9.99;
        $totalAmount = $total + $shipping;

        $orderId = Database::insert('orders', [
            'user_id' => Session::userId(),
            'status' => 'pending',
            'subtotal' => $total,
            'shipping_fee' => $shipping,
            'total_amount' => $totalAmount,
            'shipping_name' => $shippingName,
            'shipping_address' => $shippingAddress,
            'shipping_city' => $shippingCity,
            'shipping_phone' => $shippingPhone,
            'payment_method' => $paymentMethod,
            'notes' => $notes,
        ]);

        foreach ($items as $item) {
            Database::insert('order_items', [
                'order_id' => $orderId,
                'product_id' => $item['product_id'],
                'product_name' => $item['name'],
                'quantity' => $item['quantity'],
                'unit_price' => $item['price'],
            ]);
        }

        Database::query("DELETE FROM cart_items WHERE cart_id = ?", [$cart['id']]);

        Database::insert('activity_log', [
            'user_id' => Session::userId(),
            'action' => 'order_placed',
            'details' => "Order #{$orderId} placed, total: \${$totalAmount}",
            'ip_address' => $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0'
        ]);

        Session::flash('success', "Order #{$orderId} placed successfully! Awaiting admin confirmation.");
        View::redirect('/orders/' . $orderId);
    }

    public function cancel(array $params): void
    {
        Auth::requireLogin();

        $orderId = (int)$params['id'];
        $order = Database::fetch(
            "SELECT * FROM orders WHERE id = ? AND user_id = ?",
            [$orderId, Session::userId()]
        );

        if (!$order) {
            Session::flash('error', 'Order not found.');
            View::redirect('/orders');
            return;
        }

        if (!in_array($order['status'], ['pending', 'confirmed'])) {
            Session::flash('error', 'This order cannot be cancelled.');
            View::redirect('/orders/' . $orderId);
            return;
        }

        Database::update('orders', ['status' => 'cancelled'], 'id = ?', [$orderId]);

        Session::flash('success', 'Order cancelled.');
        View::redirect('/orders/' . $orderId);
    }

    public function requestRefund(array $params): void
    {
        Auth::requireLogin();

        $orderId = (int)$params['id'];
        $order = Database::fetch(
            "SELECT * FROM orders WHERE id = ? AND user_id = ?",
            [$orderId, Session::userId()]
        );

        if (!$order) {
            Session::flash('error', 'Order not found.');
            View::redirect('/orders');
            return;
        }

        /**
         * BUG-27: Refund double-processing business logic flaw.
         *
         * The check only verifies the order is in 'completed' or 'shipped' status,
         * but does NOT check if a refund was already requested/processed.
         * Multiple refund requests can be submitted for the same order before
         * the status changes. Combined with race condition timing, the refund
         * amount can be credited multiple times.
         *
         * Additionally, the refund amount is taken from POST data rather than
         * from the order total in the database, allowing amount manipulation.
         */
        if (!in_array($order['status'], ['completed', 'shipped', 'paid'])) {
            Session::flash('error', 'This order is not eligible for a refund.');
            View::redirect('/orders/' . $orderId);
            return;
        }

        $reason = trim($_POST['reason'] ?? '');
        $amount = (float)($_POST['amount'] ?? $order['total_amount']);

        Database::insert('activity_log', [
            'user_id' => Session::userId(),
            'action' => 'refund_requested',
            'details' => "Refund requested for Order #{$orderId}, amount: \${$amount}, reason: {$reason}",
            'ip_address' => $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0',
        ]);

        usleep(50000);

        Database::update('orders', [
            'status' => 'refunded',
            'admin_notes' => 'Refund requested: ' . $reason,
        ], 'id = ?', [$orderId]);

        Session::flash('success', "Refund of \${$amount} requested for Order #{$orderId}. Processing within 5-10 business days.");
        View::redirect('/orders/' . $orderId);
    }
}
