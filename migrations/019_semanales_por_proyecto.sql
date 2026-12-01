-- Migración 019
-- Objetivo: almacenar el inicio de semana y evitar semanales duplicados por
--           usuario, proyecto y semana.
-- Fecha: 2026-12-01
-- Autor: Implementación AiaReportes

ALTER TABLE informes
  ADD COLUMN IF NOT EXISTS semana_inicio DATE NULL AFTER fecha_informe;

UPDATE informes
SET semana_inicio = DATE_SUB(fecha_informe, INTERVAL WEEKDAY(fecha_informe) DAY)
WHERE tipo_informe = 'Semanal'
  AND semana_inicio IS NULL;

ALTER TABLE informes
  ADD UNIQUE KEY IF NOT EXISTS uq_informe_semanal_proyecto
    (id_usuario, id_proyecto, semana_inicio);
