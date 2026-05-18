-- Creación de la Base de Datos
CREATE DATABASE IF NOT EXISTS siga_milano CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE siga_milano;

-- -----------------------------------------------------
-- Tabla: usuarios
-- -----------------------------------------------------
CREATE TABLE IF NOT EXISTS usuarios (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    contrasena VARCHAR(255) NOT NULL,
    rol ENUM('cliente', 'mesero', 'cocinero', 'administrador') NOT NULL,
    fecha_registro TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- -----------------------------------------------------
-- Tabla: mesas
-- -----------------------------------------------------
CREATE TABLE IF NOT EXISTS mesas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    numero INT NOT NULL UNIQUE,
    capacidad INT NOT NULL CHECK (capacidad > 0),
    estado ENUM('disponible', 'ocupada', 'reservada') NOT NULL DEFAULT 'disponible',
    qr_codigo VARCHAR(255) DEFAULT NULL
) ENGINE=InnoDB;

-- -----------------------------------------------------
-- Tabla: reservas
-- -----------------------------------------------------
CREATE TABLE IF NOT EXISTS reservas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT NOT NULL,
    mesa_id INT NOT NULL,
    fecha_reserva DATE NOT NULL,
    hora_reserva TIME NOT NULL,
    estado ENUM('activa', 'cancelada', 'completada') NOT NULL DEFAULT 'activa',
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE,
    FOREIGN KEY (mesa_id) REFERENCES mesas(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- -----------------------------------------------------
-- Tabla: ingredientes
-- -----------------------------------------------------
CREATE TABLE IF NOT EXISTS ingredientes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(100) NOT NULL UNIQUE,
    stock_actual DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
    stock_minimo DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
    unidad_medida VARCHAR(20) NOT NULL,
    CONSTRAINT chk_stock_actual CHECK (stock_actual >= 0),
    CONSTRAINT chk_stock_minimo CHECK (stock_minimo >= 0)
) ENGINE=InnoDB;

-- -----------------------------------------------------
-- Tabla: platos
-- -----------------------------------------------------
CREATE TABLE IF NOT EXISTS platos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(100) NOT NULL UNIQUE,
    descripcion TEXT,
    precio DECIMAL(10, 2) NOT NULL CHECK (precio >= 0),
    disponible BOOLEAN NOT NULL DEFAULT TRUE
) ENGINE=InnoDB;

-- -----------------------------------------------------
-- Tabla: recetas
-- -----------------------------------------------------
CREATE TABLE IF NOT EXISTS recetas (
    plato_id INT NOT NULL,
    ingrediente_id INT NOT NULL,
    cantidad_requerida DECIMAL(10, 2) NOT NULL CHECK (cantidad_requerida > 0),
    PRIMARY KEY (plato_id, ingrediente_id),
    FOREIGN KEY (plato_id) REFERENCES platos(id) ON DELETE CASCADE,
    FOREIGN KEY (ingrediente_id) REFERENCES ingredientes(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- -----------------------------------------------------
-- Tabla: pedidos
-- -----------------------------------------------------
CREATE TABLE IF NOT EXISTS pedidos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    mesa_id INT NOT NULL,
    cliente_id INT DEFAULT NULL,
    mesero_id INT DEFAULT NULL,
    fecha_pedido TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    estado ENUM('recibido', 'en_preparacion', 'listo', 'facturado', 'cancelado') NOT NULL DEFAULT 'recibido',
    FOREIGN KEY (mesa_id) REFERENCES mesas(id) ON DELETE CASCADE,
    FOREIGN KEY (cliente_id) REFERENCES usuarios(id) ON DELETE SET NULL,
    FOREIGN KEY (mesero_id) REFERENCES usuarios(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- -----------------------------------------------------
-- Tabla: detalle_pedidos
-- -----------------------------------------------------
CREATE TABLE IF NOT EXISTS detalle_pedidos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    pedido_id INT NOT NULL,
    plato_id INT NOT NULL,
    cantidad INT NOT NULL CHECK (cantidad > 0),
    notas TEXT,
    FOREIGN KEY (pedido_id) REFERENCES pedidos(id) ON DELETE CASCADE,
    FOREIGN KEY (plato_id) REFERENCES platos(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- -----------------------------------------------------
-- Tabla: facturas
-- -----------------------------------------------------
CREATE TABLE IF NOT EXISTS facturas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    pedido_id INT NOT NULL UNIQUE, -- Unique asegura que un pedido no pueda facturarse dos veces
    subtotal DECIMAL(10, 2) NOT NULL CHECK (subtotal >= 0),
    impuestos DECIMAL(10, 2) NOT NULL DEFAULT 0.00 CHECK (impuestos >= 0),
    propina DECIMAL(10, 2) NOT NULL DEFAULT 0.00 CHECK (propina >= 0),
    total DECIMAL(10, 2) NOT NULL CHECK (total >= 0),
    metodo_pago ENUM('efectivo', 'tarjeta', 'pago_movil') NOT NULL,
    fecha_emision TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (pedido_id) REFERENCES pedidos(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- -----------------------------------------------------
-- TRIGGERS Y AUTOMATIZACIONES
-- -----------------------------------------------------

DELIMITER //

-- Trigger 1: Verificar disponibilidad de mesa antes de reservar (No colisiones en 2 horas)
CREATE TRIGGER trg_verificar_disponibilidad_reserva
BEFORE INSERT ON reservas
FOR EACH ROW
BEGIN
    DECLARE v_colisiones INT;

    SELECT COUNT(*) INTO v_colisiones
    FROM reservas
    WHERE mesa_id = NEW.mesa_id
      AND fecha_reserva = NEW.fecha_reserva
      AND estado = 'activa'
      AND ABS(TIMESTAMPDIFF(MINUTE, CONCAT(NEW.fecha_reserva, ' ', NEW.hora_reserva), CONCAT(fecha_reserva, ' ', hora_reserva))) < 120;

    IF v_colisiones > 0 THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'La mesa ya está reservada para esa fecha y hora (ventana de 2 horas)';
    END IF;
END//

-- Trigger 2: Descontar ingredientes cuando se agrega un plato al pedido
CREATE TRIGGER trg_descontar_inventario_insert
AFTER INSERT ON detalle_pedidos
FOR EACH ROW
BEGIN
    DECLARE done INT DEFAULT FALSE;
    DECLARE v_ingrediente_id INT;
    DECLARE v_cantidad_requerida DECIMAL(10, 2);
    DECLARE v_stock_actual DECIMAL(10, 2);
    DECLARE v_nombre_ingrediente VARCHAR(100);
    DECLARE v_total_descuento DECIMAL(10, 2);
    DECLARE v_error_msg VARCHAR(255);

    DECLARE cur_ingredientes CURSOR FOR 
        SELECT ingrediente_id, cantidad_requerida 
        FROM recetas 
        WHERE plato_id = NEW.plato_id;
        
    DECLARE CONTINUE HANDLER FOR NOT FOUND SET done = TRUE;

    OPEN cur_ingredientes;

    read_loop: LOOP
        FETCH cur_ingredientes INTO v_ingrediente_id, v_cantidad_requerida;
        IF done THEN
            LEAVE read_loop;
        END IF;

        SET v_total_descuento = v_cantidad_requerida * NEW.cantidad;

        SELECT stock_actual, nombre INTO v_stock_actual, v_nombre_ingrediente
        FROM ingredientes
        WHERE id = v_ingrediente_id;

        IF v_stock_actual < v_total_descuento THEN
            SET v_error_msg = CONCAT('Stock insuficiente para el ingrediente: ', v_nombre_ingrediente);
            SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = v_error_msg;
        END IF;

        UPDATE ingredientes
        SET stock_actual = stock_actual - v_total_descuento
        WHERE id = v_ingrediente_id;
    END LOOP;

    CLOSE cur_ingredientes;
END//

-- Trigger 3: Restaurar ingredientes si se elimina un plato del pedido (o se cancela el pedido)
CREATE TRIGGER trg_restaurar_inventario_delete
AFTER DELETE ON detalle_pedidos
FOR EACH ROW
BEGIN
    DECLARE done INT DEFAULT FALSE;
    DECLARE v_ingrediente_id INT;
    DECLARE v_cantidad_requerida DECIMAL(10, 2);
    
    DECLARE cur_ingredientes CURSOR FOR 
        SELECT ingrediente_id, cantidad_requerida 
        FROM recetas 
        WHERE plato_id = OLD.plato_id;
        
    DECLARE CONTINUE HANDLER FOR NOT FOUND SET done = TRUE;

    OPEN cur_ingredientes;

    read_loop: LOOP
        FETCH cur_ingredientes INTO v_ingrediente_id, v_cantidad_requerida;
        IF done THEN
            LEAVE read_loop;
        END IF;

        UPDATE ingredientes
        SET stock_actual = stock_actual + (v_cantidad_requerida * OLD.cantidad)
        WHERE id = v_ingrediente_id;
    END LOOP;

    CLOSE cur_ingredientes;
END//

-- Trigger 4: Ajustar inventario si cambia la cantidad o el plato en detalle_pedidos
CREATE TRIGGER trg_actualizar_inventario_update
AFTER UPDATE ON detalle_pedidos
FOR EACH ROW
BEGIN
    DECLARE done INT DEFAULT FALSE;
    DECLARE v_ingrediente_id INT;
    DECLARE v_cantidad_requerida DECIMAL(10, 2);
    DECLARE v_stock_actual DECIMAL(10, 2);
    DECLARE v_nombre_ingrediente VARCHAR(100);
    DECLARE v_diferencia_cantidad INT;
    DECLARE v_total_descuento DECIMAL(10, 2);
    DECLARE v_error_msg VARCHAR(255);
    
    DECLARE cur_ingredientes CURSOR FOR 
        SELECT ingrediente_id, cantidad_requerida 
        FROM recetas 
        WHERE plato_id = NEW.plato_id;
        
    DECLARE CONTINUE HANDLER FOR NOT FOUND SET done = TRUE;

    IF OLD.cantidad <> NEW.cantidad OR OLD.plato_id <> NEW.plato_id THEN
        IF OLD.plato_id = NEW.plato_id THEN
            SET v_diferencia_cantidad = NEW.cantidad - OLD.cantidad;
            
            OPEN cur_ingredientes;
            read_loop: LOOP
                FETCH cur_ingredientes INTO v_ingrediente_id, v_cantidad_requerida;
                IF done THEN
                    LEAVE read_loop;
                END IF;

                SET v_total_descuento = v_cantidad_requerida * v_diferencia_cantidad;

                IF v_diferencia_cantidad > 0 THEN
                    SELECT stock_actual, nombre INTO v_stock_actual, v_nombre_ingrediente
                    FROM ingredientes
                    WHERE id = v_ingrediente_id;

                    IF v_stock_actual < v_total_descuento THEN
                        SET v_error_msg = CONCAT('Stock insuficiente para el ingrediente: ', v_nombre_ingrediente);
                        SIGNAL SQLSTATE '45000'
                        SET MESSAGE_TEXT = v_error_msg;
                    END IF;
                END IF;

                UPDATE ingredientes
                SET stock_actual = stock_actual - v_total_descuento
                WHERE id = v_ingrediente_id;
            END LOOP;
            CLOSE cur_ingredientes;
        ELSE
            -- Restaurar el plato antiguo
            BEGIN
                DECLARE done_old INT DEFAULT FALSE;
                DECLARE v_ingrediente_id_old INT;
                DECLARE v_cant_req_old DECIMAL(10, 2);
                DECLARE cur_old CURSOR FOR 
                    SELECT ingrediente_id, cantidad_requerida 
                    FROM recetas 
                    WHERE plato_id = OLD.plato_id;
                DECLARE CONTINUE HANDLER FOR NOT FOUND SET done_old = TRUE;
                
                OPEN cur_old;
                read_loop_old: LOOP
                    FETCH cur_old INTO v_ingrediente_id_old, v_cant_req_old;
                    IF done_old THEN
                        LEAVE read_loop_old;
                    END IF;
                    UPDATE ingredientes
                    SET stock_actual = stock_actual + (v_cant_req_old * OLD.cantidad)
                    WHERE id = v_ingrediente_id_old;
                END LOOP;
                CLOSE cur_old;
            END;

            -- Descontar el nuevo plato
            BEGIN
                DECLARE done_new INT DEFAULT FALSE;
                DECLARE v_ingrediente_id_new INT;
                DECLARE v_cant_req_new DECIMAL(10, 2);
                DECLARE cur_new CURSOR FOR 
                    SELECT ingrediente_id, cantidad_requerida 
                    FROM recetas 
                    WHERE plato_id = NEW.plato_id;
                DECLARE CONTINUE HANDLER FOR NOT FOUND SET done_new = TRUE;

                OPEN cur_new;
                read_loop_new: LOOP
                    FETCH cur_new INTO v_ingrediente_id_new, v_cant_req_new;
                    IF done_new THEN
                        LEAVE read_loop_new;
                    END IF;

                    SET v_total_descuento = v_cant_req_new * NEW.cantidad;

                    SELECT stock_actual, nombre INTO v_stock_actual, v_nombre_ingrediente
                    FROM ingredientes
                    WHERE id = v_ingrediente_id_new;

                    IF v_stock_actual < v_total_descuento THEN
                        SET v_error_msg = CONCAT('Stock insuficiente para el ingrediente: ', v_nombre_ingrediente);
                        SIGNAL SQLSTATE '45000'
                        SET MESSAGE_TEXT = v_error_msg;
                    END IF;

                    UPDATE ingredientes
                    SET stock_actual = stock_actual - v_total_descuento
                    WHERE id = v_ingrediente_id_new;
                END LOOP;
                CLOSE cur_new;
            END;
        END IF;
    END IF;
END//

DELIMITER ;
