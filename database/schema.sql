CREATE DATABASE IF NOT EXISTS lirandzu CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE lirandzu;

CREATE TABLE IF NOT EXISTS schema_migrations (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  migration VARCHAR(190) NOT NULL UNIQUE,
  applied_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS roles (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(80) NOT NULL UNIQUE,
  description VARCHAR(255) NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS users (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(160) NOT NULL,
  email VARCHAR(190) NOT NULL UNIQUE,
  phone VARCHAR(40) NULL,
  password_hash VARCHAR(255) NOT NULL,
  status ENUM('pending','active','suspended','locked') NOT NULL DEFAULT 'pending',
  email_verified_at DATETIME NULL,
  mfa_enabled TINYINT(1) NOT NULL DEFAULT 0,
  last_login_at DATETIME NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_users_status (status)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS user_roles (
  user_id BIGINT UNSIGNED NOT NULL,
  role_id BIGINT UNSIGNED NOT NULL,
  assigned_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (user_id, role_id),
  CONSTRAINT fk_user_roles_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_user_roles_role FOREIGN KEY (role_id) REFERENCES roles(id) ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS service_categories (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL,
  slug VARCHAR(140) NOT NULL UNIQUE,
  description TEXT NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  sort_order INT NOT NULL DEFAULT 0,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS customer_requests (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  reference_code VARCHAR(32) NOT NULL UNIQUE,
  pin_hash VARCHAR(255) NOT NULL,
  customer_name VARCHAR(160) NOT NULL,
  customer_email VARCHAR(190) NULL,
  customer_phone VARCHAR(40) NOT NULL,
  event_type VARCHAR(120) NOT NULL,
  event_date DATE NULL,
  province VARCHAR(100) NOT NULL,
  district VARCHAR(120) NULL,
  venue VARCHAR(255) NULL,
  guest_count INT UNSIGNED NULL,
  budget_min DECIMAL(14,2) NULL,
  budget_max DECIMAL(14,2) NULL,
  notes TEXT NULL,
  status ENUM('received','under_review','awaiting_customer','proposal_sent','in_progress','completed','cancelled','disputed') NOT NULL DEFAULT 'received',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_requests_status_date (status, created_at),
  INDEX idx_requests_phone (customer_phone)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS customer_request_categories (
  request_id BIGINT UNSIGNED NOT NULL,
  category_id BIGINT UNSIGNED NOT NULL,
  PRIMARY KEY (request_id, category_id),
  CONSTRAINT fk_request_categories_request FOREIGN KEY (request_id) REFERENCES customer_requests(id) ON DELETE CASCADE,
  CONSTRAINT fk_request_categories_category FOREIGN KEY (category_id) REFERENCES service_categories(id) ON DELETE RESTRICT
) ENGINE=InnoDB;

INSERT IGNORE INTO roles (name, description) VALUES
('super_admin','Administrador principal único'),
('admin','Administrador subordinado'),
('provider','Fornecedor aprovado ou em análise');

INSERT IGNORE INTO service_categories (name,slug,sort_order) VALUES
('Espaços e decoração','espacos-decoracao',1),
('Catering e bebidas','catering-bebidas',2),
('Fotografia e vídeo','fotografia-video',3),
('Música, som e iluminação','musica-som-iluminacao',4),
('Bolos e pastelaria','bolos-pastelaria',5),
('Beleza e vestuário','beleza-vestuario',6),
('Transporte e logística','transporte-logistica',7);
