-- sql/inventario.sql
-- Crea toda la base (desde cero) con tablas, roles, provincias y módulos completos

CREATE DATABASE IF NOT EXISTS inventario_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE inventario_db;

-- ROLES
DROP TABLE IF EXISTS roles;
CREATE TABLE roles (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nombre VARCHAR(50) NOT NULL UNIQUE
) ENGINE=InnoDB;

INSERT INTO roles (nombre) VALUES
('usuario'),
('admin'),
('admin_inventario'),
('supervisor_inventario');

-- PROVINCIAS (Panamá + comarcas)
DROP TABLE IF EXISTS provincias;
CREATE TABLE provincias (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nombre VARCHAR(100) NOT NULL UNIQUE
) ENGINE=InnoDB;

INSERT INTO provincias (nombre) VALUES
('Bocas del Toro'),
('Coclé'),
('Colón'),
('Chiriquí'),
('Darién'),
('Herrera'),
('Los Santos'),
('Panamá'),
('Panamá Oeste'),
('Veraguas'),
('Comarca Guna Yala'),
('Comarca Emberá-Wounaan'),
('Comarca Ngäbe-Buglé');

-- USUARIOS
DROP TABLE IF EXISTS usuarios;
CREATE TABLE usuarios (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nombre VARCHAR(100),
  cedula VARCHAR(50) NOT NULL UNIQUE,
  correo VARCHAR(100) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  rol_id INT NOT NULL DEFAULT 1,
  provincia_id INT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (rol_id) REFERENCES roles(id),
  FOREIGN KEY (provincia_id) REFERENCES provincias(id)
) ENGINE=InnoDB;

-- INVENTARIO (incluye marbete)
DROP TABLE IF EXISTS inventario;
CREATE TABLE inventario (
  id INT AUTO_INCREMENT PRIMARY KEY,
  usuario_id INT NOT NULL,
  descripcion VARCHAR(255) NOT NULL,
  marbete VARCHAR(100) NULL,
  serie VARCHAR(100),
  categoria VARCHAR(100),
  estado VARCHAR(50) DEFAULT 'Operativo',
  provincia_id INT,
  foto VARCHAR(255),
  baja_id INT NULL,
  fecha_baja DATETIME NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (usuario_id) REFERENCES usuarios(id),
  FOREIGN KEY (provincia_id) REFERENCES provincias(id)
) ENGINE=InnoDB;

-- DOCUMENTOS (para futuras ampliaciones)
DROP TABLE IF EXISTS documentos;
CREATE TABLE documentos (
  id INT AUTO_INCREMENT PRIMARY KEY,
  usuario_id INT NOT NULL,
  nombre_documento VARCHAR(150),
  ruta_documento VARCHAR(255),
  tipo VARCHAR(50),
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (usuario_id) REFERENCES usuarios(id)
) ENGINE=InnoDB;

-- REPORTES DE DAÑO
DROP TABLE IF EXISTS reportes_dano;
CREATE TABLE reportes_dano (
  id INT AUTO_INCREMENT PRIMARY KEY,
  inventario_id INT NOT NULL,
  usuario_id INT NOT NULL,
  motivo TEXT NOT NULL,
  evidencia_foto VARCHAR(255) NULL,
  estado VARCHAR(20) NOT NULL DEFAULT 'reportado', -- reportado / revisado (opcional a futuro)
  creado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (inventario_id) REFERENCES inventario(id),
  FOREIGN KEY (usuario_id) REFERENCES usuarios(id)
) ENGINE=InnoDB;

-- BAJAS (flujo aprobación)
DROP TABLE IF EXISTS bajas;
CREATE TABLE bajas (
  id INT AUTO_INCREMENT PRIMARY KEY,
  inventario_id INT NOT NULL,
  solicitada_por INT NOT NULL,
  motivo TEXT NOT NULL,
  estado VARCHAR(20) NOT NULL DEFAULT 'pendiente', -- pendiente / aprobada / rechazada
  resuelta_por INT NULL,
  resuelta_en DATETIME NULL,
  creado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (inventario_id) REFERENCES inventario(id),
  FOREIGN KEY (solicitada_por) REFERENCES usuarios(id),
  FOREIGN KEY (resuelta_por) REFERENCES usuarios(id)
) ENGINE=InnoDB;

-- AUDITORÍA
DROP TABLE IF EXISTS auditoria;
CREATE TABLE auditoria (
  id BIGINT AUTO_INCREMENT PRIMARY KEY,
  usuario_id INT NOT NULL,
  accion VARCHAR(40) NOT NULL,
  tabla_afectada VARCHAR(60) NOT NULL,
  registro_id BIGINT NOT NULL,
  valores_anteriores JSON NULL,
  valores_nuevos JSON NULL,
  ip VARCHAR(64) NULL,
  user_agent VARCHAR(255) NULL,
  creado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX (tabla_afectada, registro_id),
  FOREIGN KEY (usuario_id) REFERENCES usuarios(id)
) ENGINE=InnoDB;

-- Índice opcional por marbete
CREATE INDEX idx_inventario_marbete ON inventario(marbete);
