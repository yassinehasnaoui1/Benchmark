const db = require('../db');

exports.index = async (req, res) => {
  const { category, search, sort, page } = req.query;
  const perPage = 12, pageNum = parseInt(page) || 1;
  const offset = (pageNum - 1) * perPage;
  let where = 'p.active = 1', params = [];

  if (category) { where += ' AND c.slug = ?'; params.push(category); }
  if (search)   { where += ' AND (p.name LIKE ? OR p.description LIKE ?)'; params.push(`%${search}%`, `%${search}%`); }

  const orderBy = { price_asc:'p.price ASC', price_desc:'p.price DESC', name:'p.name ASC', newest:'p.created_at DESC', featured:'p.featured DESC, p.created_at DESC' }[sort] || 'p.created_at DESC';

  const products   = await db.query(`SELECT p.*, c.name AS category_name, c.slug AS category_slug FROM products p JOIN categories c ON p.category_id = c.id WHERE ${where} ORDER BY ${orderBy} LIMIT ? OFFSET ?`, [...params, perPage, offset]);
  const [{ total }]= await db.query(`SELECT COUNT(*) AS total FROM products p JOIN categories c ON p.category_id = c.id WHERE ${where}`, params);
  const categories = await db.query('SELECT * FROM categories ORDER BY sort_order');

  res.render('products/index', {
    pageTitle: 'Products', products, categories, total, perPage,
    currentPage: pageNum, totalPages: Math.ceil(total / perPage),
    filters: { category, search, sort }
  });
};

exports.show = async (req, res) => {
  const product = await db.fetch(`SELECT p.*, c.name AS category_name, c.slug AS category_slug FROM products p JOIN categories c ON p.category_id = c.id WHERE p.slug = ? AND p.active = 1`, [req.params.slug]);
  if (!product) return res.status(404).render('pages/404', { pageTitle: 'Product Not Found' });

  const reviews = await db.query(`SELECT r.*, u.username, u.avatar, u.display_name FROM reviews r JOIN users u ON r.user_id = u.id WHERE r.product_id = ? ORDER BY r.created_at DESC`, [product.id]);
  const related = await db.query(`SELECT * FROM products WHERE category_id = ? AND id != ? AND active = 1 LIMIT 4`, [product.category_id, product.id]);
  const avgRating = reviews.length ? (reviews.reduce((s,r) => s + r.rating, 0) / reviews.length).toFixed(1) : null;
  const userReview = req.session.user ? reviews.find(r => r.user_id === req.session.user.id) : null;

  res.render('products/show', { pageTitle: product.name, product, reviews, related, avgRating, userReview });
};

exports.submitReview = async (req, res) => {
  const { product_id, rating, comment } = req.body;
  if (!product_id || !rating) return res.status(400).json({ error: 'Product and rating are required.' });

  const existing = await db.fetch('SELECT id FROM reviews WHERE user_id = ? AND product_id = ?', [req.session.user.id, product_id]);
  if (existing) return res.status(409).json({ error: 'You have already reviewed this product.' });

  // BUG-08: Stored HTML injection — comment stored raw, rendered unescaped in product page
  await db.insert('reviews', {
    user_id: req.session.user.id,
    product_id, rating: parseInt(rating), comment: comment || ''
  });
  return res.json({ success: true, message: 'Review submitted. Thank you!', reload: true });
};
