CREATE DATABASE IF NOT EXISTS gatepass_ticketing
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE gatepass_ticketing;

CREATE TABLE IF NOT EXISTS users (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(190) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('attendee', 'admin') NOT NULL DEFAULT 'attendee',
    PRIMARY KEY (id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS events (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    event_key VARCHAR(100) NOT NULL UNIQUE,
    name VARCHAR(180) NOT NULL,
    event_date VARCHAR(50) NOT NULL,
    PRIMARY KEY (id)
) ENGINE=InnoDB;

INSERT INTO events (event_key, name, event_date) VALUES
('chezka_comeback', '3C: Chezka’s Comeback Concert', 'November 4, 2026'),
('techfest_after_dark', 'Bicol TechFest After Dark', 'November 14, 2026'),
('midnight_music_fest', 'Midnight Music Fest', 'December 5, 2026'),
('cyberglow_esports_night', 'CyberGlow E-Sports Night', 'January 24, 2027')
ON DUPLICATE KEY UPDATE name = VALUES(name), event_date = VALUES(event_date);

CREATE TABLE IF NOT EXISTS registrations (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id INT UNSIGNED NULL,
    ticket_code VARCHAR(30) NOT NULL UNIQUE,
    name VARCHAR(100) NOT NULL,
    preferred_name VARCHAR(80) NULL,
    email VARCHAR(190) NOT NULL,
    age TINYINT UNSIGNED NOT NULL,
    gender VARCHAR(40) NULL DEFAULT NULL,
    gender_self_described VARCHAR(80) NULL,
    pronouns VARCHAR(40) NULL,
    pronouns_custom VARCHAR(40) NULL,
    event_key VARCHAR(100) NOT NULL,
    event_name VARCHAR(180) NOT NULL,
    event_date VARCHAR(50) NOT NULL,
    event_guest VARCHAR(100) NULL,
    tier VARCHAR(30) NOT NULL,
    quantity TINYINT UNSIGNED NOT NULL,
    photo VARCHAR(255) NOT NULL,
    total DECIMAL(12,2) NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    INDEX idx_registrations_gender (gender),
    INDEX idx_registrations_event (event_key),
    CONSTRAINT fk_registration_user
        FOREIGN KEY (user_id) REFERENCES users(id)
        ON DELETE SET NULL,
    CONSTRAINT fk_registration_event
        FOREIGN KEY (event_key) REFERENCES events(event_key)
        ON DELETE RESTRICT
) ENGINE=InnoDB;
