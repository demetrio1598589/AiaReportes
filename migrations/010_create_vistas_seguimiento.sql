-- Migración 010
-- Objetivo: crear vistas de seguimiento de revisión, observaciones, cumplimiento
--           y línea de tiempo de versiones.
-- Fecha: 2026-11-10
-- Autor: Implementación P4 AiaReportes

CREATE OR REPLACE VIEW vw_informes_revision AS
SELECT
  i.id_informe,
  i.titulo_informe,
  i.tipo_informe,
  i.fecha_informe,
  i.estado_informe,
  i.id_usuario,
  CONCAT_WS(' ', u.nombres, u.apellidos) AS autor,
  i.id_proyecto,
  p.nombre_proyecto,
  i.id_area,
  a.nombre_area,
  i.id_revisor_actual,
  CONCAT_WS(' ', r.nombres, r.apellidos) AS revisor,
  i.version_actual,
  i.observaciones_abiertas,
  v.tipo_version AS tipo_ultima_version,
  v.fecha_creacion AS fecha_ultima_version,
  i.fecha_envio,
  i.fecha_ultima_revision,
  i.fecha_aprobacion
FROM informes i
JOIN usuarios u ON u.id_usuario = i.id_usuario
LEFT JOIN usuarios r ON r.id_usuario = i.id_revisor_actual
LEFT JOIN proyectos p ON p.id_proyecto = i.id_proyecto
LEFT JOIN areas_empresa a ON a.id_area = i.id_area
LEFT JOIN informe_versiones v
  ON v.id_informe = i.id_informe
 AND v.numero_version = i.version_actual
WHERE i.estado_informe IN ('Enviado', 'En Revision', 'Observado', 'En Correccion');

CREATE OR REPLACE VIEW vw_observaciones_seguimiento AS
SELECT
  o.id_observacion,
  o.id_informe,
  i.fecha_informe,
  i.estado_informe,
  i.id_proyecto,
  p.nombre_proyecto,
  o.id_version,
  v.numero_version,
  v.tipo_version,
  v.origen,
  o.id_revisor,
  CONCAT_WS(' ', u.nombres, u.apellidos) AS revisor,
  o.seccion,
  o.id_detalle,
  o.observacion,
  o.prioridad,
  o.estado_observacion,
  o.id_version_subsanacion,
  o.id_usuario_subsana,
  o.comentario_subsanacion,
  o.fecha_registro,
  o.fecha_actualizacion,
  o.fecha_subsanacion,
  CASE
    WHEN o.estado_observacion IN ('Pendiente', 'En Proceso')
      THEN DATEDIFF(CURDATE(), DATE(o.fecha_registro))
    ELSE 0
  END AS dias_abiertos
FROM informe_observaciones o
JOIN informes i ON i.id_informe = o.id_informe
JOIN usuarios u ON u.id_usuario = o.id_revisor
JOIN informe_versiones v ON v.id_version = o.id_version
LEFT JOIN proyectos p ON p.id_proyecto = i.id_proyecto;

CREATE OR REPLACE VIEW vw_cumplimiento_observaciones AS
SELECT
  i.id_informe,
  i.fecha_informe,
  i.id_proyecto,
  i.estado_informe,
  COUNT(o.id_observacion) AS total_observaciones,
  COALESCE(SUM(o.estado_observacion = 'Subsanado'), 0) AS subsanadas,
  COALESCE(SUM(o.estado_observacion = 'Cerrada'), 0) AS cerradas,
  COALESCE(SUM(o.estado_observacion IN ('Pendiente', 'En Proceso')), 0) AS pendientes,
  CASE
    WHEN COUNT(o.id_observacion) = 0 THEN 0
    ELSE ROUND(
      SUM(o.estado_observacion IN ('Subsanado', 'Cerrada'))
      / COUNT(o.id_observacion) * 100,
      2
    )
  END AS porcentaje_cumplimiento
FROM informes i
LEFT JOIN informe_observaciones o ON o.id_informe = i.id_informe
GROUP BY i.id_informe, i.fecha_informe, i.id_proyecto, i.estado_informe;

CREATE OR REPLACE VIEW vw_versiones_informe AS
SELECT
  v.id_version,
  v.id_informe,
  i.fecha_informe,
  i.titulo_informe,
  i.id_proyecto,
  p.nombre_proyecto,
  v.numero_version,
  v.id_autor,
  CONCAT_WS(' ', u.nombres, u.apellidos) AS autor,
  v.tipo_version,
  v.origen,
  v.estado_version,
  v.hash_contenido,
  v.comentario_cambio,
  v.id_version_origen,
  v.fecha_creacion,
  (
    SELECT COUNT(*)
    FROM informe_cambios c
    WHERE c.id_version_nueva = v.id_version
  ) AS cambios_registrados
FROM informe_versiones v
JOIN informes i ON i.id_informe = v.id_informe
JOIN usuarios u ON u.id_usuario = v.id_autor
LEFT JOIN proyectos p ON p.id_proyecto = i.id_proyecto;
