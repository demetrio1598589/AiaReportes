-- Migración 006
-- Objetivo: auditar cada acción realizada sobre una observación.
-- Fecha: 2026-11-10
-- Autor: Implementación P4 AiaReportes

CREATE TABLE IF NOT EXISTS informe_observacion_eventos (
  id_evento INT AUTO_INCREMENT PRIMARY KEY,
  id_observacion INT NOT NULL,
  id_usuario INT NOT NULL,
  accion ENUM(
    'Creada','Actualizada','Marcada_Subsanada',
    'Reabierta','Cerrada','Comentario'
  ) NOT NULL,
  detalle TEXT NULL,
  fecha_evento TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_evento_observacion (id_observacion, fecha_evento),
  CONSTRAINT fk_evento_observacion
    FOREIGN KEY (id_observacion) REFERENCES informe_observaciones(id_observacion)
    ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT fk_evento_usuario
    FOREIGN KEY (id_usuario) REFERENCES usuarios(id_usuario)
    ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
