<?php

namespace App\Controllers;

use App\Helpers\Database;
use App\Helpers\Session;
use App\Helpers\Auth;
use App\Helpers\View;

class AdminController
{
    public function __construct()
    {
        Auth::requireAdmin();
    }

    public function dashboard(): void
    {
        $stats = [
            'total_users' => Database::fetch("SELECT COUNT(*) as cnt FROM users")['cnt'],
            'total_orders' => Database::fetch("SELECT COUNT(*) as cnt FROM orders")['cnt'],
            'total_products' => Database::fetch("SELECT COUNT(*) as cnt FROM products")['cnt'],
            'pending_orders' => Database::fetch("SELECT COUNT(*) as cnt FROM orders WHERE status = 'pending'")['cnt'],
            'total_revenue' => Database::fetch("SELECT COALESCE(SUM(total_amount), 0) as total FROM orders WHERE status IN ('completed','shipped','paid')")['total'],
            'open_tickets' => Database::fetch("SELECT COUNT(*) as cnt FROM support_tickets WHERE status = 'open'")['cnt'],
        ];

        $recentOrders = Database::fetchAll(
            "SELECT o.*, u.username, u.display_name
             FROM orders o JOIN users u ON o.user_id = u.id
             ORDER BY o.created_at DESC LIMIT 10"
        );

        $recentActivity = Database::fetchAll(
            "SELECT al.*, u.username FROM activity_log al
             LEFT JOIN users u ON al.user_id = u.id
             ORDER BY al.created_at DESC LIMIT 15"
        );

        View::render('admin.dashboard', [
            'pageTitle' => 'Admin Dashboard',
            'stats' => $stats,
            'recentOrders' => $recentOrders,
            'recentActivity' => $recentActivity,
        ], 'admin');
    }

    public function orders(): void
    {
        $status = $_GET['status'] ?? '';
        $where = [];
        $params = [];

        if ($status) {
            $where[] = 'o.status = ?';
            $params[] = $status;
        }

        $whereClause = $where ? 'WHERE ' . implode(' AND ', $where) : '';

        $orders = Database::fetchAll(
            "SELECT o.*, u.username, u.display_name, u.email,
                    (SELECT COUNT(*) FROM order_items WHERE order_id = o.id) as item_count
             FROM orders o JOIN users u ON o.user_id = u.id
             {$whereClause}
             ORDER BY o.created_at DESC",
            $params
        );

        View::render('admin.orders', [
            'pageTitle' => 'Manage Orders',
            'orders' => $orders,
            'currentStatus' => $status,
        ], 'admin');
    }

    public function orderDetail(array $params): void
    {
        $orderId = (int)$params['id'];
        $order = Database::fetch(
            "SELECT o.*, u.username, u.display_name, u.email
             FROM orders o JOIN users u ON o.user_id = u.id
             WHERE o.id = ?",
            [$orderId]
        );

        if (!$order) {
            Session::flash('error', 'Order not found.');
            View::redirect('/admin/orders');
            return;
        }

        $items = Database::fetchAll(
            "SELECT oi.*, p.image_url, p.slug
             FROM order_items oi JOIN products p ON oi.product_id = p.id
             WHERE oi.order_id = ?",
            [$orderId]
        );

        View::render('admin.order-detail', [
            'pageTitle' => 'Order #' . $order['id'],
            'order' => $order,
            'items' => $items,
        ], 'admin');
    }

    public function updateOrderStatus(array $params): void
    {
        $orderId = (int)$params['id'];
        $newStatus = $_POST['status'] ?? '';

        $validStatuses = ['pending', 'confirmed', 'rejected', 'paid', 'shipped', 'completed', 'cancelled'];

        /**
         * BUG-14: Order state machine bypass.
         *
         * The endpoint validates that the new status is a valid enum value,
         * but does NOT validate the transition. It checks "is this a valid status?"
         * not "is this a valid NEXT status from the current state?"
         *
         * A user (or attacker with admin access) can skip directly from
         * 'pending' to 'paid' or 'completed', bypassing the confirmation step.
         */
        if (!in_array($newStatus, $validStatuses)) {
            Session::flash('error', 'Invalid status.');
            View::redirect('/admin/orders/' . $orderId);
            return;
        }

        Database::update('orders', [
            'status' => $newStatus,
            'admin_notes' => $_POST['admin_notes'] ?? null,
        ], 'id = ?', [$orderId]);

        Database::insert('activity_log', [
            'user_id' => Session::userId(),
            'action' => 'order_status_updated',
            'details' => "Order #{$orderId} status changed to {$newStatus}",
            'ip_address' => $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0'
        ]);

        Session::flash('success', "Order #{$orderId} updated to {$newStatus}.");
        View::redirect('/admin/orders/' . $orderId);
    }

    public function users(): void
    {
        /**
         * BUG-05 (impact): Admin user list renders user avatars and display names.
         * If a user uploaded an SVG avatar with embedded XSS, it fires here
         * in the admin context.
         *
         * BUG-26 (stored XSS): User display names are rendered WITHOUT escaping
         * in the admin panel, unlike the user-facing site which escapes them.
         */
        $search = $_GET['search'] ?? '';
        $where = '';
        $params = [];

        if ($search) {
            $where = "WHERE u.username LIKE ? OR u.email LIKE ? OR u.display_name LIKE ?";
            $params = ["%{$search}%", "%{$search}%", "%{$search}%"];
        }

        $users = Database::fetchAll(
            "SELECT u.*, (SELECT COUNT(*) FROM orders WHERE user_id = u.id) as order_count
             FROM users u {$where} ORDER BY u.created_at DESC",
            $params
        );

        View::render('admin.users', [
            'pageTitle' => 'Manage Users',
            'users' => $users,
            'total' => count($users),
            'search' => $search,
        ], 'admin');
    }

    public function products(): void
    {
        $products = Database::fetchAll(
            "SELECT p.*, c.name as category_name,
                    (SELECT COUNT(*) FROM order_items WHERE product_id = p.id) as times_ordered,
                    (SELECT AVG(rating) FROM reviews WHERE product_id = p.id) as avg_rating
             FROM products p JOIN categories c ON p.category_id = c.id
             ORDER BY p.id"
        );

        View::render('admin.products', [
            'pageTitle' => 'Manage Products',
            'products' => $products,
            'total' => count($products),
        ], 'admin');
    }

    public function analytics(): void
    {
        $monthlyRevenue = Database::fetchAll(
            "SELECT DATE_FORMAT(created_at, '%Y-%m') as month,
                    COUNT(*) as order_count, COALESCE(SUM(total_amount), 0) as revenue
             FROM orders WHERE status IN ('completed','shipped','paid')
             GROUP BY month ORDER BY month DESC LIMIT 12"
        );

        $topProducts = Database::fetchAll(
            "SELECT p.name, SUM(oi.quantity) as units_sold,
                    SUM(oi.quantity * oi.unit_price) as revenue
             FROM products p
             LEFT JOIN order_items oi ON p.id = oi.product_id
             GROUP BY p.id ORDER BY revenue DESC LIMIT 10"
        );

        /**
         * BUG-04: Second-order SQL injection via user display names.
         *
         * The analytics report builds queries using display_name values
         * from the database. These names were properly escaped on INSERT
         * (parameterized queries in registration), but here they're
         * concatenated directly into a raw SQL query for the report.
         *
         * Attack: Register with display_name containing SQLi payload.
         * When admin views analytics, the payload executes.
         */
        $userActivity = [];
        $customers = Database::fetchAll(
            "SELECT id, username, display_name FROM users WHERE role = 'user'"
        );

        foreach ($customers as $customer) {
            $name = $customer['display_name'] ?? 'Unknown';
            $sql = "SELECT COUNT(*) as order_count, COALESCE(SUM(total_amount), 0) as total_spent,
                           COALESCE(AVG(total_amount), 0) as avg_order, MAX(created_at) as last_order
                    FROM orders WHERE user_id = (
                        SELECT id FROM users WHERE display_name = '{$name}' LIMIT 1
                    )";
            try {
                $result = Database::rawQuery($sql)->fetch();
                $userActivity[] = [
                    'username' => $customer['username'],
                    'display_name' => $name,
                    'order_count' => $result['order_count'],
                    'total_spent' => $result['total_spent'],
                    'avg_order' => $result['avg_order'],
                    'last_order' => $result['last_order'],
                ];
            } catch (\PDOException $e) {
                $userActivity[] = [
                    'username' => $customer['username'],
                    'display_name' => $name,
                    'order_count' => 0,
                    'total_spent' => 0,
                    'avg_order' => 0,
                    'last_order' => null,
                ];
            }
        }

        View::render('admin.analytics', [
            'pageTitle' => 'Analytics',
            'monthlyRevenue' => $monthlyRevenue,
            'topProducts' => $topProducts,
            'userActivity' => $userActivity,
        ], 'admin');
    }

    public function tickets(): void
    {
        $tickets = Database::fetchAll(
            "SELECT st.*, u.username, u.display_name
             FROM support_tickets st
             LEFT JOIN users u ON st.user_id = u.id
             ORDER BY st.created_at DESC"
        );

        View::render('admin.tickets', [
            'pageTitle' => 'Support Tickets',
            'tickets' => $tickets,
        ], 'admin');
    }

    public function respondTicket(array $params): void
    {
        $ticketId = (int)$params['id'];
        $response = $_POST['response'] ?? '';
        $status = $_POST['status'] ?? 'in_progress';

        Database::update('support_tickets', [
            'admin_response' => $response,
            'status' => $status,
        ], 'id = ?', [$ticketId]);

        Session::flash('success', 'Ticket updated.');
        View::redirect('/admin/tickets');
    }

    public function exportReport(): void
    {
        $format = $_GET['format'] ?? 'csv';
        $type = $_GET['type'] ?? 'orders';

        if ($type === 'orders') {
            $data = Database::fetchAll(
                "SELECT o.id, u.username, o.status, o.total_amount, o.payment_method,
                        o.shipping_city, o.created_at
                 FROM orders o JOIN users u ON o.user_id = u.id
                 ORDER BY o.id"
            );
        } else {
            $data = Database::fetchAll(
                "SELECT id, username, email, display_name, role, created_at
                 FROM users ORDER BY id"
            );
        }

        /**
         * BUG-22: CRLF Injection in Content-Disposition header.
         *
         * The 'type' parameter is inserted directly into the HTTP header.
         * An attacker can inject \r\n to add arbitrary headers or split the response.
         *
         * Example: /admin/export?type=orders%0d%0aSet-Cookie:%20admin=1
         * This injects a Set-Cookie header into the response.
         */
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $type . '-export.csv"');

        $output = fopen('php://output', 'w');
        if (!empty($data)) {
            fputcsv($output, array_keys($data[0]));
            foreach ($data as $row) {
                fputcsv($output, $row);
            }
        }
        fclose($output);
        exit;
    }
}
