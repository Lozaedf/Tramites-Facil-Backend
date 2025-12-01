-- Base de datos TramitesFacil
CREATE DATABASE tramites_facil;
USE tramites_facil;

-- Tabla de usuarios
CREATE TABLE usuarios (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(100) NOT NULL,
    email VARCHAR(150) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    dni VARCHAR(20) UNIQUE NOT NULL,
    telefono VARCHAR(20),
    rol ENUM('admin', 'ciudadano', 'empleado') DEFAULT 'ciudadano',
    fecha_registro TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    activo BOOLEAN DEFAULT TRUE
);

-- Tabla de oficinas
CREATE TABLE oficinas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(150) NOT NULL,
    direccion VARCHAR(255) NOT NULL,
    telefono VARCHAR(30),
    email VARCHAR(150),
    horario_atencion VARCHAR(200),
    capacidad_turno INT DEFAULT 10,
    tiempo_atencion_minutos INT DEFAULT 15,
    activa BOOLEAN DEFAULT TRUE
);

-- Tabla de tipos de trámites
CREATE TABLE tipo_tramites (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(150) NOT NULL,
    descripcion TEXT,
    requisitos TEXT,
    tiempo_estimado VARCHAR(50),
    costo DECIMAL(10,2) DEFAULT 0,
    documentos_necesarios TEXT,
    activo BOOLEAN DEFAULT TRUE
);

-- Tabla de trámites por oficina
CREATE TABLE tramites_oficina (
    id INT AUTO_INCREMENT PRIMARY KEY,
    id_oficina INT NOT NULL,
    id_tipo_tramite INT NOT NULL,
    FOREIGN KEY (id_oficina) REFERENCES oficinas(id),
    FOREIGN KEY (id_tipo_tramite) REFERENCES tipo_tramites(id)
);

-- Tabla de turnos
CREATE TABLE turnos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    id_usuario INT NOT NULL,
    id_oficina INT NOT NULL,
    id_tipo_tramite INT NOT NULL,
    fecha_hora DATETIME NOT NULL,
    numero_turno VARCHAR(20) NOT NULL,
    estado ENUM('pendiente', 'confirmado', 'atendido', 'cancelado') DEFAULT 'pendiente',
    fecha_reserva TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    notas TEXT,
    FOREIGN KEY (id_usuario) REFERENCES usuarios(id),
    FOREIGN KEY (id_oficina) REFERENCES oficinas(id),
    FOREIGN KEY (id_tipo_tramite) REFERENCES tipo_tramites(id)
);

-- Tabla de notificaciones
CREATE TABLE notificaciones (
    id INT AUTO_INCREMENT PRIMARY KEY,
    id_usuario INT NOT NULL,
    titulo VARCHAR(200) NOT NULL,
    mensaje TEXT NOT NULL,
    tipo ENUM('info', 'turno', 'cancelacion', 'recordatorio') DEFAULT 'info',
    leida BOOLEAN DEFAULT FALSE,
    fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_usuario) REFERENCES usuarios(id)
);

-- Tabla de logs del sistema
CREATE TABLE logs_sistema (
    id INT AUTO_INCREMENT PRIMARY KEY,
    id_usuario INT,
    accion VARCHAR(100) NOT NULL,
    detalles TEXT,
    ip_address VARCHAR(45),
    fecha_registro TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_usuario) REFERENCES usuarios(id)
);

-- Insertar usuario administrador por defecto
INSERT INTO usuarios (nombre, email, password, dni, rol) VALUES
('Administrador', 'admin@tramitesfacil.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '12345678', 'admin');

-- Insertar oficinas de ejemplo
INSERT INTO oficinas (nombre, direccion, telefono, email, horario_atencion, capacidad_turno, tiempo_atencion_minutos) VALUES
('Municipalidad Central', 'Av. Principal 123, Centro', '351-1234567', 'central@municipalidad.gob.ar', 'Lunes a Viernes 8:00-14:00', 15, 20),
('Oficina de Registro Civil', 'Calle San Martín 456', '351-2345678', 'civil@municipalidad.gob.ar', 'Lunes a Viernes 7:30-13:30', 20, 15),
('Centro de Atención Vecinal Norte', 'Av. Donato Álvarez 789', '351-3456789', 'norte@municipalidad.gob.ar', 'Lunes a Viernes 8:00-16:00', 10, 25);

-- Insertar tipos de trámites
INSERT INTO tipo_tramites (nombre, descripcion, requisitos, tiempo_estimado, costo, documentos_necesarios) VALUES
('DNI - Renovación', 'Renovación de Documento Nacional de Identidad', 'Ser mayor de 16 años', '15 días hábiles', 450.00, 'DNI anterior, comprobante de domicilio, foto 4x4'),
('Partida de Nacimiento', 'Obtención de partida de nacimiento', 'Presentar DNI del solicitante', '5 días hábiles', 150.00, 'DNI, formulario de solicitud'),
('Licencia de Conducir', 'Renovación o primera licencia de conducir', 'Examen médico y teórico', '30 días hábiles', 850.00, 'DNI, examen médico, certificado de conductor'),
('Habilitación Comercial', 'Habilitación para local comercial', 'Planos del local', '20 días hábiles', 5000.00, 'Planos, certificado bomberos, CUIT'),
('Certificado de Antecedentes', 'Certificado de antecedentes penales', 'DNI y huella digital', '24 horas', 200.00, 'DNI, pago de arancel');

-- Asignar trámites a oficinas
INSERT INTO tramites_oficina (id_oficina, id_tipo_tramite) VALUES
(1, 1), (1, 2), (1, 3), (1, 4), (1, 5),
(2, 1), (2, 2),
(3, 3), (3, 4), (3, 5);