-- =====================================================
-- ReMobile - Second Hand Mobile Marketplace
-- Database: mobile
-- Import this file in phpMyAdmin before running the project
-- Fully up to date: listing approval workflow, payment intents,
-- messaging read-tracking, and per-seller contact permissions.
-- =====================================================



-- =====================================================
-- Table: users
-- =====================================================
CREATE TABLE users (
    id INT(11) NOT NULL AUTO_INCREMENT,
    fullname VARCHAR(100) NOT NULL,
    username VARCHAR(50) NOT NULL UNIQUE,
    email VARCHAR(100) NOT NULL UNIQUE,
    phone VARCHAR(20) DEFAULT NULL,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin','customer') NOT NULL DEFAULT 'customer',
    remember_token VARCHAR(255) DEFAULT NULL,
    status ENUM('Active','Inactive') NOT NULL DEFAULT 'Active',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =====================================================
-- Table: categories
-- =====================================================
CREATE TABLE categories (
    id INT(11) NOT NULL AUTO_INCREMENT,
    category_name VARCHAR(100) NOT NULL,
    description VARCHAR(255) DEFAULT NULL,
    PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =====================================================
-- Table: brands
-- =====================================================
CREATE TABLE brands (
    id INT(11) NOT NULL AUTO_INCREMENT,
    brand_name VARCHAR(100) NOT NULL,
    PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =====================================================
-- Table: mobiles
-- status: 5-state admin approval workflow
-- reviewed_by / reviewed_at: which admin approved/rejected, and when
-- =====================================================
CREATE TABLE mobiles (
    id INT(11) NOT NULL AUTO_INCREMENT,
    user_id INT(11) NOT NULL,
    brand_id INT(11) NOT NULL,
    category_id INT(11) NOT NULL,
    title VARCHAR(150) NOT NULL,
    model VARCHAR(100) DEFAULT NULL,
    ram VARCHAR(20) DEFAULT NULL,
    storage VARCHAR(20) DEFAULT NULL,
    battery_health VARCHAR(20) DEFAULT NULL,
    color VARCHAR(50) DEFAULT NULL,
    `condition` ENUM('Excellent','Good','Fair','Poor') DEFAULT 'Good',
    price DECIMAL(10,2) NOT NULL,
    description TEXT,
    image VARCHAR(255) DEFAULT NULL,
    status ENUM('Pending','Approved','Reserved','Sold','Rejected') NOT NULL DEFAULT 'Pending',
    reviewed_by INT(11) DEFAULT NULL,
    reviewed_at TIMESTAMP NULL DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY user_id (user_id),
    KEY brand_id (brand_id),
    KEY category_id (category_id),
    KEY reviewed_by (reviewed_by),
    CONSTRAINT fk_mobiles_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_mobiles_brand FOREIGN KEY (brand_id) REFERENCES brands(id) ON DELETE CASCADE,
    CONSTRAINT fk_mobiles_category FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE CASCADE,
    CONSTRAINT fk_mobiles_reviewer FOREIGN KEY (reviewed_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =====================================================
-- Table: messages
-- is_read: powers the unread-count badge in the navbar/inbox
-- =====================================================
CREATE TABLE messages (
    id INT(11) NOT NULL AUTO_INCREMENT,
    sender_id INT(11) NOT NULL,
    receiver_id INT(11) NOT NULL,
    mobile_id INT(11) NOT NULL,
    message TEXT NOT NULL,
    is_read TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY sender_id (sender_id),
    KEY receiver_id (receiver_id),
    KEY mobile_id (mobile_id),
    CONSTRAINT fk_messages_sender FOREIGN KEY (sender_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_messages_receiver FOREIGN KEY (receiver_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_messages_mobile FOREIGN KEY (mobile_id) REFERENCES mobiles(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =====================================================
-- Table: seller_contact_permissions
-- Once a seller replies to a buyer, the buyer permanently sees that
-- seller's contact info on ALL of their listings - not just the one
-- that started the conversation.
-- =====================================================
CREATE TABLE seller_contact_permissions (
    buyer_id INT(11) NOT NULL,
    seller_id INT(11) NOT NULL,
    unlocked_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (buyer_id, seller_id),
    CONSTRAINT fk_contact_buyer  FOREIGN KEY (buyer_id)  REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_contact_seller FOREIGN KEY (seller_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =====================================================
-- Table: payment_intents (demo/logging only - no real gateway calls)
-- =====================================================
CREATE TABLE payment_intents (
    id INT(11) NOT NULL AUTO_INCREMENT,
    buyer_id INT(11) NOT NULL,
    mobile_id INT(11) NOT NULL,
    gateway ENUM('esewa','khalti') NOT NULL,
    amount DECIMAL(10,2) NOT NULL,
    status ENUM('Pending','Completed','Cancelled') NOT NULL DEFAULT 'Pending',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY buyer_id (buyer_id),
    KEY mobile_id (mobile_id),
    CONSTRAINT fk_payment_buyer  FOREIGN KEY (buyer_id)  REFERENCES users(id)   ON DELETE CASCADE,
    CONSTRAINT fk_payment_mobile FOREIGN KEY (mobile_id) REFERENCES mobiles(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =====================================================
-- Default Admin Account (placeholder password - see note below)
-- Email: admin@remobile.com   Password: Admin@123
-- =====================================================
INSERT INTO users (fullname, username, email, phone, password, role, status)
VALUES ('Administrator', 'admin', 'admin@remobile.com', '9800000000',
'$2y$10$placeholderplaceholderplaceholderplaceholderplacehold', 'admin', 'Active');

-- =====================================================
-- Sample Categories
-- =====================================================
INSERT INTO categories (category_name, description) VALUES
('Smartphone', 'Modern touchscreen smartphones'),
('Feature Phone', 'Basic keypad mobile phones'),
('Tablet', 'Tablets and large-screen devices'),
('Accessories', 'Mobile accessories like cases and chargers');

-- =====================================================
-- Sample Brands
-- =====================================================
INSERT INTO brands (brand_name) VALUES
('Apple'),('Samsung'),('Xiaomi'),('OnePlus'),('Realme'),('Oppo'),('Vivo'),('Nokia');

-- =====================================================
-- Sample Customer (placeholder password - see note below)
-- Email: john@example.com   Password: Customer@123
-- =====================================================
INSERT INTO users (fullname, username, email, phone, password, role, status)
VALUES ('John Sample', 'johnsample', 'john@example.com', '9811111111',
'$2y$10$placeholderplaceholderplaceholderplaceholderplacehold', 'customer', 'Active');

-- =====================================================
-- Sample Mobile Listings (pre-approved so they're visible immediately)
-- =====================================================
INSERT INTO mobiles (user_id, brand_id, category_id, title, model, ram, storage, battery_health, color, `condition`, price, description, image, status) VALUES
(2, 1, 1, 'iPhone 12 - Excellent Condition', 'iPhone 12', '4GB', '128GB', '89%', 'Black', 'Excellent', 55000.00, 'Well maintained iPhone 12 with box and charger.', 'default.jpg', 'Approved'),
(2, 2, 1, 'Samsung Galaxy S21', 'Galaxy S21', '8GB', '256GB', '92%', 'Phantom Grey', 'Good', 48000.00, 'Samsung Galaxy S21 in good condition, minor scratches.', 'default.jpg', 'Approved'),
(2, 3, 1, 'Redmi Note 11', 'Note 11', '6GB', '128GB', '95%', 'Blue', 'Excellent', 18000.00, 'Barely used Redmi Note 11.', 'default.jpg', 'Approved');

-- =====================================================
-- IMPORTANT NOTE ABOUT PASSWORDS
-- MySQL cannot run PHP's password_hash() function, so the two
-- accounts above are inserted with placeholder passwords that
-- will NOT work for login yet.
--
-- After importing this file, open this URL ONCE in your browser:
--
--     http://localhost/Remobile/setup-passwords.php
--
-- It will automatically set correct, working password hashes for:
--   admin@remobile.com    -> Admin@123
--   john@example.com      -> Customer@123
-- =====================================================
