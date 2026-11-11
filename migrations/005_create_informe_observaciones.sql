-- Migración 005
-- Objetivo: crear observaciones formales del revisor ligadas a una versión y sección.
-- Fecha: 2026-11-10
-- Autor: Implementación P4 AiaReportes

CREATE TABLE IF NOT EXISTS informe_observaciones (
  id_observacion INT AUTO_INCREMENT PRIMARY KEY,
  id_informe INT NOT NULL,
  id_version INT NOT NULL,
  id_revisor INT NOT NULL,
  seccion ENUM(
    'General','Introduccion','Objetivos','Actividades',
    'Conclusiones','Recomendaciones','Fotos','Otro'
  ) NOT NULL DEFAULT 'General',
  id_detalle INT NULL,
  observacion TEXT NOT NULL,
  prioridad ENUM('Baja','Media','Alta') NOT NULL DEFAULT 'Media',
  estado_observacion ENUM(
    'Pendiente','En Proceso','Subsanado','Cerrada','Rechazada'
  ) NOT NULL DEFAULT 'Pendiente',
  id_version_subsanacion INT NULL,
  id_usuario_subsana INT NULL,
  comentario_subsanacion TEXT NULL,
  fecha_registro TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  fecha_actualizacion TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  fecha_subsanacion DATETIME NULL,
  KEY idx_obs_informe_estado (id_informe, estado_observacion),
  KEY idx_obs_version (id_version),
  CONSTRAINT fk_obs_informe
    FOREIGN KEY (id_informe) REFERENCES informes(id_informe)
    ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT fk_obs_version
    FOREIGN KEY (id_version) REFERENCES informe_versiones(id_version)
    ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT fk_obs_revisor
    FOREIGN KEY (id_revisor) REFERENCES usuarios(id_usuario)
    ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT fk_obs_detalle
    FOREIGN KEY (id_detalle) REFERENCES informe_detalles(id_detalle)
    ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT fk_obs_version_subsana
    FOREIGN KEY (id_version_subsanacion) REFERENCES informe_versiones(id_version)
    ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT fk_obs_usuario_subsana
    FOREIGN KEY (id_usuario_subsana) REFERENCES usuarios(id_usuario)
    ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
