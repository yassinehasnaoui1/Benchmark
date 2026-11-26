exports.requireAuth = (req, res, next) => {
  if (!req.session.user) {
    if (req.headers['content-type']?.includes('application/json')) {
      return res.status(401).json({ error: 'Authentication required.' });
    }
    req.session.flash = { type: 'warning', message: 'Please sign in to continue.' };
    return res.redirect(`/login?redirect=${encodeURIComponent(req.originalUrl)}`);
  }
  next();
};

exports.requireAdmin = (req, res, next) => {
  if (!req.session.user) return res.redirect('/login');
  if (req.session.user.role !== 'admin') {
    if (req.headers['content-type']?.includes('application/json')) {
      return res.status(403).json({ error: 'Access denied.' });
    }
    req.session.flash = { type: 'danger', message: 'Access denied.' };
    return res.redirect('/');
  }
  next();
};

exports.guestOnly = (req, res, next) => {
  if (req.session.user) return res.redirect('/');
  next();
};
