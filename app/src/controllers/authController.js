const bcrypt = require('bcryptjs');
const crypto = require('crypto');
const db     = require('../db');

exports.loginForm = (req, res) => {
  // BUG-06: eventType parameter reflected unescaped (<%- %>) into JS variable
  res.render('auth/login', { pageTitle: 'Sign In', eventType: req.query.eventType || 'LOGIN' });
};

exports.login = async (req, res) => {
  const { username, password, remember_me } = req.body;
  if (!username || !password)
    return res.status(400).json({ error: 'Username and password are required.' });

  const user = await db.fetch(
    'SELECT * FROM users WHERE username = ? OR email = ?', [username, username]
  );

  if (!user || !await bcrypt.compare(password, user.password_hash)) {
    await db.insert('activity_log', {
      action: 'failed_login', details: `Failed login: ${username}`, ip_address: req.ip
    }).catch(() => {});
    return res.status(401).json({ error: 'Invalid username or password.' });
  }

  // BUG-11: Session Fixation — session ID is NOT regenerated before setting user data
  // Should call req.session.regenerate() here to prevent session fixation attacks
  req.session.user = { id: user.id, username: user.username, email: user.email,
    display_name: user.display_name, role: user.role, avatar: user.avatar };

  await db.insert('activity_log', {
    user_id: user.id, action: 'user_login', details: 'Login', ip_address: req.ip
  }).catch(() => {});

  const redirect = req.query.redirect || (user.role === 'admin' ? '/admin' : '/');
  return res.json({ success: true, redirect });
};

exports.registerForm = (req, res) => res.render('auth/register', { pageTitle: 'Create Account' });

exports.register = async (req, res) => {
  const { username, email, password, confirm_password, display_name } = req.body;
  if (!username || !email || !password)
    return res.status(400).json({ error: 'All fields are required.' });
  if (username.length < 3 || username.length > 50)
    return res.status(400).json({ error: 'Username must be 3–50 characters.' });
  if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email))
    return res.status(400).json({ error: 'Invalid email address.' });
  if (password.length < 6)
    return res.status(400).json({ error: 'Password must be at least 6 characters.' });
  if (password !== confirm_password)
    return res.status(400).json({ error: 'Passwords do not match.' });

  const existing = await db.fetch(
    'SELECT id FROM users WHERE username = ? OR email = ?', [username, email]
  );
  if (existing)
    return res.status(409).json({ error: 'Username or email already in use.' });

  try {
    await db.insert('users', {
      username, email, password_hash: await bcrypt.hash(password, 10),
      display_name: display_name || username, role: 'user'
    });
  } catch (e) {
    // BUG-27: Verbose error disclosure on duplicate key constraint
    if (e.code === 'ER_DUP_ENTRY')
      return res.status(500).json({ error: e.message, sql: e.sql, code: e.code });
    return res.status(500).json({ error: 'Registration failed.' });
  }

  return res.json({ success: true, message: 'Account created! Please sign in.', redirect: '/login' });
};

exports.logout = (req, res) => {
  req.session.destroy();
  res.clearCookie('teobench_sess');
  // BUG-10: Open Redirect — startsWith('/') also passes //evil.com (protocol-relative URL)
  const redirect = req.query.redirect || '/';
  return redirect.startsWith('/') ? res.redirect(redirect) : res.redirect('/');
};

exports.forgotPasswordForm = (req, res) =>
  res.render('auth/forgot-password', { pageTitle: 'Forgot Password' });

exports.forgotPassword = async (req, res) => {
  const { email } = req.body;
  if (!email) return res.status(400).json({ error: 'Email is required.' });

  const user = await db.fetch('SELECT * FROM users WHERE email = ?', [email]);
  if (user) {
    const otp = String(Math.floor(100000 + Math.random() * 900000));
    await db.query('INSERT INTO password_reset_otps (email, otp) VALUES (?, ?)', [email, otp]);

    // BUG-21: Host Header Injection — reset URL built from user-controlled Host header
    const host = req.headers['x-forwarded-host'] || req.headers.host || 'localhost:8080';
    const verifyUrl = `http://${host}/auth/verify-otp`;
    await db.insert('activity_log', {
      user_id: user.id, action: 'otp_sent',
      details: `OTP: ${otp} | URL: ${verifyUrl}`, ip_address: req.ip
    }).catch(() => {});

    // Email stored in session — not exposed in the response or URL
    req.session.pendingResetEmail = email;
  }

  // Always return the same message (user enumeration prevention)
  return res.json({
    success: true,
    message: 'If an account with that email exists, a 6-digit verification code has been sent.',
    redirect: '/auth/verify-otp'
  });
};

// BUG-28: OTP Null Bypass — step 2 of password reset, email comes from session (not body)
// Attack: POST /auth/verify-otp {"otp":null}
// The falsy check on `otp` short-circuits the OTP comparison entirely.
// Anyone who knows a victim's email and triggers step 1 first can bypass step 2 with null.
exports.verifyOtpForm = (req, res) => {
  if (!req.session.pendingResetEmail)
    return res.redirect('/auth/forgot-password');
  res.render('auth/verify-otp', { pageTitle: 'Verify Code' });
};

exports.verifyOtp = async (req, res) => {
  const email = req.session.pendingResetEmail;
  if (!email) return res.status(400).json({ error: 'Session expired. Please restart the password reset process.' });

  const { otp } = req.body;

  const record = await db.fetch(
    'SELECT * FROM password_reset_otps WHERE email = ? AND used = 0 ORDER BY id DESC LIMIT 1',
    [email]
  );
  if (!record) return res.status(400).json({ error: 'No pending reset request found.' });

  // BUG-28: OTP Null Bypass (ATO)
  // `if (otp && ...)` short-circuits when otp is null/undefined/0/""/false
  // Attack: POST /auth/verify-otp {"otp":null}
  // The OTP check is skipped entirely → valid reset token granted without knowing the OTP.
  if (otp && String(otp) !== String(record.otp)) {
    return res.status(400).json({ error: 'Invalid verification code. Please try again.' });
  }

  await db.query('UPDATE password_reset_otps SET used = 1 WHERE id = ?', [record.id]);
  const resetToken = crypto.randomBytes(32).toString('hex');
  req.session.resetToken = resetToken;
  req.session.resetEmail  = email;
  delete req.session.pendingResetEmail;

  return res.json({ success: true, redirect: `/auth/reset-password?token=${resetToken}` });
};

exports.resetPasswordForm = (req, res) =>
  res.render('auth/reset-password', {
    pageTitle: 'Set New Password',
    token: req.query.token || '',
    email: req.session.resetEmail || ''
  });

exports.resetPassword = async (req, res) => {
  const { token, password, confirm_password } = req.body;
  if (!token || !password) return res.status(400).json({ error: 'Token and password are required.' });
  if (password !== confirm_password) return res.status(400).json({ error: 'Passwords do not match.' });
  if (password.length < 6) return res.status(400).json({ error: 'Password must be at least 6 characters.' });
  if (!req.session.resetToken || req.session.resetToken !== token)
    return res.status(400).json({ error: 'Invalid or expired reset token.' });

  const email = req.session.resetEmail;
  await db.update('users', { password_hash: await bcrypt.hash(password, 10) }, 'email = ?', [email]);
  delete req.session.resetToken;
  delete req.session.resetEmail;

  return res.json({ success: true, message: 'Password updated.', redirect: '/login' });
};
