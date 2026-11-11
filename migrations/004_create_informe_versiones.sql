-- Migración 004
-- Objetivo: crear el historial inmutable de versiones con snapshot completo.
-- Fecha: 2026-11-10
-- Autor: Implementación P4 AiaReportes

CREATE TABLE IF NOT EXISTS informe_versiones (
  id_version INT AUTO_INCREMENT PRIMARY KEY,
  id_informe INT NOT NULL,
  numero_version INT NOT NULL,
  id_autor INT NOT NULL,
  tipo_version ENUM('Manual','Revision','Correccion','Aprobacion','Sistema')
    NOT NULL DEFAULT 'Manual',
  origen ENUM('Autor','Revisor','Sistema') NOT NULL DEFAULT 'Autor',
  estado_version ENUM('Borrador','Enviado','En Revision','Observado','En Correccion','Aprobado')
    NOT NULL,
  contenido_json LONGTEXT NOT NULL,
  hash_contenido CHAR(64) NOT NULL,
  comentario_cambio TEXT NULL,
  id_version_origen INT NULL,
  fecha_creacion TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_informe_version (id_informe, numero_version),
  KEY idx_version_informe_fecha (id_informe, fecha_creacion),
  CONSTRAINT fk_version_informe
    FOREIGN KEY (id_informe) REFERENCES informes(id_informe)
    ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT fk_version_autor
    FOREIGN KEY (id_autor) REFERENCES usuarios(id_usuario)
    ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT fk_version_origen
    FOREIGN KEY (id_version_origen) REFERENCES informe_versiones(id_version)
    ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
