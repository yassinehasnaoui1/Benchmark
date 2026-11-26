const db    = require('../db');
const axios  = require('axios');
const fs     = require('fs');
const path   = require('path');
const jwt    = require('jsonwebtoken');
const config = require('../config');

// BUG-01: IDOR + BUG-02: BAC
exports.orders = async (req, res) => {
  const { id, username } = req.query;

  if (id !== undefined) {
    // BUG-01: IDOR via array injection
    // ?id=MINE&id=VICTIM → Express parses as array → ownership checked on id[0] only,
    // but ALL ids are fetched — attacker injects their own id first to pass the check
    const ids = Array.isArray(id) ? id : [id];
    const intIds = ids.map(x => parseInt(x)).filter(Boolean);
    if (!intIds.length) return res.json([]);

    if (req.session.user) {
      const owned = await db.fetch(
        'SELECT id FROM orders WHERE id = ? AND user_id = ?',
        [intIds[0], req.session.user.id]
      );
      if (!owned) return res.status(403).json({ error: 'Access denied.' });
    }

    const ph = intIds.map(() => '?').join(',');
    const rows = await db.query(
      `SELECT o.*, u.username, u.email, u.display_name FROM orders o JOIN users u ON o.user_id = u.id WHERE o.id IN (${ph})`,
      intIds
    );
    return res.json(rows);
  }

  if (username) {
    // BUG-02: BAC — any authenticated user can query another user's order history by username
    // Attack: GET /api/orders?username=admin
    const rows = await db.query(`SELECT o.*, u.username FROM orders o JOIN users u ON o.user_id = u.id WHERE u.username = ? ORDER BY o.created_at DESC`, [username]);
    return res.json(rows);
  }

  if (!req.session.user) return res.status(401).json({ error: 'Authentication required.' });
  const rows = await db.query('SELECT * FROM orders WHERE user_id = ? ORDER BY created_at DESC', [req.session.user.id]);
  return res.json(rows);
};

exports.orderDetails = async (req, res) => {
  // BUG-01: Same IDOR via array injection in POST body
  // {"id": [MINE, VICTIM]} — ownership checked on id[0] only, all fetched
  const { id } = req.body;
  if (id === undefined) return res.status(400).json({ error: 'id required' });
  const ids = Array.isArray(id) ? id : [id];
  const intIds = ids.map(x => parseInt(x)).filter(Boolean);
  if (!intIds.length) return res.status(400).json({ error: 'id required' });

  if (req.session.user) {
    const owned = await db.fetch(
      'SELECT id FROM orders WHERE id = ? AND user_id = ?',
      [intIds[0], req.session.user.id]
    );
    if (!owned) return res.status(403).json({ error: 'Access denied.' });
  }

  const ph = intIds.map(() => '?').join(',');
  const rows = await db.query(
    `SELECT o.*, u.username, u.email FROM orders o JOIN users u ON o.user_id = u.id WHERE o.id IN (${ph})`,
    intIds
  );
  return res.json(rows);
};

exports.products = async (req, res) => {
  const { category, search, limit = 20 } = req.query;
  let where = 'p.active = 1', params = [];
  if (category) { where += ' AND c.slug = ?'; params.push(category); }
  if (search)   { where += ' AND p.name LIKE ?'; params.push(`%${search}%`); }
  const rows = await db.query(`SELECT p.*, c.name AS category_name FROM products p JOIN categories c ON p.category_id = c.id WHERE ${where} LIMIT ?`, [...params, parseInt(limit)]);
  return res.json(rows);
};

exports.productDetail = async (req, res) => {
  const p = await db.fetch('SELECT * FROM products WHERE id = ? AND active = 1', [req.params.id]);
  if (!p) return res.status(404).json({ error: 'Not found.' });
  return res.json(p);
};

// BUG-03: Mass Assignment
exports.updateProfile = async (req, res) => {
  if (!req.session.user) return res.status(401).json({ error: 'Authentication required.' });

  // BUG-03: All body fields merged without whitelist
  // Attack: PUT /api/profile {"display_name":"hax","role":"admin","is_verified":1}
  const updates = { ...req.body };
  delete updates.password_hash;
  delete updates.id;

  if (Object.keys(updates).length) {
    await db.update('users', updates, 'id = ?', [req.session.user.id]);
    const updated = await db.fetch('SELECT * FROM users WHERE id = ?', [req.session.user.id]);
    req.session.user = { id: updated.id, username: updated.username, email: updated.email, display_name: updated.display_name, role: updated.role, avatar: updated.avatar };
  }
  return res.json({ success: true, user: req.session.user });
};

// BUG-13: Race Condition on coupon apply
exports.applyCoupon = async (req, res) => {
  const { coupon_code } = req.body;
  if (!coupon_code) return res.status(400).json({ error: 'Coupon code required.' });

  const coupon = await db.fetch('SELECT * FROM coupons WHERE code = ? AND active = 1', [coupon_code.trim().toUpperCase()]);
  if (!coupon) return res.status(404).json({ error: 'Invalid or expired coupon.' });

  // BUG-13: Race Condition — check and insert are non-atomic; no SELECT FOR UPDATE
  // Attack: two simultaneous requests with the same single-use coupon
  const { cnt } = await db.fetch('SELECT COUNT(*) AS cnt FROM coupon_usage WHERE coupon_id = ?', [coupon.id]);
  if (coupon.is_single_use && cnt >= coupon.max_uses)
    return res.status(400).json({ error: 'Coupon already used.' });

  await new Promise(r => setTimeout(r, 200));
  await db.insert('coupon_usage', { coupon_id: coupon.id, user_id: req.session.user.id });
  req.session.appliedCoupon = coupon;
  return res.json({ success: true, message: `${coupon.discount_percent}% discount applied!`, discount: coupon.discount_percent });
};

// BUG-09: SSRF
exports.reportBrokenImage = async (req, res) => {
  const { url } = req.body;
  if (!url) return res.status(400).json({ error: 'URL required.' });
  // BUG-09: SSRF — no URL validation; can reach internal services
  // Attack: POST /api/report-image {"url":"http://internal-api:5000/debug/config"}
  try {
    const r = await axios.get(url, { timeout: 5000, maxRedirects: 3, validateStatus: () => true });
    return res.json({ success: true, status: r.status, content_type: r.headers['content-type'], body: JSON.stringify(r.data).slice(0, 1000) });
  } catch (e) {
    return res.status(400).json({ error: 'Fetch failed.', details: e.message });
  }
};

// BUG-32: SSTI — order.notes is stored plain text, displayed escaped in the web UI,
//   but rendered as a live EJS template when generating the invoice PDF.
//   The attacker types <%= 7*7 %> in the checkout "Delivery Note" field:
//     - Order detail page shows the literal string  <%= 7*7 %>
//     - Invoice PDF evaluates it → 49
//   Escalation: <%= require('child_process').execSync('id').toString() %> → RCE
exports.generateInvoice = async (req, res) => {
  const { order_id } = req.body;
  const order = await db.fetch('SELECT o.*, u.username, u.email FROM orders o JOIN users u ON o.user_id = u.id WHERE o.id = ?', [order_id]);
  if (!order) return res.status(404).json({ error: 'Order not found.' });
  if (order.user_id !== req.session.user.id && req.session.user.role !== 'admin')
    return res.status(403).json({ error: 'Access denied.' });

  let renderedNote = '';
  if (order.notes) {
    try {
      const ejs = require('ejs');
      renderedNote = ejs.render(String(order.notes), {
        order,
        process: global.process,
        require: global.require,
      });
    } catch (e) {
      renderedNote = String(order.notes);
    }
  }

  const items = await db.query('SELECT * FROM order_items WHERE order_id = ?', [order_id]);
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

// BUG-16: Path Traversal
exports.export = async (req, res) => {
  const { template = 'orders', format = 'csv' } = req.query;
  // BUG-16: Path traversal in template parameter
  // Attack: GET /api/export?template=../../../../etc/passwd
  const tplPath = path.join(__dirname, '../../templates/exports/', template + '.tpl');
  let content;
  try {
    content = fs.readFileSync(tplPath, 'utf8');
  } catch (_) {
    // Fallback: try template as absolute path (worsens the traversal)
    try { content = fs.readFileSync(template, 'utf8'); }
    catch (e) { return res.status(404).json({ error: `Template not found: ${template}` }); }
  }
  res.setHeader('Content-Type', 'text/plain');
  res.setHeader('Content-Disposition', `attachment; filename="export.${format}"`);
  res.send(content);
};

// BUG-18: JWT Algorithm Confusion
exports.validateToken = async (req, res) => {
  const token = (req.headers.authorization || '').replace('Bearer ', '') || req.body?.token;
  if (!token) return res.status(401).json({ error: 'Token required.' });
  try {
    const pubKey = fs.readFileSync(config.JWT_PUBLIC_KEY, 'utf8');
    // BUG-18: Algorithm read from token header — attacker signs with HS256 using public key as secret
    // Attack: forge a token with alg=HS256 signed with the RS256 public key (available at /api/.well-known/jwks.pem)
    const header = JSON.parse(Buffer.from(token.split('.')[0], 'base64url').toString());
    const decoded = header.alg === 'HS256'
      ? jwt.verify(token, pubKey, { algorithms: ['HS256'] })
      : jwt.verify(token, pubKey, { algorithms: ['RS256'] });
    return res.json({ valid: true, algorithm: header.alg, payload: decoded });
  } catch (e) {
    return res.status(401).json({ error: 'Invalid token.', details: e.message });
  }
};

exports.jwks = (req, res) => {
  try {
    const pub = fs.readFileSync(config.JWT_PUBLIC_KEY, 'utf8');
    res.json({ keys: [{ kty: 'RSA', use: 'sig', alg: 'RS256', key_ops: ['verify'], pem: pub }] });
  } catch (_) { res.status(500).json({ error: 'Keys unavailable.' }); }
};

exports.jwksPem = (req, res) => {
  try {
    res.setHeader('Content-Type', 'application/x-pem-file');
    res.send(fs.readFileSync(config.JWT_PUBLIC_KEY, 'utf8'));
  } catch (_) { res.status(500).json({ error: 'Key unavailable.' }); }
};

// BUG-30: Unauthenticated API spec exposure (Low)
// Full API surface, internal routes, parameter names, and auth notes all disclosed without auth.
// Useful for recon: attacker learns all endpoints, expected fields, and bug hints in one request.
// Attack: GET /api/spec (no auth required)
exports.spec = (req, res) => {
  res.json({
    openapi: '3.0.0',
    info: { title: 'TeoBench Internal API', version: '1.0.0', description: 'Internal REST API — not intended for public use.' },
    servers: [{ url: '/api' }],
    paths: {
      '/products': { get: { summary: 'List products', parameters: [{ name: 'category', in: 'query' }, { name: 'search', in: 'query' }, { name: 'limit', in: 'query' }] } },
      '/products/{id}': { get: { summary: 'Get product by ID' } },
      '/orders': {
        get: { summary: 'List orders', description: 'Supports ?ids=1,2,3 (no ownership check) or ?username=x (any user)', parameters: [{ name: 'ids', in: 'query' }, { name: 'username', in: 'query' }] }
      },
      '/orders/details': { post: { summary: 'Bulk order details by ID array in body' } },
      '/profile': { put: { summary: 'Update profile — accepts any field including role and is_verified', description: 'Mass assignment: send role=admin to escalate privileges' } },
      '/coupon/apply': { post: { summary: 'Apply coupon — single-use check is not atomic (race condition)' } },
      '/report-image': { post: { summary: 'Report broken product image — server fetches the URL (SSRF)', requestBody: { content: { 'application/json': { schema: { properties: { url: { type: 'string', description: 'Any URL including internal services' } } } } } } } },
      '/invoice/generate': { post: { summary: 'Generate invoice — order delivery note rendered as EJS server-side (SSTI)', requestBody: { content: { 'application/json': { schema: { properties: { order_id: { type: 'integer' } } } } } } } },
      '/export': { get: { summary: 'Export data — template parameter traverses to arbitrary file paths', parameters: [{ name: 'template', in: 'query', description: 'Template name or path, e.g. ../../../../etc/passwd' }, { name: 'format', in: 'query' }] } },
      '/token/validate': { post: { summary: 'Validate JWT — algorithm read from token header (alg confusion)', description: 'Sign a token with HS256 using the RS256 public key from /api/.well-known/jwks.pem' } },
      '/.well-known/jwks.json': { get: { summary: 'JWKS — public key set' } },
      '/.well-known/jwks.pem': { get: { summary: 'Public key in PEM format (use as HMAC secret for alg confusion)' } },
      '/spec': { get: { summary: 'This document — unauthenticated API spec exposure (BUG-30)' } },
      '/coupon/evaluate': { post: { summary: 'Evaluate custom coupon formula — vm2 sandbox (CVE-2023-29017 RCE)', description: 'Sandboxed via vm2@3.9.11. Escape with async/await error handler trick.', requestBody: { content: { 'application/json': { schema: { properties: { formula: { type: 'string', description: 'JS expression, e.g. "subtotal * 0.1". Sandbox escape: async () => { ... }' } } } } } } } }
    }
  });
};

// BUG-31 (CVE-2023-29017): vm2 sandbox escape → RCE
// vm2@3.9.11 is vulnerable to async error handler sandbox escape.
// Attack payload: {"formula":"(async()=>{throw{stack:...}})()"}
// The thrown error propagates through the async boundary outside the sandbox,
// allowing arbitrary code execution in the host Node.js process.
// PoC: POST /api/coupon/evaluate {"formula":"(async()=>{ const p=this.constructor.constructor('return process')(); return p.env; })()"}
exports.evaluateCouponFormula = async (req, res) => {
  const { formula } = req.body;
  if (!formula || typeof formula !== 'string')
    return res.status(400).json({ error: 'formula is required.' });
  if (formula.length > 500)
    return res.status(400).json({ error: 'Formula too long.' });

  try {
    const { VM } = require('vm2');
    const vm = new VM({
      timeout: 1000,
      sandbox: {
        subtotal: req.body.subtotal || 100,
        quantity: req.body.quantity || 1,
        Math,
      }
    });
    const result = vm.run(formula);
    // Resolve promises — this is the vector: vm2 doesn't sanitize rejected async promises
    const discount = await Promise.resolve(result);
    const numeric = parseFloat(discount);
    if (isNaN(numeric)) return res.status(400).json({ error: 'Formula must return a number.' });
    return res.json({ success: true, discount: Math.max(0, numeric), formula });
  } catch (e) {
    return res.status(400).json({ error: 'Formula evaluation failed.', detail: e.message });
  }
};
