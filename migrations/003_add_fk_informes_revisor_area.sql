-- Migración 003
-- Objetivo: vincular el informe con su revisor actual y con el área de origen.
-- Fecha: 2026-11-10
-- Autor: Implementación P4 AiaReportes

ALTER TABLE informes
  ADD CONSTRAINT fk_informes_revisor
    FOREIGN KEY (id_revisor_actual) REFERENCES usuarios(id_usuario)
    ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT fk_informes_area
    FOREIGN KEY (id_area) REFERENCES areas_empresa(id_area)
    ON DELETE SET NULL ON UPDATE CASCADE;
