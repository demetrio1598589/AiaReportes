-- Migración 011
-- Objetivo: soportar secciones opcionales del informe semanal y descripciones
--           enriquecidas (WYSIWYG) en las actividades del informe diario.
-- Fecha: 2026-11-10
-- Autor: Implementación P5 AiaReportes

ALTER TABLE informe_textos
  ADD COLUMN IF NOT EXISTS incluir_objetivos_especificos TINYINT(1) NOT NULL DEFAULT 0
    AFTER objetivos_especificos,
  ADD COLUMN IF NOT EXISTS incluir_conclusiones TINYINT(1) NOT NULL DEFAULT 0
    AFTER conclusiones,
  ADD COLUMN IF NOT EXISTS incluir_recomendaciones TINYINT(1) NOT NULL DEFAULT 0
    AFTER recomendaciones,
  ADD COLUMN IF NOT EXISTS incluir_lecciones_aprendidas TINYINT(1) NOT NULL DEFAULT 0
    AFTER lecciones_aprendidas;

-- Conservar la visibilidad de las secciones que ya tenían contenido.
UPDATE informe_textos
SET
  incluir_objetivos_especificos = IF(objetivos_especificos IS NOT NULL AND TRIM(objetivos_especificos) <> '', 1, 0),
  incluir_conclusiones = IF(conclusiones IS NOT NULL AND TRIM(conclusiones) <> '', 1, 0),
  incluir_recomendaciones = IF(recomendaciones IS NOT NULL AND TRIM(recomendaciones) <> '', 1, 0),
  incluir_lecciones_aprendidas = IF(lecciones_aprendidas IS NOT NULL AND TRIM(lecciones_aprendidas) <> '', 1, 0);

ALTER TABLE informe_detalles
  ADD COLUMN IF NOT EXISTS descripcion_es_html TINYINT(1) NOT NULL DEFAULT 0
    AFTER descripcion_actividad;
