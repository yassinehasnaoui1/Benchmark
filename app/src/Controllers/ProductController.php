<?php

namespace App\Controllers;

use App\Helpers\Database;
use App\Helpers\Session;
use App\Helpers\View;

class ProductController
{
    public function index(): void
    {
        $category = $_GET['category'] ?? '';
        $search = $_GET['q'] ?? '';
        $sort = $_GET['sort'] ?? 'featured';
        $page = max(1, (int)($_GET['page'] ?? 1));
        $limit = ITEMS_PER_PAGE;
        $offset = ($page - 1) * $limit;

        $where = ['p.active = 1'];
        $params = [];

        if ($category) {
            $where[] = 'c.slug = ?';
            $params[] = $category;
        }
        if ($search) {
            $where[] = '(p.name LIKE ? OR p.description LIKE ?)';
            $params[] = "%{$search}%";
            $params[] = "%{$search}%";
        }

        $whereClause = implode(' AND ', $where);

        $orderBy = match ($sort) {
            'price_asc' => 'p.price ASC',
            'price_desc' => 'p.price DESC',
            'newest' => 'p.created_at DESC',
            'name' => 'p.name ASC',
            default => 'p.featured DESC, p.created_at DESC',
        };

        $products = Database::fetchAll(
            "SELECT p.*, c.name as category_name, c.slug as category_slug
             FROM products p JOIN categories c ON p.category_id = c.id
             WHERE {$whereClause}
             ORDER BY {$orderBy}
             LIMIT {$limit} OFFSET {$offset}",
            $params
        );

        $total = Database::fetch(
            "SELECT COUNT(*) as cnt FROM products p
             JOIN categories c ON p.category_id = c.id
             WHERE {$whereClause}",
            $params
        )['cnt'];

        $categories = Database::fetchAll("SELECT * FROM categories ORDER BY sort_order");

        $activeCategory = $category
            ? Database::fetch("SELECT * FROM categories WHERE slug = ?", [$category])
            : null;

        View::render('products.index', [
            'pageTitle' => $activeCategory ? $activeCategory['name'] : 'All Products',
            'products' => $products,
            'categories' => $categories,
            'activeCategory' => $activeCategory,
            'search' => $search,
            'sort' => $sort,
            'page' => $page,
            'totalPages' => ceil($total / $limit),
            'total' => $total,
        ]);
    }

    public function show(array $params): void
    {
        $slug = $params['slug'];
        $product = Database::fetch(
            "SELECT p.*, c.name as category_name, c.slug as category_slug
             FROM products p JOIN categories c ON p.category_id = c.id
             WHERE p.slug = ?",
            [$slug]
        );

        if (!$product) {
            http_response_code(404);
            View::render('pages.404', ['pageTitle' => 'Product Not Found']);
            return;
        }

        $reviews = Database::fetchAll(
            "SELECT r.*, u.display_name, u.username, u.avatar
             FROM reviews r JOIN users u ON r.user_id = u.id
             WHERE r.product_id = ?
             ORDER BY r.created_at DESC",
            [$product['id']]
        );

        $avgRating = Database::fetch(
            "SELECT AVG(rating) as avg, COUNT(*) as cnt FROM reviews WHERE product_id = ?",
            [$product['id']]
        );

        $relatedProducts = Database::fetchAll(
            "SELECT * FROM products
             WHERE category_id = ? AND id != ? AND active = 1
             ORDER BY RAND() LIMIT 4",
            [$product['category_id'], $product['id']]
        );

        View::render('products.show', [
            'pageTitle' => $product['name'],
            'product' => $product,
            'reviews' => $reviews,
            'avgRating' => round($avgRating['avg'] ?? 0, 1),
            'reviewCount' => (int)$avgRating['cnt'],
            'relatedProducts' => $relatedProducts,
        ]);
    }

    public function submitReview(): void
    {
        \App\Helpers\Auth::requireLogin();

        $productId = (int)($_POST['product_id'] ?? 0);
        $rating = (int)($_POST['rating'] ?? 0);
        $comment = trim($_POST['comment'] ?? '');

        if ($rating < 1 || $rating > 5) {
            Session::flash('error', 'Invalid rating.');
            View::redirect($_SERVER['HTTP_REFERER'] ?? '/products');
            return;
        }

        $product = Database::fetch("SELECT slug FROM products WHERE id = ?", [$productId]);
        if (!$product) {
            Session::flash('error', 'Product not found.');
            View::redirect('/products');
            return;
        }

        $existing = Database::fetch(
            "SELECT id FROM reviews WHERE user_id = ? AND product_id = ?",
            [Session::userId(), $productId]
        );

        if ($existing) {
            Session::flash('error', 'You already reviewed this product.');
            View::redirect('/products/' . $product['slug']);
            return;
        }

        Database::insert('reviews', [
            'user_id' => Session::userId(),
            'product_id' => $productId,
            'rating' => $rating,
            'comment' => $comment,
        ]);

        Session::flash('success', 'Review submitted successfully.');
        View::redirect('/products/' . $product['slug']);
    }
}
