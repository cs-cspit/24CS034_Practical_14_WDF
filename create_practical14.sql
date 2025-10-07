-- create_practical14.sql
-- Run this file in phpMyAdmin (SQL tab) or via mysql CLI to create DB and seed users

CREATE DATABASE IF NOT EXISTS `practical14_db` CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE `practical14_db`;

CREATE TABLE IF NOT EXISTS `users` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `username` VARCHAR(100) NOT NULL UNIQUE,
  `email` VARCHAR(255) NOT NULL UNIQUE,
  `role` ENUM('admin','user') NOT NULL DEFAULT 'user',
  `status` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Seed data: one admin and a few users
INSERT INTO `users` (`username`, `email`, `role`, `status`) VALUES
('admin','admin@example.com','admin',1),
('alice','alice@example.com','user',1),
('bob','bob@example.com','user',0),
('carol','carol@example.com','user',1)
ON DUPLICATE KEY UPDATE username = VALUES(username);
