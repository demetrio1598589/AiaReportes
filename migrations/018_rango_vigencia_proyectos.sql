-- Migración 018
-- Objetivo: definir vigencia de proyectos y backfill de fechas existentes.
-- Fecha: 2026-12-01
-- Autor: Implementación AiaReportes

ALTER TABLE proyectos
  ADD COLUMN IF NOT EXISTS fecha_fin_indeterminada TINYINT(1) NOT NULL DEFAULT 0
    AFTER fecha_fin_estimada;

UPDATE proyectos
SET fecha_inicio = '2025-01-01'
WHERE fecha_inicio IS NULL;

UPDATE proyectos
SET fecha_fin_indeterminada = 1
WHERE fecha_fin_estimada IS NULL;

UPDATE proyectos
SET fecha_fin_estimada = NULL,
    fecha_fin_indeterminada = 1
WHERE id_proyecto = 1;
