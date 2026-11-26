const db = require('../db');

exports.index = async (req, res) => {
  const orders = await db.query('SELECT * FROM orders WHERE user_id = ? ORDER BY created_at DESC', [req.session.user.id]);
  res.render('orders/index', { pageTitle: 'My Orders', orders });
};

exports.show = async (req, res) => {
  const order = await db.fetch(`SELECT o.*, u.username FROM orders o JOIN users u ON o.user_id = u.id WHERE o.id = ? AND o.user_id = ?`, [req.params.id, req.session.user.id]);
  if (!order) {
    req.session.flash = { type: 'danger', message: 'Order not found.' };
    return res.redirect('/orders');
  }
  const items = await db.query('SELECT oi.*, p.slug FROM order_items oi LEFT JOIN products p ON oi.product_id = p.id WHERE oi.order_id = ?', [order.id]);
  res.render('orders/show', { pageTitle: `Order #${order.id}`, order, items });
};

exports.checkoutForm = async (req, res) => {
  const cart = await db.fetch('SELECT * FROM carts WHERE user_id = ?', [req.session.user.id]);
  if (!cart) return res.redirect('/cart');
  const items = await db.query(`SELECT ci.*, p.name, p.price, p.image_url, p.stock FROM cart_items ci JOIN products p ON ci.product_id = p.id WHERE ci.cart_id = ?`, [cart.id]);
  if (!items.length) return res.redirect('/cart');
  const subtotal = items.reduce((s,i) => s + parseFloat(i.price) * i.quantity, 0);
  const coupon   = req.session.appliedCoupon || null;
  const discount = coupon ? subtotal * coupon.discount_percent / 100 : 0;
  const shipping = subtotal >= 100 ? 0 : 9.99;
  res.render('orders/checkout', { pageTitle: 'Checkout', items, subtotal, discount, coupon, shipping, total: subtotal - discount + shipping });
};

exports.placeOrder = async (req, res) => {
  const { shipping_name, shipping_address, shipping_city, shipping_phone, payment_method, notes } = req.body;
  if (!shipping_name || !shipping_address || !shipping_city)
    return res.status(400).json({ error: 'Shipping information is required.' });

  const cart = await db.fetch('SELECT * FROM carts WHERE user_id = ?', [req.session.user.id]);
  if (!cart) return res.status(400).json({ error: 'Cart is empty.' });
  const items = await db.query(`SELECT ci.*, p.name, p.price FROM cart_items ci JOIN products p ON ci.product_id = p.id WHERE ci.cart_id = ?`, [cart.id]);
  if (!items.length) return res.status(400).json({ error: 'Cart is empty.' });

  const subtotal = items.reduce((s,i) => s + parseFloat(i.price) * i.quantity, 0);
  const coupon   = req.session.appliedCoupon;
  const discount = coupon ? subtotal * coupon.discount_percent / 100 : 0;
  const shipping = subtotal >= 100 ? 0 : 9.99;
  const total    = subtotal - discount + shipping;

  const orderId = await db.insert('orders', {
    user_id: req.session.user.id, status: 'pending',
    subtotal: subtotal.toFixed(2), shipping_fee: shipping.toFixed(2), total_amount: total.toFixed(2),
    shipping_name, shipping_address, shipping_city, shipping_phone: shipping_phone || null,
    payment_method: payment_method || 'cod', notes: notes || null,
    coupon_code: coupon?.code || null, discount_amount: discount.toFixed(2)
  });

  for (const item of items) {
    await db.insert('order_items', { order_id: orderId, product_id: item.product_id, product_name: item.name, quantity: item.quantity, unit_price: item.price });
    await db.query('UPDATE products SET stock = stock - ? WHERE id = ?', [item.quantity, item.product_id]);
  }

  await db.query('DELETE FROM cart_items WHERE cart_id = ?', [cart.id]);
  req.session.cartCount = 0;
  delete req.session.appliedCoupon;

  return res.json({ success: true, message: 'Order placed!', redirect: `/orders/${orderId}` });
};

exports.invoice = async (req, res) => {
  const ejs = require('ejs');
  const db  = require('../db');
  const order = await db.fetch(
    'SELECT o.*, u.username, u.email FROM orders o JOIN users u ON o.user_id = u.id WHERE o.id = ?',
    [req.params.id]
  );
  if (!order) return res.status(404).send('Order not found.');
  if (order.user_id !== req.session.user.id && req.session.user.role !== 'admin')
    return res.status(403).send('Access denied.');

  let renderedNote = '';
  if (order.notes) {
    try {
      renderedNote = ejs.render(String(order.notes), {
        order, process: global.process, require: global.require,
      });
    } catch (e) { renderedNote = String(order.notes); }
  }

  const items = await db.query('SELECT * FROM order_items WHERE order_id = ?', [order.id]);
  res.setHeader('Content-Type', 'text/html');
  res.setHeader('Content-Disposition', `inline; filename="invoice-${order.id}.pdf"`);
  res.send(`<!DOCTYPE html><html><head><title>Invoice #${order.id}</title><style>
body{font-family:sans-serif;padding:2rem;max-width:720px;margin:0 auto}
h2{border-bottom:2px solid #333;padding-bottom:.5rem}
table{width:100%;border-collapse:collapse;margin:1rem 0}
th,td{border:1px solid #ccc;padding:.4rem .6rem;text-align:left}
.note-block{background:#f9f9f9;border-left:4px solid #aaa;padding:.5rem 1rem;margin:.5rem 0;font-size:.85rem}
</style></head><body>
<h2>Invoice #${order.id}</h2>
${renderedNote ? `<div class="note-block">${renderedNote}</div>` : ''}
<p><strong>Customer:</strong> ${order.username} &lt;${order.email}&gt;</p>
<p><strong>Date:</strong> ${new Date(order.created_at).toLocaleString()}</p>
<table><thead><tr><th>Item</th><th>Qty</th><th>Unit Price</th><th>Subtotal</th></tr></thead><tbody>
${items.map(i => `<tr><td>${i.product_name}</td><td>${i.quantity}</td><td>$${i.unit_price}</td><td>$${(i.quantity * i.unit_price).toFixed(2)}</td></tr>`).join('')}
</tbody></table>
<p style="text-align:right"><strong>Total: $${order.total_amount}</strong></p>
</body></html>`);
};

exports.cancel = async (req, res) => {
  const order = await db.fetch('SELECT * FROM orders WHERE id = ? AND user_id = ?', [req.params.id, req.session.user.id]);
  if (!order) return res.status(404).json({ error: 'Order not found.' });
  if (!['pending', 'confirmed'].includes(order.status))
    return res.status(400).json({ error: 'This order cannot be cancelled.' });
  await db.update('orders', { status: 'cancelled' }, 'id = ?', [order.id]);
  return res.json({ success: true, message: 'Order cancelled.', reload: true });
};

exports.requestRefund = async (req, res) => {
  const orderId = req.params.id;
  const order = await db.fetch('SELECT * FROM orders WHERE id = ? AND user_id = ?', [orderId, req.session.user.id]);
  if (!order) return res.status(404).json({ error: 'Order not found.' });
  if (order.status !== 'completed') return res.status(400).json({ error: 'Only completed orders can be refunded.' });
  await db.update('orders', { status: 'refunded' }, 'id = ?', [orderId]);
  return res.json({ success: true, message: 'Refund request submitted.', reload: true });
};
