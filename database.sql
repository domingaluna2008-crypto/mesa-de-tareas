-- Archivo conservado para facilitar la instalación inicial.
-- Su contenido es equivalente a database/mesa_tareas.sql.

CREATE DATABASE IF NOT EXISTS mesa_tareas
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE mesa_tareas;

CREATE TABLE IF NOT EXISTS usuarios (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nombre VARCHAR(100) NOT NULL,
  correo VARCHAR(150) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  rol ENUM('admin', 'colaborador') NOT NULL DEFAULT 'colaborador',
  activo TINYINT(1) NOT NULL DEFAULT 1,
  creado_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS estados (
  id TINYINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nombre VARCHAR(50) NOT NULL UNIQUE,
  orden TINYINT UNSIGNED NOT NULL UNIQUE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS tareas (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  titulo VARCHAR(150) NOT NULL,
  descripcion TEXT NULL,
  id_estado TINYINT UNSIGNED NOT NULL DEFAULT 1,
  id_creador INT UNSIGNED NOT NULL,
  id_asignado INT UNSIGNED NULL,
  prioridad ENUM('baja', 'media', 'alta') NOT NULL DEFAULT 'media',
  fecha_limite DATE NULL,
  creado_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  actualizado_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  eliminada_en DATETIME NULL,
  INDEX idx_tareas_estado (id_estado),
  INDEX idx_tareas_asignado (id_asignado),
  INDEX idx_tareas_fecha (fecha_limite),
  CONSTRAINT fk_tarea_estado FOREIGN KEY (id_estado) REFERENCES estados(id),
  CONSTRAINT fk_tarea_creador FOREIGN KEY (id_creador) REFERENCES usuarios(id),
  CONSTRAINT fk_tarea_asignado FOREIGN KEY (id_asignado) REFERENCES usuarios(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS comentarios (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  id_tarea INT UNSIGNED NOT NULL,
  id_usuario INT UNSIGNED NOT NULL,
  contenido TEXT NOT NULL,
  creado_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_comentarios_tarea (id_tarea),
  CONSTRAINT fk_comentario_tarea FOREIGN KEY (id_tarea) REFERENCES tareas(id) ON DELETE CASCADE,
  CONSTRAINT fk_comentario_usuario FOREIGN KEY (id_usuario) REFERENCES usuarios(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS bitacora_tareas (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  id_tarea INT UNSIGNED NOT NULL,
  id_usuario INT UNSIGNED NOT NULL,
  accion VARCHAR(100) NOT NULL,
  valor_anterior VARCHAR(150) NULL,
  valor_nuevo VARCHAR(150) NULL,
  creado_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_bitacora_tarea (id_tarea),
  CONSTRAINT fk_bitacora_tarea FOREIGN KEY (id_tarea) REFERENCES tareas(id) ON DELETE CASCADE,
  CONSTRAINT fk_bitacora_usuario FOREIGN KEY (id_usuario) REFERENCES usuarios(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS sesiones (
  id VARCHAR(128) PRIMARY KEY,
  id_usuario INT UNSIGNED NOT NULL,
  expira_en DATETIME NOT NULL,
  INDEX idx_sesiones_usuario (id_usuario),
  CONSTRAINT fk_sesion_usuario FOREIGN KEY (id_usuario) REFERENCES usuarios(id) ON DELETE CASCADE
) ENGINE=InnoDB;

INSERT INTO estados (id, nombre, orden) VALUES
  (1, 'Pendiente', 1),
  (2, 'En progreso', 2),
  (3, 'En revisión', 3),
  (4, 'Finalizada', 4)
ON DUPLICATE KEY UPDATE nombre = VALUES(nombre), orden = VALUES(orden);
