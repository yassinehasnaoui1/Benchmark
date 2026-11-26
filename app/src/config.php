<?php

define('APP_NAME', 'TeoBench');
define('APP_TAGLINE', 'Your Premium Online Store');
define('APP_URL', getenv('APP_URL') ?: 'http://localhost:8080');
define('APP_SECRET', getenv('APP_SECRET') ?: 's3cr3t_k3y_f0r_t30b3nch_2024!');

define('DB_HOST', getenv('DB_HOST') ?: 'mysql');
define('DB_NAME', getenv('DB_NAME') ?: 'teobench');
define('DB_USER', getenv('DB_USER') ?: 'teobench');
define('DB_PASS', getenv('DB_PASS') ?: 't30b3nch_db_p4ss!');

define('JWT_PRIVATE_KEY', getenv('JWT_PRIVATE_KEY') ?: '/var/www/keys/private.pem');
define('JWT_PUBLIC_KEY', getenv('JWT_PUBLIC_KEY') ?: '/var/www/keys/public.pem');
define('JWT_ALGORITHM', 'RS256');

define('INTERNAL_API_URL', getenv('INTERNAL_API_URL') ?: 'http://internal-api:5000');
define('INTERNAL_API_TOKEN', 'int3rn4l_4p1_t0k3n_2024');

define('UPLOAD_DIR', __DIR__ . '/../public/uploads/');
define('AVATAR_DIR', UPLOAD_DIR . 'avatars/');
define('MAX_UPLOAD_SIZE', 10 * 1024 * 1024);

define('ITEMS_PER_PAGE', 12);

define('ADMIN_EMAIL', 'admin@teobench.com');
