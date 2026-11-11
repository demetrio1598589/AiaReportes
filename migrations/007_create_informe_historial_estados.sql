-- Migración 007
-- Objetivo: auditar los cambios de estado del informe y sus responsables.
-- Fecha: 2026-11-10
-- Autor: Implementación P4 AiaReportes

CREATE TABLE IF NOT EXISTS informe_historial_estados (
  id_historial INT AUTO_INCREMENT PRIMARY KEY,
  id_informe INT NOT NULL,
  estado_anterior VARCHAR(30) NULL,
  estado_nuevo VARCHAR(30) NOT NULL,
  id_usuario INT NOT NULL,
  motivo TEXT NULL,
  fecha_cambio TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_historial_informe_fecha (id_informe, fecha_cambio),
  CONSTRAINT fk_historial_informe
    FOREIGN KEY (id_informe) REFERENCES informes(id_informe)
    ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT fk_historial_usuario
    FOREIGN KEY (id_usuario) REFERENCES usuarios(id_usuario)
    ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
