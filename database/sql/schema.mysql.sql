SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS=0;

CREATE TABLE IF NOT EXISTS users (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL,
  email VARCHAR(190) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  role ENUM('owner','admin','partner') NOT NULL,
  whatsapp VARCHAR(30) NULL,
  avatar VARCHAR(255) NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL,
  deleted_at DATETIME NULL,
  INDEX idx_users_role_active (role,is_active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS villas (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(180) NOT NULL UNIQUE,
  slug VARCHAR(190) NOT NULL UNIQUE,
  short_description VARCHAR(300) NULL,
  description TEXT NULL,
  capacity INT UNSIGNED NOT NULL DEFAULT 1,
  bedrooms INT UNSIGNED NOT NULL DEFAULT 0,
  bathrooms INT UNSIGNED NOT NULL DEFAULT 0,
  address TEXT NULL,
  province VARCHAR(120) NULL,
  city VARCHAR(120) NULL,
  district VARCHAR(120) NULL,
  village VARCHAR(120) NULL,
  latitude DECIMAL(10,7) NULL,
  longitude DECIMAL(10,7) NULL,
  is_connection TINYINT(1) NOT NULL DEFAULT 0,
  connection_notes VARCHAR(500) NULL,
  video_unit_url VARCHAR(500) NULL,
  video_route_url VARCHAR(500) NULL,
  ownership_type ENUM('n2k','partner') NOT NULL DEFAULT 'n2k',
  partner_id BIGINT UNSIGNED NULL,
  status ENUM('draft','active','inactive','review','archived') NOT NULL DEFAULT 'inactive',
  previous_status_before_review VARCHAR(30) NULL,
  is_featured TINYINT(1) NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL,
  deleted_at DATETIME NULL,
  CONSTRAINT fk_villas_partner FOREIGN KEY (partner_id) REFERENCES users(id) ON DELETE SET NULL,
  INDEX idx_villas_status (status),
  INDEX idx_villas_partner (partner_id),
  INDEX idx_villas_capacity (capacity)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS villa_media (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  villa_id BIGINT UNSIGNED NOT NULL,
  media_type ENUM('primary','banner','gallery') NOT NULL,
  path VARCHAR(255) NOT NULL,
  alt_text VARCHAR(255) NULL,
  sort_order INT NOT NULL DEFAULT 0,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL,
  CONSTRAINT fk_media_villa FOREIGN KEY (villa_id) REFERENCES villas(id) ON DELETE CASCADE,
  INDEX idx_media_villa_type (villa_id,media_type,is_active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS facilities (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL UNIQUE,
  icon VARCHAR(80) NULL,
  sort_order INT NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS villa_facilities (
  villa_id BIGINT UNSIGNED NOT NULL,
  facility_id BIGINT UNSIGNED NOT NULL,
  PRIMARY KEY(villa_id,facility_id),
  CONSTRAINT fk_vf_villa FOREIGN KEY(villa_id) REFERENCES villas(id) ON DELETE CASCADE,
  CONSTRAINT fk_vf_facility FOREIGN KEY(facility_id) REFERENCES facilities(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS categories (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL UNIQUE,
  slug VARCHAR(140) NOT NULL UNIQUE,
  description VARCHAR(300) NULL,
  sort_order INT NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS villa_categories (
  villa_id BIGINT UNSIGNED NOT NULL,
  category_id BIGINT UNSIGNED NOT NULL,
  PRIMARY KEY(villa_id,category_id),
  CONSTRAINT fk_vc_villa FOREIGN KEY(villa_id) REFERENCES villas(id) ON DELETE CASCADE,
  CONSTRAINT fk_vc_category FOREIGN KEY(category_id) REFERENCES categories(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS destinations (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(160) NOT NULL UNIQUE,
  category VARCHAR(100) NULL,
  address TEXT NULL,
  latitude DECIMAL(10,7) NOT NULL,
  longitude DECIMAL(10,7) NOT NULL,
  photo VARCHAR(255) NULL,
  sort_order INT NOT NULL DEFAULT 0,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS villa_destination_distances (
  villa_id BIGINT UNSIGNED NOT NULL,
  destination_id BIGINT UNSIGNED NOT NULL,
  distance_km DECIMAL(8,2) NOT NULL,
  updated_at DATETIME NOT NULL,
  PRIMARY KEY(villa_id,destination_id),
  CONSTRAINT fk_vdd_villa FOREIGN KEY(villa_id) REFERENCES villas(id) ON DELETE CASCADE,
  CONSTRAINT fk_vdd_destination FOREIGN KEY(destination_id) REFERENCES destinations(id) ON DELETE CASCADE,
  INDEX idx_vdd_distance (distance_km)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS unit_connections (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  villa_id BIGINT UNSIGNED NOT NULL,
  connected_villa_id BIGINT UNSIGNED NOT NULL,
  notes VARCHAR(500) NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL,
  UNIQUE KEY uniq_connection (villa_id,connected_villa_id),
  CONSTRAINT fk_uc_villa FOREIGN KEY(villa_id) REFERENCES villas(id) ON DELETE CASCADE,
  CONSTRAINT fk_uc_connected FOREIGN KEY(connected_villa_id) REFERENCES villas(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS villa_admins (
  villa_id BIGINT UNSIGNED NOT NULL,
  user_id BIGINT UNSIGNED NOT NULL,
  sort_order INT NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL,
  PRIMARY KEY(villa_id,user_id),
  CONSTRAINT fk_va_villa FOREIGN KEY(villa_id) REFERENCES villas(id) ON DELETE CASCADE,
  CONSTRAINT fk_va_user FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS ota_links (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  villa_id BIGINT UNSIGNED NOT NULL,
  platform_name VARCHAR(100) NOT NULL,
  url VARCHAR(700) NOT NULL,
  icon VARCHAR(255) NULL,
  sort_order INT NOT NULL DEFAULT 0,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL,
  CONSTRAINT fk_ota_villa FOREIGN KEY(villa_id) REFERENCES villas(id) ON DELETE CASCADE,
  INDEX idx_ota_villa_active (villa_id,is_active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS pricing_rules (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  villa_id BIGINT UNSIGNED NOT NULL UNIQUE,
  weekday_price DECIMAL(14,2) NULL,
  weekend_price DECIMAL(14,2) NULL,
  weekend_days_json LONGTEXT NULL,
  updated_at DATETIME NOT NULL,
  CONSTRAINT fk_pr_villa FOREIGN KEY(villa_id) REFERENCES villas(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS special_prices (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  villa_id BIGINT UNSIGNED NOT NULL,
  start_date DATE NOT NULL,
  end_date DATE NOT NULL,
  price DECIMAL(14,2) NOT NULL,
  priority INT NOT NULL DEFAULT 100,
  notes VARCHAR(255) NULL,
  created_by BIGINT UNSIGNED NOT NULL,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL,
  CONSTRAINT fk_sp_villa FOREIGN KEY(villa_id) REFERENCES villas(id) ON DELETE CASCADE,
  CONSTRAINT fk_sp_user FOREIGN KEY(created_by) REFERENCES users(id),
  INDEX idx_sp_villa_dates (villa_id,start_date,end_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS reservations (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  villa_id BIGINT UNSIGNED NOT NULL,
  check_in DATE NOT NULL,
  check_out DATE NOT NULL,
  source VARCHAR(100) NOT NULL,
  status ENUM('dp','paid','cancelled') NOT NULL DEFAULT 'dp',
  guest_name VARCHAR(150) NULL,
  guest_phone VARCHAR(30) NULL,
  notes TEXT NULL,
  created_by BIGINT UNSIGNED NOT NULL,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL,
  CONSTRAINT fk_res_villa FOREIGN KEY(villa_id) REFERENCES villas(id),
  CONSTRAINT fk_res_user FOREIGN KEY(created_by) REFERENCES users(id),
  INDEX idx_res_conflict (villa_id,status,check_in,check_out),
  INDEX idx_res_dates (check_in,check_out)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS availability_blocks (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  villa_id BIGINT UNSIGNED NOT NULL,
  start_date DATE NOT NULL,
  end_date DATE NOT NULL,
  block_type ENUM('blocked','maintenance') NOT NULL,
  notes TEXT NULL,
  status ENUM('active','cancelled') NOT NULL DEFAULT 'active',
  created_by BIGINT UNSIGNED NOT NULL,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL,
  CONSTRAINT fk_ab_villa FOREIGN KEY(villa_id) REFERENCES villas(id),
  CONSTRAINT fk_ab_user FOREIGN KEY(created_by) REFERENCES users(id),
  INDEX idx_ab_conflict (villa_id,status,start_date,end_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS partner_submissions (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  partner_id BIGINT UNSIGNED NOT NULL,
  villa_id BIGINT UNSIGNED NULL,
  submission_type ENUM('new','update','delete') NOT NULL,
  status ENUM('pending','revision','approved','rejected') NOT NULL DEFAULT 'pending',
  payload_json LONGTEXT NULL,
  decision_notes TEXT NULL,
  reviewed_by BIGINT UNSIGNED NULL,
  reviewed_at DATETIME NULL,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL,
  CONSTRAINT fk_ps_partner FOREIGN KEY(partner_id) REFERENCES users(id),
  CONSTRAINT fk_ps_villa FOREIGN KEY(villa_id) REFERENCES villas(id) ON DELETE SET NULL,
  CONSTRAINT fk_ps_reviewer FOREIGN KEY(reviewed_by) REFERENCES users(id) ON DELETE SET NULL,
  INDEX idx_ps_status (status,created_at),
  INDEX idx_ps_partner (partner_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS reviews (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  villa_id BIGINT UNSIGNED NOT NULL,
  rating TINYINT UNSIGNED NOT NULL,
  review_text TEXT NOT NULL,
  reviewer_name VARCHAR(120) NULL,
  is_anonymous TINYINT(1) NOT NULL DEFAULT 0,
  is_visible TINYINT(1) NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL,
  deleted_at DATETIME NULL,
  CONSTRAINT fk_reviews_villa FOREIGN KEY(villa_id) REFERENCES villas(id),
  INDEX idx_reviews_villa_visible (villa_id,is_visible,created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS review_photos (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  review_id BIGINT UNSIGNED NOT NULL,
  path VARCHAR(255) NOT NULL,
  created_at DATETIME NOT NULL,
  CONSTRAINT fk_rp_review FOREIGN KEY(review_id) REFERENCES reviews(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS review_tokens (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  villa_id BIGINT UNSIGNED NOT NULL,
  token VARCHAR(100) NOT NULL UNIQUE,
  created_by BIGINT UNSIGNED NOT NULL,
  created_at DATETIME NOT NULL,
  used_at DATETIME NULL,
  used_ip VARCHAR(64) NULL,
  CONSTRAINT fk_rt_villa FOREIGN KEY(villa_id) REFERENCES villas(id),
  CONSTRAINT fk_rt_user FOREIGN KEY(created_by) REFERENCES users(id),
  INDEX idx_rt_villa (villa_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS analytics_events (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  event_name VARCHAR(80) NOT NULL,
  villa_id BIGINT UNSIGNED NULL,
  visitor_token VARCHAR(80) NULL,
  metadata_json LONGTEXT NULL,
  created_at DATETIME NOT NULL,
  CONSTRAINT fk_ae_villa FOREIGN KEY(villa_id) REFERENCES villas(id) ON DELETE SET NULL,
  INDEX idx_ae_event_date (event_name,created_at),
  INDEX idx_ae_villa_date (villa_id,created_at),
  INDEX idx_ae_visitor (visitor_token)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS audit_logs (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id BIGINT UNSIGNED NULL,
  module VARCHAR(80) NOT NULL,
  action VARCHAR(80) NOT NULL,
  object_type VARCHAR(80) NOT NULL,
  object_id BIGINT UNSIGNED NULL,
  before_json LONGTEXT NULL,
  after_json LONGTEXT NULL,
  ip_address VARCHAR(64) NULL,
  created_at DATETIME NOT NULL,
  CONSTRAINT fk_al_user FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE SET NULL,
  INDEX idx_al_user_date (user_id,created_at),
  INDEX idx_al_module_date (module,created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS site_content (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  content_key VARCHAR(120) NOT NULL UNIQUE,
  content_value LONGTEXT NULL,
  updated_by BIGINT UNSIGNED NULL,
  updated_at DATETIME NOT NULL,
  CONSTRAINT fk_sc_user FOREIGN KEY(updated_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS=1;
