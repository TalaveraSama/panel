-- =====================================================
-- PANEL-OS 1.0.2 — Base de datos
-- Administrador OSCam vía API (WebIF / XML-API)
-- Compatible: MySQL 5.7+, MariaDB 10.2+
-- =====================================================
-- Importar desde phpMyAdmin (aaPanel) en la base de
-- datos creada para el panel (por defecto: panelos)
-- =====================================================

SET NAMES utf8mb4;

-- ---------------------------------------------------
-- Administradores del panel (admin / reseller)
-- ---------------------------------------------------
CREATE TABLE IF NOT EXISTS admins (
    id       INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role     ENUM('admin','reseller') NOT NULL DEFAULT 'reseller',
    credits  INT NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------
-- Cuentas OSCam gestionadas por el panel
-- (el panel las publica en oscam.user vía API)
-- ---------------------------------------------------
CREATE TABLE IF NOT EXISTS users (
    id        INT AUTO_INCREMENT PRIMARY KEY,
    user      VARCHAR(64) NOT NULL UNIQUE,
    pass      VARCHAR(64) NOT NULL,
    expdate   VARCHAR(20) DEFAULT NULL,
    max_conn  INT NOT NULL DEFAULT 1,
    status    TINYINT(1) NOT NULL DEFAULT 1,
    owner_id  INT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    KEY idx_owner (owner_id),
    KEY idx_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------
-- Admin inicial:  admin / admin123
-- ⚠️ CAMBIA la contraseña tras el primer login
-- ---------------------------------------------------
INSERT IGNORE INTO admins (username, password, role, credits) VALUES
('admin', '$2y$10$Np8kylCqe.zCr60I.fa6iugMJPXrImf0WwseKnXoylaN4D6IOP0H.', 'admin', 9999);

SELECT 'PANEL-OS 1.0.2 — base de datos instalada' AS message;
