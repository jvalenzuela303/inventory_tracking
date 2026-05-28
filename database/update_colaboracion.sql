-- Agrega columna ingresado_por a inventario
-- Registra quién ingresó físicamente cada producto (puede diferir del dueño en modo colaboración)
ALTER TABLE inventario ADD COLUMN ingresado_por INT DEFAULT NULL AFTER usuario_id;
