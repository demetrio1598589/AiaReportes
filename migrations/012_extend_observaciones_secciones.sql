-- Migración 012
-- Objetivo: ampliar las secciones de las observaciones para cubrir todas las
--           secciones del informe semanal (título y lecciones aprendidas).
-- Fecha: 2026-11-11
-- Autor: Implementación P6 AiaReportes

ALTER TABLE informe_observaciones
  MODIFY COLUMN seccion ENUM(
    'General','Titulo','Introduccion','Objetivos','Actividades',
    'Conclusiones','Recomendaciones','Lecciones','Fotos','Otro'
  ) NOT NULL DEFAULT 'General';
