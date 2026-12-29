CREATE TABLE website_inquiries (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  full_name VARCHAR(120) NOT NULL,
  email VARCHAR(254) NOT NULL,
  phone VARCHAR(40) NOT NULL DEFAULT '',
  preferred_contact VARCHAR(20) NOT NULL DEFAULT 'Either',
  zip_code VARCHAR(10) NOT NULL,
  city VARCHAR(120) NOT NULL DEFAULT '',
  property_type VARCHAR(40) NOT NULL DEFAULT '',
  services VARCHAR(160) NOT NULL,
  description TEXT NOT NULL,
  timeline VARCHAR(50) NOT NULL DEFAULT '',
  budget VARCHAR(50) NOT NULL DEFAULT '',
  consent TINYINT(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (id),
  KEY idx_website_inquiries_created_at (created_at),
  KEY idx_website_inquiries_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
