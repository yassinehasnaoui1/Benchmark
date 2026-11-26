SET NAMES utf8mb4;
SET CHARACTER SET utf8mb4;

CREATE DATABASE IF NOT EXISTS teobench CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE teobench;

-- ============================================================
-- USERS
-- ============================================================
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    email VARCHAR(100) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    display_name VARCHAR(100) DEFAULT NULL,
    role ENUM('user','admin') NOT NULL DEFAULT 'user',
    avatar VARCHAR(255) DEFAULT NULL,
    bio TEXT DEFAULT NULL,
    website_url VARCHAR(500) DEFAULT NULL,
    is_verified TINYINT(1) NOT NULL DEFAULT 0,
    remember_token TEXT DEFAULT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- CATEGORIES
-- ============================================================
CREATE TABLE categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    slug VARCHAR(100) NOT NULL UNIQUE,
    description TEXT DEFAULT NULL,
    image_url VARCHAR(500) DEFAULT NULL,
    sort_order INT NOT NULL DEFAULT 0,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- PRODUCTS
-- ============================================================
CREATE TABLE products (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(200) NOT NULL,
    slug VARCHAR(200) NOT NULL UNIQUE,
    description TEXT DEFAULT NULL,
    price DECIMAL(10,2) NOT NULL,
    category_id INT NOT NULL,
    image_url VARCHAR(500) DEFAULT NULL,
    stock INT NOT NULL DEFAULT 0,
    featured TINYINT(1) NOT NULL DEFAULT 0,
    active TINYINT(1) NOT NULL DEFAULT 1,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (category_id) REFERENCES categories(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- CARTS (UUID based - BUG-03 would use UUID v1 for prediction)
-- ============================================================
CREATE TABLE carts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    uuid VARCHAR(36) NOT NULL UNIQUE,
    user_id INT DEFAULT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE cart_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    cart_id INT NOT NULL,
    product_id INT NOT NULL,
    quantity INT NOT NULL DEFAULT 1,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (cart_id) REFERENCES carts(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- ORDERS (numeric IDs starting from 13700)
-- ============================================================
CREATE TABLE orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    status ENUM('pending','confirmed','rejected','paid','shipped','completed','cancelled','refunded') NOT NULL DEFAULT 'pending',
    subtotal DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    shipping_fee DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    total_amount DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    shipping_name VARCHAR(100) DEFAULT NULL,
    shipping_address TEXT DEFAULT NULL,
    shipping_city VARCHAR(100) DEFAULT NULL,
    shipping_phone VARCHAR(30) DEFAULT NULL,
    payment_method ENUM('cod','bank_transfer') NOT NULL DEFAULT 'cod',
    notes TEXT DEFAULT NULL,
    admin_notes TEXT DEFAULT NULL,
    coupon_code VARCHAR(50) DEFAULT NULL,
    discount_amount DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id)
) ENGINE=InnoDB AUTO_INCREMENT=13700 DEFAULT CHARSET=utf8mb4;

CREATE TABLE order_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    product_id INT NOT NULL,
    product_name VARCHAR(200) NOT NULL,
    quantity INT NOT NULL,
    unit_price DECIMAL(10,2) NOT NULL,
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- REVIEWS
-- ============================================================
CREATE TABLE reviews (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    product_id INT NOT NULL,
    rating TINYINT NOT NULL CHECK (rating BETWEEN 1 AND 5),
    comment TEXT DEFAULT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id),
    FOREIGN KEY (product_id) REFERENCES products(id),
    UNIQUE KEY unique_review (user_id, product_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- COUPONS
-- ============================================================
CREATE TABLE coupons (
    id INT AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(50) NOT NULL UNIQUE,
    discount_percent INT NOT NULL,
    is_single_use TINYINT(1) NOT NULL DEFAULT 1,
    max_uses INT NOT NULL DEFAULT 1,
    active TINYINT(1) NOT NULL DEFAULT 1,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE coupon_usage (
    id INT AUTO_INCREMENT PRIMARY KEY,
    coupon_id INT NOT NULL,
    user_id INT NOT NULL,
    order_id INT DEFAULT NULL,
    used_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (coupon_id) REFERENCES coupons(id),
    FOREIGN KEY (user_id) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- PASSWORD RESET OTPs (BUG-28: OTP Null Bypass ATO)
-- ============================================================
CREATE TABLE password_reset_otps (
    id INT AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(100) NOT NULL,
    otp VARCHAR(6) NOT NULL,
    used TINYINT(1) NOT NULL DEFAULT 0,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- PASSWORD RESETS (legacy token-based)
-- ============================================================
CREATE TABLE password_resets (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    email VARCHAR(100) NOT NULL,
    token VARCHAR(255) NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    used TINYINT(1) NOT NULL DEFAULT 0,
    FOREIGN KEY (user_id) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- SUPPORT TICKETS
-- ============================================================
CREATE TABLE support_tickets (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT DEFAULT NULL,
    name VARCHAR(100) DEFAULT NULL,
    email VARCHAR(100) DEFAULT NULL,
    subject VARCHAR(200) NOT NULL,
    message TEXT NOT NULL,
    status ENUM('open','in_progress','closed') NOT NULL DEFAULT 'open',
    admin_response TEXT DEFAULT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- ACTIVITY LOG
-- ============================================================
CREATE TABLE activity_log (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT DEFAULT NULL,
    action VARCHAR(100) NOT NULL,
    details TEXT DEFAULT NULL,
    ip_address VARCHAR(45) DEFAULT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- ANALYTICS REPORTS (used for second-order SQLi - BUG-04)
-- ============================================================
CREATE TABLE analytics_reports (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(200) NOT NULL,
    report_type VARCHAR(50) NOT NULL,
    generated_data TEXT DEFAULT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- SEED DATA
-- ============================================================

-- Users (passwords generated with password_hash())
-- admin: T30B3nch@dm1n2024
-- john_doe: Welcome1!
-- jane_smith: SecurePass2024
-- bob_wilson: BobW1ls0n!
-- alice_chen: Alice2024!
-- Passwords: admin=Admin@2024! | john=John@2024! | jane=Jane@2024! | bob=Bob@2024! | alice=Alice@2024!
INSERT INTO users (username, email, password_hash, display_name, role, bio, is_verified) VALUES
('admin',      'admin@teobench.com', '$2a$10$HX9vPlA.tX5w8FiocVVSc./PhfQWNngPVBRoaEaxEPRzDBV6sETPK', 'Admin',       'admin', 'TeoBench Platform Administrator', 1),
('john_doe',   'john@example.com',   '$2a$10$fc.T844dNIlP16lFXbEFMOGK/3g09IqSWf2KsW7AwTsar04i0ZPVG', 'John Doe',    'user',  'Regular customer who loves electronics', 1),
('jane_smith', 'jane@example.com',   '$2a$10$HUblp5ZLWmZ.La.qFiKLJeRNKluhKKJ/YYXT3rKbl2XMovgpPNlKa', 'Jane Smith',  'user',  'Fashion enthusiast and home decor lover', 1),
('bob_wilson', 'bob@example.com',    '$2a$10$CwNmkY2OEWm4HcR1rRr/ZOHgpAlLNmxwpFGjHMR3ciEIk0tpaWieO', 'Bob Wilson',  'user',  'Sports and outdoor activities', 1),
('alice_chen', 'alice@example.com',  '$2a$10$zcyUTV8NtS0UVEb0zXFY9uIGStNiZXmQQ7.xNT70nvvRDDIJwLUQm', 'Alice Chen',  'user',  'Book lover and stationery collector', 0);

-- Categories
INSERT INTO categories (name, slug, description, image_url, sort_order) VALUES
('Electronics', 'electronics', 'Smartphones, laptops, headphones, cameras and more', 'https://images.unsplash.com/photo-1498049794561-7780e7231661?w=600&h=400&fit=crop', 1),
('Home & Living', 'home-living', 'Furniture, kitchen appliances, home decor', 'https://images.unsplash.com/photo-1556909114-f6e7ad7d3136?w=600&h=400&fit=crop', 2),
('Fashion', 'fashion', 'Clothing, shoes, accessories for every style', 'https://images.unsplash.com/photo-1445205170230-053b83016050?w=600&h=400&fit=crop', 3),
('Sports & Outdoors', 'sports-outdoors', 'Equipment and gear for active lifestyles', 'https://images.unsplash.com/photo-1461896836934-bd45ba5386e7?w=600&h=400&fit=crop', 4),
('Books & Stationery', 'books-stationery', 'Books, notebooks, pens and office supplies', 'https://images.unsplash.com/photo-1507842217343-583bb7270b66?w=600&h=400&fit=crop', 5);

-- Products
INSERT INTO products (name, slug, description, price, category_id, image_url, stock, featured) VALUES
-- Electronics
('iPhone 15 Pro Max', 'iphone-15-pro-max', 'Apple iPhone 15 Pro Max with A17 Pro chip, 256GB storage, titanium design. Features a 6.7-inch Super Retina XDR display with ProMotion technology and always-on display. Advanced camera system with 48MP main camera, 5x optical zoom, and Action mode for video.', 1199.00, 1, 'https://images.unsplash.com/photo-1695048133142-1a20484d2569?w=500&h=500&fit=crop', 45, 1),
('MacBook Air M3', 'macbook-air-m3', 'Apple MacBook Air with M3 chip, 15-inch Liquid Retina display, 8GB unified memory, 256GB SSD storage. Up to 18 hours of battery life. Fanless design with MagSafe charging. Perfect for professionals and students.', 1099.00, 1, 'https://images.unsplash.com/photo-1517336714731-489689fd1ca8?w=500&h=500&fit=crop', 30, 1),
('Sony WH-1000XM5', 'sony-wh-1000xm5', 'Industry-leading noise canceling headphones with Auto NC Optimizer. 30-hour battery life, multipoint connection, speak-to-chat technology. Premium sound quality with LDAC support and DSEE Extreme upscaling.', 349.00, 1, 'https://images.unsplash.com/photo-1505740420928-5e560c06d30e?w=500&h=500&fit=crop', 78, 1),
('Samsung Galaxy S24 Ultra', 'samsung-galaxy-s24-ultra', 'Samsung Galaxy S24 Ultra with Snapdragon 8 Gen 3, 6.8-inch Dynamic AMOLED display, built-in S Pen, 200MP camera system. Galaxy AI features for real-time translation and intelligent photo editing.', 1299.00, 1, 'https://images.unsplash.com/photo-1610945415295-d9bbf067e59c?w=500&h=500&fit=crop', 35, 0),
('Apple Watch Series 9', 'apple-watch-series-9', 'GPS + Cellular, 45mm case with always-on Retina display. S9 SiP for faster processing. Double Tap gesture, precise heart rate monitoring, blood oxygen sensor, ECG app, and crash detection.', 399.00, 1, 'https://images.unsplash.com/photo-1434493789847-2f02dc6ca35d?w=500&h=500&fit=crop', 60, 0),
('Canon EOS R6 Mark II', 'canon-eos-r6-mark-ii', 'Full-frame mirrorless camera with 24.2MP sensor, up to 40fps continuous shooting, 4K 60p video, advanced Dual Pixel CMOS AF II with subject detection. Professional-grade imaging in a compact body.', 2499.00, 1, 'https://images.unsplash.com/photo-1516035069371-29a1b244cc32?w=500&h=500&fit=crop', 15, 0),
('iPad Pro 12.9"', 'ipad-pro-12-9', 'Apple iPad Pro with M2 chip, 12.9-inch Liquid Retina XDR display, 128GB storage. Apple Pencil hover support, ProRes video recording, Thunderbolt connectivity. The ultimate iPad experience.', 1099.00, 1, 'https://images.unsplash.com/photo-1544244015-0df4b3ffc6b0?w=500&h=500&fit=crop', 25, 0),
('Bose QuietComfort Ultra', 'bose-quietcomfort-ultra', 'Premium wireless earbuds with world-class noise cancellation and immersive spatial audio. CustomTune sound calibration, up to 6 hours battery life, IPX4 water resistance. Comfortable fit for all-day wear.', 299.00, 1, 'https://images.unsplash.com/photo-1590658268037-6bf12f032f55?w=500&h=500&fit=crop', 90, 0),

-- Home & Living
('Dyson V15 Detect', 'dyson-v15-detect', 'Cordless vacuum with laser dust detection, piezo sensor for particle counting, HEPA filtration. Up to 60 minutes of fade-free power. LCD screen shows real-time scientific proof of a deep clean.', 749.00, 2, 'https://images.unsplash.com/photo-1558618666-fcd25c85f82e?w=500&h=500&fit=crop', 20, 1),
('Nespresso Vertuo Plus', 'nespresso-vertuo-plus', 'Coffee and espresso maker with centrifusion technology. Brews 5 cup sizes from espresso to alto. One-touch brewing with automatic capsule recognition. Includes Aeroccino milk frother.', 199.00, 2, 'https://images.unsplash.com/photo-1517668808822-9ebb02f2a0e6?w=500&h=500&fit=crop', 50, 1),
('KitchenAid Stand Mixer', 'kitchenaid-stand-mixer', 'Artisan Series 5-Quart tilt-head stand mixer with 10 speeds. Includes flat beater, dough hook, and wire whip. 59-point planetary mixing action. Available in multiple colors.', 349.00, 2, 'https://images.unsplash.com/photo-1594385208974-2f8bb2a7b0c9?w=500&h=500&fit=crop', 40, 0),
('Philips Hue Starter Kit', 'philips-hue-starter-kit', 'Smart lighting starter kit with 3 White and Color Ambiance bulbs and Hue Bridge. 16 million colors, voice control compatible with Alexa, Google, and Apple HomeKit. Create custom light scenes.', 199.00, 2, 'https://images.unsplash.com/photo-1558618666-fcd25c85f82e?w=500&h=500&fit=crop', 65, 0),
('Roomba j7+ Robot Vacuum', 'roomba-j7-plus', 'iRobot Roomba with PrecisionVision navigation to identify and avoid obstacles. Self-emptying base holds up to 60 days of debris. Smart mapping, custom cleaning schedules via app.', 599.00, 2, 'https://images.unsplash.com/photo-1589894404892-8e15aa0f2eda?w=500&h=500&fit=crop', 22, 0),
('Instant Pot Duo 7-in-1', 'instant-pot-duo', 'Multi-use programmable pressure cooker, slow cooker, rice cooker, steamer, saute pan, yogurt maker and warmer. 6-quart capacity, 13 one-touch programs, stainless steel inner pot.', 89.00, 2, 'https://images.unsplash.com/photo-1585515320310-259814833e62?w=500&h=500&fit=crop', 100, 0),

-- Fashion
('Nike Air Max 90', 'nike-air-max-90', 'Iconic Nike Air Max 90 sneakers featuring visible Air cushioning, waffle outsole, and premium leather and textile upper. A timeless design that delivers comfort and style for everyday wear.', 130.00, 3, 'https://images.unsplash.com/photo-1542291026-7eec264c27ff?w=500&h=500&fit=crop', 85, 1),
('Ray-Ban Aviator Classic', 'ray-ban-aviator-classic', 'Original Ray-Ban Aviator sunglasses with gold metal frame and green G-15 lenses. 100% UV protection, iconic teardrop shape. Handmade in Italy. Includes protective case and cleaning cloth.', 163.00, 3, 'https://images.unsplash.com/photo-1572635196237-14b3f281503f?w=500&h=500&fit=crop', 55, 0),
('North Face Puffer Jacket', 'north-face-puffer-jacket', 'The North Face 1996 Retro Nuptse jacket with 700-fill goose down insulation. Water-resistant DWR finish, stowable hood, secure-zip hand pockets. Packable design for travel.', 299.00, 3, 'https://images.unsplash.com/photo-1544923246-77307dd270b4?w=500&h=500&fit=crop', 30, 1),
('Adidas Ultraboost 22', 'adidas-ultraboost-22', 'Premium running shoes with Boost midsole for incredible energy return. Primeknit+ upper adapts to your foot, Continental rubber outsole for grip. Parley Ocean Plastic yarn construction.', 190.00, 3, 'https://images.unsplash.com/photo-1608231387042-66d1773070a5?w=500&h=500&fit=crop', 45, 0),
('Levi''s 501 Original Jeans', 'levis-501-original', 'The original blue jean since 1873. Straight leg fit, button fly, signature leather patch. 100% cotton denim with classic 5-pocket styling. The foundation of every wardrobe.', 69.00, 3, 'https://images.unsplash.com/photo-1542272604-787c3835535d?w=500&h=500&fit=crop', 120, 0),

-- Sports & Outdoors
('Garmin Fenix 7X', 'garmin-fenix-7x', 'Premium multisport GPS smartwatch with 1.4-inch display, solar charging, advanced training features. Topo maps, multi-band GPS, pulse ox sensor, up to 37 days battery life in smartwatch mode.', 799.00, 4, 'https://images.unsplash.com/photo-1523275335684-37898b6baf30?w=500&h=500&fit=crop', 20, 1),
('Yeti Rambler 36oz', 'yeti-rambler-36oz', 'Vacuum-insulated stainless steel bottle with double-wall insulation. Keeps drinks cold for 24+ hours or hot for 12+ hours. Durable DuraCoat color, dishwasher safe, BPA-free.', 50.00, 4, 'https://images.unsplash.com/photo-1602143407151-7111542de6e8?w=500&h=500&fit=crop', 150, 0),
('Coleman Sundome 4-Person Tent', 'coleman-sundome-tent', 'Easy-setup camping tent with WeatherTec system to keep you dry. Large windows and ground vent for ventilation. Fits one queen-size air mattress. Sets up in about 10 minutes.', 79.00, 4, 'https://images.unsplash.com/photo-1504280390367-361c6d9f38f4?w=500&h=500&fit=crop', 35, 0),
('Fitbit Charge 6', 'fitbit-charge-6', 'Advanced fitness and health tracker with built-in GPS, heart rate monitoring, daily readiness score, stress management tools, sleep tracking. Google Maps and Wallet integration. 7-day battery life.', 149.00, 4, 'https://images.unsplash.com/photo-1575311373937-040b8e1fd5b6?w=500&h=500&fit=crop', 70, 0),
('Osprey Atmos AG 65', 'osprey-atmos-ag-65', 'Premium backpacking pack with Anti-Gravity suspension for unmatched comfort on long treks. 65-liter capacity, adjustable harness, integrated rain cover. Fit-on-the-Fly hip belt.', 290.00, 4, 'https://images.unsplash.com/photo-1553062407-98eeb64c6a62?w=500&h=500&fit=crop', 18, 0),

-- Books & Stationery
('Kindle Paperwhite', 'kindle-paperwhite', 'Amazon Kindle Paperwhite with 6.8-inch glare-free display, adjustable warm light, waterproof design (IPX8). 16GB storage holds thousands of books. Up to 10 weeks of battery life.', 139.00, 5, 'https://images.unsplash.com/photo-1507842217343-583bb7270b66?w=500&h=500&fit=crop', 80, 1),
('Moleskine Classic Notebook', 'moleskine-classic-notebook', 'Iconic Moleskine large ruled notebook with hard cover, 240 acid-free pages, ivory-colored paper. Elastic closure band, ribbon bookmark, expandable inner pocket. 5" x 8.25".', 22.00, 5, 'https://images.unsplash.com/photo-1531346878377-a5be20888e57?w=500&h=500&fit=crop', 200, 0),
('Parker Jotter Ballpoint Pen', 'parker-jotter-ballpoint', 'Classic Parker Jotter with stainless steel barrel, click mechanism, and QuinkFlow ink technology. Smooth, clean, and skip-free writing. Refillable for a lifetime of use.', 15.00, 5, 'https://images.unsplash.com/photo-1585336261022-680e295ce3fe?w=500&h=500&fit=crop', 300, 0),
('Lamy Safari Fountain Pen', 'lamy-safari-fountain-pen', 'German-engineered fountain pen with ergonomic grip section, ABS plastic body, steel nib. Perfect for beginners and daily writing. Includes Lamy T10 blue ink cartridge.', 32.00, 5, 'https://images.unsplash.com/photo-1583485088034-697b5bc54ccd?w=500&h=500&fit=crop', 150, 0),
('Rhodia Dotpad A5', 'rhodia-dotpad-a5', 'Premium French stationery with superfine vellum paper, dot grid pattern. 80 detachable micro-perforated sheets, 80g ivory paper. Ideal for bullet journaling, sketching, and note-taking.', 9.00, 5, 'https://images.unsplash.com/photo-1456735190827-d1262f71b8a3?w=500&h=500&fit=crop', 250, 0);

-- Coupons
INSERT INTO coupons (code, discount_percent, is_single_use, max_uses, active) VALUES
('WELCOME10', 10, 1, 1, 1),
('SUMMER20', 20, 0, 100, 1),
('VIP30', 30, 1, 1, 1),
('FLASH15', 15, 1, 1, 1);

-- Sample orders for existing users
INSERT INTO orders (user_id, status, subtotal, shipping_fee, total_amount, shipping_name, shipping_address, shipping_city, shipping_phone, payment_method, created_at) VALUES
(2, 'completed', 1548.00, 0.00, 1548.00, 'John Doe', '123 Oak Street, Apt 4B', 'New York', '+1-555-0101', 'cod', '2024-09-15 10:30:00'),
(2, 'shipped', 349.00, 0.00, 349.00, 'John Doe', '123 Oak Street, Apt 4B', 'New York', '+1-555-0101', 'bank_transfer', '2024-10-01 14:20:00'),
(3, 'completed', 462.00, 0.00, 462.00, 'Jane Smith', '456 Elm Avenue', 'Los Angeles', '+1-555-0202', 'cod', '2024-09-20 09:15:00'),
(3, 'pending', 1099.00, 0.00, 1099.00, 'Jane Smith', '456 Elm Avenue', 'Los Angeles', '+1-555-0202', 'cod', '2024-10-28 16:45:00'),
(4, 'confirmed', 928.00, 0.00, 928.00, 'Bob Wilson', '789 Pine Road', 'Chicago', '+1-555-0303', 'bank_transfer', '2024-10-25 11:00:00'),
(4, 'pending', 79.00, 9.99, 88.99, 'Bob Wilson', '789 Pine Road', 'Chicago', '+1-555-0303', 'cod', '2024-10-30 08:30:00'),
(5, 'completed', 171.00, 0.00, 171.00, 'Alice Chen', '321 Maple Drive', 'San Francisco', '+1-555-0404', 'cod', '2024-10-10 13:00:00');

INSERT INTO order_items (order_id, product_id, product_name, quantity, unit_price) VALUES
(13700, 1, 'iPhone 15 Pro Max', 1, 1199.00),
(13700, 3, 'Sony WH-1000XM5', 1, 349.00),
(13701, 3, 'Sony WH-1000XM5', 1, 349.00),
(13702, 16, 'Nike Air Max 90', 2, 130.00),
(13702, 17, 'Ray-Ban Aviator Classic', 1, 163.00),
(13702, 20, 'Levi''s 501 Original Jeans', 1, 69.00),
(13703, 2, 'MacBook Air M3', 1, 1099.00),
(13704, 21, 'Garmin Fenix 7X', 1, 799.00),
(13704, 16, 'Nike Air Max 90', 1, 130.00),
(13705, 23, 'Coleman Sundome 4-Person Tent', 1, 79.00),
(13706, 27, 'Moleskine Classic Notebook', 3, 22.00),
(13706, 26, 'Kindle Paperwhite', 1, 139.00);

-- Reviews
INSERT INTO reviews (user_id, product_id, rating, comment, created_at) VALUES
(2, 1, 5, 'Absolutely love this phone! The camera system is incredible and the titanium build feels premium. Battery lasts all day even with heavy use.', '2024-09-20 15:00:00'),
(2, 3, 4, 'Great noise cancellation and comfortable for long listening sessions. Sound quality is top-notch. Only wish the case was a bit more compact.', '2024-10-05 10:30:00'),
(3, 16, 5, 'Classic sneakers that never go out of style. Extremely comfortable right out of the box. I have them in three colors now!', '2024-09-25 12:00:00'),
(3, 17, 4, 'Beautiful sunglasses with excellent UV protection. The green lenses are perfect for driving. Authentic quality from Ray-Ban.', '2024-09-25 12:15:00'),
(4, 21, 5, 'Best GPS watch I have ever owned. Battery life is insane with solar charging. Maps are detailed and accurate on trails.', '2024-10-26 09:00:00'),
(4, 23, 3, 'Decent tent for the price. Easy to set up but could be more waterproof in heavy rain. Good for casual camping trips.', '2024-10-27 14:00:00'),
(5, 26, 5, 'Perfect e-reader! The warm light is great for nighttime reading. Waterproof means I can read by the pool without worry.', '2024-10-12 20:00:00'),
(5, 27, 4, 'Quality paper and binding as expected from Moleskine. The ivory pages are pleasant to write on. A bit pricey but worth it.', '2024-10-12 20:30:00');

-- Support tickets
INSERT INTO support_tickets (user_id, name, email, subject, message, status, created_at) VALUES
(2, 'John Doe', 'john@example.com', 'Shipping delay on order #13701', 'My order has been in shipped status for over a week. Can you provide a tracking update?', 'open', '2024-10-20 11:00:00'),
(3, 'Jane Smith', 'jane@example.com', 'Return request for wrong size', 'I received a wrong size for the Nike Air Max 90. Would like to process a return.', 'in_progress', '2024-10-01 09:00:00'),
(NULL, 'Guest User', 'guest@example.com', 'Product inquiry', 'Do you ship internationally? Interested in the Canon EOS R6 Mark II.', 'closed', '2024-09-15 16:00:00');

-- Activity log
INSERT INTO activity_log (user_id, action, details, ip_address, created_at) VALUES
(1, 'admin_login', 'Admin logged in', '192.168.1.1', '2024-10-30 08:00:00'),
(2, 'user_login', 'User logged in', '10.0.0.1', '2024-10-30 09:00:00'),
(2, 'order_placed', 'Order #13700 placed', '10.0.0.1', '2024-09-15 10:30:00'),
(1, 'order_confirmed', 'Order #13700 confirmed by admin', '192.168.1.1', '2024-09-15 11:00:00');
