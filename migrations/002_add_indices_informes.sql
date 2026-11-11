-- Migración 002
-- Objetivo: agregar índices de consulta para estado, proyecto y usuario.
-- Fecha: 2026-11-10
-- Autor: Implementación P4 AiaReportes

ALTER TABLE informes
  ADD KEY IF NOT EXISTS idx_informes_estado (estado_informe),
  ADD KEY IF NOT EXISTS idx_informes_proyecto_fecha (id_proyecto, fecha_informe),
  ADD KEY IF NOT EXISTS idx_informes_usuario_fecha (id_usuario, fecha_informe);
