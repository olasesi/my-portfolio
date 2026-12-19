-- ============================================================
-- Migration 2 (2026-08-03): Settings + Newsletter system
-- Guarded/idempotent — safe to run multiple times
-- Run this in phpMyAdmin SQL tab (database already selected)
-- ============================================================

-- ── Settings table ──────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `settings` (
  `setting_key`   VARCHAR(100) PRIMARY KEY,
  `setting_value` TEXT NULL,
  `updated_at`    DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Seed default settings (INSERT IGNORE so existing values are kept)
INSERT IGNORE INTO `settings` (`setting_key`, `setting_value`) VALUES
('site_name', 'Ahmed Olusesi'),
('site_tagline', 'Full-Stack Software Developer'),
('site_footer_blurb', 'Full-stack software developer based in Lagos, Nigeria. Building rugged, fast, and efficient web & mobile products — end-to-end.'),
('contact_email', 'hello@ahmed-olusesi.com'),
('contact_phone1', '+234 906 193 7121'),
('contact_phone2', '+234 807 457 4512'),
('contact_address', '10, Odunukan Crescent, Olusosun Bus Stop, Ikeja, Lagos — Nigeria'),
('contact_city', 'Ikeja, Lagos — Nigeria'),
('availability_text', 'Currently available for new projects'),
('availability_sub', 'Freelance · Contract · Full-time — remote worldwide'),

('social_linkedin', 'https://linkedin.com/in/ahmedolusesi'),
('social_github', 'https://github.com/olasesi'),
('social_x', ''),
('social_youtube', ''),
('social_facebook', ''),
('social_instagram', ''),
('social_whatsapp', ''),

('about_name', 'Ahmed Olusesi'),
('about_title', 'Full-Stack Software Developer'),
('about_education', 'B.Sc. Electronic & Electrical Eng.'),
('about_experience', '6+ years professional experience'),
('about_remote', 'Open to remote — worldwide'),
('about_avatar', ''),
('about_bio_1', 'I''m Ahmed — a full-stack software developer based in Lagos who has been shipping production software since 2018. I started out writing PHP and jQuery, and over six years I''ve grown into a developer who thinks in systems: how the frontend talks to the API, how the API protects the database, how the whole thing gets deployed without breaking in the middle of the night.'),
('about_bio_2', 'Today I build across the full stack — React, Vue, Next.js, React Native on the frontend; Laravel, Node.js, Django on the backend; Docker, Kubernetes, AWS in infrastructure. I care about clean architecture, readable codebases, and user experiences that feel effortless even when there''s a lot happening under the hood.'),
('about_bio_3', 'My engineering philosophy is simple: build it properly the first time. That means security you don''t have to bolt on later, performance you don''t have to apologise for, and code the next developer can actually read. I don''t hand off half-finished work — if I''ve built it, I''ve thought about how it behaves in production.'),
('about_bio_4', 'Outside of code, I stay close to the craft — following what''s happening in the JavaScript and PHP ecosystems, experimenting with new tooling, and occasionally helping other developers get past blockers. Good software is a team sport, and I take that seriously.');

-- ── Newsletter campaigns ────────────────────────────────────
CREATE TABLE IF NOT EXISTS `newsletters` (
  `id`         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `subject`    VARCHAR(255) NOT NULL,
  `body`       LONGTEXT NOT NULL,
  `status`     ENUM('draft','queued','sending','sent','cancelled') DEFAULT 'draft',
  `total`      INT UNSIGNED DEFAULT 0,
  `sent`       INT UNSIGNED DEFAULT 0,
  `failed`     INT UNSIGNED DEFAULT 0,
  `batch_size` INT UNSIGNED DEFAULT 20,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  `sent_at`    DATETIME NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ── Newsletter recipients (queue) ───────────────────────────
CREATE TABLE IF NOT EXISTS `newsletter_recipients` (
  `id`            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `newsletter_id` INT UNSIGNED NOT NULL,
  `email`         VARCHAR(255) NOT NULL,
  `status`        ENUM('pending','sent','failed') DEFAULT 'pending',
  `attempts`      TINYINT UNSIGNED DEFAULT 0,
  `error`         TEXT NULL,
  `sent_at`       DATETIME NULL,
  KEY `idx_nl_id` (`newsletter_id`),
  CONSTRAINT `fk_nl_recipient` FOREIGN KEY (`newsletter_id`) REFERENCES `newsletters`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
