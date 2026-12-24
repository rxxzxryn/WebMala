SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS users (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    name VARCHAR(120) NOT NULL,
    email VARCHAR(190) NOT NULL,
    phone VARCHAR(30) NOT NULL DEFAULT '',
    address TEXT NULL,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('customer', 'admin') NOT NULL DEFAULT 'customer',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_users_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS categories (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    slug VARCHAR(120) NOT NULL,
    sort_order INT NOT NULL DEFAULT 0,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    PRIMARY KEY (id),
    UNIQUE KEY uq_categories_slug (slug)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS products (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    category_id BIGINT UNSIGNED NULL,
    name VARCHAR(160) NOT NULL,
    description TEXT NULL,
    price DECIMAL(10,2) NOT NULL,
    image_url VARCHAR(500) NULL,
    is_available TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_products_category (category_id),
    KEY idx_products_available (is_available),
    CONSTRAINT fk_products_category FOREIGN KEY (category_id) REFERENCES categories (id) ON DELETE SET NULL,
    CONSTRAINT chk_products_price CHECK (price >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS orders (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    order_number VARCHAR(32) NOT NULL,
    user_id BIGINT UNSIGNED NOT NULL,
    customer_name VARCHAR(120) NOT NULL,
    phone VARCHAR(30) NOT NULL,
    fulfillment ENUM('pickup', 'delivery') NOT NULL,
    delivery_address TEXT NULL,
    payment_method ENUM('cash') NOT NULL DEFAULT 'cash',
    status ENUM('pending', 'confirmed', 'preparing', 'ready', 'completed', 'cancelled') NOT NULL DEFAULT 'pending',
    note VARCHAR(500) NULL,
    subtotal DECIMAL(10,2) NOT NULL,
    delivery_fee DECIMAL(10,2) NOT NULL DEFAULT 0,
    total DECIMAL(10,2) NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_orders_number (order_number),
    KEY idx_orders_user_created (user_id, created_at),
    KEY idx_orders_status_created (status, created_at),
    CONSTRAINT fk_orders_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE RESTRICT,
    CONSTRAINT chk_orders_totals CHECK (subtotal >= 0 AND delivery_fee >= 0 AND total >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS order_items (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    order_id BIGINT UNSIGNED NOT NULL,
    product_id BIGINT UNSIGNED NULL,
    product_name VARCHAR(160) NOT NULL,
    unit_price DECIMAL(10,2) NOT NULL,
    quantity INT UNSIGNED NOT NULL,
    line_total DECIMAL(10,2) NOT NULL,
    PRIMARY KEY (id),
    KEY idx_order_items_order (order_id),
    CONSTRAINT fk_order_items_order FOREIGN KEY (order_id) REFERENCES orders (id) ON DELETE CASCADE,
    CONSTRAINT fk_order_items_product FOREIGN KEY (product_id) REFERENCES products (id) ON DELETE SET NULL,
    CONSTRAINT chk_order_items_quantity CHECK (quantity > 0),
    CONSTRAINT chk_order_items_totals CHECK (unit_price >= 0 AND line_total >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO categories (name, slug, sort_order) VALUES
    ('ไม้หม่าล่า', 'skewers', 1),
    ('ลูกชิ้นและของย่าง', 'mains', 2),
    ('เครื่องดื่ม', 'drinks', 3);

UPDATE categories SET name = 'ลูกชิ้นและของย่าง' WHERE slug = 'mains';

INSERT INTO products (category_id, name, description, price)
SELECT c.id, seed.name, seed.description, seed.price
FROM (
    SELECT 'skewers' AS slug, 'หมูสามชั้น' AS name, 'หมูสามชั้นย่างหอม ๆ คลุกผงหม่าล่า' AS description, 15.00 AS price
    UNION ALL SELECT 'skewers', 'ไก่หมักหม่าล่า', 'เนื้อไก่นุ่มหมักเครื่องเทศสูตรร้าน', 15.00
    UNION ALL SELECT 'skewers', 'เห็ดออรินจิ', 'เห็ดออรินจิย่างฉ่ำ ๆ คลุกผงหม่าล่า', 10.00
    UNION ALL SELECT 'skewers', 'เต้าหู้ปลา', 'เต้าหู้ปลาย่าง โรยผงหม่าล่าสูตรร้าน', 10.00
    UNION ALL SELECT 'mains', 'ลูกชิ้นหมู', 'ลูกชิ้นหมูย่างร้อน ๆ คลุกผงหม่าล่า', 10.00
    UNION ALL SELECT 'mains', 'ลูกชิ้นเนื้อ', 'ลูกชิ้นเนื้อย่าง หอมกลิ่นเครื่องเทศหม่าล่า', 12.00
    UNION ALL SELECT 'mains', 'ลูกชิ้นเอ็นหมู', 'ลูกชิ้นเอ็นหมูเด้งหนึบ ย่างคลุกหม่าล่า', 12.00
    UNION ALL SELECT 'mains', 'ไส้กรอกแดง', 'ไส้กรอกแดงย่าง ทาผงหม่าล่า', 10.00
    UNION ALL SELECT 'mains', 'ไส้กรอกชีส', 'ไส้กรอกชีสย่าง รสเผ็ดหอม', 12.00
    UNION ALL SELECT 'mains', 'ปูอัดย่าง', 'ปูอัดย่างคลุกผงหม่าล่า', 12.00
    UNION ALL SELECT 'mains', 'เบคอนพันเห็ดเข็มทอง', 'เบคอนพันเห็ดเข็มทองย่าง โรยหม่าล่า', 20.00
    UNION ALL SELECT 'mains', 'เห็ดเข็มทอง', 'เห็ดเข็มทองย่าง คลุกผงหม่าล่า', 10.00
    UNION ALL SELECT 'mains', 'ข้าวโพดอ่อน', 'ข้าวโพดอ่อนย่าง โรยผงหม่าล่า', 10.00
    UNION ALL SELECT 'mains', 'บรอกโคลีย่าง', 'บรอกโคลีย่างหอม ๆ คลุกหม่าล่า', 10.00
    UNION ALL SELECT 'mains', 'กระเจี๊ยบเขียวย่าง', 'กระเจี๊ยบเขียวย่าง โรยผงหม่าล่า', 10.00
    UNION ALL SELECT 'mains', 'หมึกกรอบย่าง', 'หมึกกรอบย่างคลุกเครื่องเทศหม่าล่า', 15.00
    UNION ALL SELECT 'drinks', 'ชาเย็น', 'ชาเย็นหวานมัน ดื่มคู่กับหม่าล่า', 30.00
    UNION ALL SELECT 'drinks', 'น้ำเปล่า', 'น้ำดื่มแช่เย็น', 10.00
) AS seed
JOIN categories AS c ON c.slug = seed.slug
WHERE NOT EXISTS (
    SELECT 1 FROM products AS existing WHERE existing.name = seed.name
);
