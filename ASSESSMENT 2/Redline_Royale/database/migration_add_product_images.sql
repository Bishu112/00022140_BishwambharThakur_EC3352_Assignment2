-- Additive migration: multiple product images (EC3352 Assessment 2 base site)
-- Safe for an existing database: creates one new table and seeds it from the
-- current products.image_url values. No existing table/column is changed, and
-- demo accounts and their passwords are untouched.

CREATE TABLE IF NOT EXISTS product_images (
  image_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  product_id INT UNSIGNED NOT NULL,
  image_path VARCHAR(255) NOT NULL,
  is_primary TINYINT(1) NOT NULL DEFAULT 0,
  sort_order INT NOT NULL DEFAULT 0,
  KEY idx_image_product (product_id),
  CONSTRAINT fk_image_product FOREIGN KEY (product_id) REFERENCES products(product_id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Seed primary image for every existing product that has one.
-- INSERT ... SELECT ... WHERE NOT EXISTS keeps this migration idempotent.
INSERT INTO product_images (product_id, image_path, is_primary, sort_order)
SELECT p.product_id, p.image_url, 1, 0
FROM products p
WHERE p.image_url IS NOT NULL AND p.image_url <> ''
  AND NOT EXISTS (SELECT 1 FROM product_images i WHERE i.product_id = p.product_id);
