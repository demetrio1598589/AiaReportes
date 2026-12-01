-- Migración 016
-- Objetivo: enlazar las observaciones diarias derivadas de una revisión semanal.
-- Fecha: 2026-11-18
-- Autor: Implementación AiaReportes

ALTER TABLE informe_observaciones
  ADD COLUMN id_observacion_origen INT NULL AFTER id_version_subsanacion,
  ADD KEY idx_obs_origen (id_observacion_origen),
  ADD CONSTRAINT fk_obs_origen
    FOREIGN KEY (id_observacion_origen) REFERENCES informe_observaciones(id_observacion)
    ON DELETE SET NULL ON UPDATE CASCADE;
