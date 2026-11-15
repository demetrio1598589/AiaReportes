-- Consolidado de las migraciones SQL 001-014 de AiaReportes.
-- Aplicar solo una vez sobre una base que tenga el esquema base, despues de crear un respaldo.
-- No ejecutar si estas migraciones ya fueron aplicadas en la base de datos.
-- Los backfills de datos no estan incluidos: requieren el modelo PHP.
-- Ejecutar despues:
--   C:\xampp\php\php.exe migrations\backfill_versiones_iniciales.php
--   C:\xampp\php\php.exe migrations\backfill_contenido_diario.php

-- >>> INICIO 001_alter_informes_estado_y_columnas.sql >>>
-- Migración 001
-- Objetivo: ampliar el estado del informe y agregar columnas de versión,
--           revisión, área, hash y trazabilidad de origen.
-- Fecha: 2026-11-10
-- Autor: Implementación P4 AiaReportes

ALTER TABLE informes
  MODIFY COLUMN estado_informe ENUM(
    'Borrador','Enviado','En Revision','Observado',
    'En Correccion','Aprobado','Archivado'
  ) DEFAULT 'Borrador';

ALTER TABLE informes
  ADD COLUMN IF NOT EXISTS contenido_html LONGTEXT NULL AFTER titulo_informe,
  ADD COLUMN IF NOT EXISTS version_actual INT NOT NULL DEFAULT 1 AFTER contenido_html,
  ADD COLUMN IF NOT EXISTS id_revisor_actual INT NULL AFTER version_actual,
  ADD COLUMN IF NOT EXISTS id_area INT NULL AFTER id_revisor_actual,
  ADD COLUMN IF NOT EXISTS fecha_envio DATETIME NULL AFTER id_area,
  ADD COLUMN IF NOT EXISTS fecha_ultima_revision DATETIME NULL AFTER fecha_envio,
  ADD COLUMN IF NOT EXISTS fecha_aprobacion DATETIME NULL AFTER fecha_ultima_revision,
  ADD COLUMN IF NOT EXISTS observaciones_abiertas INT NOT NULL DEFAULT 0 AFTER fecha_aprobacion,
  ADD COLUMN IF NOT EXISTS hash_contenido CHAR(64) NULL AFTER observaciones_abiertas,
  ADD COLUMN IF NOT EXISTS origen_informe ENUM('Normal','Retroactivo','Sin Asistencia')
    NOT NULL DEFAULT 'Normal' AFTER hash_contenido,
  ADD COLUMN IF NOT EXISTS generado_sin_asistencia TINYINT(1) NOT NULL DEFAULT 0
    AFTER origen_informe,
  ADD COLUMN IF NOT EXISTS motivo_generacion TEXT NULL AFTER generado_sin_asistencia;
-- <<< FIN 001_alter_informes_estado_y_columnas.sql <<<

-- >>> INICIO 002_add_indices_informes.sql >>>
-- Migración 002
-- Objetivo: agregar índices de consulta para estado, proyecto y usuario.
-- Fecha: 2026-11-10
-- Autor: Implementación P4 AiaReportes

ALTER TABLE informes
  ADD KEY IF NOT EXISTS idx_informes_estado (estado_informe),
  ADD KEY IF NOT EXISTS idx_informes_proyecto_fecha (id_proyecto, fecha_informe),
  ADD KEY IF NOT EXISTS idx_informes_usuario_fecha (id_usuario, fecha_informe);
-- <<< FIN 002_add_indices_informes.sql <<<

-- >>> INICIO 003_add_fk_informes_revisor_area.sql >>>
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
-- <<< FIN 003_add_fk_informes_revisor_area.sql <<<

-- >>> INICIO 004_create_informe_versiones.sql >>>
-- Migración 004
-- Objetivo: crear el historial inmutable de versiones con snapshot completo.
-- Fecha: 2026-11-10
-- Autor: Implementación P4 AiaReportes

CREATE TABLE IF NOT EXISTS informe_versiones (
  id_version INT AUTO_INCREMENT PRIMARY KEY,
  id_informe INT NOT NULL,
  numero_version INT NOT NULL,
  id_autor INT NOT NULL,
  tipo_version ENUM('Manual','Revision','Correccion','Aprobacion','Sistema')
    NOT NULL DEFAULT 'Manual',
  origen ENUM('Autor','Revisor','Sistema') NOT NULL DEFAULT 'Autor',
  estado_version ENUM('Borrador','Enviado','En Revision','Observado','En Correccion','Aprobado')
    NOT NULL,
  contenido_json LONGTEXT NOT NULL,
  hash_contenido CHAR(64) NOT NULL,
  comentario_cambio TEXT NULL,
  id_version_origen INT NULL,
  fecha_creacion TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_informe_version (id_informe, numero_version),
  KEY idx_version_informe_fecha (id_informe, fecha_creacion),
  CONSTRAINT fk_version_informe
    FOREIGN KEY (id_informe) REFERENCES informes(id_informe)
    ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT fk_version_autor
    FOREIGN KEY (id_autor) REFERENCES usuarios(id_usuario)
    ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT fk_version_origen
    FOREIGN KEY (id_version_origen) REFERENCES informe_versiones(id_version)
    ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
-- <<< FIN 004_create_informe_versiones.sql <<<

-- >>> INICIO 005_create_informe_observaciones.sql >>>
-- Migración 005
-- Objetivo: crear observaciones formales del revisor ligadas a una versión y sección.
-- Fecha: 2026-11-10
-- Autor: Implementación P4 AiaReportes

CREATE TABLE IF NOT EXISTS informe_observaciones (
  id_observacion INT AUTO_INCREMENT PRIMARY KEY,
  id_informe INT NOT NULL,
  id_version INT NOT NULL,
  id_revisor INT NOT NULL,
  seccion ENUM(
    'General','Introduccion','Objetivos','Actividades',
    'Conclusiones','Recomendaciones','Fotos','Otro'
  ) NOT NULL DEFAULT 'General',
  id_detalle INT NULL,
  observacion TEXT NOT NULL,
  prioridad ENUM('Baja','Media','Alta') NOT NULL DEFAULT 'Media',
  estado_observacion ENUM(
    'Pendiente','En Proceso','Subsanado','Cerrada','Rechazada'
  ) NOT NULL DEFAULT 'Pendiente',
  id_version_subsanacion INT NULL,
  id_usuario_subsana INT NULL,
  comentario_subsanacion TEXT NULL,
  fecha_registro TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  fecha_actualizacion TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  fecha_subsanacion DATETIME NULL,
  KEY idx_obs_informe_estado (id_informe, estado_observacion),
  KEY idx_obs_version (id_version),
  CONSTRAINT fk_obs_informe
    FOREIGN KEY (id_informe) REFERENCES informes(id_informe)
    ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT fk_obs_version
    FOREIGN KEY (id_version) REFERENCES informe_versiones(id_version)
    ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT fk_obs_revisor
    FOREIGN KEY (id_revisor) REFERENCES usuarios(id_usuario)
    ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT fk_obs_detalle
    FOREIGN KEY (id_detalle) REFERENCES informe_detalles(id_detalle)
    ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT fk_obs_version_subsana
    FOREIGN KEY (id_version_subsanacion) REFERENCES informe_versiones(id_version)
    ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT fk_obs_usuario_subsana
    FOREIGN KEY (id_usuario_subsana) REFERENCES usuarios(id_usuario)
    ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
-- <<< FIN 005_create_informe_observaciones.sql <<<

-- >>> INICIO 006_create_informe_observacion_eventos.sql >>>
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
-- <<< FIN 006_create_informe_observacion_eventos.sql <<<

-- >>> INICIO 007_create_informe_historial_estados.sql >>>
-- Migración 007
-- Objetivo: auditar los cambios de estado del informe y sus responsables.
-- Fecha: 2026-11-10
-- Autor: Implementación P4 AiaReportes

CREATE TABLE IF NOT EXISTS informe_historial_estados (
  id_historial INT AUTO_INCREMENT PRIMARY KEY,
  id_informe INT NOT NULL,
  estado_anterior VARCHAR(30) NULL,
  estado_nuevo VARCHAR(30) NOT NULL,
  id_usuario INT NOT NULL,
  motivo TEXT NULL,
  fecha_cambio TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_historial_informe_fecha (id_informe, fecha_cambio),
  CONSTRAINT fk_historial_informe
    FOREIGN KEY (id_informe) REFERENCES informes(id_informe)
    ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT fk_historial_usuario
    FOREIGN KEY (id_usuario) REFERENCES usuarios(id_usuario)
    ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
-- <<< FIN 007_create_informe_historial_estados.sql <<<

-- >>> INICIO 008_create_informe_cambios.sql >>>
-- Migración 008
-- Objetivo: registrar la evidencia de cambios entre dos versiones.
-- Fecha: 2026-11-10
-- Autor: Implementación P4 AiaReportes

CREATE TABLE IF NOT EXISTS informe_cambios (
  id_cambio INT AUTO_INCREMENT PRIMARY KEY,
  id_observacion INT NULL,
  id_version_anterior INT NOT NULL,
  id_version_nueva INT NOT NULL,
  seccion VARCHAR(50) NOT NULL,
  campo VARCHAR(100) NOT NULL,
  valor_anterior MEDIUMTEXT NULL,
  valor_nuevo MEDIUMTEXT NULL,
  fecha_cambio TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_cambio_observacion (id_observacion),
  KEY idx_cambio_versiones (id_version_anterior, id_version_nueva),
  CONSTRAINT fk_cambio_observacion
    FOREIGN KEY (id_observacion) REFERENCES informe_observaciones(id_observacion)
    ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT fk_cambio_version_anterior
    FOREIGN KEY (id_version_anterior) REFERENCES informe_versiones(id_version)
    ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT fk_cambio_version_nueva
    FOREIGN KEY (id_version_nueva) REFERENCES informe_versiones(id_version)
    ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
-- <<< FIN 008_create_informe_cambios.sql <<<

-- >>> INICIO 009_create_informe_adjuntos.sql >>>
-- Migración 009
-- Objetivo: adjuntos del editor que no pertenecen a una actividad específica.
-- Fecha: 2026-11-10
-- Autor: Implementación P4 AiaReportes

CREATE TABLE IF NOT EXISTS informe_adjuntos (
  id_adjunto INT AUTO_INCREMENT PRIMARY KEY,
  id_informe INT NOT NULL,
  id_version INT NULL,
  tipo ENUM('Imagen','Documento') NOT NULL,
  ruta_archivo VARCHAR(255) NOT NULL,
  nombre_original VARCHAR(255) NULL,
  mime_type VARCHAR(100) NULL,
  tamanio_bytes INT NULL,
  id_usuario INT NOT NULL,
  fecha_subida TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_adjunto_informe (id_informe),
  CONSTRAINT fk_adjunto_informe
    FOREIGN KEY (id_informe) REFERENCES informes(id_informe)
    ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT fk_adjunto_version
    FOREIGN KEY (id_version) REFERENCES informe_versiones(id_version)
    ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT fk_adjunto_usuario
    FOREIGN KEY (id_usuario) REFERENCES usuarios(id_usuario)
    ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
-- <<< FIN 009_create_informe_adjuntos.sql <<<

-- >>> INICIO 010_create_vistas_seguimiento.sql >>>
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
-- <<< FIN 010_create_vistas_seguimiento.sql <<<

-- >>> INICIO 011_add_campos_editor_secciones.sql >>>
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
-- <<< FIN 011_add_campos_editor_secciones.sql <<<

-- >>> INICIO 012_extend_observaciones_secciones.sql >>>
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
-- <<< FIN 012_extend_observaciones_secciones.sql <<<


-- >>> INICIO 013_add_auditoria_generacion.sql >>>
-- Migracion 013
-- Objetivo: auditar quien genero un informe sin asistencia y cuando, ademas de
--           acelerar las consultas por origen y fecha.
-- Fecha: 2026-11-15
-- Autor: Implementacion P7 AiaReportes

ALTER TABLE informes
  ADD COLUMN IF NOT EXISTS id_usuario_generador INT NULL AFTER motivo_generacion,
  ADD COLUMN IF NOT EXISTS fecha_generacion DATETIME NULL AFTER id_usuario_generador;

ALTER TABLE informes
  ADD CONSTRAINT fk_informes_generador
    FOREIGN KEY (id_usuario_generador) REFERENCES usuarios(id_usuario)
    ON DELETE SET NULL ON UPDATE CASCADE;

ALTER TABLE informes
  ADD INDEX idx_informes_origen_fecha (origen_informe, fecha_informe);
-- <<< FIN 013_add_auditoria_generacion.sql <<<

-- >>> INICIO 014_add_contenido_actualizado.sql >>>
-- Migracion 014
-- Objetivo: registrar cuando se edito por ultima vez el documento del informe.
--           El editor unificado del informe diario usa `contenido_html` como
--           fuente principal; esta marca permite auditar la ultima edicion sin
--           crear una version nueva.
-- Fecha: 2026-11-15
-- Autor: Implementacion P5 (revision) AiaReportes

ALTER TABLE informes
  ADD COLUMN IF NOT EXISTS contenido_actualizado_en DATETIME NULL AFTER contenido_html;
-- <<< FIN 014_add_contenido_actualizado.sql <<<
