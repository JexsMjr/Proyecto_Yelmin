USE siga_milano;

-- =============================================================================
-- PRUEBAS DE TRIGGERS Y REGLAS DE NEGOCIO
-- =============================================================================

SELECT '=== INICIANDO PRUEBAS DE TRIGGERS ===' AS msg;

-- -----------------------------------------------------------------------------
-- PRUEBA 1: Descuento Automático de Inventario (INSERT)
-- -----------------------------------------------------------------------------
SELECT 'Prueba 1: Creando un pedido y agregando platos' AS msg;

-- Consultamos stock inicial de ingredientes de Pizza Margherita
-- Harina: 10000.00g, Tomate: 5000.00g, Queso Mozzarella: 4000.00g
SELECT nombre, stock_actual FROM ingredientes WHERE nombre IN ('Harina', 'Tomate', 'Queso Mozzarella');

-- Insertar un pedido para la mesa 1
INSERT INTO pedidos (mesa_id, cliente_id, estado) VALUES (1, 4, 'recibido');
SET @pedido_id = LAST_INSERT_ID();

-- Insertar un plato: 2 Pizza Margherita (Cada una requiere 200g Harina, 100g Tomate, 150g Queso)
-- Total descuento esperado: Harina: 400g, Tomate: 200g, Queso: 300g
INSERT INTO detalle_pedidos (pedido_id, plato_id, cantidad) VALUES (@pedido_id, 1, 2);

-- Consultamos el stock después del insert para verificar el descuento
SELECT nombre, stock_actual AS stock_despues_insert FROM ingredientes WHERE nombre IN ('Harina', 'Tomate', 'Queso Mozzarella');


-- -----------------------------------------------------------------------------
-- PRUEBA 2: Restricción de Stock Insuficiente (Error Esperado)
-- -----------------------------------------------------------------------------
SELECT 'Prueba 2: Intentando pedir cantidad que supera el stock' AS msg;

-- Intentamos pedir 100 Pizza Margherita (requiere 20kg de Harina, solo quedan ~9.6kg)
-- Debería lanzar el error: "Stock insuficiente para el ingrediente: Harina"
-- Nota: Si ejecutas esto en un script, fallará y abortará el comando (comportamiento correcto).
/*
INSERT INTO detalle_pedidos (pedido_id, plato_id, cantidad) VALUES (@pedido_id, 1, 100);
*/


-- -----------------------------------------------------------------------------
-- PRUEBA 3: Ajustar Inventario al cambiar Cantidad (UPDATE)
-- -----------------------------------------------------------------------------
SELECT 'Prueba 3: Modificando la cantidad del plato ordenado' AS msg;

-- Cambiamos de 2 a 3 Pizzas (Descuento adicional esperado: Harina: 200g, Tomate: 100g, Queso: 150g)
UPDATE detalle_pedidos SET cantidad = 3 WHERE pedido_id = @pedido_id AND plato_id = 1;

-- Consultamos el stock para verificar el descuento adicional
SELECT nombre, stock_actual AS stock_despues_update FROM ingredientes WHERE nombre IN ('Harina', 'Tomate', 'Queso Mozzarella');


-- -----------------------------------------------------------------------------
-- PRUEBA 4: Restauración de Inventario al Eliminar Plato (DELETE)
-- -----------------------------------------------------------------------------
SELECT 'Prueba 4: Eliminando el plato del pedido para restaurar inventario' AS msg;

-- Eliminamos el detalle del pedido
DELETE FROM detalle_pedidos WHERE pedido_id = @pedido_id AND plato_id = 1;

-- El stock debería volver a su estado original (Harina: 10000.00, Tomate: 5000.00, Queso: 4000.00)
SELECT nombre, stock_actual AS stock_despues_delete FROM ingredientes WHERE nombre IN ('Harina', 'Tomate', 'Queso Mozzarella');


-- -----------------------------------------------------------------------------
-- PRUEBA 5: Choque de Reservas (Error Esperado)
-- -----------------------------------------------------------------------------
SELECT 'Prueba 5: Intentando hacer dos reservas que colisionan en la misma mesa' AS msg;

-- Reserva exitosa para la Mesa 2 hoy a las 14:00
INSERT INTO reservas (usuario_id, mesa_id, fecha_reserva, hora_reserva, estado) 
VALUES (4, 2, CURDATE(), '14:00:00', 'activa');

-- Intento de reserva para la misma Mesa 2 hoy a las 15:00 (Ventana de colisión < 120 min)
-- Debería lanzar el error: "La mesa ya está reservada para esa fecha y hora..."
/*
INSERT INTO reservas (usuario_id, mesa_id, fecha_reserva, hora_reserva, estado) 
VALUES (4, 2, CURDATE(), '15:00:00', 'activa');
*/
