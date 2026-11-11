-- Migración 001
-- Objetivo: ampliar el estado del informe y agregar columnas de versión,
--           revisión, área, hash y trazabilidad de origen.
-- Fecha: 2026-11-10
-- Autor: Implementación P4 AiaReportes

ALTER TABLE informes
  MODIFY COLUMN estado_informe ENUM(
    'Borrador','Enviado','En Revision','Observado',
    'En Correccion','Aprobado','Archivado'
  ) DEFAULT 'Borrador';

ALTER TABLE informes
  ADD COLUMN IF NOT EXISTS contenido_html LONGTEXT NULL AFTER titulo_informe,
  ADD COLUMN IF NOT EXISTS version_actual INT NOT NULL DEFAULT 1 AFTER contenido_html,
  ADD COLUMN IF NOT EXISTS id_revisor_actual INT NULL AFTER version_actual,
  ADD COLUMN IF NOT EXISTS id_area INT NULL AFTER id_revisor_actual,
  ADD COLUMN IF NOT EXISTS fecha_envio DATETIME NULL AFTER id_area,
  ADD COLUMN IF NOT EXISTS fecha_ultima_revision DATETIME NULL AFTER fecha_envio,
  ADD COLUMN IF NOT EXISTS fecha_aprobacion DATETIME NULL AFTER fecha_ultima_revision,
  ADD COLUMN IF NOT EXISTS observaciones_abiertas INT NOT NULL DEFAULT 0 AFTER fecha_aprobacion,
  ADD COLUMN IF NOT EXISTS hash_contenido CHAR(64) NULL AFTER observaciones_abiertas,
  ADD COLUMN IF NOT EXISTS origen_informe ENUM('Normal','Retroactivo','Sin Asistencia')
    NOT NULL DEFAULT 'Normal' AFTER hash_contenido,
  ADD COLUMN IF NOT EXISTS generado_sin_asistencia TINYINT(1) NOT NULL DEFAULT 0
    AFTER origen_informe,
  ADD COLUMN IF NOT EXISTS motivo_generacion TEXT NULL AFTER generado_sin_asistencia;
