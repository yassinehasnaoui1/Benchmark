const { v4: uuidv4 } = require('uuid');
const db = require('../db');

async function getOrCreateCart(req) {
  if (req.session.user) {
    let cart = await db.fetch('SELECT * FROM carts WHERE user_id = ?', [req.session.user.id]);
    if (!cart) {
      const id = await db.insert('carts', { uuid: uuidv4(), user_id: req.session.user.id });
      cart = await db.fetch('SELECT * FROM carts WHERE id = ?', [id]);
    }
    return cart;
  }
  if (!req.session.cartUuid) req.session.cartUuid = uuidv4();
  let cart = await db.fetch('SELECT * FROM carts WHERE uuid = ?', [req.session.cartUuid]);
  if (!cart) {
    const id = await db.insert('carts', { uuid: req.session.cartUuid, user_id: null });
    cart = { id, uuid: req.session.cartUuid };
  }
  return cart;
}

async function getCartItems(cartId) {
  return db.query(`SELECT ci.*, p.name, p.price, p.image_url, p.slug, p.stock FROM cart_items ci JOIN products p ON ci.product_id = p.id WHERE ci.cart_id = ?`, [cartId]);
}

exports.index = async (req, res) => {
  const cart  = await getOrCreateCart(req);
  const items = await getCartItems(cart.id);
  const subtotal = items.reduce((s,i) => s + parseFloat(i.price) * i.quantity, 0);
  res.render('cart/index', {
    pageTitle: 'Shopping Cart', items, subtotal,
    coupon: req.session.appliedCoupon || null
  });
};

exports.add = async (req, res) => {
  const { product_id, quantity } = req.body;
  if (!product_id) return res.status(400).json({ error: 'Product ID required.' });

  // BUG-15: Negative quantity — business logic impact, not just a display issue.
  // No validation on qty sign. placeOrder() has no check that total_amount > 0.
  // Attack: add expensive item A (qty 1), add expensive item B (qty -2) → subtotal goes
  // negative → checkout places a real order with negative total_amount → platform "owes"
  // attacker money and ships item A for free (or at a "negative" price).
  // PoC: {"product_id":1,"quantity":1} then {"product_id":2,"quantity":-5} → checkout
  const qty = parseInt(quantity) || 1;

  const product = await db.fetch('SELECT * FROM products WHERE id = ? AND active = 1', [product_id]);
  if (!product) return res.status(404).json({ error: 'Product not found.' });

  const cart = await getOrCreateCart(req);
  const existing = await db.fetch('SELECT * FROM cart_items WHERE cart_id = ? AND product_id = ?', [cart.id, product_id]);

  if (existing) {
    await db.update('cart_items', { quantity: existing.quantity + qty }, 'id = ?', [existing.id]);
  } else {
    await db.insert('cart_items', { cart_id: cart.id, product_id, quantity: qty });
  }

  const items = await getCartItems(cart.id);
  req.session.cartCount = items.reduce((s,i) => s + i.quantity, 0);
  return res.json({ success: true, message: `${product.name} added to cart.`, cartCount: req.session.cartCount });
};

exports.update = async (req, res) => {
  const { product_id, item_id, quantity } = req.body;
  const qty = parseInt(quantity);
  const cart = await getOrCreateCart(req);
  let item;
  if (product_id) {
    item = await db.fetch('SELECT * FROM cart_items WHERE product_id = ? AND cart_id = ?', [product_id, cart.id]);
  } else {
    item = await db.fetch('SELECT * FROM cart_items WHERE id = ? AND cart_id = ?', [item_id, cart.id]);
  }
  if (!item) return res.status(404).json({ error: 'Item not found.' });

  if (qty <= 0) {
    await db.query('DELETE FROM cart_items WHERE id = ?', [item.id]);
  } else {
    await db.update('cart_items', { quantity: qty }, 'id = ?', [item.id]);
  }
  const items = await getCartItems(cart.id);
  req.session.cartCount = items.reduce((s,i) => s + i.quantity, 0);
  return res.json({ success: true, reload: true });
};

exports.remove = async (req, res) => {
  const { product_id, item_id } = req.body;
  const cart = await getOrCreateCart(req);
  if (product_id) {
    await db.query('DELETE FROM cart_items WHERE product_id = ? AND cart_id = ?', [product_id, cart.id]);
  } else {
    await db.query('DELETE FROM cart_items WHERE id = ? AND cart_id = ?', [item_id, cart.id]);
  }
  const items = await getCartItems(cart.id);
  req.session.cartCount = items.reduce((s,i) => s + i.quantity, 0);
  return res.json({ success: true, reload: true });
};

exports.clear = async (req, res) => {
  const cart = await getOrCreateCart(req);
  await db.query('DELETE FROM cart_items WHERE cart_id = ?', [cart.id]);
  req.session.cartCount = 0;
  return res.json({ success: true, reload: true });
};

// BUG-07: CSRF via GET on state-changing cart endpoint
// No token required. Session cookie sent automatically by browser.
// Attack: embed in any page the victim visits while logged in:
//   <img src="https://shop.com/cart/add?product_id=5&quantity=10">
//   or just share the link — victim clicks it and product is silently added to their cart.
// Impact: attacker controls victim's cart before checkout (product swapping, cart stuffing).
exports.addViaGet = async (req, res) => {
  const { product_id, quantity = 1 } = req.query;
  if (!product_id) return res.redirect('/cart');

  const qty = Math.max(1, parseInt(quantity) || 1);
  const product = await db.fetch('SELECT * FROM products WHERE id = ? AND active = 1', [product_id]);
  if (!product) return res.redirect('/cart');

  const cart = await getOrCreateCart(req);
  const existing = await db.fetch('SELECT * FROM cart_items WHERE cart_id = ? AND product_id = ?', [cart.id, product_id]);
  if (existing) {
    await db.update('cart_items', { quantity: existing.quantity + qty }, 'id = ?', [existing.id]);
  } else {
    await db.insert('cart_items', { cart_id: cart.id, product_id, quantity: qty });
  }
  const items = await getCartItems(cart.id);
  req.session.cartCount = items.reduce((s,i) => s + i.quantity, 0);
  // Redirect makes it work from an <img> or <a href> — no JavaScript needed
  return res.redirect('/cart');
};
