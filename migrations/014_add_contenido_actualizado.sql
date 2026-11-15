-- Migración 014
-- Objetivo: registrar cuándo se editó por última vez el documento del informe.
--           El editor unificado del informe diario usa `contenido_html` como
--           fuente principal; esta marca permite auditar la última edición sin
--           crear una versión nueva.
-- Fecha: 2026-11-15
-- Autor: Implementación P5 (revisión) AiaReportes

ALTER TABLE informes
  ADD COLUMN IF NOT EXISTS contenido_actualizado_en DATETIME NULL AFTER contenido_html;
