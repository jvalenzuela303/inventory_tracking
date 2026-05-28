-- =============================================================================
-- MIGRACIÓN: twdinventario_sms → twdinventario_sms2
-- Generado: 2026-05-07
-- Aplica las diferencias estructurales detectadas entre ambas BDs.
-- Seguro para ejecutar múltiples veces (usa IF NOT EXISTS / IF EXISTS).
-- =============================================================================

USE twdinventario_sms;

-- -----------------------------------------------------------------------------
-- 1. TABLA: users
--    Columnas faltantes: email, password_hash, activo
-- -----------------------------------------------------------------------------

ALTER TABLE `users`
  ADD COLUMN IF NOT EXISTS `email` varchar(150) DEFAULT NULL
    COMMENT 'Email de contacto (opcional para usuarios existentes)'
    AFTER `lastname`,

  ADD COLUMN IF NOT EXISTS `password_hash` varchar(255) DEFAULT NULL
    COMMENT 'bcrypt hash (nueva auth). NULL = usar password MD5 original'
    AFTER `password`,

  ADD COLUMN IF NOT EXISTS `activo` tinyint(1) NOT NULL DEFAULT 1
    COMMENT '1=activo, 0=bloqueado'
    AFTER `type`;

-- Índice único en email (solo si la columna ya existe y el índice no existe)
SET @exists_idx = (
  SELECT COUNT(*) FROM information_schema.STATISTICS
  WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'users'
    AND INDEX_NAME = 'uq_users_email'
);
SET @sql = IF(@exists_idx = 0,
  'ALTER TABLE `users` ADD UNIQUE KEY `uq_users_email` (`email`)',
  'SELECT "Índice uq_users_email ya existe, omitiendo." AS mensaje'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- -----------------------------------------------------------------------------
-- 2. TABLA: inventario
--    Columna faltante: ingresado_por
-- -----------------------------------------------------------------------------

ALTER TABLE `inventario`
  ADD COLUMN IF NOT EXISTS `ingresado_por` int(11) DEFAULT NULL
    AFTER `usuario_id`;

-- Índice faltante: idx_inventario_cm_usuario
SET @exists_idx = (
  SELECT COUNT(*) FROM information_schema.STATISTICS
  WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'inventario'
    AND INDEX_NAME = 'idx_inventario_cm_usuario'
);
SET @sql = IF(@exists_idx = 0,
  'ALTER TABLE `inventario` ADD KEY `idx_inventario_cm_usuario` (`cm_id`, `usuario_id`)',
  'SELECT "Índice idx_inventario_cm_usuario ya existe, omitiendo." AS mensaje'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- -----------------------------------------------------------------------------
-- 3. TABLA: historico
--    Índice faltante: idx_historico_estado
-- -----------------------------------------------------------------------------

SET @exists_idx = (
  SELECT COUNT(*) FROM information_schema.STATISTICS
  WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'historico'
    AND INDEX_NAME = 'idx_historico_estado'
);
SET @sql = IF(@exists_idx = 0,
  'ALTER TABLE `historico` ADD KEY `idx_historico_estado` (`estado`)',
  'SELECT "Índice idx_historico_estado ya existe, omitiendo." AS mensaje'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- -----------------------------------------------------------------------------
-- 4. TABLA NUEVA: colaboraciones
-- -----------------------------------------------------------------------------

CREATE TABLE IF NOT EXISTS `colaboraciones` (
  `id`         int(11)      NOT NULL AUTO_INCREMENT,
  `user_a_id`  int(11)      NOT NULL COMMENT 'Quien ingresa los datos',
  `user_b_id`  int(11)      NOT NULL COMMENT 'En nombre de quien se ingresa',
  `activo`     tinyint(1)   NOT NULL DEFAULT 1,
  `created_at` datetime(3)  NOT NULL DEFAULT current_timestamp(3),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_colaboracion` (`user_a_id`, `user_b_id`),
  KEY `idx_col_user_a` (`user_a_id`),
  KEY `idx_col_user_b` (`user_b_id`),
  CONSTRAINT `fk_col_user_a` FOREIGN KEY (`user_a_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_col_user_b` FOREIGN KEY (`user_b_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Relación de colaboración: A ingresa datos en nombre de B.';

-- -----------------------------------------------------------------------------
-- 5. TABLA NUEVA: refresh_tokens
-- -----------------------------------------------------------------------------

CREATE TABLE IF NOT EXISTS `refresh_tokens` (
  `id`         int(11)      NOT NULL AUTO_INCREMENT,
  `user_id`    int(11)      NOT NULL,
  `token_hash` varchar(255) NOT NULL COMMENT 'SHA-256 del refresh token JWT',
  `expires_at` datetime(3)  NOT NULL,
  `revoked`    tinyint(1)   NOT NULL DEFAULT 0,
  `created_at` datetime(3)  NOT NULL DEFAULT current_timestamp(3),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_token_hash` (`token_hash`),
  KEY `idx_rt_user_id` (`user_id`),
  KEY `idx_rt_expires` (`expires_at`),
  CONSTRAINT `fk_rt_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Refresh tokens JWT con rotación. CASCADE al eliminar usuario.';

-- -----------------------------------------------------------------------------
-- VERIFICACIÓN FINAL
-- -----------------------------------------------------------------------------

SELECT 'users.email'         AS campo, IF(COUNT(*)>0,'OK','FALTA') AS estado FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='users'     AND COLUMN_NAME='email'
UNION ALL
SELECT 'users.password_hash',         IF(COUNT(*)>0,'OK','FALTA') FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='users'     AND COLUMN_NAME='password_hash'
UNION ALL
SELECT 'users.activo',                IF(COUNT(*)>0,'OK','FALTA') FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='users'     AND COLUMN_NAME='activo'
UNION ALL
SELECT 'inventario.ingresado_por',    IF(COUNT(*)>0,'OK','FALTA') FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='inventario' AND COLUMN_NAME='ingresado_por'
UNION ALL
SELECT 'idx uq_users_email',          IF(COUNT(*)>0,'OK','FALTA') FROM information_schema.STATISTICS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='users'     AND INDEX_NAME='uq_users_email'
UNION ALL
SELECT 'idx idx_inventario_cm_usuario',IF(COUNT(*)>0,'OK','FALTA')FROM information_schema.STATISTICS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='inventario' AND INDEX_NAME='idx_inventario_cm_usuario'
UNION ALL
SELECT 'idx idx_historico_estado',    IF(COUNT(*)>0,'OK','FALTA') FROM information_schema.STATISTICS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='historico'  AND INDEX_NAME='idx_historico_estado'
UNION ALL
SELECT 'tabla colaboraciones',        IF(COUNT(*)>0,'OK','FALTA') FROM information_schema.TABLES     WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='colaboraciones'
UNION ALL
SELECT 'tabla refresh_tokens',        IF(COUNT(*)>0,'OK','FALTA') FROM information_schema.TABLES     WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='refresh_tokens';
