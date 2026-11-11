-- Migración 009
-- Objetivo: adjuntos del editor que no pertenecen a una actividad específica.
-- Fecha: 2026-11-10
-- Autor: Implementación P4 AiaReportes

CREATE TABLE IF NOT EXISTS informe_adjuntos (
  id_adjunto INT AUTO_INCREMENT PRIMARY KEY,
  id_informe INT NOT NULL,
  id_version INT NULL,
  tipo ENUM('Imagen','Documento') NOT NULL,
  ruta_archivo VARCHAR(255) NOT NULL,
  nombre_original VARCHAR(255) NULL,
  mime_type VARCHAR(100) NULL,
  tamanio_bytes INT NULL,
  id_usuario INT NOT NULL,
  fecha_subida TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_adjunto_informe (id_informe),
  CONSTRAINT fk_adjunto_informe
    FOREIGN KEY (id_informe) REFERENCES informes(id_informe)
    ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT fk_adjunto_version
    FOREIGN KEY (id_version) REFERENCES informe_versiones(id_version)
    ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT fk_adjunto_usuario
    FOREIGN KEY (id_usuario) REFERENCES usuarios(id_usuario)
    ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
