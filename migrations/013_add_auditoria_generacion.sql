-- Migración 013
-- Objetivo: auditar quién generó un informe sin asistencia y cuándo, además de
--           acelerar las consultas por origen y fecha.
-- Fecha: 2026-11-15
-- Autor: Implementación P7 AiaReportes

ALTER TABLE informes
  ADD COLUMN IF NOT EXISTS id_usuario_generador INT NULL AFTER motivo_generacion,
  ADD COLUMN IF NOT EXISTS fecha_generacion DATETIME NULL AFTER id_usuario_generador;

ALTER TABLE informes
  ADD CONSTRAINT fk_informes_generador
    FOREIGN KEY (id_usuario_generador) REFERENCES usuarios(id_usuario)
    ON DELETE SET NULL ON UPDATE CASCADE;

ALTER TABLE informes
  ADD INDEX idx_informes_origen_fecha (origen_informe, fecha_informe);
