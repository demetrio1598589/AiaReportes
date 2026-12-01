-- Migración 020
-- Objetivo: registrar el archivo de informes incompletos o sin corrección.
-- Fecha: 2026-12-01
-- Autor: Implementación AiaReportes

CREATE TABLE IF NOT EXISTS informe_archivos (
  id_archivo BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_informe INT NOT NULL,
  id_version INT NULL,
  id_usuario_archiva INT NOT NULL,
  estado_anterior VARCHAR(40) NOT NULL,
  motivo ENUM('Incompleto', 'Sin correccion') NOT NULL,
  comentario TEXT NULL,
  fecha_archivo DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_archivo),
  UNIQUE KEY uq_archivo_informe (id_informe),
  KEY idx_archivo_usuario_fecha (id_usuario_archiva, fecha_archivo),
  KEY idx_archivo_version (id_version),
  CONSTRAINT fk_archivo_informe
    FOREIGN KEY (id_informe) REFERENCES informes (id_informe)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT fk_archivo_version
    FOREIGN KEY (id_version) REFERENCES informe_versiones (id_version)
    ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT fk_archivo_usuario
    FOREIGN KEY (id_usuario_archiva) REFERENCES usuarios (id_usuario)
    ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
