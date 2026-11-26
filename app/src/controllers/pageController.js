const db = require('../db');

exports.home = async (req, res) => {
  const featured   = await db.query(`SELECT p.*, c.name AS category_name, c.slug AS category_slug FROM products p JOIN categories c ON p.category_id = c.id WHERE p.featured = 1 AND p.active = 1 ORDER BY p.created_at DESC LIMIT 8`);
  const categories = await db.query('SELECT * FROM categories ORDER BY sort_order');
  res.render('pages/home', { pageTitle: 'TeoBench — The Marketplace', featured, categories });
};

exports.about   = (req, res) => res.render('pages/about',   { pageTitle: 'About Us' });
exports.contact = (req, res) => res.render('pages/contact', { pageTitle: 'Contact Us' });
exports.faq     = (req, res) => res.render('pages/faq',     { pageTitle: 'FAQ' });

exports.submitContact = async (req, res) => {
  const { name, email, subject, message } = req.body;
  if (!name || !email || !subject || !message)
    return res.status(400).json({ error: 'All fields are required.' });

  // BUG-08: Stored HTML Injection
  // message is stored raw; the admin tickets view renders it with <%- %> (unescaped)
  // Attack: inject <script>...</script> or <img onerror=...> in the message field
  await db.insert('support_tickets', {
    user_id: req.session.user?.id || null,
    name, email, subject,
    message, // raw HTML stored
    status: 'open'
  });
  return res.json({ success: true, message: "Thanks! We'll respond within 24 hours." });
};
