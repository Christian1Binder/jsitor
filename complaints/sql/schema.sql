-- SQL Schema for the Complaints, Feedback and Praise Platform
-- Target: MySQL / MariaDB

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- 1. Table for Facilities / Establishments
CREATE TABLE IF NOT EXISTS `facilities` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(255) NOT NULL,
    `area` VARCHAR(100) NOT NULL, -- e.g., Ferienbetreuung, Ganztag, Schule, Verwaltung
    `email_recipient` VARCHAR(255) NOT NULL,
    `escalation_email` VARCHAR(255) DEFAULT NULL,
    `active` TINYINT(1) DEFAULT 1,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 2. Table for Complaints / Reports
CREATE TABLE IF NOT EXISTS `complaints` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `case_number` VARCHAR(50) NOT NULL UNIQUE,
    `type` VARCHAR(50) NOT NULL, -- Lob, Feedback, Verbesserung, Beschwerde, Konflikt, Vorfall, Kinderschutz, Datenschutz
    `reporter_role` VARCHAR(50) NOT NULL, -- Mitarbeiter, Betreuungskraft, Kind, Eltern, Sonstige
    `anonymity_type` VARCHAR(50) NOT NULL, -- anonym, vertraulich, offen
    `name` VARCHAR(255) DEFAULT NULL,
    `email` VARCHAR(255) DEFAULT NULL,
    `phone` VARCHAR(50) DEFAULT NULL,
    `facility_id` INT NOT NULL,
    `area` VARCHAR(100) DEFAULT NULL,
    `incident_date` DATE NOT NULL,
    `incident_time` TIME DEFAULT NULL,
    `incident_frequency` VARCHAR(50) NOT NULL, -- einmalig, wiederholt, laufend
    `involvement_type` VARCHAR(50) NOT NULL, -- betroffen, beobachtet, fuer_kind, gehoert, allgemein
    `description` TEXT NOT NULL,
    `involved_persons` TEXT DEFAULT NULL,
    `location_detail` VARCHAR(255) DEFAULT NULL,
    `witnesses` TEXT DEFAULT NULL,
    `already_reported_to` TEXT DEFAULT NULL,
    `desired_solution` TEXT DEFAULT NULL,
    `urgent_notes` TEXT DEFAULT NULL,
    `seriousness_confirmed` TINYINT(1) DEFAULT 0,
    `privacy_confirmed` TINYINT(1) DEFAULT 0,
    `status` VARCHAR(50) DEFAULT 'Neu', -- Neu, In Prüfung, Rückfrage nötig, In Bearbeitung, Abgeschlossen, Abgelehnt
    `priority_score` INT DEFAULT 1, -- 1=Niedrig, 2=Mittel, 3=Hoch, 4=Sehr Hoch
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT `fk_complaint_facility` FOREIGN KEY (`facility_id`) REFERENCES `facilities` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 3. Table for Technical Meta Data
CREATE TABLE IF NOT EXISTS `complaint_technical_meta` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `complaint_id` INT NOT NULL,
    `device_type` VARCHAR(50) DEFAULT 'unbekannt',
    `operating_system` VARCHAR(50) DEFAULT 'unbekannt',
    `browser_name` VARCHAR(50) DEFAULT 'unbekannt',
    `screen_width` INT DEFAULT NULL,
    `screen_height` INT DEFAULT NULL,
    `viewport_width` INT DEFAULT NULL,
    `viewport_height` INT DEFAULT NULL,
    `input_type` VARCHAR(50) DEFAULT 'unbekannt',
    `browser_language` VARCHAR(20) DEFAULT NULL,
    `user_agent` VARCHAR(500) DEFAULT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_meta_complaint` FOREIGN KEY (`complaint_id`) REFERENCES `complaints` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 4. Table for Status History
CREATE TABLE IF NOT EXISTS `complaint_status_history` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `complaint_id` INT NOT NULL,
    `old_status` VARCHAR(50) DEFAULT NULL,
    `new_status` VARCHAR(50) NOT NULL,
    `comment` TEXT DEFAULT NULL,
    `changed_by` VARCHAR(255) DEFAULT NULL, -- Admin username
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_history_complaint` FOREIGN KEY (`complaint_id`) REFERENCES `complaints` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 5. Table for Internal Notes
CREATE TABLE IF NOT EXISTS `complaint_notes` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `complaint_id` INT NOT NULL,
    `note` TEXT NOT NULL,
    `created_by` VARCHAR(255) NOT NULL, -- Admin username
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_notes_complaint` FOREIGN KEY (`complaint_id`) REFERENCES `complaints` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 6. Table for Admin Users
CREATE TABLE IF NOT EXISTS `admin_users` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `username` VARCHAR(100) NOT NULL UNIQUE,
    `password_hash` VARCHAR(255) NOT NULL,
    `role` VARCHAR(50) DEFAULT 'admin',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Initial Data
INSERT INTO `facilities` (`name`, `area`, `email_recipient`, `escalation_email`) VALUES
('Ferienbetreuung Nord', 'Ferienbetreuung', 'ferien-nord@bjw-awo.de', 'leitung-ferien@bjw-awo.de'),
('Ganztagsschule Süd', 'Ganztag', 'ganztag-sued@bjw-awo.de', 'leitung-ganztag@bjw-awo.de'),
('Verwaltung Hauptsitz', 'Verwaltung', 'verwaltung@bjw-awo.de', 'geschaeftsfuehrung@bjw-awo.de');

-- Default Admin User (Password: admin123)
-- In a real scenario, this should be changed immediately!
INSERT INTO `admin_users` (`username`, `password_hash`, `role`) VALUES
('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin');

SET FOREIGN_KEY_CHECKS = 1;
