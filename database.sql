CREATE DATABASE IF NOT EXISTS gizlikal
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE gizlikal;

CREATE TABLE IF NOT EXISTS users (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    surname VARCHAR(100) NOT NULL,
    login_code VARCHAR(64) NOT NULL UNIQUE,
    is_admin TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_users_admin_name (is_admin, name, surname)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS messages (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    sender_id INT UNSIGNED NOT NULL,
    receiver_id INT UNSIGNED NOT NULL,
    message TEXT NOT NULL,
    is_read TINYINT(1) NOT NULL DEFAULT 0,
    deleted_by_sender TINYINT(1) NOT NULL DEFAULT 0,
    deleted_by_receiver TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_messages_sender FOREIGN KEY (sender_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_messages_receiver FOREIGN KEY (receiver_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_messages_receiver (receiver_id, deleted_by_receiver, created_at),
    INDEX idx_messages_sender_receiver (sender_id, receiver_id, deleted_by_sender, created_at),
    INDEX idx_messages_unread (receiver_id, is_read, deleted_by_receiver)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Varsayılan yönetici hesabı (ilk giriş sonrası Admin Panelinden kodu değiştirin)
INSERT INTO users (name, surname, login_code, is_admin)
VALUES ('Admin', 'Yönetici', 'admin123', 1)
ON DUPLICATE KEY UPDATE login_code = login_code;