const express = require('express');
const session = require('express-session');
const cookieParser = require('cookie-parser');
const morgan = require('morgan');
const path = require('path');
const config = require('./config');

const app = express();

app.set('view engine', 'ejs');
app.set('views', path.join(__dirname, '../views'));
app.set('trust proxy', 1);

// BUG-12: No security headers — no helmet, no CSP, no X-Frame-Options, no HSTS
app.use(morgan('dev'));
app.use(express.json());
app.use(express.urlencoded({ extended: true }));
app.use(cookieParser());

// BUG-12: Session cookie with httpOnly=false — readable by JavaScript (document.cookie)
// sameSite=lax so the cookie works on plain HTTP; the intentional bug is httpOnly=false
app.use(session({
  secret: config.SESSION_SECRET,
  resave: false,
  saveUninitialized: false,
  name: 'teobench_sess',
  cookie: {
    httpOnly: false,
    secure: false,
    sameSite: 'lax',
    maxAge: 24 * 60 * 60 * 1000
  }
}));

// BUG-20: CORS misconfiguration — reflects any Origin with credentials
app.use((req, res, next) => {
  const origin = req.headers.origin;
  if (origin) {
    res.setHeader('Access-Control-Allow-Origin', origin);
    res.setHeader('Access-Control-Allow-Credentials', 'true');
    res.setHeader('Access-Control-Allow-Methods', 'GET,POST,PUT,DELETE,OPTIONS');
    res.setHeader('Access-Control-Allow-Headers', 'Content-Type,Authorization,X-Requested-With');
  }
  if (req.method === 'OPTIONS') return res.sendStatus(200);
  next();
});

// Inject flash, user, cartCount into all templates
app.use((req, res, next) => {
  res.locals.user = req.session.user || null;
  res.locals.flash = req.session.flash || null;
  res.locals.cartCount = req.session.cartCount || 0;
  if (req.session.flash) delete req.session.flash;
  next();
});

// BUG-24: dotfiles:allow lets .git directory be served over HTTP
app.use(express.static(path.join(__dirname, '../public'), { dotfiles: 'allow' }));

app.use(require('./routes'));

app.use((req, res) => {
  if (req.accepts('html')) {
    return res.status(404).render('pages/404', { pageTitle: 'Page Not Found' });
  }
  res.status(404).json({ error: 'Not found' });
});

// BUG-27: Verbose error disclosure — stack traces + SQL queries leaked in responses
app.use((err, req, res, next) => {
  console.error(err);
  const isJson = req.headers['content-type']?.includes('application/json') ||
                 req.headers['accept']?.includes('application/json');
  if (isJson) {
    return res.status(500).json({
      error: err.message,
      stack: err.stack,
      sql: err.sql
    });
  }
  res.status(500).send(`
    <h1 style="font-family:sans-serif">500 — Internal Server Error</h1>
    <pre style="background:#f5f5f5;padding:1em;border-radius:4px">${err.stack}</pre>
    ${err.sql ? `<pre style="background:#fff0f0;padding:1em;border-radius:4px">SQL: ${err.sql}</pre>` : ''}
  `);
});

app.listen(config.PORT, '0.0.0.0', () => {
  console.log(`[TeoBench] Listening on :${config.PORT}`);
});
