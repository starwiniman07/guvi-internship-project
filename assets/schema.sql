-- ============================================================
-- GUVI Internship Project — MySQL Schema
-- Run this file once to set up the database.
-- ============================================================

CREATE DATABASE IF NOT EXISTS guvi_app
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE guvi_app;

-- Users table (registration credentials)
CREATE TABLE IF NOT EXISTS users (
  id            INT UNSIGNED     NOT NULL AUTO_INCREMENT,
  fullname      VARCHAR(150)     NOT NULL,
  email         VARCHAR(255)     NOT NULL,
  password_hash VARCHAR(255)     NOT NULL,
  last_login    DATETIME         NULL,
  created_at    DATETIME         NOT NULL DEFAULT CURRENT_TIMESTAMP,

  PRIMARY KEY (id),
  UNIQUE KEY uq_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- Notes:
--  • Profile details (age, dob, contact, gender, city, bio)
--    are stored in MongoDB collection "profiles" (guvi_profiles DB).
--  • Session tokens are stored in Redis under key session:<user_id>.
-- ============================================================