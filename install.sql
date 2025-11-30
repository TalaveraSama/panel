-- =====================================================
-- NCam Panel para aaPanel - Base de Datos FINAL
-- Versión: 1.2 (Error-free para TODAS las versiones MySQL)
-- Fecha: 2025-12-01
-- Compatible: MySQL 5.7+, MariaDB 10.2+
-- =====================================================

-- Crear base de datos
CREATE DATABASE IF NOT EXISTS ncam_panel CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE ncam_panel;

-- =====================================================
-- TABLAS PRINCIPALES
-- =====================================================

-- Tabla de usuarios
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) UNIQUE NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin', 'revendedor', 'usuario') DEFAULT 'usuario',
    status ENUM('active', 'inactive', 'suspended') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    last_login TIMESTAMP NULL,
    login_attempts INT DEFAULT 0,
    locked_until TIMESTAMP NULL,
    reset_token VARCHAR(100) NULL,
    reset_expires TIMESTAMP NULL
) ENGINE=InnoDB;

-- Tabla de usuarios de NCam
CREATE TABLE IF NOT EXISTS ncam_users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(100) NOT NULL,
    password VARCHAR(255) NOT NULL,
    description TEXT,
    enabled BOOLEAN DEFAULT TRUE,
    created_by INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    last_used TIMESTAMP NULL,
    connection_count INT DEFAULT 0,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- Tabla de sesiones de usuario
CREATE TABLE IF NOT EXISTS user_sessions (
    id VARCHAR(128) PRIMARY KEY,
    user_id INT NOT NULL,
    ip_address VARCHAR(45),
    user_agent TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    expires_at TIMESTAMP NOT NULL,
    last_activity TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Tabla de logs de actividad
CREATE TABLE IF NOT EXISTS activity_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    action VARCHAR(100) NOT NULL,
    description TEXT,
    ip_address VARCHAR(45),
    user_agent TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- Tabla de configuraciones de NCam
CREATE TABLE IF NOT EXISTS ncam_configs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    config_name VARCHAR(100) NOT NULL,
    config_value LONGTEXT,
    description TEXT,
    is_sensitive BOOLEAN DEFAULT FALSE,
    updated_by INT,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY unique_config_name (config_name),
    FOREIGN KEY (updated_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- Tabla de readers de NCam
CREATE TABLE IF NOT EXISTS ncam_readers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    reader_name VARCHAR(100) NOT NULL,
    reader_type VARCHAR(50),
    device VARCHAR(255),
    enabled BOOLEAN DEFAULT TRUE,
    description TEXT,
    config_data LONGTEXT,
    last_status TIMESTAMP NULL,
    created_by INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY unique_reader_name (reader_name),
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- =====================================================
-- PROCEDIMIENTOS ALMACENADOS
-- =====================================================

-- Eliminar procedimiento si existe
DROP PROCEDURE IF EXISTS CleanExpiredSessions;

-- Procedimiento para limpiar sesiones expiradas
DELIMITER //
CREATE PROCEDURE CleanExpiredSessions()
BEGIN
    DELETE FROM user_sessions WHERE expires_at < NOW();
    SELECT ROW_COUNT() as deleted_sessions;
END //
DELIMITER ;

-- =====================================================
-- USUARIOS INICIALES
-- =====================================================

-- Insertar usuarios por defecto con bcrypt
INSERT IGNORE INTO users (username, email, password, role, status) VALUES
('admin', 'admin@ncampanel.com', '$2y$10$Hv1NTnTw3zNIIOCNIy29XOIIneaTC.b.vupzvZTOVnOSvDxty3DyW', 'admin', 'active'),
('revendedor', 'revendedor@ncampanel.com', '$2y$10$NG6HPCMOmWAKzERHsPq60OKXJwjvteT4xVt7ZX3R2BHH9RpaJTMl6', 'revendedor', 'active'),
('usuario', 'usuario@ncampanel.com', '$2y$10$bMMMvg4STjiiySzdkjJg/eJYVD7DFwcLjbmhGciRdl/bYmfkX0tuW', 'usuario', 'active');

-- =====================================================
-- CONFIGURACIONES INICIALES
-- =====================================================

-- Insertar configuraciones básicas
INSERT IGNORE INTO ncam_configs (config_name, config_value, description, is_sensitive) VALUES
('panel_version', '1.2', 'Versión del panel NCam', FALSE),
('ncam_bin_path', '/usr/bin/ncam', 'Ruta al binario de NCam', FALSE),
('ncam_config_path', '/config/ncam.conf', 'Ruta al archivo de configuración de NCam', FALSE),
('ncam_pid_path', '/tmp/.ncam/ncam.pid', 'Ruta al archivo PID de NCam', FALSE),
('max_concurrent_users', '10', 'Máximo de usuarios concurrentes en el panel', FALSE),
('session_timeout', '3600', 'Timeout de sesión en segundos', FALSE),
('enable_logging', '1', 'Habilitar logging de actividades', FALSE),
('log_retention_days', '30', 'Días de retención de logs', FALSE);

-- =====================================================
-- USUARIOS NCAM DE EJEMPLO
-- =====================================================

-- Insertar usuarios de ejemplo para NCam
INSERT IGNORE INTO ncam_users (username, password, description, enabled) VALUES
('test_user1', 'test_pass1', 'Usuario de prueba 1', TRUE),
('test_user2', 'test_pass2', 'Usuario de prueba 2', TRUE);

-- =====================================================
-- READERS DE EJEMPLO
-- =====================================================

-- Insertar readers de ejemplo
INSERT IGNORE INTO ncam_readers (reader_name, reader_type, device, enabled, description) VALUES
('emulator', 'emu', 'emulator', TRUE, 'Reader emulator por defecto');

-- =====================================================
-- EVENTOS AUTOMÁTICOS
-- =====================================================

-- Habilitar el programador de eventos
SET GLOBAL event_scheduler = ON;

-- Eliminar evento si existe
DROP EVENT IF EXISTS cleanup_expired_sessions;

-- Crear evento para limpiar sesiones expiradas cada hora
CREATE EVENT IF NOT EXISTS cleanup_expired_sessions
ON SCHEDULE EVERY 1 HOUR
DO
    CALL CleanExpiredSessions();

-- Eliminar evento si existe
DROP EVENT IF EXISTS cleanup_old_logs;

-- Evento para limpiar logs antiguos (mantener solo 30 días)
CREATE EVENT IF NOT EXISTS cleanup_old_logs
ON SCHEDULE EVERY 1 DAY
DO
    DELETE FROM activity_logs WHERE created_at < DATE_SUB(NOW(), INTERVAL 30 DAY);

-- =====================================================
-- ÍNDICES (SIN IF NOT EXISTS - COMPATIBLE CON TODAS LAS VERSIONES)
-- =====================================================

-- Índices adicionales para mejorar rendimiento
-- (No usar IF NOT EXISTS - no compatible con versiones antiguas)
CREATE INDEX idx_users_username ON users(username);
CREATE INDEX idx_users_email ON users(email);
CREATE INDEX idx_users_role ON users(role);
CREATE INDEX idx_ncam_users_username ON ncam_users(username);
CREATE INDEX idx_activity_logs_action_date ON activity_logs(action, created_at);
CREATE INDEX idx_sessions_expires ON user_sessions(expires_at);
CREATE INDEX idx_sessions_user_id ON user_sessions(user_id);

-- =====================================================
-- CONFIGURACIÓN FINAL
-- =====================================================

-- Configurar la zona horaria
SET time_zone = '+00:00';

-- Mensaje de confirmación
SELECT 'Base de datos NCam Panel v1.2 creada exitosamente' as message;