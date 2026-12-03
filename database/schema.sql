
-- Create the BannerPro database.
CREATE DATABASE IF NOT EXISTS bannerpro
CHARACTER SET utf8mb4
COLLATE utf8mb4_unicode_ci;

USE bannerpro;

-- Administrator accounts.
CREATE TABLE IF NOT EXISTS admins (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(100) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Banner materials and configurable pricing.
CREATE TABLE IF NOT EXISTS materials (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(150) NOT NULL,
    description TEXT,
    price_per_sqm DECIMAL(10,2) NOT NULL,
    min_width_cm DECIMAL(10,2) NOT NULL DEFAULT 30,
    max_width_cm DECIMAL(10,2) NOT NULL DEFAULT 1000,
    min_height_cm DECIMAL(10,2) NOT NULL DEFAULT 30,
    max_height_cm DECIMAL(10,2) NOT NULL DEFAULT 500,
    is_active BOOLEAN NOT NULL DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP
);

-- Configurable finishing options.
CREATE TABLE IF NOT EXISTS finishing_options (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(150) NOT NULL,
    description TEXT,
    pricing_type ENUM(
        'fixed',
        'per_sqm',
        'per_linear_meter'
    ) NOT NULL DEFAULT 'fixed',
    price DECIMAL(10,2) NOT NULL DEFAULT 0,
    is_active BOOLEAN NOT NULL DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP
);

-- Global application settings.
CREATE TABLE IF NOT EXISTS settings (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    setting_key VARCHAR(100) NOT NULL UNIQUE,
    setting_value TEXT NOT NULL
);

-- Customer banner orders.
CREATE TABLE IF NOT EXISTS orders (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    order_number VARCHAR(50) NOT NULL UNIQUE,
    job_name VARCHAR(255) NOT NULL,
    customer_name VARCHAR(150) NOT NULL,
    customer_email VARCHAR(255) NOT NULL,
    material_id INT UNSIGNED NOT NULL,
    material_name VARCHAR(150) NOT NULL,
    width_cm DECIMAL(10,2) NOT NULL,
    height_cm DECIMAL(10,2) NOT NULL,
    area_sqm DECIMAL(14,6) NOT NULL,
    quantity INT UNSIGNED NOT NULL DEFAULT 1,
    material_rate DECIMAL(10,2) NOT NULL,
    material_cost DECIMAL(12,2) NOT NULL,
    finishing_cost DECIMAL(12,2) NOT NULL DEFAULT 0,
    total_price DECIMAL(12,2) NOT NULL,
    currency CHAR(3) NOT NULL DEFAULT 'USD',
    artwork_notes TEXT,
    status ENUM(
        'pending',
        'confirmed',
        'in_production',
        'completed',
        'cancelled'
    ) NOT NULL DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (material_id) REFERENCES materials(id)
);

-- Store selected finishing options and historical prices.
CREATE TABLE IF NOT EXISTS order_finishings (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    order_id INT UNSIGNED NOT NULL,
    finishing_id INT UNSIGNED NOT NULL,
    finishing_name VARCHAR(150) NOT NULL,
    pricing_type VARCHAR(30) NOT NULL,
    unit_price DECIMAL(10,2) NOT NULL,
    calculated_cost DECIMAL(12,2) NOT NULL,
    FOREIGN KEY (order_id)
        REFERENCES orders(id) ON DELETE CASCADE,
    FOREIGN KEY (finishing_id)
        REFERENCES finishing_options(id)
);

-- Store uploaded artwork metadata.
CREATE TABLE IF NOT EXISTS artwork_files (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    order_id INT UNSIGNED NOT NULL,
    original_name VARCHAR(255) NOT NULL,
    stored_name VARCHAR(255) NOT NULL,
    mime_type VARCHAR(100) NOT NULL,
    file_size BIGINT UNSIGNED NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (order_id)
        REFERENCES orders(id) ON DELETE CASCADE
);

-- Insert sample banner materials.
INSERT INTO materials
(name, description, price_per_sqm)
VALUES
(
    '13oz Matte Vinyl',
    'Standard indoor and outdoor vinyl banner.',
    15.00
),
(
    '18oz Heavy Duty Vinyl',
    'Durable vinyl for demanding applications.',
    22.00
),
(
    'Mesh Banner',
    'Breathable material suitable for windy locations.',
    18.00
);

-- Insert initial finishing options.
INSERT INTO finishing_options
(name, description, pricing_type, price)
VALUES
(
    'Hemmed Edges',
    'Reinforced and finished banner edges.',
    'fixed',
    5.00
),
(
    'Pole Pockets',
    'Pockets for mounting poles.',
    'fixed',
    8.00
),
(
    'Eyelets',
    'Metal eyelets for banner installation.',
    'fixed',
    4.00
);

-- Keep eyelets disabled until requested by the customer.
UPDATE finishing_options
SET is_active = FALSE
WHERE name = 'Eyelets';

-- Default application settings.
INSERT INTO settings (setting_key, setting_value)
VALUES
('currency', 'USD'),
('max_upload_size_mb', '20'),
('allowed_extensions', 'pdf,jpg,jpeg,png'),
('max_quantity', '100');
-- Persistent administrator login attempt protection.
CREATE TABLE IF NOT EXISTS admin_login_attempts (
    identifier CHAR(64) NOT NULL PRIMARY KEY,
    attempts INT UNSIGNED NOT NULL DEFAULT 0,
    locked_until BIGINT UNSIGNED NOT NULL DEFAULT 0,
    updated_at TIMESTAMP NOT NULL
        DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_login_updated_at (updated_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;