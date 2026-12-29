-- Schéma SQLite (même structure que mysql.sql)
CREATE TABLE IF NOT EXISTS users (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  email VARCHAR(190) NOT NULL UNIQUE,
  name VARCHAR(100) NOT NULL DEFAULT '',
  password_hash VARCHAR(255) NOT NULL,
  session_version INTEGER NOT NULL DEFAULT 1,
  role VARCHAR(20) NOT NULL DEFAULT 'admin',
  totp_secret VARCHAR(64) NULL,
  totp_last_step INTEGER NULL,
  backup_codes TEXT NULL,
  created_at VARCHAR(19) NOT NULL,
  last_login_at VARCHAR(19) NULL
);
CREATE TABLE IF NOT EXISTS login_lockouts (
  rl_key VARCHAR(190) NOT NULL PRIMARY KEY,
  fails INTEGER NOT NULL DEFAULT 0,
  level INTEGER NOT NULL DEFAULT 0,
  locked_until INTEGER NOT NULL DEFAULT 0,
  updated_at INTEGER NOT NULL
);
CREATE TABLE IF NOT EXISTS login_attempts (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  rl_key VARCHAR(190) NOT NULL,
  at INTEGER NOT NULL
);
CREATE INDEX IF NOT EXISTS idx_login_attempts_key ON login_attempts(rl_key, at);
CREATE TABLE IF NOT EXISTS settings (
  id INTEGER PRIMARY KEY,
  data TEXT NOT NULL,
  updated_at VARCHAR(19) NOT NULL
);
CREATE TABLE IF NOT EXISTS pages (
  page_key VARCHAR(64) PRIMARY KEY,
  seo_title VARCHAR(255) NOT NULL DEFAULT '',
  seo_description VARCHAR(500) NOT NULL DEFAULT '',
  og_image VARCHAR(64) NOT NULL DEFAULT '',
  content TEXT NOT NULL,
  updated_at VARCHAR(19) NOT NULL
);
CREATE TABLE IF NOT EXISTS media (
  id VARCHAR(64) PRIMARY KEY,
  original_name VARCHAR(255) NOT NULL DEFAULT '',
  alt VARCHAR(300) NOT NULL DEFAULT '',
  width INTEGER NOT NULL,
  height INTEGER NOT NULL,
  size INTEGER NOT NULL,
  created_at VARCHAR(19) NOT NULL
);
CREATE TABLE IF NOT EXISTS cars (
  id VARCHAR(64) PRIMARY KEY,
  slug VARCHAR(190) NOT NULL UNIQUE,
  make VARCHAR(80) NOT NULL,
  model VARCHAR(80) NOT NULL,
  version VARCHAR(200) NOT NULL DEFAULT '',
  price INTEGER NULL,
  mileage INTEGER NULL,
  first_registration VARCHAR(7) NOT NULL DEFAULT '',
  fuel VARCHAR(40) NOT NULL DEFAULT '',
  power_kw INTEGER NULL,
  consumption VARCHAR(10) NOT NULL DEFAULT '',
  co2 INTEGER NULL,
  transmission VARCHAR(40) NOT NULL DEFAULT '',
  vehicle_type VARCHAR(40) NOT NULL DEFAULT 'Occasion',
  previous_owners INTEGER NULL,
  body_type VARCHAR(40) NOT NULL DEFAULT '',
  color VARCHAR(60) NOT NULL DEFAULT '',
  doors INTEGER NULL,
  seats INTEGER NULL,
  description TEXT NOT NULL,
  equipment TEXT NOT NULL,
  status VARCHAR(10) NOT NULL DEFAULT 'draft',
  featured INTEGER NOT NULL DEFAULT 0,
  sort_order INTEGER NOT NULL DEFAULT 0,
  legacy_id VARCHAR(64) NULL UNIQUE,
  created_at VARCHAR(19) NOT NULL,
  updated_at VARCHAR(19) NOT NULL
);
CREATE INDEX IF NOT EXISTS idx_cars_status ON cars(status, sort_order);
CREATE TABLE IF NOT EXISTS car_images (
  car_id VARCHAR(64) NOT NULL REFERENCES cars(id) ON DELETE CASCADE,
  media_id VARCHAR(64) NOT NULL REFERENCES media(id) ON DELETE CASCADE,
  position INTEGER NOT NULL DEFAULT 0,
  PRIMARY KEY (car_id, media_id)
);
CREATE TABLE IF NOT EXISTS submissions (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  form VARCHAR(40) NOT NULL,
  data TEXT NOT NULL,
  ip VARCHAR(64) NULL,
  is_read INTEGER NOT NULL DEFAULT 0,
  created_at VARCHAR(19) NOT NULL
);

-- Rôles, invitations et statistiques de fréquentation (ajoutés par db_migrate() sur les bases existantes)
CREATE TABLE IF NOT EXISTS invitations (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  token_hash VARCHAR(64) NOT NULL UNIQUE,
  role VARCHAR(20) NOT NULL DEFAULT 'editor',
  email VARCHAR(190) NOT NULL DEFAULT '',
  name VARCHAR(100) NOT NULL DEFAULT '',
  created_by INTEGER NULL,
  created_at VARCHAR(19) NOT NULL,
  expires_at VARCHAR(19) NOT NULL,
  used_at VARCHAR(19) NULL
);
CREATE TABLE IF NOT EXISTS stats_hits (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  day VARCHAR(10) NOT NULL,
  created_at VARCHAR(19) NOT NULL,
  visitor VARCHAR(16) NOT NULL,
  visit VARCHAR(16) NOT NULL,
  path VARCHAR(255) NOT NULL,
  referrer VARCHAR(120) NOT NULL DEFAULT '',
  device VARCHAR(10) NOT NULL DEFAULT '',
  returning_visitor INTEGER NULL,
  duration INTEGER NOT NULL DEFAULT 0,
  country VARCHAR(2) NOT NULL DEFAULT '',
  region VARCHAR(8) NOT NULL DEFAULT ''
);
CREATE INDEX IF NOT EXISTS idx_stats_day ON stats_hits(day);
CREATE INDEX IF NOT EXISTS idx_stats_visitor ON stats_hits(visitor, created_at);
CREATE INDEX IF NOT EXISTS idx_stats_visit ON stats_hits(visit);
CREATE TABLE IF NOT EXISTS stats_salt (
  day VARCHAR(10) PRIMARY KEY,
  salt VARCHAR(64) NOT NULL
);

-- Réinitialisation du mot de passe par e-mail
CREATE TABLE IF NOT EXISTS password_resets (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  user_id INTEGER NOT NULL,
  token_hash VARCHAR(64) NOT NULL UNIQUE,
  created_at VARCHAR(19) NOT NULL,
  expires_at VARCHAR(19) NOT NULL,
  used_at VARCHAR(19) NULL,
  ip VARCHAR(16) NOT NULL DEFAULT ''
);
CREATE INDEX IF NOT EXISTS idx_password_resets_user ON password_resets(user_id, created_at);

-- Double authentification : appareils de confiance (30 jours)
CREATE TABLE IF NOT EXISTS trusted_devices (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  user_id INTEGER NOT NULL,
  token_hash VARCHAR(64) NOT NULL UNIQUE,
  label VARCHAR(60) NOT NULL DEFAULT '',
  created_at VARCHAR(19) NOT NULL,
  expires_at VARCHAR(19) NOT NULL,
  last_used_at VARCHAR(19) NOT NULL
);
CREATE INDEX IF NOT EXISTS idx_trusted_devices_user ON trusted_devices(user_id);
