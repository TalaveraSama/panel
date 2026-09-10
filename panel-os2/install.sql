-- =====================================================
-- PANEL-OS 2.0.0 — Base de datos
-- Administrador OSCam vía API WebIF/XML-API
-- Compatible: MySQL 5.7+, MariaDB 10.2+
-- =====================================================

SET NAMES utf8mb4;

-- Operadores del panel (admins y resellers)
CREATE TABLE IF NOT EXISTS operators (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    username   VARCHAR(50) NOT NULL UNIQUE,
    password   VARCHAR(255) NOT NULL,
    role       ENUM('admin','reseller') NOT NULL DEFAULT 'reseller',
    credits    INT NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Cuentas OSCam (el panel las publica en oscam.user vía API)
CREATE TABLE IF NOT EXISTS accounts (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    username        VARCHAR(64) NOT NULL UNIQUE,
    password        VARCHAR(64) NOT NULL,
    expire_at       DATE DEFAULT NULL,
    max_connections INT NOT NULL DEFAULT 1,
    enabled         TINYINT(1) NOT NULL DEFAULT 1,
    owner_id        INT DEFAULT NULL,
    created_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    KEY idx_owner (owner_id),
    KEY idx_enabled (enabled),
    KEY idx_expire (expire_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Admin inicial: admin / admin123  → ¡CAMBIAR tras el primer login!
INSERT IGNORE INTO operators (username, password, role, credits) VALUES
('admin', '$2y$10$Np8kylCqe.zCr60I.fa6iugMJPXrImf0WwseKnXoylaN4D6IOP0H.', 'admin', 9999);

SELECT 'PANEL-OS 2.0.0 — base de datos instalada' AS message;
