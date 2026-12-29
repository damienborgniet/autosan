-- Schéma MySQL / MariaDB (même structure que sqlite.sql)
CREATE TABLE IF NOT EXISTS users (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  email VARCHAR(190) NOT NULL UNIQUE,
  name VARCHAR(100) NOT NULL DEFAULT '',
  password_hash VARCHAR(255) NOT NULL,
  session_version INT NOT NULL DEFAULT 1,
  role VARCHAR(20) NOT NULL DEFAULT 'admin',
  totp_secret VARCHAR(64) NULL,
  totp_last_step INTEGER NULL,
  backup_codes TEXT NULL,
  created_at VARCHAR(19) NOT NULL,
  last_login_at VARCHAR(19) NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS login_lockouts (
  rl_key VARCHAR(190) NOT NULL PRIMARY KEY,
  fails INT NOT NULL DEFAULT 0,
  level INT NOT NULL DEFAULT 0,
  locked_until BIGINT NOT NULL DEFAULT 0,
  updated_at BIGINT NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS login_attempts (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  rl_key VARCHAR(190) NOT NULL,
  at BIGINT NOT NULL,
  INDEX idx_login_attempts_key (rl_key, at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS settings (
  id INT NOT NULL PRIMARY KEY,
  data MEDIUMTEXT NOT NULL,
  updated_at VARCHAR(19) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS pages (
  page_key VARCHAR(64) NOT NULL PRIMARY KEY,
  seo_title VARCHAR(255) NOT NULL DEFAULT '',
  seo_description VARCHAR(500) NOT NULL DEFAULT '',
  og_image VARCHAR(64) NOT NULL DEFAULT '',
  content MEDIUMTEXT NOT NULL,
  updated_at VARCHAR(19) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS media (
  id VARCHAR(64) NOT NULL PRIMARY KEY,
  original_name VARCHAR(255) NOT NULL DEFAULT '',
  alt VARCHAR(300) NOT NULL DEFAULT '',
  width INT NOT NULL,
  height INT NOT NULL,
  size INT NOT NULL,
  created_at VARCHAR(19) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS cars (
  id VARCHAR(64) NOT NULL PRIMARY KEY,
  slug VARCHAR(190) NOT NULL UNIQUE,
  make VARCHAR(80) NOT NULL,
  model VARCHAR(80) NOT NULL,
  version VARCHAR(200) NOT NULL DEFAULT '',
  price INT NULL,
  mileage INT NULL,
  first_registration VARCHAR(7) NOT NULL DEFAULT '',
  fuel VARCHAR(40) NOT NULL DEFAULT '',
  power_kw INT NULL,
  consumption VARCHAR(10) NOT NULL DEFAULT '',
  co2 INT NULL,
  transmission VARCHAR(40) NOT NULL DEFAULT '',
  vehicle_type VARCHAR(40) NOT NULL DEFAULT 'Occasion',
  previous_owners INT NULL,
  body_type VARCHAR(40) NOT NULL DEFAULT '',
  color VARCHAR(60) NOT NULL DEFAULT '',
  doors INT NULL,
  seats INT NULL,
  description MEDIUMTEXT NOT NULL,
  equipment TEXT NOT NULL,
  status VARCHAR(10) NOT NULL DEFAULT 'draft',
  featured TINYINT NOT NULL DEFAULT 0,
  sort_order INT NOT NULL DEFAULT 0,
  legacy_id VARCHAR(64) NULL UNIQUE,
  created_at VARCHAR(19) NOT NULL,
  updated_at VARCHAR(19) NOT NULL,
  INDEX idx_cars_status (status, sort_order)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS car_images (
  car_id VARCHAR(64) NOT NULL,
  media_id VARCHAR(64) NOT NULL,
  position INT NOT NULL DEFAULT 0,
  PRIMARY KEY (car_id, media_id),
  CONSTRAINT fk_ci_car FOREIGN KEY (car_id) REFERENCES cars(id) ON DELETE CASCADE,
  CONSTRAINT fk_ci_media FOREIGN KEY (media_id) REFERENCES media(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS submissions (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  form VARCHAR(40) NOT NULL,
  data MEDIUMTEXT NOT NULL,
  ip VARCHAR(64) NULL,
  is_read TINYINT NOT NULL DEFAULT 0,
  created_at VARCHAR(19) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Rôles, invitations et statistiques de fréquentation (ajoutés par db_migrate() sur les bases existantes)
CREATE TABLE IF NOT EXISTS invitations (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  token_hash VARCHAR(64) NOT NULL UNIQUE,
  role VARCHAR(20) NOT NULL DEFAULT 'editor',
  email VARCHAR(190) NOT NULL DEFAULT '',
  name VARCHAR(100) NOT NULL DEFAULT '',
  created_by INT NULL,
  created_at VARCHAR(19) NOT NULL,
  expires_at VARCHAR(19) NOT NULL,
  used_at VARCHAR(19) NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS stats_hits (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  day VARCHAR(10) NOT NULL,
  created_at VARCHAR(19) NOT NULL,
  visitor VARCHAR(16) NOT NULL,
  visit VARCHAR(16) NOT NULL,
  path VARCHAR(255) NOT NULL,
  referrer VARCHAR(120) NOT NULL DEFAULT '',
  device VARCHAR(10) NOT NULL DEFAULT '',
  returning_visitor TINYINT NULL,
  duration INT NOT NULL DEFAULT 0,
  country VARCHAR(2) NOT NULL DEFAULT '',
  region VARCHAR(8) NOT NULL DEFAULT '',
  INDEX idx_stats_day (day),
  INDEX idx_stats_visitor (visitor, created_at),
  INDEX idx_stats_visit (visit)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS stats_salt (
  day VARCHAR(10) NOT NULL PRIMARY KEY,
  salt VARCHAR(64) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Réinitialisation du mot de passe par e-mail
CREATE TABLE IF NOT EXISTS password_resets (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  token_hash VARCHAR(64) NOT NULL UNIQUE,
  created_at VARCHAR(19) NOT NULL,
  expires_at VARCHAR(19) NOT NULL,
  used_at VARCHAR(19) NULL,
  ip VARCHAR(16) NOT NULL DEFAULT '',
  INDEX idx_password_resets_user (user_id, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Double authentification : appareils de confiance (30 jours)
CREATE TABLE IF NOT EXISTS trusted_devices (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  token_hash VARCHAR(64) NOT NULL UNIQUE,
  label VARCHAR(60) NOT NULL DEFAULT '',
  created_at VARCHAR(19) NOT NULL,
  expires_at VARCHAR(19) NOT NULL,
  last_used_at VARCHAR(19) NOT NULL,
  INDEX idx_trusted_devices_user (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
