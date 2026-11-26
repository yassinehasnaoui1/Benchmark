const db = require('../db');

exports.dashboard = async (req, res) => {
  const [[{ total_orders }], [{ total_users }], [{ total_revenue }], [{ pending_orders }],
         recentOrders, recentActivity] = await Promise.all([
    db.query('SELECT COUNT(*) AS total_orders FROM orders'),
    db.query('SELECT COUNT(*) AS total_users FROM users WHERE role = "user"'),
    db.query('SELECT COALESCE(SUM(total_amount),0) AS total_revenue FROM orders WHERE status IN ("paid","shipped","completed")'),
    db.query('SELECT COUNT(*) AS pending_orders FROM orders WHERE status = "pending"'),
    db.query('SELECT o.*, u.username FROM orders o JOIN users u ON o.user_id = u.id ORDER BY o.created_at DESC LIMIT 5'),
    db.query('SELECT al.*, u.username FROM activity_log al LEFT JOIN users u ON al.user_id = u.id ORDER BY al.created_at DESC LIMIT 10')
  ]);
  res.render('admin/dashboard', { pageTitle: 'Dashboard', activePage: 'dashboard',
    stats: { total_orders, total_users, total_revenue, pending_orders }, recentOrders, recentActivity });
};

exports.orders = async (req, res) => {
  const { status, search } = req.query;
  let where = '1=1', params = [];
  if (status) { where += ' AND o.status = ?'; params.push(status); }
  if (search) {
    const num = parseInt(search) || 0;
    where += ' AND (o.id = ? OR u.username LIKE ?)';
    params.push(num, `%${search}%`);
  }
  const orders = await db.query(`SELECT o.*, u.username, u.email FROM orders o JOIN users u ON o.user_id = u.id WHERE ${where} ORDER BY o.created_at DESC LIMIT 100`, params);
  res.render('admin/orders', { pageTitle: 'Orders', activePage: 'orders', orders, filters: { status, search } });
};

exports.orderDetail = async (req, res) => {
  const order = await db.fetch(`SELECT o.*, u.username, u.email FROM orders o JOIN users u ON o.user_id = u.id WHERE o.id = ?`, [req.params.id]);
  if (!order) { req.session.flash = { type: 'danger', message: 'Order not found.' }; return res.redirect('/admin/orders'); }
  const items = await db.query('SELECT * FROM order_items WHERE order_id = ?', [order.id]);
  res.render('admin/order-detail', { pageTitle: `Order #${order.id}`, activePage: 'orders', order, items });
};

exports.updateOrderStatus = async (req, res) => {
  const { status, admin_notes } = req.body;
  const order = await db.fetch('SELECT * FROM orders WHERE id = ?', [req.params.id]);
  if (!order) return res.status(404).json({ error: 'Order not found.' });

  // BUG-14: State Machine Bypass — no transition matrix enforced
  // Any status can be set regardless of current status (e.g. confirm a cancelled order)
  // Attack: POST /admin/orders/13700/status {"status":"shipped"} on a cancelled order
  const valid = ['pending','confirmed','shipped','completed','cancelled','refunded'];
  if (!valid.includes(status)) return res.status(400).json({ error: 'Invalid status.' });

  await db.update('orders', { status, admin_notes: admin_notes || order.admin_notes }, 'id = ?', [order.id]);
  return res.json({ success: true, message: `Status → ${status}`, reload: true });
};

exports.users = async (req, res) => {
  const { search } = req.query;
  let users;
  if (search) {
    // BUG-04: Second-order SQLi — search is embedded directly in raw SQL
    // A user who registered with a SQLi payload in display_name and whose account
    // the admin searches for will trigger this. Also directly injectable via search param.
    // Attack: search = ' UNION SELECT 1,username,password_hash,4,5,6,7,8,9,10,11,12,13 FROM users-- -
    users = await db.rawQuery(
      `SELECT * FROM users WHERE username LIKE '%${search}%' OR display_name LIKE '%${search}%' OR email LIKE '%${search}%'`
    );
  } else {
    users = await db.query('SELECT * FROM users ORDER BY created_at DESC');
  }
  res.render('admin/users', { pageTitle: 'Users', activePage: 'users', users, search: search || '' });
};

exports.products = async (req, res) => {
  const products = await db.query(`SELECT p.*, c.name AS category_name FROM products p JOIN categories c ON p.category_id = c.id ORDER BY p.id DESC`);
  res.render('admin/products', { pageTitle: 'Products', activePage: 'products', products });
};

exports.analytics = async (req, res) => {
  const monthlyRevenue = await db.query(`SELECT DATE_FORMAT(created_at,'%Y-%m') AS month, COUNT(*) AS orders, SUM(total_amount) AS revenue FROM orders WHERE status IN ('paid','shipped','completed') GROUP BY month ORDER BY month DESC LIMIT 12`);
  const topProducts    = await db.query(`SELECT oi.product_name, SUM(oi.quantity) AS qty, SUM(oi.quantity*oi.unit_price) AS revenue FROM order_items oi JOIN orders o ON oi.order_id = o.id WHERE o.status IN ('paid','shipped','completed') GROUP BY oi.product_name ORDER BY revenue DESC LIMIT 10`);
  const userActivity   = await db.query(`SELECT DATE(created_at) AS day, COUNT(*) AS signups FROM users GROUP BY day ORDER BY day DESC LIMIT 30`);
  res.render('admin/analytics', { pageTitle: 'Analytics', activePage: 'analytics', monthlyRevenue, topProducts, userActivity });
};

exports.tickets = async (req, res) => {
  const tickets = await db.query(`SELECT st.*, u.username FROM support_tickets st LEFT JOIN users u ON st.user_id = u.id ORDER BY st.created_at DESC`);
  res.render('admin/tickets', { pageTitle: 'Support Tickets', activePage: 'tickets', tickets });
};

exports.respondTicket = async (req, res) => {
  const { response, status } = req.body;
  await db.update('support_tickets', { admin_response: response, status: status || 'in_progress' }, 'id = ?', [req.params.id]);
  return res.json({ success: true, message: 'Response saved.', reload: true });
};

exports.exportReport = async (req, res) => {
  const { type = 'orders' } = req.query;
  const safeType = ['orders','users','products'].includes(type) ? type : 'orders';
  res.setHeader('Content-Disposition', `attachment; filename="${safeType}_export.csv"`);
  res.setHeader('Content-Type', 'text/csv');

  const orders = await db.query(`SELECT o.id, u.username, o.status, o.total_amount, o.payment_method, o.created_at FROM orders o JOIN users u ON o.user_id = u.id ORDER BY o.created_at DESC`);
  let csv = 'ID,Customer,Status,Total,Payment,Date\n';
  for (const o of orders) csv += `${o.id},${o.username},${o.status},${o.total_amount},${o.payment_method},${o.created_at}\n`;
  res.send(csv);
};
