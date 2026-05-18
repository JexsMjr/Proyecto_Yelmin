USE siga_milano;

-- -----------------------------------------------------
-- Insertar Usuarios (Contraseña por defecto para todos: '123456')
-- Hash generado usando password_hash() de PHP (Bcrypt)
-- -----------------------------------------------------
INSERT INTO usuarios (nombre, email, contrasena, rol) VALUES
('Carlos Admin', 'admin@milano.com', '$2y$10$tZ2E/wBohUu0Pek4FfQZl.xQ2mE/jWqI8p4x7YFmC7n.7pW5YvIu2', 'administrador'),
('Maria Cocinera', 'cocina@milano.com', '$2y$10$tZ2E/wBohUu0Pek4FfQZl.xQ2mE/jWqI8p4x7YFmC7n.7pW5YvIu2', 'cocinero'),
('Juan Mesero', 'mesero@milano.com', '$2y$10$tZ2E/wBohUu0Pek4FfQZl.xQ2mE/jWqI8p4x7YFmC7n.7pW5YvIu2', 'mesero'),
('Ana Cliente', 'cliente@milano.com', '$2y$10$tZ2E/wBohUu0Pek4FfQZl.xQ2mE/jWqI8p4x7YFmC7n.7pW5YvIu2', 'cliente');

-- -----------------------------------------------------
-- Insertar Mesas (Con códigos QR simulados)
-- -----------------------------------------------------
INSERT INTO mesas (numero, capacidad, estado, qr_codigo) VALUES
(1, 2, 'disponible', 'mesa_1_qr_token'),
(2, 4, 'disponible', 'mesa_2_qr_token'),
(3, 4, 'disponible', 'mesa_3_qr_token'),
(4, 6, 'disponible', 'mesa_4_qr_token'),
(5, 8, 'disponible', 'mesa_5_qr_token');

-- -----------------------------------------------------
-- Insertar Ingredientes
-- -----------------------------------------------------
INSERT INTO ingredientes (nombre, stock_actual, stock_minimo, unidad_medida) VALUES
('Harina', 10000.00, 2000.00, 'g'),            -- 10 kg
('Tomate', 5000.00, 1000.00, 'g'),             -- 5 kg
('Queso Mozzarella', 4000.00, 800.00, 'g'),    -- 4 kg
('Carne de Res', 6000.00, 1500.00, 'g'),        -- 6 kg
('Pan de Hamburguesa', 50.00, 10.00, 'unidades'), -- 50 uds
('Papas', 8000.00, 2000.00, 'g');              -- 8 kg

-- -----------------------------------------------------
-- Insertar Platos
-- -----------------------------------------------------
INSERT INTO platos (nombre, descripcion, precio, disponible) VALUES
('Pizza Margherita', 'Pizza clásica con salsa de tomate y queso mozzarella fresco.', 12.50, TRUE),
('Hamburguesa Milano', 'Hamburguesa de res premium con tomate fresco y pan artesanal.', 14.90, TRUE),
('Papas Fritas', 'Porción de papas fritas crujientes con sal marina.', 4.50, TRUE);

-- -----------------------------------------------------
-- Insertar Recetas (Relación plato -> ingredientes)
-- -----------------------------------------------------
INSERT INTO recetas (plato_id, ingrediente_id, cantidad_requerida) VALUES
-- Pizza Margherita (ID 1): 200g Harina, 100g Tomate, 150g Queso
(1, 1, 200.00),
(1, 2, 100.00),
(1, 3, 150.00),

-- Hamburguesa Milano (ID 2): 180g Carne, 1 Pan, 30g Tomate
(2, 4, 180.00),
(2, 5, 1.00),
(2, 2, 30.00),

-- Papas Fritas (ID 3): 250g Papas
(3, 6, 250.00);
