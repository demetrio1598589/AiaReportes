-- Consolidado de las migraciones SQL 001-015 de AiaReportes.
-- Se puede ejecutar sobre una base con el esquema base, esté nueva o ya
-- tenga parte de las migraciones aplicadas: cada bloque se ejecuta solo si
-- su migración todavía no está registrada en `schema_migrations`.
-- Los backfills de datos no están incluidos: requieren el modelo PHP.
--
-- Uso, con la base de datos seleccionada:
--   C:\xampp\mysql\bin\mysql.exe -u root aiaingen_appusers < aia_actualizacion.sql
--
-- Ejecutar después:
--   C:\xampp\php\php.exe migrations\backfill_versiones_iniciales.php
--   C:\xampp\php\php.exe migrations\backfill_contenido_diario.php

SET NAMES utf8mb4;

-- Tabla de control: se crea antes que todo para poder consultar qué
-- migraciones ya están aplicadas. En una base existente puede no existir.
CREATE TABLE IF NOT EXISTS `schema_migrations` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `migracion` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `checksum` char(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `fecha_aplicacion` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_schema_migrations_migracion` (`migracion`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP PROCEDURE IF EXISTS `aia_aplicar_actualizacion`;
DELIMITER $$
CREATE PROCEDURE `aia_aplicar_actualizacion`()
BEGIN
  DECLARE v_pendiente INT DEFAULT 0;
  DECLARE v_existe INT DEFAULT 0;

  -- >>> 001_alter_informes_estado_y_columnas.sql >>>
  -- Objetivo: ampliar el estado del informe y agregar columnas de versión,
  --           revisión, área, hash y trazabilidad de origen.
  SELECT COUNT(*) INTO v_pendiente
    FROM `schema_migrations`
   WHERE `migracion` = '001_alter_informes_estado_y_columnas.sql';
  IF v_pendiente = 0 THEN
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

    INSERT INTO `schema_migrations` (`migracion`, `checksum`) VALUES
      ('001_alter_informes_estado_y_columnas.sql',
       'ccda120e5f8722f57d5bf0529b7675f35d812b22a79deeba4a78ec57db408fec')
      ON DUPLICATE KEY UPDATE `checksum` = VALUES(`checksum`);
  END IF;

  -- >>> 002_add_indices_informes.sql >>>
  -- Objetivo: agregar índices de consulta para estado, proyecto y usuario.
  SELECT COUNT(*) INTO v_pendiente
    FROM `schema_migrations`
   WHERE `migracion` = '002_add_indices_informes.sql';
  IF v_pendiente = 0 THEN
    ALTER TABLE informes
      ADD KEY IF NOT EXISTS idx_informes_estado (estado_informe),
      ADD KEY IF NOT EXISTS idx_informes_proyecto_fecha (id_proyecto, fecha_informe),
      ADD KEY IF NOT EXISTS idx_informes_usuario_fecha (id_usuario, fecha_informe);

    INSERT INTO `schema_migrations` (`migracion`, `checksum`) VALUES
      ('002_add_indices_informes.sql',
       '20080f6731382981757a96855c36d41427978cd26b4ad8b5c701016e9855ab59')
      ON DUPLICATE KEY UPDATE `checksum` = VALUES(`checksum`);
  END IF;

  -- >>> 003_add_fk_informes_revisor_area.sql >>>
  -- Objetivo: vincular el informe con su revisor actual y con el área de origen.
  SELECT COUNT(*) INTO v_pendiente
    FROM `schema_migrations`
   WHERE `migracion` = '003_add_fk_informes_revisor_area.sql';
  IF v_pendiente = 0 THEN
    SELECT COUNT(*) INTO v_existe
      FROM information_schema.TABLE_CONSTRAINTS
     WHERE CONSTRAINT_SCHEMA = DATABASE()
       AND TABLE_NAME = 'informes'
       AND CONSTRAINT_NAME = 'fk_informes_revisor';
    IF v_existe = 0 THEN
      ALTER TABLE informes
        ADD CONSTRAINT fk_informes_revisor
          FOREIGN KEY (id_revisor_actual) REFERENCES usuarios(id_usuario)
          ON DELETE SET NULL ON UPDATE CASCADE;
    END IF;

    SELECT COUNT(*) INTO v_existe
      FROM information_schema.TABLE_CONSTRAINTS
     WHERE CONSTRAINT_SCHEMA = DATABASE()
       AND TABLE_NAME = 'informes'
       AND CONSTRAINT_NAME = 'fk_informes_area';
    IF v_existe = 0 THEN
      ALTER TABLE informes
        ADD CONSTRAINT fk_informes_area
          FOREIGN KEY (id_area) REFERENCES areas_empresa(id_area)
          ON DELETE SET NULL ON UPDATE CASCADE;
    END IF;

    INSERT INTO `schema_migrations` (`migracion`, `checksum`) VALUES
      ('003_add_fk_informes_revisor_area.sql',
       '78f8841fa87c8de70e93d857f7235e1dc1c087ec82a193847e2c963787e2178f')
      ON DUPLICATE KEY UPDATE `checksum` = VALUES(`checksum`);
  END IF;

  -- >>> 004_create_informe_versiones.sql >>>
  -- Objetivo: crear el historial inmutable de versiones con snapshot completo.
  SELECT COUNT(*) INTO v_pendiente
    FROM `schema_migrations`
   WHERE `migracion` = '004_create_informe_versiones.sql';
  IF v_pendiente = 0 THEN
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

    INSERT INTO `schema_migrations` (`migracion`, `checksum`) VALUES
      ('004_create_informe_versiones.sql',
       '577ddcc53370c14435548c3c6848c6c9fa4422bc30a93bd5da716384cc230b9a')
      ON DUPLICATE KEY UPDATE `checksum` = VALUES(`checksum`);
  END IF;

  -- >>> 005_create_informe_observaciones.sql >>>
  -- Objetivo: crear observaciones formales del revisor ligadas a una versión y sección.
  SELECT COUNT(*) INTO v_pendiente
    FROM `schema_migrations`
   WHERE `migracion` = '005_create_informe_observaciones.sql';
  IF v_pendiente = 0 THEN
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

    INSERT INTO `schema_migrations` (`migracion`, `checksum`) VALUES
      ('005_create_informe_observaciones.sql',
       'ce3e3674434f4e11a22b1aa99cfa565d0e95c311f52dc30370f986e294e54fe9')
      ON DUPLICATE KEY UPDATE `checksum` = VALUES(`checksum`);
  END IF;

  -- >>> 006_create_informe_observacion_eventos.sql >>>
  -- Objetivo: auditar cada acción realizada sobre una observación.
  SELECT COUNT(*) INTO v_pendiente
    FROM `schema_migrations`
   WHERE `migracion` = '006_create_informe_observacion_eventos.sql';
  IF v_pendiente = 0 THEN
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

    INSERT INTO `schema_migrations` (`migracion`, `checksum`) VALUES
      ('006_create_informe_observacion_eventos.sql',
       '1ef4f5c04ca839682b5ee30ada19dc638065c0cba685aecffcf7791f9bbec5cc')
      ON DUPLICATE KEY UPDATE `checksum` = VALUES(`checksum`);
  END IF;

  -- >>> 007_create_informe_historial_estados.sql >>>
  -- Objetivo: auditar los cambios de estado del informe y sus responsables.
  SELECT COUNT(*) INTO v_pendiente
    FROM `schema_migrations`
   WHERE `migracion` = '007_create_informe_historial_estados.sql';
  IF v_pendiente = 0 THEN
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

    INSERT INTO `schema_migrations` (`migracion`, `checksum`) VALUES
      ('007_create_informe_historial_estados.sql',
       '63618e10926103cca209527df9f886bb4d7705f0489c623c41a08c2b60f6e3a1')
      ON DUPLICATE KEY UPDATE `checksum` = VALUES(`checksum`);
  END IF;

  -- >>> 008_create_informe_cambios.sql >>>
  -- Objetivo: registrar la evidencia de cambios entre dos versiones.
  SELECT COUNT(*) INTO v_pendiente
    FROM `schema_migrations`
   WHERE `migracion` = '008_create_informe_cambios.sql';
  IF v_pendiente = 0 THEN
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

    INSERT INTO `schema_migrations` (`migracion`, `checksum`) VALUES
      ('008_create_informe_cambios.sql',
       'aeb380732ad1bfa3f6e3337ad2487cfe231fffe09317387ed7bc75333a1524ff')
      ON DUPLICATE KEY UPDATE `checksum` = VALUES(`checksum`);
  END IF;

  -- >>> 009_create_informe_adjuntos.sql >>>
  -- Objetivo: adjuntos del editor que no pertenecen a una actividad específica.
  SELECT COUNT(*) INTO v_pendiente
    FROM `schema_migrations`
   WHERE `migracion` = '009_create_informe_adjuntos.sql';
  IF v_pendiente = 0 THEN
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

    INSERT INTO `schema_migrations` (`migracion`, `checksum`) VALUES
      ('009_create_informe_adjuntos.sql',
       'c8399c333a8a3208830f3ed660c522e1c2f1babe35a8bcf5b1047232e2f913dd')
      ON DUPLICATE KEY UPDATE `checksum` = VALUES(`checksum`);
  END IF;

  -- >>> 010_create_vistas_seguimiento.sql >>>
  -- Objetivo: crear vistas de seguimiento de revisión, observaciones,
  --           cumplimiento y línea de tiempo de versiones.
  SELECT COUNT(*) INTO v_pendiente
    FROM `schema_migrations`
   WHERE `migracion` = '010_create_vistas_seguimiento.sql';
  IF v_pendiente = 0 THEN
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

    INSERT INTO `schema_migrations` (`migracion`, `checksum`) VALUES
      ('010_create_vistas_seguimiento.sql',
       'd07b4a0055e05137c9c7583954d76a8a5a06ef84cb21242ba622ea71411c0b0e')
      ON DUPLICATE KEY UPDATE `checksum` = VALUES(`checksum`);
  END IF;

  -- >>> 011_add_campos_editor_secciones.sql >>>
  -- Objetivo: soportar secciones opcionales del informe semanal y descripciones
  --           enriquecidas (WYSIWYG) en las actividades del informe diario.
  SELECT COUNT(*) INTO v_pendiente
    FROM `schema_migrations`
   WHERE `migracion` = '011_add_campos_editor_secciones.sql';
  IF v_pendiente = 0 THEN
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

    INSERT INTO `schema_migrations` (`migracion`, `checksum`) VALUES
      ('011_add_campos_editor_secciones.sql',
       '7f1834a778d4394e657b23e91b5df5beb6385587023e3f2b905b70b04a1d2732')
      ON DUPLICATE KEY UPDATE `checksum` = VALUES(`checksum`);
  END IF;

  -- >>> 012_extend_observaciones_secciones.sql >>>
  -- Objetivo: ampliar las secciones de las observaciones para cubrir todas las
  --           secciones del informe semanal (título y lecciones aprendidas).
  SELECT COUNT(*) INTO v_pendiente
    FROM `schema_migrations`
   WHERE `migracion` = '012_extend_observaciones_secciones.sql';
  IF v_pendiente = 0 THEN
    ALTER TABLE informe_observaciones
      MODIFY COLUMN seccion ENUM(
        'General','Titulo','Introduccion','Objetivos','Actividades',
        'Conclusiones','Recomendaciones','Lecciones','Fotos','Otro'
      ) NOT NULL DEFAULT 'General';

    INSERT INTO `schema_migrations` (`migracion`, `checksum`) VALUES
      ('012_extend_observaciones_secciones.sql',
       'd93d5389c4f39c365b2db470e551fcce7c4d0a0c9b887a9866a3f82c8c3f0c11')
      ON DUPLICATE KEY UPDATE `checksum` = VALUES(`checksum`);
  END IF;

  -- >>> 013_add_auditoria_generacion.sql >>>
  -- Objetivo: auditar quién generó un informe sin asistencia y cuándo, además
  --           de acelerar las consultas por origen y fecha.
  SELECT COUNT(*) INTO v_pendiente
    FROM `schema_migrations`
   WHERE `migracion` = '013_add_auditoria_generacion.sql';
  IF v_pendiente = 0 THEN
    ALTER TABLE informes
      ADD COLUMN IF NOT EXISTS id_usuario_generador INT NULL AFTER motivo_generacion,
      ADD COLUMN IF NOT EXISTS fecha_generacion DATETIME NULL AFTER id_usuario_generador;

    SELECT COUNT(*) INTO v_existe
      FROM information_schema.TABLE_CONSTRAINTS
     WHERE CONSTRAINT_SCHEMA = DATABASE()
       AND TABLE_NAME = 'informes'
       AND CONSTRAINT_NAME = 'fk_informes_generador';
    IF v_existe = 0 THEN
      ALTER TABLE informes
        ADD CONSTRAINT fk_informes_generador
          FOREIGN KEY (id_usuario_generador) REFERENCES usuarios(id_usuario)
          ON DELETE SET NULL ON UPDATE CASCADE;
    END IF;

    ALTER TABLE informes
      ADD INDEX IF NOT EXISTS idx_informes_origen_fecha (origen_informe, fecha_informe);

    INSERT INTO `schema_migrations` (`migracion`, `checksum`) VALUES
      ('013_add_auditoria_generacion.sql',
       '149a7e0f7c488c8b682ced7e650c95be38e6df3256f56371170ce7c3b1172134')
      ON DUPLICATE KEY UPDATE `checksum` = VALUES(`checksum`);
  END IF;

  -- >>> 014_add_contenido_actualizado.sql >>>
  -- Objetivo: registrar cuándo se editó por última vez el documento del informe.
  SELECT COUNT(*) INTO v_pendiente
    FROM `schema_migrations`
   WHERE `migracion` = '014_add_contenido_actualizado.sql';
  IF v_pendiente = 0 THEN
    ALTER TABLE informes
      ADD COLUMN IF NOT EXISTS contenido_actualizado_en DATETIME NULL AFTER contenido_html;

    INSERT INTO `schema_migrations` (`migracion`, `checksum`) VALUES
      ('014_add_contenido_actualizado.sql',
       '98643905ac9e8a62d711af4263776f9dcab7707271e24cecc26040c654ec76f8')
      ON DUPLICATE KEY UPDATE `checksum` = VALUES(`checksum`);
  END IF;

  -- >>> 015_create_notificacion_informe.sql >>>
  -- Objetivo: registrar las notificaciones dirigidas a cada usuario, con origen,
  --           informe y proyecto relacionados, enlace opcional y estado de lectura.
  SELECT COUNT(*) INTO v_pendiente
    FROM `schema_migrations`
   WHERE `migracion` = '015_create_notificacion_informe.sql';
  IF v_pendiente = 0 THEN
    CREATE TABLE IF NOT EXISTS `notificacion_informe` (
      `id_notificacion` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
      `id_destinatario` int(11) NOT NULL,
      `id_origen` int(11) DEFAULT NULL,
      `id_informe` int(11) DEFAULT NULL,
      `id_proyecto` int(11) DEFAULT NULL,
      `tipo` varchar(40) NOT NULL DEFAULT 'sistema',
      `categoria` varchar(20) NOT NULL DEFAULT 'Sistema',
      `asunto` varchar(160) DEFAULT NULL,
      `mensaje` text NOT NULL,
      `enlace` varchar(500) DEFAULT NULL,
      `abrir_nueva_pestana` tinyint(1) NOT NULL DEFAULT 0,
      `leida` tinyint(1) NOT NULL DEFAULT 0,
      `fecha_lectura` datetime DEFAULT NULL,
      `fecha_creacion` datetime NOT NULL DEFAULT current_timestamp(),
      PRIMARY KEY (`id_notificacion`),
      KEY `idx_notif_destinatario_fecha` (`id_destinatario`,`fecha_creacion`),
      KEY `idx_notif_destinatario_leida` (`id_destinatario`,`leida`),
      KEY `idx_notif_informe` (`id_informe`),
      KEY `idx_notif_proyecto` (`id_proyecto`),
      KEY `idx_notif_origen` (`id_origen`),
      KEY `idx_notif_tipo_fecha` (`tipo`,`fecha_creacion`),
      CONSTRAINT `fk_notif_destinatario` FOREIGN KEY (`id_destinatario`) REFERENCES `usuarios` (`id_usuario`) ON DELETE CASCADE ON UPDATE CASCADE,
      CONSTRAINT `fk_notif_origen` FOREIGN KEY (`id_origen`) REFERENCES `usuarios` (`id_usuario`) ON DELETE SET NULL ON UPDATE CASCADE,
      CONSTRAINT `fk_notif_informe` FOREIGN KEY (`id_informe`) REFERENCES `informes` (`id_informe`) ON DELETE CASCADE ON UPDATE CASCADE,
      CONSTRAINT `fk_notif_proyecto` FOREIGN KEY (`id_proyecto`) REFERENCES `proyectos` (`id_proyecto`) ON DELETE SET NULL ON UPDATE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

    INSERT INTO `schema_migrations` (`migracion`, `checksum`) VALUES
      ('015_create_notificacion_informe.sql',
       '780866c607af84103837671a116c9ff1690f615a7bf1be5716ddf718103d1aa6')
      ON DUPLICATE KEY UPDATE `checksum` = VALUES(`checksum`);
  END IF;
END$$
DELIMITER ;

CALL `aia_aplicar_actualizacion`();
DROP PROCEDURE IF EXISTS `aia_aplicar_actualizacion`;
