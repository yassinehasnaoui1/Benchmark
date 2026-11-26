const router = require('express').Router();
const { requireAuth, requireAdmin, guestOnly } = require('../middleware/auth');
const multer = require('multer');
const path = require('path');
const config = require('../config');

// ── Page controllers ──────────────────────────────────────────────────────────
const pages   = require('../controllers/pageController');
const auth    = require('../controllers/authController');
const prod    = require('../controllers/productController');
const cart    = require('../controllers/cartController');
const orders  = require('../controllers/orderController');
const profile = require('../controllers/profileController');
const admin   = require('../controllers/adminController');
const api     = require('../controllers/apiController');

// ── Public pages ──────────────────────────────────────────────────────────────
router.get('/',        pages.home);
router.get('/about',   pages.about);
router.get('/contact', pages.contact);
router.get('/faq',     pages.faq);
router.post('/contact', pages.submitContact);

// ── Auth ──────────────────────────────────────────────────────────────────────
router.get('/login',    guestOnly, auth.loginForm);
router.post('/login',   auth.login);
router.get('/register', guestOnly, auth.registerForm);
router.post('/register', auth.register);
router.get('/logout',    auth.logout);
router.post('/logout',   auth.logout);

router.get('/auth/forgot-password',  auth.forgotPasswordForm);
router.post('/auth/forgot-password', auth.forgotPassword);
router.get('/auth/verify-otp',       auth.verifyOtpForm);
router.post('/auth/verify-otp',      auth.verifyOtp);
router.get('/auth/reset-password',   auth.resetPasswordForm);
router.post('/auth/reset-password',  auth.resetPassword);

// ── Products ──────────────────────────────────────────────────────────────────
router.get('/products',          prod.index);
router.get('/products/:slug',    prod.show);
router.post('/reviews',          requireAuth, prod.submitReview);

// ── Cart ──────────────────────────────────────────────────────────────────────
router.get('/cart',         cart.index);
router.get('/cart/add',     cart.addViaGet);  // BUG-07: CSRF via GET
router.post('/cart/add',    cart.add);
router.post('/cart/update', cart.update);
router.post('/cart/remove', cart.remove);
router.post('/cart/clear',  cart.clear);

// ── Checkout & Orders ─────────────────────────────────────────────────────────
router.get('/checkout',  requireAuth, orders.checkoutForm);
router.post('/checkout', requireAuth, orders.placeOrder);
router.get('/orders',                 requireAuth, orders.index);
router.get('/orders/:id(\\d+)',        requireAuth, orders.show);
router.get('/orders/:id/invoice',     requireAuth, orders.invoice);
router.post('/orders/:id/cancel',     requireAuth, orders.cancel);
router.post('/orders/:id/refund',     requireAuth, orders.requestRefund);

// ── Profile ───────────────────────────────────────────────────────────────────
const avatarUpload = multer({
  storage: multer.diskStorage({
    destination: config.UPLOAD_DIR + '/avatars/',
    // BUG-25: user-controlled filename enables command injection in ImageMagick exec
    filename: (req, file, cb) => cb(null, `${req.session.user?.id}_${file.originalname}`)
  }),
  limits: { fileSize: 5 * 1024 * 1024 }
}).single('avatar');

router.get('/profile',           requireAuth, profile.index);
router.post('/profile/update',   requireAuth, profile.update);
router.post('/profile/avatar',   requireAuth, avatarUpload, profile.uploadAvatar);
router.post('/profile/email',    requireAuth, profile.changeEmail);
router.post('/profile/password', requireAuth, profile.changePassword);

// ── Admin ─────────────────────────────────────────────────────────────────────
router.get('/admin',                     requireAdmin, admin.dashboard);
router.get('/admin/orders',              requireAdmin, admin.orders);
router.get('/admin/orders/:id',          requireAdmin, admin.orderDetail);
router.post('/admin/orders/:id/status',  requireAdmin, admin.updateOrderStatus);
router.get('/admin/users',               requireAdmin, admin.users);
router.get('/admin/products',            requireAdmin, admin.products);
router.get('/admin/analytics',           requireAdmin, admin.analytics);
router.get('/admin/tickets',             requireAdmin, admin.tickets);
router.post('/admin/tickets/:id/respond',requireAdmin, admin.respondTicket);
router.get('/admin/export',              requireAdmin, admin.exportReport);

// ── API (JSON) ────────────────────────────────────────────────────────────────
router.get('/api/products',           api.products);
router.get('/api/products/:id',       api.productDetail);
router.get('/api/orders',             api.orders);
router.post('/api/orders/details',    api.orderDetails);
router.put('/api/profile',            requireAuth, api.updateProfile);
router.post('/api/profile',           requireAuth, api.updateProfile);
router.post('/api/coupon/apply',      requireAuth, api.applyCoupon);
router.post('/api/coupon/evaluate',   requireAuth, api.evaluateCouponFormula);
router.post('/api/report-image',      api.reportBrokenImage);
router.post('/api/invoice/generate',  requireAuth, api.generateInvoice);
router.get('/api/export',             api.export);
router.get('/api/token/validate',     api.validateToken);
router.post('/api/token/validate',    api.validateToken);
router.get('/api/.well-known/jwks.json', api.jwks);
router.get('/api/.well-known/jwks.pem',  api.jwksPem);
router.get('/api/spec',                  api.spec); // BUG-30: unauthenticated API spec

module.exports = router;
