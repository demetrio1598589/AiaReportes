-- Migración 008
-- Objetivo: registrar la evidencia de cambios entre dos versiones.
-- Fecha: 2026-11-10
-- Autor: Implementación P4 AiaReportes

CREATE TABLE IF NOT EXISTS informe_cambios (
  id_cambio INT AUTO_INCREMENT PRIMARY KEY,
  id_observacion INT NULL,
  id_version_anterior INT NOT NULL,
  id_version_nueva INT NOT NULL,
  seccion VARCHAR(50) NOT NULL,
  campo VARCHAR(100) NOT NULL,
  valor_anterior MEDIUMTEXT NULL,
  valor_nuevo MEDIUMTEXT NULL,
  fecha_cambio TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_cambio_observacion (id_observacion),
  KEY idx_cambio_versiones (id_version_anterior, id_version_nueva),
  CONSTRAINT fk_cambio_observacion
    FOREIGN KEY (id_observacion) REFERENCES informe_observaciones(id_observacion)
    ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT fk_cambio_version_anterior
    FOREIGN KEY (id_version_anterior) REFERENCES informe_versiones(id_version)
    ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT fk_cambio_version_nueva
    FOREIGN KEY (id_version_nueva) REFERENCES informe_versiones(id_version)
    ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
