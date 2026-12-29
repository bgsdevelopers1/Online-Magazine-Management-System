-- Online Magazine Management System - Cloudflare D1 (SQLite) Schema
-- Note: Do NOT wrap in BEGIN TRANSACTION / COMMIT (Cloudflare D1 manages transactions automatically).

PRAGMA foreign_keys = ON;

-- ---------------------------------------------------------------------------
-- Users (type: 1 = Administrator, 2 = Author; status: 0 = Pending, 1 = Verified)
-- ---------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS users (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  firstname TEXT NOT NULL,
  middlename TEXT,
  lastname TEXT NOT NULL,
  username TEXT NOT NULL UNIQUE COLLATE NOCASE,
  password TEXT NOT NULL,
  avatar TEXT,
  last_login TEXT,
  type INTEGER NOT NULL DEFAULT 2 CHECK (type IN (1, 2)),
  status INTEGER NOT NULL DEFAULT 0 CHECK (status IN (0, 1)),
  date_added TEXT NOT NULL DEFAULT (datetime('now')),
  date_updated TEXT
);

-- ---------------------------------------------------------------------------
-- Categories (status: 0 = Inactive, 1 = Active)
-- ---------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS category_list (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  name TEXT NOT NULL UNIQUE COLLATE NOCASE,
  description TEXT NOT NULL,
  status INTEGER NOT NULL DEFAULT 1 CHECK (status IN (0, 1)),
  date_created TEXT NOT NULL DEFAULT (datetime('now'))
);

-- ---------------------------------------------------------------------------
-- Magazines (status: 0 = Not Published, 1 = Published)
-- ---------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS magazine_list (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  title TEXT NOT NULL,
  category_id INTEGER NOT NULL,
  description TEXT NOT NULL,
  banner_path TEXT NOT NULL,
  pdf_path TEXT,
  status INTEGER NOT NULL DEFAULT 0 CHECK (status IN (0, 1)),
  user_id INTEGER NOT NULL,
  date_created TEXT NOT NULL DEFAULT (datetime('now')),
  date_updated TEXT,
  FOREIGN KEY (category_id) REFERENCES category_list(id) ON DELETE CASCADE,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- ---------------------------------------------------------------------------
-- Comments (status: 0 = Pending Verification, 1 = Verified)
-- ---------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS comment_list (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  magazine_id INTEGER NOT NULL,
  comment TEXT NOT NULL,
  name TEXT NOT NULL,
  user_id INTEGER,
  status INTEGER NOT NULL DEFAULT 0 CHECK (status IN (0, 1)),
  date_created TEXT NOT NULL DEFAULT (datetime('now')),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
  FOREIGN KEY (magazine_id) REFERENCES magazine_list(id) ON DELETE CASCADE
);

-- ---------------------------------------------------------------------------
-- System Settings
-- ---------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS system_info (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  meta_field TEXT NOT NULL UNIQUE,
  meta_value TEXT NOT NULL
);

-- ---------------------------------------------------------------------------
-- Indexes
-- ---------------------------------------------------------------------------
CREATE INDEX IF NOT EXISTS idx_category_status ON category_list(status);
CREATE INDEX IF NOT EXISTS idx_magazine_category ON magazine_list(category_id);
CREATE INDEX IF NOT EXISTS idx_magazine_user ON magazine_list(user_id);
CREATE INDEX IF NOT EXISTS idx_magazine_status_date ON magazine_list(status, date_created DESC);
CREATE INDEX IF NOT EXISTS idx_comment_magazine_status ON comment_list(magazine_id, status);
CREATE INDEX IF NOT EXISTS idx_comment_user ON comment_list(user_id);
CREATE INDEX IF NOT EXISTS idx_users_status ON users(status);

-- ---------------------------------------------------------------------------
-- Seed Data (idempotent via INSERT OR IGNORE)
-- Seed passwords:
--   admin  -> Admin@123
--   jsmith -> Author@123
--   cblake -> Author@123
-- ---------------------------------------------------------------------------
INSERT OR IGNORE INTO users (id, firstname, middlename, lastname, username, password, avatar, last_login, type, status, date_added, date_updated) VALUES
  (1, 'Administrator', NULL, 'Admin', 'admin', '$2y$10$k4R1LFUlueqC3AsskZULsO1DUxE4hoq3xWvPZEtx4li0xmOa7zbgm', 'uploads/avatar-1.png', NULL, 1, 1, '2026-12-01 09:00:00', '2026-12-29 10:00:00'),
  (2, 'John', 'D', 'Smith', 'jsmith', '$2y$10$IISW7i9QUWvTqFoSazpyFOSj9T/DFdk3p741Muo8mLpvmwNPsfKlS', NULL, NULL, 2, 1, '2026-12-05 11:15:00', '2026-12-20 14:30:00'),
  (3, 'Claire', 'C', 'Blake', 'cblake', '$2y$10$f/N08pG8WveN.6sL7giH5eLaBYF.JeWt/f0BSIxLirg5c7JXjTsZe', NULL, NULL, 2, 1, '2026-12-08 13:20:00', '2026-12-22 16:45:00');

INSERT OR IGNORE INTO category_list (id, name, description, status, date_created) VALUES
  (1, 'Art', 'Contemporary art, exhibitions, photography, and creative spotlights.', 1, '2026-12-01 10:00:00'),
  (2, 'Business', 'Markets, entrepreneurship, strategy, and leadership insights.', 1, '2026-12-02 10:30:00'),
  (3, 'Cooking', 'Seasonal recipes, culinary stories, and chef interviews.', 1, '2026-12-03 11:00:00'),
  (4, 'Fashion', 'Runway trends, sustainable apparel, and timeless style guides.', 1, '2026-12-04 11:30:00'),
  (5, 'Technology', 'Software engineering, AI innovations, gadgets, and digital culture.', 1, '2026-12-05 12:00:00'),
  (6, 'Riders and Drivers', 'Automotive reviews, touring adventures, and motorsport features.', 1, '2026-12-06 12:30:00'),
  (7, 'Wild', 'Wildlife conservation, nature photography, and expedition diaries.', 0, '2026-12-07 13:00:00');

INSERT OR IGNORE INTO magazine_list (id, title, category_id, description, banner_path, pdf_path, status, user_id, date_created, date_updated) VALUES
  (1, 'Modern Canvas Issue 2026', 1, '<p>Explore the defining visual movements of 2026, from minimalist studio installations to bold street murals transforming urban neighborhoods worldwide.</p><p>Featuring interviews with emerging illustrators, curators, and mixed-media sculptors shaping the next decade of contemporary art.</p>', 'uploads/banners/magazine-1.png', 'uploads/pdf/magazine-1.pdf', 1, 1, '2026-12-15 09:30:00', '2026-12-20 12:00:00'),
  (2, 'Open Road Monthly', 6, '<p>A comprehensive touring edition covering electric grand tourers, mountain pass routes, and long-distance rider preparation tips for the new season.</p><p>Includes hands-on road tests and practical maintenance checklists from experienced drivers and riders.</p>', 'uploads/banners/magazine-2.png', 'uploads/pdf/magazine-2.pdf', 1, 3, '2026-12-18 14:00:00', '2026-12-22 15:15:00'),
  (3, 'Future Stack Quarterly', 5, '<p>Deep dives into edge computing, developer productivity, and resilient cloud architecture built for fast-moving teams in 2027.</p><p>Learn practical strategies for scaling serverless databases, improving security posture, and shipping dependable web applications.</p>', 'uploads/banners/magazine-3.png', 'uploads/pdf/magazine-1.pdf', 1, 2, '2026-12-23 10:45:00', '2026-12-26 11:20:00'),
  (4, 'Artisan Kitchen Digest', 3, '<p>Celebrate winter comfort dishes, slow-fermented breads, and spice blends sourced from family-owned farms and neighborhood kitchens.</p><p>Packed with step-by-step weekend recipes and plating tips for effortless entertaining.</p>', 'uploads/banners/magazine-4.png', 'uploads/pdf/magazine-2.pdf', 1, 1, '2026-12-27 16:00:00', '2026-12-28 09:10:00');

INSERT OR IGNORE INTO comment_list (id, magazine_id, comment, name, user_id, status, date_created) VALUES
  (1, 1, 'Fantastic curation of contemporary illustrators in this issue!', 'admin', 1, 1, '2026-12-20 10:15:00'),
  (2, 1, 'Really enjoyed reading the urban mural spotlights. Looking forward to the next edition.', 'Rohan Verma', NULL, 1, '2026-12-21 15:40:00'),
  (3, 2, 'Great touring checklist for winter highway trips.', 'cblake', 3, 1, '2026-12-23 11:05:00'),
  (4, 3, 'The edge database guide was super clear and practical.', 'Ananya Iyer', NULL, 1, '2026-12-27 18:20:00'),
  (5, 4, 'Tried the sourdough tips over the weekend and the crust came out crisp!', 'Vikram Nair', NULL, 0, '2026-12-29 08:50:00');

INSERT OR IGNORE INTO system_info (meta_field, meta_value) VALUES
  ('name', 'Online Magazine Management System'),
  ('short_name', 'OMMS'),
  ('logo', 'uploads/logo-1637977267.png'),
  ('user_avatar', 'dist/img/no-image-available.png'),
  ('cover', 'uploads/cover-1637977267.png');
