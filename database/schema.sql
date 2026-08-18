-- Script SQL para la creación de la base de datos y tablas del sistema de gestión de Jornadas de Integración
-- Hospital General Puyo

-- Crear base de datos
CREATE DATABASE IF NOT EXISTS jornadas_integracion CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

USE jornadas_integracion;

-- Tabla de roles de usuario
CREATE TABLE roles (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(50) NOT NULL UNIQUE,
    descripcion TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Insertar roles por defecto
INSERT INTO roles (nombre, descripcion) VALUES 
('analista', 'Analista de Talento Humano - Gestión completa del sistema'),
('jefe', 'Jefe de Servicio - Asignación de cupos al personal');

-- Tabla de usuarios
CREATE TABLE usuarios (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    nombres VARCHAR(100) NOT NULL,
    apellidos VARCHAR(100) NOT NULL,
    rol_id INT NOT NULL,
    activo BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (rol_id) REFERENCES roles(id) ON DELETE RESTRICT
);

-- Usuarios por defecto (password: admin123 y jefe123 respectivamente)
INSERT INTO usuarios (username, password, email, nombres, apellidos, rol_id) VALUES 
('analista', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'analista@hospitalpuyo.gob.ec', 'María', 'González', 1),
('jefe', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'jefe@hospitalpuyo.gob.ec', 'Carlos', 'Ramírez', 2);

-- Tabla de días disponibles para las jornadas
CREATE TABLE dias_jornada (
    id INT AUTO_INCREMENT PRIMARY KEY,
    fecha DATE NOT NULL UNIQUE,
    descripcion VARCHAR(255) NOT NULL,
    cupos_totales INT NOT NULL DEFAULT 0,
    cupos_disponibles INT NOT NULL DEFAULT 0,
    activo BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_fecha (fecha),
    INDEX idx_activo (activo)
);

-- Tabla de empleados (nómina cargada desde CSV)
CREATE TABLE empleados (
    id INT AUTO_INCREMENT PRIMARY KEY,
    cedula VARCHAR(20) NOT NULL UNIQUE,
    nombres VARCHAR(150) NOT NULL,
    puesto VARCHAR(100) NOT NULL,
    departamento VARCHAR(100),
    email VARCHAR(100),
    telefono VARCHAR(20),
    activo BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_cedula (cedula),
    INDEX idx_activo (activo)
);

-- Tabla de asignaciones de cupos
CREATE TABLE asignaciones (
    id INT AUTO_INCREMENT PRIMARY KEY,
    empleado_id INT NOT NULL,
    dia_jornada_id INT NOT NULL,
    usuario_asigno_id INT NOT NULL,
    estado ENUM('confirmado', 'cancelado', 'reprogramado') DEFAULT 'confirmado',
    observaciones TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (empleado_id) REFERENCES empleados(id) ON DELETE CASCADE,
    FOREIGN KEY (dia_jornada_id) REFERENCES dias_jornada(id) ON DELETE CASCADE,
    FOREIGN KEY (usuario_asigno_id) REFERENCES usuarios(id) ON DELETE RESTRICT,
    UNIQUE KEY unique_empleado_asignacion (empleado_id, estado),
    INDEX idx_empleado (empleado_id),
    INDEX idx_dia (dia_jornada_id),
    INDEX idx_estado (estado)
);

-- Tabla de auditoría (logs del sistema)
CREATE TABLE auditoria (
    id INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT,
    accion VARCHAR(100) NOT NULL,
    tabla_afectada VARCHAR(50),
    registro_id INT,
    detalles TEXT,
    ip_address VARCHAR(45),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE SET NULL,
    INDEX idx_usuario (usuario_id),
    INDEX idx_accion (accion),
    INDEX idx_fecha (created_at)
);

-- Vista para mostrar empleados con sus asignaciones
CREATE VIEW vista_empleados_asignados AS
SELECT 
    e.id as empleado_id,
    e.cedula,
    e.nombres,
    e.puesto,
    e.departamento,
    dj.fecha as fecha_jornada,
    dj.descripcion as descripcion_jornada,
    a.estado as estado_asignacion,
    u.nombres as asignado_por_nombres,
    u.apellidos as asignado_por_apellidos,
    a.created_at as fecha_asignacion
FROM empleados e
INNER JOIN asignaciones a ON e.id = a.empleado_id
INNER JOIN dias_jornada dj ON a.dia_jornada_id = dj.id
INNER JOIN usuarios u ON a.usuario_asigno_id = u.id
WHERE a.estado = 'confirmado' AND e.activo = TRUE;

-- Vista para resumen de cupos por día
CREATE VIEW vista_resumen_cupos AS
SELECT 
    dj.id,
    dj.fecha,
    dj.descripcion,
    dj.cupos_totales,
    dj.cupos_disponibles,
    COUNT(a.id) as cupos_asignados,
    (dj.cupos_totales - COUNT(a.id)) as cupos_restantes_calculado
FROM dias_jornada dj
LEFT JOIN asignaciones a ON dj.id = a.dia_jornada_id AND a.estado = 'confirmado'
WHERE dj.activo = TRUE
GROUP BY dj.id, dj.fecha, dj.descripcion, dj.cupos_totales, dj.cupos_disponibles;

-- Procedimiento almacenado para asignar cupo con validación
DELIMITER //
CREATE PROCEDURE sp_asignar_cupo(
    IN p_empleado_id INT,
    IN p_dia_jornada_id INT,
    IN p_usuario_id INT,
    IN p_observaciones TEXT,
    OUT p_resultado INT,
    OUT p_mensaje VARCHAR(255)
)
BEGIN
    DECLARE v_cupos_disponibles INT;
    DECLARE v_empleado_asignado INT;
    DECLARE v_empleado_existe INT;
    
    -- Verificar si el empleado existe
    SELECT COUNT(*) INTO v_empleado_existe FROM empleados WHERE id = p_empleado_id AND activo = TRUE;
    
    IF v_empleado_existe = 0 THEN
        SET p_resultado = 0;
        SET p_mensaje = 'El empleado no existe o no está activo en la nómina';
    ELSE
        -- Verificar si el empleado ya tiene una asignación confirmada
        SELECT COUNT(*) INTO v_empleado_asignado 
        FROM asignaciones 
        WHERE empleado_id = p_empleado_id AND estado = 'confirmado';
        
        IF v_empleado_asignado > 0 THEN
            SET p_resultado = 0;
            SET p_mensaje = 'El empleado ya tiene un cupo asignado en otra fecha';
        ELSE
            -- Verificar disponibilidad de cupos
            SELECT cupos_disponibles INTO v_cupos_disponibles 
            FROM dias_jornada 
            WHERE id = p_dia_jornada_id AND activo = TRUE;
            
            IF v_cupos_disponibles IS NULL THEN
                SET p_resultado = 0;
                SET p_mensaje = 'El día seleccionado no existe o no está activo';
            ELSEIF v_cupos_disponibles <= 0 THEN
                SET p_resultado = 0;
                SET p_mensaje = 'No hay cupos disponibles para esta fecha';
            ELSE
                -- Realizar la asignación
                INSERT INTO asignaciones (empleado_id, dia_jornada_id, usuario_asigno_id, observaciones)
                VALUES (p_empleado_id, p_dia_jornada_id, p_usuario_id, p_observaciones);
                
                -- Actualizar cupos disponibles
                UPDATE dias_jornada 
                SET cupos_disponibles = cupos_disponibles - 1 
                WHERE id = p_dia_jornada_id;
                
                SET p_resultado = 1;
                SET p_mensaje = 'Cupo asignado exitosamente';
            END IF;
        END IF;
    END IF;
END //
DELIMITER ;

-- Trigger para registrar auditoría al crear asignación
DELIMITER //
CREATE TRIGGER trg_auditoria_asignacion_insert
AFTER INSERT ON asignaciones
FOR EACH ROW
BEGIN
    INSERT INTO auditoria (usuario_id, accion, tabla_afectada, registro_id, detalles)
    VALUES (NEW.usuario_asigno_id, 'INSERT', 'asignaciones', NEW.id, 
            CONCAT('Asignación creada para empleado_id=', NEW.empleado_id, ', dia_jornada_id=', NEW.dia_jornada_id));
END //
DELIMITER ;

-- Trigger para registrar auditoría al eliminar asignación
DELIMITER //
CREATE TRIGGER trg_auditoria_asignacion_delete
AFTER DELETE ON asignaciones
FOR EACH ROW
BEGIN
    INSERT INTO auditoria (usuario_id, accion, tabla_afectada, registro_id, detalles)
    VALUES (OLD.usuario_asigno_id, 'DELETE', 'asignaciones', OLD.id, 
            CONCAT('Asignación eliminada para empleado_id=', OLD.empleado_id, ', dia_jornada_id=', OLD.dia_jornada_id));
END //
DELIMITER ;
