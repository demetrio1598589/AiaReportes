-- Migración 001
-- Objetivo: conservar la trazabilidad de asignaciones, reasignaciones y liberaciones de personal.
-- Fecha: 2026-12-01
-- Autor: Implementación AiaReportes

CREATE TABLE IF NOT EXISTS historial_asignaciones_personal (
  id_historial BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_usuario INT NOT NULL,
  usuario_nombre VARCHAR(201) NOT NULL,
  tipo_asignacion ENUM('Area', 'Cargo', 'Proyecto', 'Rol') NOT NULL,
  accion ENUM('Asignado', 'Liberado', 'Reasignado') NOT NULL,
  id_referencia_anterior INT NULL,
  referencia_anterior_nombre VARCHAR(255) NULL,
  id_referencia_nueva INT NULL,
  referencia_nueva_nombre VARCHAR(255) NULL,
  id_actor INT NULL,
  actor_nombre VARCHAR(201) NOT NULL,
  fecha_evento DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_historial),
  KEY idx_historial_personal_fecha (id_usuario, fecha_evento),
  KEY idx_historial_tipo_fecha (tipo_asignacion, fecha_evento),
  KEY idx_historial_referencia_nueva (tipo_asignacion, id_referencia_nueva),
  KEY idx_historial_referencia_anterior (tipo_asignacion, id_referencia_anterior)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
