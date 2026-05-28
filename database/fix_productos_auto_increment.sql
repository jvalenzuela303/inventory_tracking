-- Script de corrección para agregar AUTO_INCREMENT a la tabla productos
-- Fecha: 2025-12-31
-- Problema: El campo id no tiene AUTO_INCREMENT, causando errores al insertar productos

-- Paso 1: Encontrar el máximo ID actual
SET @max_id = (SELECT IFNULL(MAX(id), 0) FROM productos WHERE id > 0);

-- Paso 2: Actualizar registros con id = 0 si existen
-- Les asignamos IDs consecutivos a partir del máximo + 1
SET @new_id = @max_id;
UPDATE productos
SET id = (@new_id := @new_id + 1)
WHERE id = 0
ORDER BY fecha_creacion;

-- Paso 3: Modificar la tabla para agregar AUTO_INCREMENT
ALTER TABLE productos
MODIFY COLUMN id int(11) NOT NULL AUTO_INCREMENT;

-- Paso 4: Verificar el resultado
SELECT
    'Productos con id = 0:' as Verificacion,
    COUNT(*) as Cantidad
FROM productos
WHERE id = 0

UNION ALL

SELECT
    'Total de productos:' as Verificacion,
    COUNT(*) as Cantidad
FROM productos

UNION ALL

SELECT
    'Próximo AUTO_INCREMENT:' as Verificacion,
    AUTO_INCREMENT as Cantidad
FROM information_schema.TABLES
WHERE TABLE_SCHEMA = DATABASE()
AND TABLE_NAME = 'productos';
