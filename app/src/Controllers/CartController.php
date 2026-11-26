<?php

namespace App\Controllers;

use App\Helpers\Database;
use App\Helpers\Session;
use App\Helpers\Auth;
use App\Helpers\View;

class CartController
{
    private function getOrCreateCart(): array
    {
        if (Session::isLoggedIn()) {
            $cart = Database::fetch(
                "SELECT * FROM carts WHERE user_id = ? ORDER BY created_at DESC LIMIT 1",
                [Session::userId()]
            );
            if ($cart) return $cart;

            $uuid = $this->generateUuid();
            $cartId = Database::insert('carts', [
                'uuid' => $uuid,
                'user_id' => Session::userId(),
            ]);
            return Database::fetch("SELECT * FROM carts WHERE id = ?", [$cartId]);
        }

        $cartUuid = $_COOKIE['cart_uuid'] ?? null;
        if ($cartUuid) {
            $cart = Database::fetch("SELECT * FROM carts WHERE uuid = ?", [$cartUuid]);
            if ($cart) return $cart;
        }

        $uuid = $this->generateUuid();
        $cartId = Database::insert('carts', ['uuid' => $uuid]);
        setcookie('cart_uuid', $uuid, time() + (30 * 24 * 3600), '/');
        return Database::fetch("SELECT * FROM carts WHERE id = ?", [$cartId]);
    }

    private function generateUuid(): string
    {
        return sprintf(
            '%08x-%04x-%04x-%04x-%012x',
            time(),
            mt_rand(0, 0xffff),
            mt_rand(0, 0x0fff) | 0x4000,
            mt_rand(0, 0x3fff) | 0x8000,
            mt_rand(0, 0xffffffffffff)
        );
    }

    private function getCartItems(int $cartId): array
    {
        return Database::fetchAll(
            "SELECT ci.*, p.name, p.price, p.image_url, p.slug, p.stock
             FROM cart_items ci
             JOIN products p ON ci.product_id = p.id
             WHERE ci.cart_id = ?",
            [$cartId]
        );
    }

    public function index(): void
    {
        $cart = $this->getOrCreateCart();
        $items = $this->getCartItems($cart['id']);

        $subtotal = 0;
        $itemCount = 0;
        foreach ($items as $item) {
            $subtotal += $item['price'] * $item['quantity'];
            $itemCount += $item['quantity'];
        }
        $shipping = $subtotal >= 99 ? 0 : 9.99;
        $total = $subtotal + $shipping;

        View::render('cart.index', [
            'pageTitle' => 'Shopping Cart',
            'cart' => $cart,
            'items' => $items,
            'subtotal' => $subtotal,
            'itemCount' => $itemCount,
            'total' => $total,
            'discount' => 0,
            'appliedCoupon' => null,
        ]);
    }

    public function add(): void
    {
        $productId = (int)($_POST['product_id'] ?? 0);
        /**
         * BUG-15: Price manipulation via negative quantity.
         *
         * Quantity comes from POST as string, gets cast to int.
         * Negative values are NOT validated: "-1" becomes -1.
         * Negative quantity * price = negative line total.
         * Combined with valid items, order total can be near zero.
         */
        $quantity = (int)($_POST['quantity'] ?? 1);

        $product = Database::fetch("SELECT * FROM products WHERE id = ? AND active = 1", [$productId]);
        if (!$product) {
            Session::flash('error', 'Product not found.');
            View::redirect('/products');
            return;
        }

        $cart = $this->getOrCreateCart();

        $existing = Database::fetch(
            "SELECT * FROM cart_items WHERE cart_id = ? AND product_id = ?",
            [$cart['id'], $productId]
        );

        if ($existing) {
            Database::update('cart_items', [
                'quantity' => $existing['quantity'] + $quantity
            ], 'id = ?', [$existing['id']]);
        } else {
            Database::insert('cart_items', [
                'cart_id' => $cart['id'],
                'product_id' => $productId,
                'quantity' => $quantity,
            ]);
        }

        Session::flash('success', 'Item added to cart.');
        View::redirect($_SERVER['HTTP_REFERER'] ?? '/cart');
    }

    public function update(): void
    {
        $itemId = (int)($_POST['item_id'] ?? 0);
        $quantity = (int)($_POST['quantity'] ?? 1);

        $cart = $this->getOrCreateCart();

        $item = Database::fetch(
            "SELECT * FROM cart_items WHERE id = ? AND cart_id = ?",
            [$itemId, $cart['id']]
        );

        if (!$item) {
            Session::flash('error', 'Cart item not found.');
            View::redirect('/cart');
            return;
        }

        if ($quantity <= 0) {
            Database::query("DELETE FROM cart_items WHERE id = ?", [$itemId]);
        } else {
            Database::update('cart_items', ['quantity' => $quantity], 'id = ?', [$itemId]);
        }

        Session::flash('success', 'Cart updated.');
        View::redirect('/cart');
    }

    public function remove(): void
    {
        $itemId = (int)($_POST['item_id'] ?? 0);
        $cart = $this->getOrCreateCart();

        Database::query(
            "DELETE FROM cart_items WHERE id = ? AND cart_id = ?",
            [$itemId, $cart['id']]
        );

        Session::flash('success', 'Item removed from cart.');
        View::redirect('/cart');
    }
}
