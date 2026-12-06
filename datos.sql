-- Datos de demostracion para importar DESPUES de informes.sql.
-- Generado para el periodo fijo 2026-10-12 a 2026-12-04 (hoy).
-- Los 30 colaboradores y su informacion son ficticios; todos usan la clave Aia12345.
-- Los catálogos existentes se conservan; solo se agregan los necesarios que falten.
-- Modelo de informes: cada informe DIARIO (con actividades) queda ligado a su informe
-- SEMANAL (introduccion, objetivos, cuerpo = diarios de la semana, conclusiones y
-- recomendaciones opcionales, lecciones aprendidas solo para practicantes). El estado
-- del diario sigue al de su semanal (cascada) y las notificaciones se generan solo
-- desde el informe semanal.

SET NAMES utf8mb4;
SET time_zone = '-05:00';
SET SESSION group_concat_max_len = 10000000;
START TRANSACTION;

INSERT INTO `cargos` (`nombre_cargo`, `descripcion_cargo`)
SELECT catalogo.nombre_cargo, catalogo.descripcion_cargo
FROM (
  SELECT 'Gerente' AS nombre_cargo, 'Direccion y seguimiento de proyectos asignados' AS descripcion_cargo
  UNION ALL SELECT 'Jefe de Proyectos', 'Planificacion, coordinacion y control de proyectos'
  UNION ALL SELECT 'Residente de Obra', 'Responsable tecnico diario de la obra'
  UNION ALL SELECT 'Supervisor de Campo', 'Supervision de actividades y seguridad en campo'
  UNION ALL SELECT 'Administrador de Oficina', 'Gestion administrativa, documentaria y financiera'
  UNION ALL SELECT 'Ingeniero', 'Ejecucion y control de trabajos de ingenieria'
  UNION ALL SELECT 'Arquitecto', 'Diseno, compatibilizacion y control arquitectonico'
  UNION ALL SELECT 'Técnico', 'Ejecucion y soporte tecnico en obra'
  UNION ALL SELECT 'Obrero', 'Apoyo operativo en actividades de obra'
  UNION ALL SELECT 'Practicante de Ingeniería', 'Apoyo tecnico supervisado y formacion profesional'
) AS catalogo
WHERE NOT EXISTS (
  SELECT 1 FROM `cargos` c
  WHERE LOWER(TRIM(CONVERT(c.nombre_cargo USING utf8mb4))) COLLATE utf8mb4_unicode_ci
      = LOWER(TRIM(catalogo.nombre_cargo)) COLLATE utf8mb4_unicode_ci
);

INSERT INTO `areas_empresa` (`nombre_area`, `descripcion_area_empresa`)
SELECT catalogo.nombre_area, catalogo.descripcion_area_empresa
FROM (
  SELECT 'Gerencia General' AS nombre_area, 'Direccion y toma de decisiones de la empresa' AS descripcion_area_empresa
  UNION ALL SELECT 'Gerencia Administrativa', 'Gestion administrativa y soporte institucional'
  UNION ALL SELECT 'Área Técnica', 'Ingenieria, arquitectura y control tecnico'
  UNION ALL SELECT 'Área Comercial', 'Propuestas, clientes y desarrollo comercial'
  UNION ALL SELECT 'Área Sistemas TI', 'Sistemas, soporte y servicios digitales'
  UNION ALL SELECT 'Área Administrativa y Financiera', 'Administracion, contabilidad y finanzas'
  UNION ALL SELECT 'Elaboración de Expedientes', 'Preparacion y control de expedientes tecnicos'
  UNION ALL SELECT 'Ejecución de Proyectos', 'Planificacion y ejecucion de proyectos'
  UNION ALL SELECT 'Campañas Publicitarias', 'Diseno y gestion de contenidos y campanas'
  UNION ALL SELECT 'Seguridad y Salud en el trabajo', 'Prevencion y control de seguridad en obra'
) AS catalogo
WHERE NOT EXISTS (
  SELECT 1 FROM `areas_empresa` a
  WHERE LOWER(TRIM(CONVERT(a.nombre_area USING utf8mb4))) COLLATE utf8mb4_unicode_ci
      = LOWER(TRIM(catalogo.nombre_area)) COLLATE utf8mb4_unicode_ci
);

INSERT INTO `tipos_horario`
  (`nombre`, `descripcion`, `hora_entrada_esperada`, `hora_salida_esperada`, `tolerancia_minutos`)
SELECT catalogo.nombre, catalogo.descripcion, catalogo.hora_entrada,
       catalogo.hora_salida, catalogo.tolerancia
FROM (
  SELECT 'Mañana' AS nombre, 'Turno de manana' AS descripcion, '08:00:00' AS hora_entrada, '12:00:00' AS hora_salida, 15 AS tolerancia
  UNION ALL SELECT 'Tarde', 'Turno de tarde', '14:00:00', '18:00:00', 15
  UNION ALL SELECT 'Completo', 'Jornada completa de obra u oficina', '08:00:00', '17:00:00', 15
  UNION ALL SELECT 'Especial', 'Horario sujeto a coordinacion del proyecto', NULL, NULL, 15
) AS catalogo
WHERE NOT EXISTS (
  SELECT 1 FROM `tipos_horario` h
  WHERE LOWER(TRIM(CONVERT(h.nombre USING utf8mb4))) COLLATE utf8mb4_unicode_ci
      = LOWER(TRIM(catalogo.nombre)) COLLATE utf8mb4_unicode_ci
);

INSERT INTO `proyectos`
  (`nombre_proyecto`, `ubicacion_nombre`, `latitud_centro`, `longitud_centro`,
   `radio_permitido_metros`, `tipo_lugar`, `estado_proyecto`, `fecha_inicio`,
   `fecha_fin_estimada`, `fecha_fin_indeterminada`)
SELECT catalogo.nombre, catalogo.ubicacion, catalogo.latitud, catalogo.longitud,
       100, 'Obra', 'Activo', '2026-10-12', NULL, 1
FROM (
  SELECT 'Proyecto de agua potable - Puno' AS nombre, 'Puno, Puno, Peru' AS ubicacion, -15.84020000 AS latitud, -70.02190000 AS longitud
  UNION ALL SELECT 'Mejoramiento vial - Juliaca', 'Juliaca, San Roman, Puno', -15.49970000, -70.13330000
  UNION ALL SELECT 'Infraestructura educativa - Ilave', 'Ilave, El Collao, Puno', -16.08670000, -69.63960000
  UNION ALL SELECT 'Rehabilitacion vecinal - Huancane', 'Huancane, Puno', -15.20220000, -69.76160000
) AS catalogo
WHERE NOT EXISTS (
  SELECT 1 FROM `proyectos` p
  WHERE LOWER(TRIM(CONVERT(p.nombre_proyecto USING utf8mb4))) COLLATE utf8mb4_unicode_ci
      = LOWER(TRIM(catalogo.nombre)) COLLATE utf8mb4_unicode_ci
);

CREATE TEMPORARY TABLE `_seed_personal` (
  `dni` CHAR(8) NOT NULL PRIMARY KEY,
  `nombres` VARCHAR(100) NOT NULL,
  `apellidos` VARCHAR(100) NOT NULL,
  `genero` VARCHAR(20) NOT NULL,
  `rol` VARCHAR(50) NOT NULL,
  `cargo` VARCHAR(100) NOT NULL,
  `area` VARCHAR(100) NOT NULL,
  `proyecto` VARCHAR(150) NOT NULL,
  `horario` VARCHAR(50) NOT NULL,
  `es_responsable` TINYINT(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO `_seed_personal`
  (`dni`, `nombres`, `apellidos`, `genero`, `rol`, `cargo`, `area`, `proyecto`, `horario`, `es_responsable`)
VALUES
  ('99999901', 'Ana Lucia', 'Salcedo Quispe', 'Femenino', 'Gerente_General', 'Gerente', 'Gerencia General', 'Sede Central AIA - Puno', 'Completo', 0),
  ('99999902', 'Luis Alberto', 'Mamani Choque', 'Masculino', 'Gerente_General', 'Gerente', 'Gerencia General', 'Sede Central AIA - Puno', 'Completo', 0),
  ('88888801', 'Carla Milagros', 'Apaza Yana', 'Femenino', 'Jefe_Proyectos', 'Jefe de Proyectos', 'Ejecución de Proyectos', 'Proyecto de agua potable - Puno', 'Completo', 0),
  ('88888802', 'Jorge Daniel', 'Huanca Chambi', 'Masculino', 'Jefe_Proyectos', 'Jefe de Proyectos', 'Ejecución de Proyectos', 'Mejoramiento vial - Juliaca', 'Completo', 0),
  ('77777701', 'Rafael', 'Choque Condori', 'Masculino', 'Residente_Obra', 'Residente de Obra', 'Área Técnica', 'Proyecto de agua potable - Puno', 'Completo', 1),
  ('77777702', 'Miriam', 'Ccama Quispe', 'Femenino', 'Residente_Obra', 'Residente de Obra', 'Área Técnica', 'Mejoramiento vial - Juliaca', 'Completo', 1),
  ('77777703', 'Edson', 'Condori Luque', 'Masculino', 'Residente_Obra', 'Residente de Obra', 'Área Técnica', 'Infraestructura educativa - Ilave', 'Completo', 1),
  ('77777704', 'Alondra', 'Paredes Nina', 'Femenino', 'Residente_Obra', 'Residente de Obra', 'Área Técnica', 'Rehabilitacion vecinal - Huancane', 'Completo', 1),
  ('66666601', 'Victor', 'Poma Sucso', 'Masculino', 'Supervisor_Campo', 'Supervisor de Campo', 'Seguridad y Salud en el trabajo', 'Proyecto de agua potable - Puno', 'Completo', 0),
  ('66666602', 'Paola', 'Mamani Flores', 'Femenino', 'Supervisor_Campo', 'Supervisor de Campo', 'Seguridad y Salud en el trabajo', 'Mejoramiento vial - Juliaca', 'Completo', 0),
  ('66666603', 'Henry', 'Cosi Vilca', 'Masculino', 'Supervisor_Campo', 'Supervisor de Campo', 'Seguridad y Salud en el trabajo', 'Infraestructura educativa - Ilave', 'Completo', 0),
  ('66666604', 'Rosa', 'Gutierrez Quispe', 'Femenino', 'Supervisor_Campo', 'Supervisor de Campo', 'Seguridad y Salud en el trabajo', 'Rehabilitacion vecinal - Huancane', 'Completo', 0),
  ('55555501', 'Marco Antonio', 'Cahuana Rojas', 'Masculino', 'Administrador_Oficina', 'Administrador de Oficina', 'Área Administrativa y Financiera', 'Sede Central AIA - Puno', 'Completo', 1),
  ('55555502', 'Fabiola', 'Quispe Mamani', 'Femenino', 'Administrador_Oficina', 'Administrador de Oficina', 'Gerencia Administrativa', 'Sede Central AIA - Puno', 'Completo', 0),
  ('44444401', 'Diego', 'Flores Apaza', 'Masculino', 'Empleado', 'Ingeniero', 'Ejecución de Proyectos', 'Proyecto de agua potable - Puno', 'Completo', 0),
  ('44444402', 'Rocio', 'Huarachi Sucari', 'Femenino', 'Empleado', 'Técnico', 'Ejecución de Proyectos', 'Proyecto de agua potable - Puno', 'Completo', 0),
  ('44444403', 'Nelson', 'Aro Quispe', 'Masculino', 'Empleado', 'Obrero', 'Ejecución de Proyectos', 'Proyecto de agua potable - Puno', 'Completo', 0),
  ('44444404', 'Elena', 'Mendoza Ccori', 'Femenino', 'Empleado', 'Arquitecto', 'Ejecución de Proyectos', 'Mejoramiento vial - Juliaca', 'Completo', 0),
  ('44444405', 'Renato', 'Chura Quispe', 'Masculino', 'Empleado', 'Ingeniero', 'Ejecución de Proyectos', 'Mejoramiento vial - Juliaca', 'Completo', 0),
  ('44444406', 'Flor', 'Paredes Huanca', 'Femenino', 'Empleado', 'Técnico', 'Ejecución de Proyectos', 'Mejoramiento vial - Juliaca', 'Completo', 0),
  ('44444407', 'Ivan', 'Nina Apaza', 'Masculino', 'Empleado', 'Ingeniero', 'Ejecución de Proyectos', 'Infraestructura educativa - Ilave', 'Completo', 0),
  ('44444408', 'Mayra', 'Condori Quispe', 'Femenino', 'Empleado', 'Técnico', 'Ejecución de Proyectos', 'Infraestructura educativa - Ilave', 'Completo', 0),
  ('44444409', 'Saul', 'Mamani Ccama', 'Masculino', 'Empleado', 'Obrero', 'Ejecución de Proyectos', 'Infraestructura educativa - Ilave', 'Completo', 0),
  ('44444410', 'Teresa', 'Vilca Choque', 'Femenino', 'Empleado', 'Ingeniero', 'Ejecución de Proyectos', 'Rehabilitacion vecinal - Huancane', 'Completo', 0),
  ('44444411', 'Pablo', 'Yucra Sucso', 'Masculino', 'Empleado', 'Técnico', 'Ejecución de Proyectos', 'Rehabilitacion vecinal - Huancane', 'Completo', 0),
  ('44444412', 'Diana', 'Supo Cosi', 'Femenino', 'Empleado', 'Obrero', 'Ejecución de Proyectos', 'Rehabilitacion vecinal - Huancane', 'Completo', 0),
  ('33333301', 'Brenda', 'Apaza Calsin', 'Femenino', 'Practicante', 'Practicante de Ingeniería', 'Elaboración de Expedientes', 'Proyecto de agua potable - Puno', 'Completo', 0),
  ('33333302', 'Marco', 'Chambi Nina', 'Masculino', 'Practicante', 'Practicante de Ingeniería', 'Elaboración de Expedientes', 'Mejoramiento vial - Juliaca', 'Completo', 0),
  ('33333303', 'Lucia', 'Quispe Poma', 'Femenino', 'Practicante', 'Practicante de Ingeniería', 'Elaboración de Expedientes', 'Infraestructura educativa - Ilave', 'Completo', 0),
  ('33333304', 'Oscar', 'Luque Yana', 'Masculino', 'Practicante', 'Practicante de Ingeniería', 'Elaboración de Expedientes', 'Rehabilitacion vecinal - Huancane', 'Completo', 0);

CREATE TEMPORARY TABLE `_seed_project_leads` (
  `proyecto` VARCHAR(150) NOT NULL PRIMARY KEY,
  `dni_jefe` CHAR(8) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO `_seed_project_leads` (`proyecto`, `dni_jefe`)
VALUES
  ('Proyecto de agua potable - Puno', '88888801'),
  ('Mejoramiento vial - Juliaca', '88888802'),
  ('Infraestructura educativa - Ilave', '88888801'),
  ('Rehabilitacion vecinal - Huancane', '88888801');

-- Mapa usuario <-> proyecto. Cada colaborador tiene su proyecto principal y,
-- en unos pocos casos (~20%), proyectos adicionales para probar los escenarios
-- multi-proyecto (informes para 2 o 3 proyectos en distintos dias).
-- act_freq: cada cuantos dias se labora en ese proyecto (1 = principal, diario).
-- act_offset: desfase para que los dias activos de distintos proyectos no coincidan siempre.
CREATE TEMPORARY TABLE `_seed_assign_map` (
  `dni` CHAR(8) NOT NULL,
  `proyecto` VARCHAR(150) NOT NULL,
  `es_responsable` TINYINT(1) NOT NULL DEFAULT 0,
  `act_freq` TINYINT NOT NULL DEFAULT 1,
  `act_offset` TINYINT NOT NULL DEFAULT 0,
  `es_secundario` TINYINT(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (`dni`, `proyecto`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Asignacion principal de cada colaborador (la que ya traia _seed_personal).
INSERT INTO `_seed_assign_map` (`dni`, `proyecto`, `es_responsable`, `act_freq`, `act_offset`, `es_secundario`)
SELECT p.dni, p.proyecto, p.es_responsable, 1, 0, 0 FROM `_seed_personal` p;

-- Asignaciones adicionales (multi-proyecto / sede central) para ~20% del personal.
INSERT IGNORE INTO `_seed_assign_map`
  (`dni`, `proyecto`, `es_responsable`, `act_freq`, `act_offset`, `es_secundario`)
VALUES
  ('88888801', 'Infraestructura educativa - Ilave', 0, 4, 0, 1),
  ('88888801', 'Rehabilitacion vecinal - Huancane', 0, 6, 2, 1),
  ('44444402', 'Sede Central AIA - Puno', 0, 6, 1, 1),
  ('44444404', 'Infraestructura educativa - Ilave', 0, 5, 2, 1),
  ('44444401', 'Infraestructura educativa - Ilave', 0, 7, 3, 1),
  ('66666602', 'Rehabilitacion vecinal - Huancane', 0, 5, 1, 1),
  ('33333301', 'Infraestructura educativa - Ilave', 0, 6, 2, 1),
  ('44444407', 'Rehabilitacion vecinal - Huancane', 0, 7, 1, 1);

INSERT INTO `usuarios`
  (`id_rol`, `nombres`, `apellidos`, `genero`, `dni`, `password_hash`, `profesion`,
   `correo`, `foto_perfil`, `estado`, `fecha_registro`)
SELECT r.id_rol, p.nombres, p.apellidos, p.genero, p.dni,
       '$2y$10$hkPn3leaTLV3YuytJ09K8ORfhxPQVZuV6dzsvk1uu4dbyGZBvcipK',
       p.cargo, CONCAT(p.dni, '@demo.aia.local'), 'default_user.png', 'Activo',
       '2026-10-12 08:00:00'
FROM `_seed_personal` p
JOIN `roles` r
  ON CONVERT(r.nombre_rol USING utf8mb4) COLLATE utf8mb4_unicode_ci = p.rol COLLATE utf8mb4_unicode_ci
WHERE NOT EXISTS (
  SELECT 1 FROM `usuarios` u
  WHERE CONVERT(u.dni USING utf8mb4) COLLATE utf8mb4_unicode_ci = p.dni COLLATE utf8mb4_unicode_ci
);

-- Equipo ahora se construye por (usuario, proyecto) desde _seed_assign_map, de modo
-- que los colaboradores multi-proyecto generan tantas filas como proyectos asignados.
-- act_freq / act_offset / es_secundario controlan en que dias se labora cada proyecto.
-- id_revisor: jefe del proyecto; si el propio usuario es el jefe (multi-proyecto de un
-- Jefe_Proyectos) se revisa con la Gerencia General para evitar auto-revision.
CREATE TEMPORARY TABLE `_seed_equipo` AS
SELECT p.dni, p.nombres, p.apellidos, p.rol, p.cargo, p.area, m.proyecto,
       p.horario, m.es_responsable, m.act_freq, m.act_offset, m.es_secundario,
       u.id_usuario, r.id_rol, c.id_cargo,
       a.id_area, a.nombre_area, pr.id_proyecto, pr.nombre_proyecto,
       pr.latitud_centro, pr.longitud_centro,
       h.id_tipo_horario,
       COALESCE(NULLIF(jefe.id_usuario, u.id_usuario), ger.id_usuario, 1) AS id_revisor
FROM `_seed_assign_map` m
JOIN `_seed_personal` p
  ON p.dni = m.dni
JOIN `usuarios` u
  ON CONVERT(u.dni USING utf8mb4) COLLATE utf8mb4_unicode_ci = p.dni COLLATE utf8mb4_unicode_ci
JOIN `roles` r
  ON CONVERT(r.nombre_rol USING utf8mb4) COLLATE utf8mb4_unicode_ci = p.rol COLLATE utf8mb4_unicode_ci
JOIN `cargos` c
  ON LOWER(TRIM(CONVERT(c.nombre_cargo USING utf8mb4))) COLLATE utf8mb4_unicode_ci
   = LOWER(TRIM(p.cargo)) COLLATE utf8mb4_unicode_ci
JOIN `areas_empresa` a
  ON LOWER(TRIM(CONVERT(a.nombre_area USING utf8mb4))) COLLATE utf8mb4_unicode_ci
   = LOWER(TRIM(p.area)) COLLATE utf8mb4_unicode_ci
JOIN `proyectos` pr
  ON LOWER(TRIM(CONVERT(pr.nombre_proyecto USING utf8mb4))) COLLATE utf8mb4_unicode_ci
   = LOWER(TRIM(m.proyecto)) COLLATE utf8mb4_unicode_ci
JOIN `tipos_horario` h
  ON LOWER(TRIM(CONVERT(h.nombre USING utf8mb4))) COLLATE utf8mb4_unicode_ci
   = LOWER(TRIM(p.horario)) COLLATE utf8mb4_unicode_ci
LEFT JOIN `_seed_project_leads` pl
  ON LOWER(TRIM(CONVERT(pl.proyecto USING utf8mb4))) COLLATE utf8mb4_unicode_ci
   = LOWER(TRIM(m.proyecto)) COLLATE utf8mb4_unicode_ci
LEFT JOIN `usuarios` jefe
  ON CONVERT(jefe.dni USING utf8mb4) COLLATE utf8mb4_unicode_ci
   = pl.dni_jefe COLLATE utf8mb4_unicode_ci
CROSS JOIN (
  SELECT u2.id_usuario
  FROM `usuarios` u2
  JOIN `roles` r2 ON r2.id_rol = u2.id_rol
   AND CONVERT(r2.nombre_rol USING utf8mb4) COLLATE utf8mb4_unicode_ci = 'Gerente_General'
  ORDER BY u2.id_usuario LIMIT 1
) ger;

INSERT INTO `usuarios_cargos` (`id_usuario`, `id_cargo`, `estado_cargo`)
SELECT DISTINCT e.id_usuario, e.id_cargo, 'Activo'
FROM `_seed_equipo` e
WHERE NOT EXISTS (
  SELECT 1 FROM `usuarios_cargos` uc
  WHERE uc.id_usuario = e.id_usuario AND uc.id_cargo = e.id_cargo
);

INSERT INTO `usuarios_areas` (`id_usuario`, `id_area`, `es_principal`)
SELECT DISTINCT e.id_usuario, e.id_area, 1
FROM `_seed_equipo` e
WHERE NOT EXISTS (
  SELECT 1 FROM `usuarios_areas` ua
  WHERE ua.id_usuario = e.id_usuario AND ua.id_area = e.id_area
);

INSERT INTO `usuarios_horarios` (`id_usuario`, `id_tipo_horario`, `fecha_inicio`, `fecha_fin`, `activo`)
SELECT DISTINCT e.id_usuario, e.id_tipo_horario, '2026-10-12', NULL, 1
FROM `_seed_equipo` e
WHERE NOT EXISTS (
  SELECT 1 FROM `usuarios_horarios` uh
  WHERE uh.id_usuario = e.id_usuario AND uh.id_tipo_horario = e.id_tipo_horario AND uh.activo = 1
);

INSERT INTO `asignaciones_proyecto` (`id_proyecto`, `id_usuario`, `es_responsable`)
SELECT e.id_proyecto, e.id_usuario, e.es_responsable
FROM `_seed_equipo` e
WHERE NOT EXISTS (
  SELECT 1 FROM `asignaciones_proyecto` ap
  WHERE ap.id_proyecto = e.id_proyecto AND ap.id_usuario = e.id_usuario
);

DELETE ap
FROM `asignaciones_proyecto` ap
JOIN `usuarios` u ON u.id_usuario = ap.id_usuario
JOIN `roles` r ON r.id_rol = u.id_rol AND r.nombre_rol = 'Jefe_Proyectos'
JOIN `proyectos` p ON p.id_proyecto = ap.id_proyecto
JOIN `_seed_project_leads` pl
  ON LOWER(TRIM(CONVERT(pl.proyecto USING utf8mb4))) COLLATE utf8mb4_unicode_ci
   = LOWER(TRIM(CONVERT(p.nombre_proyecto USING utf8mb4))) COLLATE utf8mb4_unicode_ci
WHERE CONVERT(u.dni USING utf8mb4) COLLATE utf8mb4_unicode_ci
   <> pl.dni_jefe COLLATE utf8mb4_unicode_ci;

INSERT INTO `asignaciones_proyecto` (`id_proyecto`, `id_usuario`, `es_responsable`)
SELECT p.id_proyecto, u.id_usuario, 0
FROM `_seed_project_leads` pl
JOIN `usuarios` u
  ON CONVERT(u.dni USING utf8mb4) COLLATE utf8mb4_unicode_ci
   = pl.dni_jefe COLLATE utf8mb4_unicode_ci
JOIN `proyectos` p
  ON LOWER(TRIM(CONVERT(p.nombre_proyecto USING utf8mb4))) COLLATE utf8mb4_unicode_ci
   = LOWER(TRIM(pl.proyecto)) COLLATE utf8mb4_unicode_ci
WHERE NOT EXISTS (
  SELECT 1 FROM `asignaciones_proyecto` ap
  WHERE ap.id_proyecto = p.id_proyecto AND ap.id_usuario = u.id_usuario
);

UPDATE `asignaciones_proyecto` ap
JOIN `usuarios` u ON u.id_usuario = ap.id_usuario
JOIN `roles` r ON r.id_rol = u.id_rol AND r.nombre_rol = 'Jefe_Proyectos'
SET ap.es_responsable = 0;

INSERT INTO `asignaciones_proyecto` (`id_proyecto`, `id_usuario`, `es_responsable`)
SELECT central.id_proyecto, u.id_usuario, 0
FROM `usuarios` u
JOIN `roles` r ON r.id_rol = u.id_rol AND r.nombre_rol IN ('Admin', 'Gerente_General')
JOIN `proyectos` central ON central.id_proyecto = 1
WHERE u.estado = 'Activo'
  AND NOT EXISTS (
    SELECT 1 FROM `asignaciones_proyecto` ap
    WHERE ap.id_proyecto = central.id_proyecto AND ap.id_usuario = u.id_usuario
  );

UPDATE `asignaciones_proyecto` ap
JOIN `usuarios` u ON u.id_usuario = ap.id_usuario
JOIN `roles` r ON r.id_rol = u.id_rol AND r.nombre_rol IN ('Admin', 'Gerente_General')
SET ap.es_responsable = 0
WHERE ap.id_proyecto = 1;

DELETE ap
FROM `asignaciones_proyecto` ap
JOIN `usuarios` u ON u.id_usuario = ap.id_usuario
JOIN `roles` r ON r.id_rol = u.id_rol AND r.nombre_rol IN ('Admin', 'Gerente_General')
WHERE ap.id_proyecto <> 1;

-- ---------------------------------------------------------------------------
-- Fase C: algunos colaboradores con 2 areas y/o 2 cargos y un historial de
-- cambios mas alto segun su profesion/cargo (trazabilidad). Se resuelven los
-- ids por NOMBRE (no hardcodeados) para que sea portable entre bases.
-- ---------------------------------------------------------------------------
CREATE TEMPORARY TABLE `_seed_extra_asig` (
  `dni` CHAR(8) NOT NULL,
  `area_adicional` VARCHAR(100) NULL,
  `cargo_adicional` VARCHAR(100) NULL,
  `cargo_adicional_estado` ENUM('Activo','Inactivo') NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO `_seed_extra_asig` (`dni`, `area_adicional`, `cargo_adicional`, `cargo_adicional_estado`)
VALUES
  ('88888801', 'Área Técnica', 'Ingeniero', 'Inactivo'),
  ('44444404', 'Elaboración de Expedientes', 'Ingeniero', 'Activo'),
  ('44444402', 'Área Técnica', NULL, NULL),
  ('66666602', 'Área Técnica', NULL, NULL),
  ('55555501', 'Gerencia Administrativa', NULL, NULL),
  ('33333301', 'Área Técnica', 'Obrero', 'Inactivo'),
  ('44444407', NULL, 'Arquitecto', 'Activo');

-- Segunda area (no principal) para probar usuarios con 2 areas.
INSERT INTO `usuarios_areas` (`id_usuario`, `id_area`, `es_principal`)
SELECT u.id_usuario, a.id_area, 0
FROM `_seed_extra_asig` x
JOIN `usuarios` u
  ON CONVERT(u.dni USING utf8mb4) COLLATE utf8mb4_unicode_ci = x.dni COLLATE utf8mb4_unicode_ci
JOIN `areas_empresa` a
  ON LOWER(TRIM(CONVERT(a.nombre_area USING utf8mb4))) COLLATE utf8mb4_unicode_ci
   = LOWER(TRIM(x.area_adicional)) COLLATE utf8mb4_unicode_ci
WHERE x.area_adicional IS NOT NULL
  AND NOT EXISTS (
    SELECT 1 FROM `usuarios_areas` ua
    WHERE ua.id_usuario = u.id_usuario AND ua.id_area = a.id_area
  );

-- Segundo cargo (activo o inactivo) para probar 2 cargos y filtrado por estado.
INSERT INTO `usuarios_cargos` (`id_usuario`, `id_cargo`, `estado_cargo`)
SELECT u.id_usuario, c.id_cargo, x.cargo_adicional_estado
FROM `_seed_extra_asig` x
JOIN `usuarios` u
  ON CONVERT(u.dni USING utf8mb4) COLLATE utf8mb4_unicode_ci = x.dni COLLATE utf8mb4_unicode_ci
JOIN `cargos` c
  ON LOWER(TRIM(CONVERT(c.nombre_cargo USING utf8mb4))) COLLATE utf8mb4_unicode_ci
   = LOWER(TRIM(x.cargo_adicional)) COLLATE utf8mb4_unicode_ci
WHERE x.cargo_adicional IS NOT NULL
  AND NOT EXISTS (
    SELECT 1 FROM `usuarios_cargos` uc
    WHERE uc.id_usuario = u.id_usuario AND uc.id_cargo = c.id_cargo
  );

-- Driver del historial de asignaciones (Area/Cargo/Proyecto/Rol).
CREATE TEMPORARY TABLE `_seed_historial` (
  `id` INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  `dni` CHAR(8) NOT NULL,
  `tipo_asignacion` ENUM('Area','Cargo','Proyecto','Rol') NOT NULL,
  `accion` ENUM('Asignado','Liberado','Reasignado') NOT NULL,
  `ref_anterior` VARCHAR(150) NULL,
  `ref_nueva` VARCHAR(150) NULL,
  `actor_dni` CHAR(8) NOT NULL,
  `fecha_evento` DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO `_seed_historial`
  (`dni`, `tipo_asignacion`, `accion`, `ref_anterior`, `ref_nueva`, `actor_dni`, `fecha_evento`)
VALUES
  -- Rol: ascensos coherentes con el cargo actual.
  ('88888801','Rol','Reasignado','Empleado','Jefe_Proyectos','99999901','2026-08-15 09:00:00'),
  ('88888802','Rol','Reasignado','Supervisor_Campo','Jefe_Proyectos','99999901','2026-09-01 09:00:00'),
  ('77777701','Rol','Reasignado','Empleado','Residente_Obra','88888801','2026-07-01 09:00:00'),
  ('77777702','Rol','Reasignado','Empleado','Residente_Obra','88888802','2026-07-05 09:00:00'),
  ('99999901','Rol','Reasignado','Jefe_Proyectos','Gerente_General','99999902','2026-06-01 09:00:00'),
  ('33333301','Rol','Asignado',NULL,'Practicante','88888801','2026-03-01 09:00:00'),
  -- Cargo: cambios que dejan el cargo anterior inactivo o suman uno activo.
  ('88888801','Cargo','Reasignado','Ingeniero','Jefe de Proyectos','99999901','2026-08-15 09:10:00'),
  ('33333301','Cargo','Reasignado','Obrero','Practicante de Ingeniería','88888801','2026-03-01 09:10:00'),
  ('44444404','Cargo','Asignado',NULL,'Ingeniero','88888802','2026-11-02 10:00:00'),
  ('44444407','Cargo','Asignado',NULL,'Arquitecto','88888801','2026-11-15 10:00:00'),
  -- Area: segunda area (no principal) asignada.
  ('88888801','Area','Asignado',NULL,'Área Técnica','99999901','2026-11-01 10:00:00'),
  ('44444404','Area','Asignado',NULL,'Elaboración de Expedientes','88888802','2026-11-02 10:00:00'),
  ('66666602','Area','Asignado',NULL,'Área Técnica','88888802','2026-11-01 10:00:00'),
  ('55555501','Area','Reasignado','Gerencia Administrativa','Área Administrativa y Financiera','99999901','2026-10-15 10:00:00'),
  -- Proyecto: asignaciones coherentes con _seed_assign_map (multi-proyecto / sede).
  ('88888801','Proyecto','Asignado',NULL,'Proyecto de agua potable - Puno','99999901','2026-10-12 08:00:00'),
  ('88888801','Proyecto','Asignado',NULL,'Infraestructura educativa - Ilave','99999901','2026-10-20 08:00:00'),
  ('88888801','Proyecto','Asignado',NULL,'Rehabilitacion vecinal - Huancane','99999901','2026-11-05 08:00:00'),
  ('88888802','Proyecto','Liberado','Proyecto de agua potable - Puno',NULL,'99999901','2026-09-01 08:00:00'),
  ('88888802','Proyecto','Asignado',NULL,'Mejoramiento vial - Juliaca','99999901','2026-09-01 08:10:00'),
  ('44444402','Proyecto','Asignado',NULL,'Sede Central AIA - Puno','88888801','2026-11-10 08:00:00'),
  ('44444404','Proyecto','Asignado',NULL,'Infraestructura educativa - Ilave','88888802','2026-11-02 08:00:00'),
  ('44444401','Proyecto','Asignado',NULL,'Infraestructura educativa - Ilave','88888801','2026-11-03 08:00:00'),
  ('66666602','Proyecto','Asignado',NULL,'Rehabilitacion vecinal - Huancane','88888802','2026-11-06 08:00:00'),
  ('33333301','Proyecto','Asignado',NULL,'Infraestructura educativa - Ilave','88888801','2026-11-04 08:00:00'),
  ('44444407','Proyecto','Asignado',NULL,'Rehabilitacion vecinal - Huancane','88888801','2026-11-08 08:00:00'),
  ('99999901','Proyecto','Asignado',NULL,'Sede Central AIA - Puno','99999902','2026-06-01 08:00:00');

INSERT INTO `historial_asignaciones_personal`
  (`id_usuario`, `usuario_nombre`, `tipo_asignacion`, `accion`,
   `id_referencia_anterior`, `referencia_anterior_nombre`,
   `id_referencia_nueva`, `referencia_nueva_nombre`,
   `id_actor`, `actor_nombre`, `fecha_evento`)
SELECT u.id_usuario, CONCAT_WS(' ', u.nombres, u.apellidos), h.tipo_asignacion, h.accion,
       pa.id_proyecto, h.ref_anterior, pn.id_proyecto, h.ref_nueva,
       au.id_usuario, CONCAT_WS(' ', au.nombres, au.apellidos), h.fecha_evento
FROM `_seed_historial` h
JOIN `usuarios` u ON CONVERT(u.dni USING utf8mb4) COLLATE utf8mb4_unicode_ci = h.dni COLLATE utf8mb4_unicode_ci
JOIN `usuarios` au ON CONVERT(au.dni USING utf8mb4) COLLATE utf8mb4_unicode_ci = h.actor_dni COLLATE utf8mb4_unicode_ci
LEFT JOIN `proyectos` pa
  ON LOWER(TRIM(CONVERT(pa.nombre_proyecto USING utf8mb4))) COLLATE utf8mb4_unicode_ci
   = LOWER(TRIM(h.ref_anterior)) COLLATE utf8mb4_unicode_ci
LEFT JOIN `proyectos` pn
  ON LOWER(TRIM(CONVERT(pn.nombre_proyecto USING utf8mb4))) COLLATE utf8mb4_unicode_ci
   = LOWER(TRIM(h.ref_nueva)) COLLATE utf8mb4_unicode_ci
WHERE h.tipo_asignacion = 'Proyecto';

INSERT INTO `historial_asignaciones_personal`
  (`id_usuario`, `usuario_nombre`, `tipo_asignacion`, `accion`,
   `id_referencia_anterior`, `referencia_anterior_nombre`,
   `id_referencia_nueva`, `referencia_nueva_nombre`,
   `id_actor`, `actor_nombre`, `fecha_evento`)
SELECT u.id_usuario, CONCAT_WS(' ', u.nombres, u.apellidos), h.tipo_asignacion, h.accion,
       ca.id_cargo, h.ref_anterior, cn.id_cargo, h.ref_nueva,
       au.id_usuario, CONCAT_WS(' ', au.nombres, au.apellidos), h.fecha_evento
FROM `_seed_historial` h
JOIN `usuarios` u ON CONVERT(u.dni USING utf8mb4) COLLATE utf8mb4_unicode_ci = h.dni COLLATE utf8mb4_unicode_ci
JOIN `usuarios` au ON CONVERT(au.dni USING utf8mb4) COLLATE utf8mb4_unicode_ci = h.actor_dni COLLATE utf8mb4_unicode_ci
LEFT JOIN `cargos` ca
  ON LOWER(TRIM(CONVERT(ca.nombre_cargo USING utf8mb4))) COLLATE utf8mb4_unicode_ci
   = LOWER(TRIM(h.ref_anterior)) COLLATE utf8mb4_unicode_ci
LEFT JOIN `cargos` cn
  ON LOWER(TRIM(CONVERT(cn.nombre_cargo USING utf8mb4))) COLLATE utf8mb4_unicode_ci
   = LOWER(TRIM(h.ref_nueva)) COLLATE utf8mb4_unicode_ci
WHERE h.tipo_asignacion = 'Cargo';

INSERT INTO `historial_asignaciones_personal`
  (`id_usuario`, `usuario_nombre`, `tipo_asignacion`, `accion`,
   `id_referencia_anterior`, `referencia_anterior_nombre`,
   `id_referencia_nueva`, `referencia_nueva_nombre`,
   `id_actor`, `actor_nombre`, `fecha_evento`)
SELECT u.id_usuario, CONCAT_WS(' ', u.nombres, u.apellidos), h.tipo_asignacion, h.accion,
       aa.id_area, h.ref_anterior, an.id_area, h.ref_nueva,
       au.id_usuario, CONCAT_WS(' ', au.nombres, au.apellidos), h.fecha_evento
FROM `_seed_historial` h
JOIN `usuarios` u ON CONVERT(u.dni USING utf8mb4) COLLATE utf8mb4_unicode_ci = h.dni COLLATE utf8mb4_unicode_ci
JOIN `usuarios` au ON CONVERT(au.dni USING utf8mb4) COLLATE utf8mb4_unicode_ci = h.actor_dni COLLATE utf8mb4_unicode_ci
LEFT JOIN `areas_empresa` aa
  ON LOWER(TRIM(CONVERT(aa.nombre_area USING utf8mb4))) COLLATE utf8mb4_unicode_ci
   = LOWER(TRIM(h.ref_anterior)) COLLATE utf8mb4_unicode_ci
LEFT JOIN `areas_empresa` an
  ON LOWER(TRIM(CONVERT(an.nombre_area USING utf8mb4))) COLLATE utf8mb4_unicode_ci
   = LOWER(TRIM(h.ref_nueva)) COLLATE utf8mb4_unicode_ci
WHERE h.tipo_asignacion = 'Area';

INSERT INTO `historial_asignaciones_personal`
  (`id_usuario`, `usuario_nombre`, `tipo_asignacion`, `accion`,
   `id_referencia_anterior`, `referencia_anterior_nombre`,
   `id_referencia_nueva`, `referencia_nueva_nombre`,
   `id_actor`, `actor_nombre`, `fecha_evento`)
SELECT u.id_usuario, CONCAT_WS(' ', u.nombres, u.apellidos), h.tipo_asignacion, h.accion,
       ra.id_rol, h.ref_anterior, rn.id_rol, h.ref_nueva,
       au.id_usuario, CONCAT_WS(' ', au.nombres, au.apellidos), h.fecha_evento
FROM `_seed_historial` h
JOIN `usuarios` u ON CONVERT(u.dni USING utf8mb4) COLLATE utf8mb4_unicode_ci = h.dni COLLATE utf8mb4_unicode_ci
JOIN `usuarios` au ON CONVERT(au.dni USING utf8mb4) COLLATE utf8mb4_unicode_ci = h.actor_dni COLLATE utf8mb4_unicode_ci
LEFT JOIN `roles` ra
  ON CONVERT(ra.nombre_rol USING utf8mb4) COLLATE utf8mb4_unicode_ci = h.ref_anterior COLLATE utf8mb4_unicode_ci
LEFT JOIN `roles` rn
  ON CONVERT(rn.nombre_rol USING utf8mb4) COLLATE utf8mb4_unicode_ci = h.ref_nueva COLLATE utf8mb4_unicode_ci
WHERE h.tipo_asignacion = 'Rol';

CREATE TEMPORARY TABLE `_seed_dias` (`fecha` DATE NOT NULL PRIMARY KEY) ENGINE=InnoDB;
INSERT INTO `_seed_dias` (`fecha`)
SELECT DATE_ADD('2026-10-12', INTERVAL numeros.n DAY)
FROM (
  SELECT 0 AS n UNION ALL SELECT 1 UNION ALL SELECT 2 UNION ALL SELECT 3 UNION ALL SELECT 4
  UNION ALL SELECT 5 UNION ALL SELECT 6 UNION ALL SELECT 7 UNION ALL SELECT 8 UNION ALL SELECT 9
  UNION ALL SELECT 10 UNION ALL SELECT 11 UNION ALL SELECT 12 UNION ALL SELECT 13 UNION ALL SELECT 14
  UNION ALL SELECT 15 UNION ALL SELECT 16 UNION ALL SELECT 17 UNION ALL SELECT 18 UNION ALL SELECT 19
  UNION ALL SELECT 20 UNION ALL SELECT 21 UNION ALL SELECT 22 UNION ALL SELECT 23 UNION ALL SELECT 24
  UNION ALL SELECT 25 UNION ALL SELECT 26 UNION ALL SELECT 27 UNION ALL SELECT 28 UNION ALL SELECT 29
  UNION ALL SELECT 30 UNION ALL SELECT 31 UNION ALL SELECT 32 UNION ALL SELECT 33 UNION ALL SELECT 34
  UNION ALL SELECT 35 UNION ALL SELECT 36 UNION ALL SELECT 37 UNION ALL SELECT 38 UNION ALL SELECT 39
  UNION ALL SELECT 40 UNION ALL SELECT 41 UNION ALL SELECT 42 UNION ALL SELECT 43 UNION ALL SELECT 44
  UNION ALL SELECT 45 UNION ALL SELECT 46 UNION ALL SELECT 47 UNION ALL SELECT 48 UNION ALL SELECT 49
  UNION ALL SELECT 50 UNION ALL SELECT 51 UNION ALL SELECT 52 UNION ALL SELECT 53
) AS numeros;

INSERT INTO `asistencias`
  (`id_usuario`, `id_proyecto`, `id_tipo_horario`, `fecha`, `hora_entrada`, `hora_salida`,
   `latitud_entrada`, `longitud_entrada`, `latitud_salida`, `longitud_salida`,
   `observaciones`, `estado_asistencia`)
SELECT e.id_usuario, e.id_proyecto, e.id_tipo_horario, d.fecha,
       CASE
         WHEN DAYOFWEEK(d.fecha) BETWEEN 2 AND 6
          AND MOD(DAYOFYEAR(d.fecha) + CAST(RIGHT(e.dni, 2) AS UNSIGNED), 23) = 0 THEN '00:00:00'
         WHEN DAYOFWEEK(d.fecha) BETWEEN 2 AND 6
          AND MOD(DAYOFYEAR(d.fecha) + CAST(RIGHT(e.dni, 2) AS UNSIGNED), 31) = 0 THEN '00:00:00'
         WHEN MOD(DAYOFYEAR(d.fecha) + CAST(RIGHT(e.dni, 2) AS UNSIGNED), 9) = 0 THEN '08:23:00'
         ELSE '07:55:00'
       END,
       CASE
         WHEN DAYOFWEEK(d.fecha) BETWEEN 2 AND 6
          AND MOD(DAYOFYEAR(d.fecha) + CAST(RIGHT(e.dni, 2) AS UNSIGNED), 23) = 0 THEN NULL
         WHEN DAYOFWEEK(d.fecha) BETWEEN 2 AND 6
          AND MOD(DAYOFYEAR(d.fecha) + CAST(RIGHT(e.dni, 2) AS UNSIGNED), 31) = 0 THEN NULL
         WHEN DAYOFWEEK(d.fecha) IN (1, 7) THEN '13:00:00'
         ELSE '17:02:00'
       END,
       e.latitud_centro, e.longitud_centro, e.latitud_centro, e.longitud_centro,
       CASE
         WHEN DAYOFWEEK(d.fecha) BETWEEN 2 AND 6
          AND MOD(DAYOFYEAR(d.fecha) + CAST(RIGHT(e.dni, 2) AS UNSIGNED), 23) = 0 THEN 'Inasistencia registrada para gestion de justificacion'
         WHEN DAYOFWEEK(d.fecha) BETWEEN 2 AND 6
          AND MOD(DAYOFYEAR(d.fecha) + CAST(RIGHT(e.dni, 2) AS UNSIGNED), 31) = 0 THEN 'Permiso autorizado por coordinacion'
         WHEN MOD(DAYOFYEAR(d.fecha) + CAST(RIGHT(e.dni, 2) AS UNSIGNED), 9) = 0 THEN 'Ingreso con tardanza; se completo la jornada'
         WHEN DAYOFWEEK(d.fecha) IN (1, 7) THEN 'Actividad extraordinaria coordinada con la residencia'
         ELSE 'Jornada regular de obra u oficina'
       END,
       CASE
         WHEN DAYOFWEEK(d.fecha) BETWEEN 2 AND 6
          AND MOD(DAYOFYEAR(d.fecha) + CAST(RIGHT(e.dni, 2) AS UNSIGNED), 23) = 0 THEN 'Falta'
         WHEN DAYOFWEEK(d.fecha) BETWEEN 2 AND 6
          AND MOD(DAYOFYEAR(d.fecha) + CAST(RIGHT(e.dni, 2) AS UNSIGNED), 31) = 0 THEN 'Permiso'
         WHEN MOD(DAYOFYEAR(d.fecha) + CAST(RIGHT(e.dni, 2) AS UNSIGNED), 9) = 0 THEN 'Tardanza'
         ELSE 'Puntual'
       END
FROM `_seed_equipo` e
CROSS JOIN `_seed_dias` d
WHERE (
    (DAYOFWEEK(d.fecha) BETWEEN 2 AND 6
     AND MOD(DAYOFYEAR(d.fecha) + e.id_usuario, 47) <> 0)
 OR (DAYOFWEEK(d.fecha) IN (1, 7)
     AND MOD(DAYOFYEAR(d.fecha) + CAST(RIGHT(e.dni, 2) AS UNSIGNED), 15) = 0)
)
-- Frecuencia por proyecto: el principal (act_freq=1) marca todos los dias habiles;
-- los secundarios solo cada act_freq dias, para que la mayoria de dias se reporte
-- a un proyecto y ocasionalmente a 2 o 3.
AND MOD(DAYOFYEAR(d.fecha) + e.act_offset, e.act_freq) = 0
AND NOT EXISTS (
  SELECT 1 FROM `asistencias` a
  WHERE a.id_usuario = e.id_usuario AND a.id_proyecto = e.id_proyecto AND a.fecha = d.fecha
);

INSERT INTO `justificaciones_asistencia`
  (`id_asistencia`, `id_usuario`, `motivo`, `evidencia_ruta`, `estado_aprobacion`,
   `fecha_solicitud`, `revisado_por`, `comentario_admin`)
SELECT a.id_asistencia, a.id_usuario,
       CASE MOD(DAYOFYEAR(a.fecha) + CAST(RIGHT(e.dni, 2) AS UNSIGNED), 3)
         WHEN 0 THEN 'El colaborador informa un problema de salud y solicita presentar sustento.'
         WHEN 1 THEN 'Se adjunta constancia por atencion medica durante la jornada.'
         ELSE 'El colaborador reporta una emergencia familiar y solicita revision.'
       END,
       NULL,
       CASE MOD(DAYOFYEAR(a.fecha) + CAST(RIGHT(e.dni, 2) AS UNSIGNED), 3)
         WHEN 0 THEN 'Pendiente'
         WHEN 1 THEN 'Aprobado'
         ELSE 'Rechazado'
       END,
       CONCAT(DATE_ADD(a.fecha, INTERVAL 1 DAY), ' 09:00:00'),
       CASE WHEN MOD(DAYOFYEAR(a.fecha) + CAST(RIGHT(e.dni, 2) AS UNSIGNED), 3) = 0
         THEN NULL ELSE e.id_revisor END,
       CASE MOD(DAYOFYEAR(a.fecha) + CAST(RIGHT(e.dni, 2) AS UNSIGNED), 3)
         WHEN 0 THEN NULL
         WHEN 1 THEN 'Sustento verificado por la jefatura del proyecto.'
         ELSE 'No se presento evidencia suficiente dentro del plazo.'
       END
FROM `asistencias` a
JOIN `_seed_equipo` e ON e.id_usuario = a.id_usuario AND e.id_proyecto = a.id_proyecto
WHERE a.estado_asistencia = 'Falta'
  AND NOT EXISTS (
    SELECT 1 FROM `justificaciones_asistencia` j
    WHERE j.id_asistencia = a.id_asistencia AND j.id_usuario = a.id_usuario
  );

UPDATE `asistencias` a
JOIN `justificaciones_asistencia` j ON j.id_asistencia = a.id_asistencia
JOIN `_seed_equipo` e ON e.id_usuario = a.id_usuario AND e.id_proyecto = a.id_proyecto
SET a.estado_asistencia = 'Justificada'
WHERE a.estado_asistencia = 'Falta' AND j.estado_aprobacion = 'Aprobado';

INSERT INTO `informes`
  (`id_asistencia`, `id_usuario`, `tipo_informe`, `id_proyecto`, `fecha_informe`,
   `titulo_informe`, `contenido_html`, `version_actual`, `id_revisor_actual`, `id_area`,
   `fecha_envio`, `fecha_ultima_revision`, `fecha_aprobacion`, `observaciones_abiertas`,
   `hash_contenido`, `origen_informe`, `generado_sin_asistencia`, `estado_informe`, `fecha_creacion`)
SELECT s.id_asistencia, s.id_usuario, 'Diario', s.id_proyecto, s.fecha,
       s.titulo_informe,
       s.contenido_html,
       1,
       CASE WHEN s.estado = 'Borrador' THEN NULL ELSE s.id_revisor END,
       s.id_area,
       CASE WHEN s.estado = 'Borrador' THEN NULL ELSE CONCAT(s.fecha, ' 17:20:00') END,
       CASE WHEN s.estado = 'Aprobado'
            THEN CONCAT(DATE_ADD(s.fecha, INTERVAL 1 DAY), ' 10:15:00') ELSE NULL END,
       CASE WHEN s.estado = 'Aprobado'
            THEN CONCAT(DATE_ADD(s.fecha, INTERVAL 1 DAY), ' 16:30:00') ELSE NULL END,
       0,
       SHA2(CONCAT(s.nombre_proyecto, '|', s.cargo, '|', DATE_FORMAT(s.fecha, '%Y-%m-%d')), 256),
       'Normal', 0,
       s.estado,
       CONCAT(s.fecha, ' 17:30:00')
FROM (
  SELECT a.id_asistencia, e.id_usuario, e.id_proyecto, d.fecha,
         e.id_revisor, e.id_area, e.nombre_proyecto, e.cargo,
         CONCAT('Informe diario - ', e.nombre_proyecto, ' - ', DATE_FORMAT(d.fecha, '%d/%m/%Y')) AS titulo_informe,
         CONCAT(
           '<h2>Parte diario de obra</h2><p><strong>Proyecto:</strong> ', e.nombre_proyecto,
           '</p><p><strong>Responsable:</strong> ', e.cargo, ' - ', e.nombre_area,
           '</p><p><strong>Actividades de la jornada:</strong></p><p>',
           CASE e.rol
             WHEN 'Gerente_General' THEN 'Se reviso el avance fisico, las valorizaciones y los compromisos de plazo con la jefatura del proyecto.'
             WHEN 'Jefe_Proyectos' THEN 'Se coordinaron los frentes de trabajo, el abastecimiento y las restricciones del cronograma.'
             WHEN 'Residente_Obra' THEN 'Se verificaron metrados, calidad de ejecucion, materiales recibidos y registro del cuaderno de obra.'
             WHEN 'Supervisor_Campo' THEN 'Se inspeccionaron las tareas del frente, el uso de EPP y el cierre de observaciones de seguridad.'
             WHEN 'Administrador_Oficina' THEN 'Se actualizaron documentos de soporte, requerimientos de compra y control de pagos del periodo.'
             WHEN 'Practicante' THEN 'Se apoyo el levantamiento de informacion y la organizacion de evidencias bajo supervision del responsable.'
             ELSE 'Se ejecutaron las actividades programadas y se registraron metrados y recursos utilizados para el control del avance.'
           END,
           '</p><p><em>Detalle de actividades registrado en el cuerpo del informe diario; consolidado en el informe semanal de la semana.</em></p>'
         ) AS contenido_html,
         -- El estado del diario sigue al de su informe semanal (cascada).
         CASE
           WHEN DATE_ADD(d.fecha, INTERVAL (6 - WEEKDAY(d.fecha)) DAY) >= '2026-12-06' THEN
             CASE WHEN d.fecha >= '2026-12-03' THEN 'Borrador' ELSE 'Enviado' END
           WHEN DATE_ADD(d.fecha, INTERVAL (6 - WEEKDAY(d.fecha)) DAY) = '2026-11-29' THEN
             CASE
               WHEN e.dni IN ('77777701', '77777702', '77777703') THEN 'Enviado'
               WHEN MOD(DAYOFYEAR(DATE_ADD(d.fecha, INTERVAL (6 - WEEKDAY(d.fecha)) DAY)) + e.id_usuario, 4) IN (0, 1) THEN 'Enviado'
               ELSE 'Aprobado'
             END
           ELSE 'Aprobado'
         END AS estado
  FROM `_seed_equipo` e
  CROSS JOIN `_seed_dias` d
  JOIN `asistencias` a ON a.id_usuario = e.id_usuario AND a.id_proyecto = e.id_proyecto AND a.fecha = d.fecha
  WHERE a.estado_asistencia NOT IN ('Falta', 'Permiso')
    AND NOT EXISTS (
      SELECT 1 FROM `justificaciones_asistencia` j
      WHERE j.id_asistencia = a.id_asistencia
    )
    AND NOT EXISTS (
      SELECT 1 FROM `informes` i
      WHERE i.id_usuario = e.id_usuario AND i.id_proyecto = e.id_proyecto
        AND i.tipo_informe = 'Diario' AND i.fecha_informe = d.fecha
    )
) AS s;

INSERT INTO `informes`
  (`id_asistencia`, `id_usuario`, `tipo_informe`, `id_proyecto`, `fecha_informe`,
   `titulo_informe`, `contenido_html`, `version_actual`, `id_revisor_actual`, `id_area`,
   `fecha_envio`, `fecha_ultima_revision`, `observaciones_abiertas`, `hash_contenido`,
   `origen_informe`, `generado_sin_asistencia`, `motivo_generacion`,
   `id_usuario_generador`, `fecha_generacion`, `estado_informe`, `fecha_creacion`)
SELECT NULL, s.id_usuario, 'Diario', s.id_proyecto, s.fecha,
       s.titulo_informe,
       s.contenido_html,
       1,
       CASE WHEN s.estado = 'Borrador' THEN NULL ELSE s.id_revisor END,
       s.id_area,
       CASE WHEN s.estado = 'Borrador' THEN NULL ELSE CONCAT(s.fecha, ' 17:30:00') END,
       CASE WHEN s.estado = 'Aprobado'
            THEN CONCAT(DATE_ADD(s.fecha, INTERVAL 1 DAY), ' 10:00:00') ELSE NULL END,
       0, s.hash_contenido,
       'Sin Asistencia', 1, 'Actividad informada; pendiente contrastar con el cuaderno y el parte del frente.',
       s.id_usuario, CONCAT(s.fecha, ' 17:30:00'),
       s.estado,
       CONCAT(s.fecha, ' 17:30:00')
FROM (
  SELECT e.id_usuario, e.id_proyecto, d.fecha, e.id_revisor, e.id_area,
         CONCAT('Informe diario sin marcacion - ', e.nombre_proyecto, ' - ', DATE_FORMAT(d.fecha, '%d/%m/%Y')) AS titulo_informe,
         CONCAT(
           '<h2>Registro de actividad sin marcacion</h2><p><strong>Proyecto:</strong> ', e.nombre_proyecto,
           '</p><p><strong>Responsable:</strong> ', e.cargo, ' - ', e.nombre_area,
           '</p><p>El responsable informo la actividad ejecutada y solicito validar la omision de marcacion con la jefatura del proyecto.</p>'
         ) AS contenido_html,
         SHA2(CONCAT(e.nombre_proyecto, '|sin-marcacion|', DATE_FORMAT(d.fecha, '%Y-%m-%d')), 256) AS hash_contenido,
         -- El estado del diario sigue al de su informe semanal (cascada).
         CASE
           WHEN DATE_ADD(d.fecha, INTERVAL (6 - WEEKDAY(d.fecha)) DAY) >= '2026-12-06' THEN
             CASE WHEN d.fecha >= '2026-12-03' THEN 'Borrador' ELSE 'Enviado' END
           WHEN DATE_ADD(d.fecha, INTERVAL (6 - WEEKDAY(d.fecha)) DAY) = '2026-11-29' THEN
             CASE
               WHEN e.dni IN ('77777701', '77777702', '77777703') THEN 'Enviado'
               WHEN MOD(DAYOFYEAR(DATE_ADD(d.fecha, INTERVAL (6 - WEEKDAY(d.fecha)) DAY)) + e.id_usuario, 4) IN (0, 1) THEN 'Enviado'
               ELSE 'Aprobado'
             END
           ELSE 'Aprobado'
         END AS estado
  FROM `_seed_equipo` e
  CROSS JOIN `_seed_dias` d
  WHERE e.es_secundario = 0
    AND DAYOFWEEK(d.fecha) BETWEEN 2 AND 6
    AND MOD(DAYOFYEAR(d.fecha) + e.id_usuario, 47) = 0
    AND MOD(DAYOFYEAR(d.fecha) + CAST(RIGHT(e.dni, 2) AS UNSIGNED), 23) <> 0
    AND MOD(DAYOFYEAR(d.fecha) + CAST(RIGHT(e.dni, 2) AS UNSIGNED), 31) <> 0
    AND NOT EXISTS (
      SELECT 1 FROM `informes` i
      WHERE i.id_usuario = e.id_usuario AND i.id_proyecto = e.id_proyecto
        AND i.tipo_informe = 'Diario' AND i.fecha_informe = d.fecha
    )
) AS s;

-- Actividades del informe diario. Es lo que DIFERENCIA al diario (registra actividades
-- concretas de la jornada en informe_detalles) del semanal (introduccion, objetivos,
-- cuerpo = diarios de la semana, conclusiones, recomendaciones y lecciones).
CREATE TEMPORARY TABLE `_seed_act_num` (`n` TINYINT UNSIGNED NOT NULL PRIMARY KEY) ENGINE=InnoDB;
INSERT INTO `_seed_act_num` (`n`) VALUES (1), (2), (3);

INSERT INTO `informe_detalles`
  (`id_informe`, `titulo_actividad`, `descripcion_actividad`, `descripcion_es_html`, `orden`)
SELECT i.id_informe,
       CASE n.n
         WHEN 1 THEN CASE e.rol
             WHEN 'Gerente_General' THEN 'Revision de avance y valorizaciones'
             WHEN 'Jefe_Proyectos' THEN 'Coordinacion de frentes y cronograma'
             WHEN 'Residente_Obra' THEN 'Supervision tecnica y metrados'
             WHEN 'Supervisor_Campo' THEN 'Inspeccion de seguridad en campo'
             WHEN 'Administrador_Oficina' THEN 'Gestion documental y abastecimiento'
             WHEN 'Practicante' THEN 'Apoyo tecnico supervisado'
             ELSE 'Ejecucion de partida en obra'
           END
         WHEN 2 THEN 'Control y registro de metrados'
         ELSE 'Coordinacion y cierre de jornada'
       END,
       CASE n.n
         WHEN 1 THEN CASE e.rol
             WHEN 'Gerente_General' THEN CONCAT('Se reviso el avance fisico y las valorizaciones del proyecto ', e.nombre_proyecto, ', verificando el cumplimiento de plazos y compromisos con la jefatura.')
             WHEN 'Jefe_Proyectos' THEN CONCAT('Se coordinaron los frentes activos de ', e.nombre_proyecto, ', el abastecimiento de recursos y las restricciones del cronograma vigente.')
             WHEN 'Residente_Obra' THEN CONCAT('Se verificaron metrados, calidad de ejecucion y materiales recibidos en ', e.nombre_proyecto, ', registrando el parte en el cuaderno de obra.')
             WHEN 'Supervisor_Campo' THEN CONCAT('Se inspeccionaron las tareas del frente de ', e.nombre_proyecto, ', el uso de EPP y el cierre de observaciones de seguridad.')
             WHEN 'Administrador_Oficina' THEN CONCAT('Se actualizaron documentos de soporte, requerimientos de compra y el control de pagos de ', e.nombre_proyecto, '.')
             WHEN 'Practicante' THEN CONCAT('Se apoyo el levantamiento de informacion de campo y la organizacion de evidencias en ', e.nombre_proyecto, ' bajo supervision del responsable.')
             ELSE CONCAT('Se ejecuto la partida programada en ', e.nombre_proyecto, ', registrando metrados y recursos utilizados para el control del avance.')
           END
         WHEN 2 THEN 'Se midieron y registraron los avances del dia en el cuaderno de control y se contrastaron los recursos empleados (personal, equipos y materiales).'
         ELSE CONCAT('<p>Se coordinaron los <strong>pendientes</strong> para la siguiente jornada y se <em>adjuntaron evidencias</em> del frente de ', e.nombre_area, '.</p><ul><li>Pendientes trasladados al parte semanal.</li><li>Verificacion de seguridad y orden al cierre.</li></ul>')
       END,
       CASE WHEN n.n = 3 THEN 1 ELSE 0 END,
       n.n
FROM `informes` i
JOIN `_seed_equipo` e ON e.id_usuario = i.id_usuario AND e.id_proyecto = i.id_proyecto
JOIN `_seed_act_num` n ON n.n <= (2 + (MOD(DAYOFYEAR(i.fecha_informe) + i.id_usuario, 2)))
WHERE i.tipo_informe = 'Diario'
  AND NOT EXISTS (SELECT 1 FROM `informe_detalles` d WHERE d.id_informe = i.id_informe);

SET @seed_imagen = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAALQAAABkCAYAAAAv8xodAAAAAXNSR0IArs4c6QAAAARnQU1BAACxjwv8YQUAAAAJcEhZcwAADsMAAA7DAcdvqGQAAASXSURBVHhe7dcxbhNREIfx3CU1Nwh9Gi4RUUZKQUNvUTpnSEETaBGiiBASRUq6VFBwAQ6QZtHaefH6/+zl7WC/nTf6il/Bsp7dsb9snJOffx47IIoTPQC0jKARCkEjFIJGKASNUPYG/f3msjt9ef7s1c3v9bHF/dM5993V2WV3/fDY/bxbdqdny+5Wj+uci4/d9+F17parudvX7l+/vt7637+764vNvN7t4ry7utt1bvm9pNfontk9oinjQad4Hz52r86W3fVY0M+R7At9HeLm9XuC7l+zWHZXg7D6e3k+r7+X9H87zh29l+fzNse3f0jRusMFfdGH1ce7Od4HnD09JT4NOj19bxeDp/Ig4mHcO88tvZfhnsMnNHE3bTzoKV85+uDSE3NfRP8M+n7ztF3NStdKXzuGXz/2nFt6L8M9iTiM8aD1g97za3tzvA/uvDs1fuXQH6Lha1fnLpZbT+qd547dy9a9r5/uO/dEs6YFnSKRP6y2YllFvPkKsBXe8On8dO4m6LE//nrDPwBHzi28l3TdvT8YaNLeoKvIvnIA/4egEcq8QQMHRtAIhaARCkEjFIJGKAQ90a/3L7CDvk9zIeiJ9IPEmr5PcyHoifSDxJq+T3Mh6AOY68Od45reEfR/0JBrhzXXdT0jaCMNeY6o5ry2VwRtoCHPFdTc1/eIoCfyEHLi5T48IWgDLxERdI6gDbwERNA5gm4YQecIumEEnSPohhF0jqAbRtA5gm4YQecIumEEnSPohhF0jqAbRtA5gm4YQecIumEEnSPohhF0jqAbRtA5gm4YQefcBv3hy90/vX7zdkWPT1Frhu53CASdI+hKM3S/QyDoHEFXmqH7HQJB5wi60gzdD8dB0JVm6H44DoKuNEP3w3EQdKUZuh+Og6ArzdD9cBwEXWmG7qc+ff02WbquHp/KOkd38ICgK83Q/ZTGUsIaorLO0R08cBt0epOj0P2UxlIizdbjU1nn6A4eEHQlup/SWEqk2Xp8Kusc3cEDt0Hrr+xd0gehx6eoNUP3UxpLCWuIyjpHd/CAoCvN0P2UxlLCGqKyztEdPCDoSjN0P6WxlLCGqKxzdAcPCLrSDN0PaSwlrCEq6xzdwQOCrjRD91MaSwlriMo6R3fwgKArzdD9lMZSwhqiss7RHTwg6EozdD+lsZSwhqisc3QHDwi60gzdT2ksJawhKusc3cEDt0GnNzkK3U9pLCXSbD0+lXWO7uABQVei+ymNpUSarcenss7RHTxwG7T+yt4lfRB6fIpaM3Q/pbGUsIaorHN0Bw8IutIM3U9pLCWsISrrHN3BA4KuNEP3UxpLCWuIyjpHd/CAoCvN0P2UxlLCGqKyztEdPCDoSjN0P6WxlLCGqKxzdAcPCLrSDN1PaSwlrCEq6xzdwQOCrjRD91MaSwlriMo6R3fwgKArzdD9lMZSwhqiss7RHTw4+fH5XQdEQdAIhaARCkEjFIJGKASNUAgaoRA0QiFohELQCIWgEQpBIxSCRigEjVAIGqEQNEIhaIRC0AiFoBEKQSMUgkYoBI1QCBqhEDRCIWiEQtAIhaARCkEjlL8COB9gSY7xAwAAAABJRU5ErkJggg==';

SET @seed_rich_html = CONCAT(
  '<h1>Informe semanal de obra</h1>',
  '<p><strong>Proyecto:</strong> Proyecto de agua potable - Puno. ',
  '<strong>Periodo:</strong> 23 al 29 de noviembre de 2026.</p>',
  '<p>Se consolidaron los metrados y el control de calidad del frente de redes. ',
  '<em>El avance fue verificado en campo</em>; las mediciones pendientes quedan ',
  '<u>identificadas para la siguiente jornada</u> y el registro duplicado fue ',
  '<s>retirado del resumen</s>.</p>',
  '<h2>Objetivos y actividades</h2>',
  '<ol><li>Verificar la instalacion de tuberia y accesorios.</li>',
  '<li>Contrastar metrados con el cuaderno de obra.</li>',
  '<li>Registrar controles de seguridad antes del cierre semanal.</li></ol>',
  '<ul><li>Frente norte: prueba hidraulica completada.</li>',
  '<li>Frente sur: excavacion y cama de apoyo en ejecucion.</li>',
  '<li>Almacen: recepcion de accesorios contrastada con guia.</li></ul>',
  '<table border="1" cellspacing="0" cellpadding="5" style="border-collapse: collapse; width: 100%;">',
  '<thead><tr><th>Actividad</th><th>Meta semanal</th><th>Avance</th><th>Estado</th></tr></thead>',
  '<tbody><tr><td>Instalacion de tuberia</td><td>420 m</td><td>386 m</td><td>En curso</td></tr>',
  '<tr><td>Pruebas hidraulicas</td><td>4 tramos</td><td>3 tramos</td><td>Pendiente 1 tramo</td></tr>',
  '<tr><td>Inspecciones de seguridad</td><td>5 controles</td><td>5 controles</td><td>Completo</td></tr></tbody></table>',
  '<figure><img src="', @seed_imagen,
  '" alt="Ilustracion del avance semanal de obra en Puno" width="360" height="200">',
  '<figcaption>Registro ilustrativo de avance del frente de agua potable.</figcaption></figure>',
  '<h2>Conclusiones</h2><blockquote>El avance se mantiene dentro del rango de la semana. ',
  'La prueba pendiente requiere liberar el tramo y coordinar la presencia de control de calidad.</blockquote>',
  '<h2>Recomendaciones y lecciones aprendidas</h2>',
  '<p><strong>Recomendacion:</strong> confirmar el lote de accesorios antes de iniciar el frente. ',
  '<em>Leccion:</em> el contraste diario de guias reduce reprocesos en el cierre de metrados.</p>',
  '<pre><code>Control semanal: metrados + calidad + seguridad</code></pre>',
  '<hr><p><a href="https://www.gob.pe/mtc">Referencia institucional de consulta</a></p>'
);

-- ---------------------------------------------------------------------------
-- Fase E: contenido enriquecido ALEATORIO en los informes diarios, para probar
-- que el visor muestra bien todos los elementos del editor (tablas, imagenes,
-- codigo, links, listas, citas). Se reparten por MOD(id_informe, 8): cada
-- bloque recibe un conjunto distinto de elementos y 1/8 queda solo en texto.
-- (Todo en ASCII: las columnas de informe_detalles son latin1.)
-- ---------------------------------------------------------------------------
SET @d_tabla = '<h3>Control de metrados de la jornada</h3><table border="1" cellspacing="0" cellpadding="4" style="border-collapse:collapse;width:100%"><thead><tr><th>Partida</th><th>Unid.</th><th>Avance dia</th><th>Acumulado</th></tr></thead><tbody><tr><td>Excavacion</td><td>m3</td><td>24</td><td>180</td></tr><tr><td>Instalacion de tuberia</td><td>m</td><td>60</td><td>386</td></tr><tr><td>Pruebas hidraulicas</td><td>tramos</td><td>1</td><td>3</td></tr></tbody></table>';
SET @d_img = CONCAT('<h3>Registro fotografico</h3><figure><img src="', @seed_imagen, '" alt="Avance del frente de trabajo" width="360" height="200"><figcaption>Evidencia de la jornada contrastada con el cuaderno de obra.</figcaption></figure>');
SET @d_codigo = '<p><strong>Nota de calculo (formato):</strong></p><pre><code>metrado_m3 = longitud x ancho x profundidad;<br>avance_pct = (ejecutado / programado) * 100;<br>rendimiento = personal * horas_effectivas;</code></pre>';
SET @d_links = '<p>Soportes de la jornada: <a href="https://www.gob.pe/vivienda">normativa del sector</a>, <a href="https://www.gob.pe/mtc">ficha tecnica del material</a> y reporte a <a href="mailto:obra@demo.aia.local">jefatura del proyecto</a>.</p>';
SET @d_listas = '<h3>Verificaciones del dia</h3><ul><li>Uso de <strong>EPP</strong> verificado en campo.</li><li>Materiales recibidos <em>contrastados</em> con la guia.</li><li><s>Registro duplicado</s> corregido.</li></ul><ol><li>Liberar el tramo pendiente.</li><li>Programar la prueba hidraulica.</li><li>Cerrar observaciones de seguridad.</li></ol><blockquote>Se deja constancia para el parte semanal.</blockquote>';
SET @d_todo = CONCAT('<hr>', @d_listas, @d_tabla, @d_img, @d_codigo, @d_links);

UPDATE `informes` i
SET i.contenido_html = CASE MOD(i.id_informe, 8)
      WHEN 0 THEN CONCAT(i.contenido_html, @d_tabla)
      WHEN 1 THEN CONCAT(i.contenido_html, @d_img)
      WHEN 2 THEN CONCAT(i.contenido_html, @d_codigo)
      WHEN 3 THEN CONCAT(i.contenido_html, @d_links)
      WHEN 4 THEN CONCAT(i.contenido_html, @d_listas)
      WHEN 5 THEN CONCAT(i.contenido_html, @d_todo)
      WHEN 6 THEN CONCAT(i.contenido_html, @d_tabla, @d_links)
      ELSE i.contenido_html
    END
WHERE i.tipo_informe = 'Diario';

-- Algunas actividades del detalle tambien llevan contenido enriquecido (imagen o
-- mini-tabla) para probar el render dentro del cuerpo de actividades del diario.
UPDATE `informe_detalles` d
JOIN `informes` i ON i.id_informe = d.id_informe AND i.tipo_informe = 'Diario'
SET d.descripcion_actividad = CONCAT(d.descripcion_actividad, @d_img),
    d.descripcion_es_html = 1
WHERE MOD(d.id_detalle, 4) = 0;

UPDATE `informe_detalles` d
JOIN `informes` i ON i.id_informe = d.id_informe AND i.tipo_informe = 'Diario'
SET d.descripcion_actividad = CONCAT(d.descripcion_actividad, @d_codigo),
    d.descripcion_es_html = 1
WHERE MOD(d.id_detalle, 4) = 2;

INSERT INTO `informes`
  (`id_asistencia`, `id_usuario`, `tipo_informe`, `id_proyecto`, `fecha_informe`, `semana_inicio`,
   `titulo_informe`, `contenido_html`, `version_actual`, `id_revisor_actual`, `id_area`,
   `fecha_envio`, `fecha_ultima_revision`, `fecha_aprobacion`, `observaciones_abiertas`,
   `hash_contenido`, `origen_informe`, `generado_sin_asistencia`, `estado_informe`, `fecha_creacion`)
SELECT NULL, e.id_usuario, 'Semanal', e.id_proyecto, d.fecha,
       DATE_SUB(d.fecha, INTERVAL 6 DAY),
       CONCAT('Informe semanal - ', e.nombre_proyecto, ' - ', DATE_FORMAT(DATE_SUB(d.fecha, INTERVAL 6 DAY), '%d/%m/%Y')),
       CASE
         WHEN e.dni = '77777701' AND d.fecha = '2026-11-29' THEN @seed_rich_html
         ELSE CONCAT(
           '<h2>Informe semanal de actividades</h2><p><strong>Proyecto:</strong> ', e.nombre_proyecto,
           '</p><p><strong>Responsable:</strong> ', e.cargo, ' - ', e.nombre_area, '</p><p>',
           CASE e.rol
             WHEN 'Gerente_General' THEN 'Se revisaron compromisos de plazo, avance fisico y principales riesgos con los responsables del proyecto.'
             WHEN 'Jefe_Proyectos' THEN 'Se consolidaron cronograma, requerimientos de recursos y seguimiento de los frentes activos.'
             WHEN 'Residente_Obra' THEN 'Se verificaron metrados, calidad, materiales y pendientes tecnicos para la continuidad de la obra.'
             WHEN 'Supervisor_Campo' THEN 'Se registraron inspecciones, cumplimiento de EPP y levantamiento de observaciones de seguridad.'
             WHEN 'Administrador_Oficina' THEN 'Se conciliaron documentos, compras, pagos y reportes administrativos vinculados al periodo.'
             WHEN 'Practicante' THEN 'Se organizo informacion de campo y se preparo evidencia tecnica bajo revision del responsable.'
             ELSE 'Se consolidaron actividades ejecutadas, metrados semanales y necesidades del frente de trabajo.'
           END,
           '</p><ul><li>Avance y recursos revisados con el equipo.</li>',
           '<li>Pendientes trasladados a la planificacion de la siguiente semana.</li></ul>'
         )
       END,
       CASE WHEN e.dni = '77777701' AND d.fecha = '2026-11-29' THEN 3 ELSE 1 END,
       -- El revisor solo actua cuando el semanal ya no es Borrador.
       CASE WHEN d.fecha >= '2026-12-06' THEN NULL ELSE e.id_revisor END,
       e.id_area,
       CASE
         WHEN d.fecha >= '2026-12-06' THEN NULL
         WHEN e.dni = '77777701' AND d.fecha = '2026-11-29' THEN '2026-11-30 09:00:00'
         ELSE CONCAT(DATE_ADD(d.fecha, INTERVAL 1 DAY), ' 09:00:00')
       END,
       CASE
         WHEN e.dni = '77777701' AND d.fecha = '2026-11-29' THEN '2026-11-30 11:15:00'
         WHEN d.fecha <= '2026-11-22' THEN CONCAT(DATE_ADD(d.fecha, INTERVAL 2 DAY), ' 10:00:00')
         WHEN d.fecha = '2026-11-29' AND e.dni NOT IN ('77777701', '77777702', '77777703')
              AND MOD(DAYOFYEAR(d.fecha) + e.id_usuario, 4) = 0
           THEN CONCAT(DATE_ADD(d.fecha, INTERVAL 2 DAY), ' 10:00:00')
         ELSE NULL
       END,
       CASE
         WHEN d.fecha <= '2026-11-22' THEN CONCAT(DATE_ADD(d.fecha, INTERVAL 2 DAY), ' 16:00:00')
         WHEN d.fecha = '2026-11-29' AND e.dni NOT IN ('77777701', '77777702', '77777703')
              AND MOD(DAYOFYEAR(d.fecha) + e.id_usuario, 4) IN (2, 3)
           THEN CONCAT(DATE_ADD(d.fecha, INTERVAL 2 DAY), ' 16:00:00')
         ELSE NULL
       END,
       CASE WHEN e.dni = '77777701' AND d.fecha = '2026-11-29' THEN 1 ELSE 0 END,
       SHA2(CONCAT(e.nombre_proyecto, '|semanal|', DATE_FORMAT(d.fecha, '%Y-%m-%d')), 256),
       'Normal', 0,
       -- Estado del semanal; los diarios de la misma semana lo siguen (cascada).
       -- Las 3 semanas de residentes destacadas se ajustan despues con observaciones reales.
       CASE
         WHEN e.dni = '77777701' AND d.fecha = '2026-11-29' THEN 'En Correccion'
         WHEN e.dni IN ('77777702', '77777703') AND d.fecha = '2026-11-29' THEN 'Enviado'
         WHEN d.fecha >= '2026-12-06' THEN 'Borrador'
         WHEN d.fecha = '2026-11-29' AND MOD(DAYOFYEAR(d.fecha) + e.id_usuario, 4) = 0 THEN 'En Revision'
         WHEN d.fecha = '2026-11-29' AND MOD(DAYOFYEAR(d.fecha) + e.id_usuario, 4) = 1 THEN 'Enviado'
         ELSE 'Aprobado'
       END,
       CONCAT(d.fecha, ' 17:00:00')
FROM `_seed_equipo` e
CROSS JOIN (
  -- Domingos cerrados hasta hoy + el domingo de la semana en curso (12-06) para que
  -- los diarios de la semana actual (11-30..12-04) queden ligados a su semanal Borrador.
  SELECT `fecha` FROM `_seed_dias`
  WHERE DAYOFWEEK(`fecha`) = 1 AND `fecha` <= '2026-12-06'
  UNION
  SELECT DATE('2026-12-06')
) d
WHERE NOT EXISTS (
    SELECT 1 FROM `informes` i
    WHERE i.id_usuario = e.id_usuario AND i.id_proyecto = e.id_proyecto
      AND i.tipo_informe = 'Semanal'
      AND i.semana_inicio = DATE_SUB(d.fecha, INTERVAL 6 DAY)
  )
  -- Un proyecto secundario solo genera semanal si hubo al menos un diario esa semana
  -- (asi se evita un consolidado vacio en semanas donde no se laboro ahi).
  AND (e.es_secundario = 0 OR EXISTS (
        SELECT 1 FROM `informes` i2
        WHERE i2.id_usuario = e.id_usuario AND i2.id_proyecto = e.id_proyecto
          AND i2.tipo_informe = 'Diario'
          AND i2.fecha_informe BETWEEN DATE_SUB(d.fecha, INTERVAL 6 DAY) AND d.fecha
      ));

INSERT INTO `informe_textos`
  (`id_informe`, `introduccion`, `objetivos_generales`, `objetivos_especificos`,
   `incluir_objetivos_especificos`, `conclusiones`, `incluir_conclusiones`,
   `recomendaciones`, `incluir_recomendaciones`, `lecciones_aprendidas`,
   `incluir_lecciones_aprendidas`)
SELECT i.id_informe,
       CASE WHEN e.dni = '77777701' AND i.semana_inicio = '2026-11-23'
         THEN '<p><strong>Resumen ejecutivo:</strong> consolidacion del avance semanal del sistema de agua potable de Puno.</p>'
         ELSE CONCAT('<p>Resumen semanal de ', e.cargo, ' para ', e.nombre_proyecto, '.</p>') END,
       '<p>Completar las actividades aprobadas con control de plazo, calidad, seguridad y recursos.</p>',
       CASE WHEN e.dni = '77777701' AND i.semana_inicio = '2026-11-23'
         THEN '<ul><li>Verificar metrados y calidad de instalacion.</li><li>Cerrar pruebas hidraulicas y pendientes de seguridad.</li></ul>'
         ELSE CONCAT('<p>Coordinar las tareas propias del cargo de ', e.cargo, ' y dejar evidencia verificable.</p>') END,
       1,
       CASE WHEN e.dni = '77777701' AND i.semana_inicio = '2026-11-23'
         THEN '<blockquote>El avance se mantiene dentro del rango semanal; una prueba queda pendiente de liberar.</blockquote>'
         ELSE '<p>Los resultados y pendientes quedaron registrados para la siguiente semana.</p>' END,
       1,
       CASE WHEN e.dni = '77777701' AND i.semana_inicio = '2026-11-23'
         THEN @seed_rich_html
         ELSE '<p><strong>Recomendacion:</strong> verificar recursos y restricciones antes de iniciar el siguiente frente.</p>' END,
       -- Las recomendaciones son OPCIONALES: no todas las semanas las incluyen.
       CASE WHEN i.fecha_informe >= '2026-12-06' THEN 0
            WHEN MOD(DAYOFYEAR(i.fecha_informe) + i.id_usuario, 4) = 0 THEN 0
            ELSE 1 END,
       CASE WHEN e.dni = '77777701' AND i.semana_inicio = '2026-11-23'
         THEN '<p><em>Leccion aprendida:</em> revisar guias y metrados diariamente reduce diferencias al cierre.</p>'
         WHEN e.rol = 'Practicante'
         THEN CONCAT('<p><em>Leccion aprendida del practicante:</em> ', e.nombre_proyecto, ' me permitio aplicar en campo los controles de metrados y calidad vistos en la formacion.</p>')
         ELSE '<p>La coordinacion diaria ayuda a anticipar retrasos y reprocesos.</p>' END,
       -- Las lecciones aprendidas se muestran SOLO para el personal en formacion (Practicante).
       CASE WHEN e.rol = 'Practicante' THEN 1 ELSE 0 END
FROM `informes` i
JOIN `_seed_equipo` e ON e.id_usuario = i.id_usuario AND e.id_proyecto = i.id_proyecto
WHERE i.tipo_informe = 'Semanal'
  AND NOT EXISTS (SELECT 1 FROM `informe_textos` t WHERE t.id_informe = i.id_informe);

INSERT INTO `informe_objetivos` (`id_texto`, `descripcion_objetivo`, `tipo_objetivo`)
SELECT t.id_texto, CONCAT('Cumplir el plan semanal del proyecto ', e.nombre_proyecto, ' con controles documentados.'), 'General'
FROM `informe_textos` t
JOIN `informes` i ON i.id_informe = t.id_informe AND i.tipo_informe = 'Semanal'
JOIN `_seed_equipo` e ON e.id_usuario = i.id_usuario AND e.id_proyecto = i.id_proyecto
WHERE NOT EXISTS (
  SELECT 1 FROM `informe_objetivos` o
  WHERE o.id_texto = t.id_texto AND o.tipo_objetivo = 'General'
);

INSERT INTO `informe_objetivos` (`id_texto`, `descripcion_objetivo`, `tipo_objetivo`)
SELECT t.id_texto, CONCAT('Documentar tareas, metrados y pendientes propios del cargo de ', e.cargo, '.'), 'Especifico'
FROM `informe_textos` t
JOIN `informes` i ON i.id_informe = t.id_informe AND i.tipo_informe = 'Semanal'
JOIN `_seed_equipo` e ON e.id_usuario = i.id_usuario AND e.id_proyecto = i.id_proyecto
WHERE NOT EXISTS (
  SELECT 1 FROM `informe_objetivos` o
  WHERE o.id_texto = t.id_texto AND o.tipo_objetivo = 'Especifico'
);

INSERT INTO `informe_historial_estados`
  (`id_informe`, `estado_anterior`, `estado_nuevo`, `id_usuario`, `motivo`, `fecha_cambio`)
SELECT i.id_informe, NULL, 'Borrador', i.id_usuario,
       'Creacion del informe para el periodo indicado.',
       CONCAT(i.fecha_informe, ' 17:00:00')
FROM `informes` i
JOIN `_seed_equipo` e ON e.id_usuario = i.id_usuario AND e.id_proyecto = i.id_proyecto
WHERE NOT EXISTS (
  SELECT 1 FROM `informe_historial_estados` h
  WHERE h.id_informe = i.id_informe AND h.estado_nuevo = 'Borrador'
);

INSERT INTO `informe_historial_estados`
  (`id_informe`, `estado_anterior`, `estado_nuevo`, `id_usuario`, `motivo`, `fecha_cambio`)
SELECT i.id_informe, 'Borrador', 'Enviado', i.id_usuario,
       'El autor envio el informe para revision.',
       CONCAT(DATE_ADD(i.fecha_informe, INTERVAL 1 DAY), ' 08:30:00')
FROM `informes` i
JOIN `_seed_equipo` e ON e.id_usuario = i.id_usuario AND e.id_proyecto = i.id_proyecto
WHERE i.estado_informe <> 'Borrador'
  AND NOT EXISTS (
    SELECT 1 FROM `informe_historial_estados` h
    WHERE h.id_informe = i.id_informe AND h.estado_nuevo = 'Enviado'
  );

INSERT INTO `informe_historial_estados`
  (`id_informe`, `estado_anterior`, `estado_nuevo`, `id_usuario`, `motivo`, `fecha_cambio`)
SELECT i.id_informe, 'Enviado', 'En Revision', COALESCE(i.id_revisor_actual, 1),
       'La jefatura inicio la revision del contenido.',
       CONCAT(DATE_ADD(i.fecha_informe, INTERVAL 1 DAY), ' 10:00:00')
FROM `informes` i
JOIN `_seed_equipo` e ON e.id_usuario = i.id_usuario AND e.id_proyecto = i.id_proyecto
WHERE i.estado_informe IN ('En Revision', 'Observado', 'En Correccion', 'Aprobado')
  AND NOT EXISTS (
    SELECT 1 FROM `informe_historial_estados` h
    WHERE h.id_informe = i.id_informe AND h.estado_nuevo = 'En Revision'
  );

INSERT INTO `informe_historial_estados`
  (`id_informe`, `estado_anterior`, `estado_nuevo`, `id_usuario`, `motivo`, `fecha_cambio`)
SELECT i.id_informe, 'En Revision', 'Observado', COALESCE(i.id_revisor_actual, 1),
       'Se solicitaron precisiones sobre evidencia y metrados.',
       CONCAT(DATE_ADD(i.fecha_informe, INTERVAL 2 DAY), ' 09:30:00')
FROM `informes` i
JOIN `_seed_equipo` e ON e.id_usuario = i.id_usuario AND e.id_proyecto = i.id_proyecto
WHERE i.estado_informe IN ('Observado', 'En Correccion')
  AND NOT EXISTS (
    SELECT 1 FROM `informe_historial_estados` h
    WHERE h.id_informe = i.id_informe AND h.estado_nuevo = 'Observado'
  );

INSERT INTO `informe_historial_estados`
  (`id_informe`, `estado_anterior`, `estado_nuevo`, `id_usuario`, `motivo`, `fecha_cambio`)
SELECT i.id_informe, 'Observado', 'En Correccion', i.id_usuario,
       'El autor inicio el levantamiento de observaciones.',
       CONCAT(DATE_ADD(i.fecha_informe, INTERVAL 2 DAY), ' 11:00:00')
FROM `informes` i
JOIN `_seed_equipo` e ON e.id_usuario = i.id_usuario AND e.id_proyecto = i.id_proyecto
WHERE i.estado_informe = 'En Correccion'
  AND NOT EXISTS (
    SELECT 1 FROM `informe_historial_estados` h
    WHERE h.id_informe = i.id_informe AND h.estado_nuevo = 'En Correccion'
  );

INSERT INTO `informe_historial_estados`
  (`id_informe`, `estado_anterior`, `estado_nuevo`, `id_usuario`, `motivo`, `fecha_cambio`)
SELECT i.id_informe, 'En Revision', 'Aprobado', COALESCE(i.id_revisor_actual, 1),
       'Contenido conforme con el alcance y las evidencias del periodo.',
       CONCAT(DATE_ADD(i.fecha_informe, INTERVAL 2 DAY), ' 16:00:00')
FROM `informes` i
JOIN `_seed_equipo` e ON e.id_usuario = i.id_usuario AND e.id_proyecto = i.id_proyecto
WHERE i.estado_informe = 'Aprobado'
  AND NOT EXISTS (
    SELECT 1 FROM `informe_historial_estados` h
    WHERE h.id_informe = i.id_informe AND h.estado_nuevo = 'Aprobado'
  );

CREATE TEMPORARY TABLE `_seed_snapshots` AS
SELECT i.id_informe, i.id_usuario, i.estado_informe, i.fecha_creacion,
       JSON_OBJECT(
         'meta', JSON_OBJECT(
           'id_informe', i.id_informe,
           'tipo_informe', i.tipo_informe,
           'id_asistencia', i.id_asistencia,
           'id_proyecto', i.id_proyecto,
           'nombre_proyecto', e.nombre_proyecto,
           'fecha_informe', i.fecha_informe,
           'id_area', i.id_area,
           'nombre_area', e.nombre_area,
           'estado_informe', i.estado_informe,
           'origen_informe', i.origen_informe,
           'version_actual', i.version_actual
         ),
         'titulo', i.titulo_informe,
         'contenido_html', i.contenido_html,
         'textos', JSON_OBJECT(
           'introduccion', t.introduccion,
           'objetivos_generales', t.objetivos_generales,
           'objetivos_especificos', t.objetivos_especificos,
           'conclusiones', t.conclusiones,
           'recomendaciones', t.recomendaciones,
           'lecciones_aprendidas', t.lecciones_aprendidas,
           'incluir_objetivos_especificos', COALESCE(t.incluir_objetivos_especificos, 0),
           'incluir_conclusiones', COALESCE(t.incluir_conclusiones, 0),
           'incluir_recomendaciones', COALESCE(t.incluir_recomendaciones, 0),
           'incluir_lecciones_aprendidas', COALESCE(t.incluir_lecciones_aprendidas, 0)
         ),
         'objetivos', JSON_OBJECT('generales', JSON_ARRAY(), 'especificos', JSON_ARRAY()),
         'actividades', JSON_ARRAY(),
         'revision', JSON_OBJECT('observaciones', JSON_ARRAY()),
         'informes_diarios', JSON_ARRAY()
       ) AS contenido_json
FROM `informes` i
JOIN `_seed_equipo` e ON e.id_usuario = i.id_usuario AND e.id_proyecto = i.id_proyecto
LEFT JOIN `informe_textos` t ON t.id_informe = i.id_informe
WHERE NOT (e.dni = '77777701' AND i.tipo_informe = 'Semanal' AND i.semana_inicio = '2026-11-23');

INSERT INTO `informe_versiones`
  (`id_informe`, `numero_version`, `id_autor`, `tipo_version`, `origen`,
   `estado_version`, `contenido_json`, `hash_contenido`, `comentario_cambio`,
   `id_version_origen`, `fecha_creacion`)
SELECT s.id_informe, 1, s.id_usuario, 'Manual', 'Autor',
       s.estado_informe, s.contenido_json, SHA2(s.contenido_json, 256),
       'Registro inicial del contenido del informe.', NULL, s.fecha_creacion
FROM `_seed_snapshots` s
WHERE NOT EXISTS (
  SELECT 1 FROM `informe_versiones` v
  WHERE v.id_informe = s.id_informe AND v.numero_version = 1
);

UPDATE `informes` i
JOIN `informe_versiones` v ON v.id_informe = i.id_informe AND v.numero_version = i.version_actual
JOIN `_seed_equipo` e ON e.id_usuario = i.id_usuario AND e.id_proyecto = i.id_proyecto
SET i.hash_contenido = v.hash_contenido
WHERE NOT (e.dni = '77777701' AND i.tipo_informe = 'Semanal' AND i.semana_inicio = '2026-11-23');

SET @seed_version_1_html = '<h2>Avance semanal inicial</h2><p>Se consolidaron metrados y actividades del frente de redes de agua potable.</p>';
SET @seed_version_2_html = '<h2>Revision de jefatura</h2><p>Se solicito desglosar pruebas hidraulicas y adjuntar evidencia visual del frente pendiente.</p><table border="1"><tr><th>Actividad</th><th>Estado</th></tr><tr><td>Prueba hidraulica</td><td>Por completar</td></tr></table>';

INSERT INTO `informe_versiones`
  (`id_informe`, `numero_version`, `id_autor`, `tipo_version`, `origen`,
   `estado_version`, `contenido_json`, `hash_contenido`, `comentario_cambio`,
   `id_version_origen`, `fecha_creacion`)
SELECT i.id_informe, 1, i.id_usuario, 'Manual', 'Autor', 'Enviado',
       JSON_OBJECT(
         'meta', JSON_OBJECT('id_informe', i.id_informe, 'tipo_informe', 'Semanal',
           'id_asistencia', NULL, 'id_proyecto', i.id_proyecto, 'nombre_proyecto', e.nombre_proyecto,
           'fecha_informe', i.fecha_informe, 'id_area', i.id_area, 'nombre_area', e.nombre_area,
           'estado_informe', 'Enviado', 'origen_informe', i.origen_informe, 'version_actual', 1),
         'titulo', i.titulo_informe, 'contenido_html', @seed_version_1_html,
         'textos', JSON_OBJECT('introduccion', '<p>Resumen inicial de actividades semanales.</p>',
           'objetivos_generales', 'Cumplir el plan semanal.', 'objetivos_especificos', NULL,
           'conclusiones', NULL, 'recomendaciones', NULL, 'lecciones_aprendidas', NULL,
           'incluir_objetivos_especificos', 0, 'incluir_conclusiones', 0,
           'incluir_recomendaciones', 0, 'incluir_lecciones_aprendidas', 0),
         'objetivos', JSON_OBJECT('generales', JSON_ARRAY('Cumplir el plan semanal de obra.'),
           'especificos', JSON_ARRAY()),
         'actividades', JSON_ARRAY(),
         'revision', JSON_OBJECT('observaciones', JSON_ARRAY()),
         'informes_diarios', JSON_ARRAY()
       ),
       SHA2(JSON_OBJECT(
         'meta', JSON_OBJECT('id_informe', i.id_informe, 'tipo_informe', 'Semanal',
           'id_asistencia', NULL, 'id_proyecto', i.id_proyecto, 'nombre_proyecto', e.nombre_proyecto,
           'fecha_informe', i.fecha_informe, 'id_area', i.id_area, 'nombre_area', e.nombre_area,
           'estado_informe', 'Enviado', 'origen_informe', i.origen_informe, 'version_actual', 1),
         'titulo', i.titulo_informe, 'contenido_html', @seed_version_1_html,
         'textos', JSON_OBJECT('introduccion', '<p>Resumen inicial de actividades semanales.</p>',
           'objetivos_generales', 'Cumplir el plan semanal.', 'objetivos_especificos', NULL,
           'conclusiones', NULL, 'recomendaciones', NULL, 'lecciones_aprendidas', NULL,
           'incluir_objetivos_especificos', 0, 'incluir_conclusiones', 0,
           'incluir_recomendaciones', 0, 'incluir_lecciones_aprendidas', 0),
         'objetivos', JSON_OBJECT('generales', JSON_ARRAY('Cumplir el plan semanal de obra.'),
           'especificos', JSON_ARRAY()),
         'actividades', JSON_ARRAY(),
         'revision', JSON_OBJECT('observaciones', JSON_ARRAY()),
         'informes_diarios', JSON_ARRAY()
       ), 256),
       'Primera entrega enviada por el residente para revision.',
       NULL, '2026-11-30 09:00:00'
FROM `informes` i
JOIN `_seed_equipo` e ON e.id_usuario = i.id_usuario AND e.id_proyecto = i.id_proyecto
WHERE e.dni = '77777701' AND i.tipo_informe = 'Semanal' AND i.semana_inicio = '2026-11-23'
  AND NOT EXISTS (
    SELECT 1 FROM `informe_versiones` v
    WHERE v.id_informe = i.id_informe AND v.numero_version = 1
  );

INSERT INTO `informe_versiones`
  (`id_informe`, `numero_version`, `id_autor`, `tipo_version`, `origen`,
   `estado_version`, `contenido_json`, `hash_contenido`, `comentario_cambio`,
   `id_version_origen`, `fecha_creacion`)
SELECT i.id_informe, 2, i.id_revisor_actual, 'Revision', 'Revisor', 'Observado',
       JSON_OBJECT(
         'meta', JSON_OBJECT('id_informe', i.id_informe, 'tipo_informe', 'Semanal',
           'id_asistencia', NULL, 'id_proyecto', i.id_proyecto, 'nombre_proyecto', e.nombre_proyecto,
           'fecha_informe', i.fecha_informe, 'id_area', i.id_area, 'nombre_area', e.nombre_area,
           'estado_informe', 'Observado', 'origen_informe', i.origen_informe, 'version_actual', 2),
         'titulo', i.titulo_informe, 'contenido_html', @seed_version_2_html,
         'textos', JSON_OBJECT('introduccion', '<p>Resumen semanal con avance y pendientes.</p>',
           'objetivos_generales', 'Cumplir el plan semanal.', 'objetivos_especificos', NULL,
           'conclusiones', NULL, 'recomendaciones', NULL, 'lecciones_aprendidas', NULL,
           'incluir_objetivos_especificos', 0, 'incluir_conclusiones', 0,
           'incluir_recomendaciones', 0, 'incluir_lecciones_aprendidas', 0),
         'objetivos', JSON_OBJECT('generales', JSON_ARRAY('Cumplir el plan semanal de obra.'),
           'especificos', JSON_ARRAY()),
         'actividades', JSON_ARRAY(),
         'revision', JSON_OBJECT('observaciones', JSON_ARRAY(
           JSON_OBJECT('seccion', 'Actividades', 'estado_observacion', 'Pendiente'))),
         'informes_diarios', JSON_ARRAY()
       ),
       SHA2(JSON_OBJECT(
         'meta', JSON_OBJECT('id_informe', i.id_informe, 'tipo_informe', 'Semanal',
           'id_asistencia', NULL, 'id_proyecto', i.id_proyecto, 'nombre_proyecto', e.nombre_proyecto,
           'fecha_informe', i.fecha_informe, 'id_area', i.id_area, 'nombre_area', e.nombre_area,
           'estado_informe', 'Observado', 'origen_informe', i.origen_informe, 'version_actual', 2),
         'titulo', i.titulo_informe, 'contenido_html', @seed_version_2_html,
         'textos', JSON_OBJECT('introduccion', '<p>Resumen semanal con avance y pendientes.</p>',
           'objetivos_generales', 'Cumplir el plan semanal.', 'objetivos_especificos', NULL,
           'conclusiones', NULL, 'recomendaciones', NULL, 'lecciones_aprendidas', NULL,
           'incluir_objetivos_especificos', 0, 'incluir_conclusiones', 0,
           'incluir_recomendaciones', 0, 'incluir_lecciones_aprendidas', 0),
         'objetivos', JSON_OBJECT('generales', JSON_ARRAY('Cumplir el plan semanal de obra.'),
           'especificos', JSON_ARRAY()),
         'actividades', JSON_ARRAY(),
         'revision', JSON_OBJECT('observaciones', JSON_ARRAY(
           JSON_OBJECT('seccion', 'Actividades', 'estado_observacion', 'Pendiente'))),
         'informes_diarios', JSON_ARRAY()
       ), 256),
       'Revision: se solicita detallar las pruebas pendientes y anexar evidencia.',
       (SELECT v.id_version FROM `informe_versiones` v
        WHERE v.id_informe = i.id_informe AND v.numero_version = 1 LIMIT 1),
       '2026-11-30 11:15:00'
FROM `informes` i
JOIN `_seed_equipo` e ON e.id_usuario = i.id_usuario AND e.id_proyecto = i.id_proyecto
WHERE e.dni = '77777701' AND i.tipo_informe = 'Semanal' AND i.semana_inicio = '2026-11-23'
  AND NOT EXISTS (
    SELECT 1 FROM `informe_versiones` v
    WHERE v.id_informe = i.id_informe AND v.numero_version = 2
  );

INSERT INTO `informe_versiones`
  (`id_informe`, `numero_version`, `id_autor`, `tipo_version`, `origen`,
   `estado_version`, `contenido_json`, `hash_contenido`, `comentario_cambio`,
   `id_version_origen`, `fecha_creacion`)
SELECT i.id_informe, 3, i.id_usuario, 'Correccion', 'Autor', 'En Correccion',
       JSON_OBJECT(
         'meta', JSON_OBJECT('id_informe', i.id_informe, 'tipo_informe', 'Semanal',
           'id_asistencia', NULL, 'id_proyecto', i.id_proyecto, 'nombre_proyecto', e.nombre_proyecto,
           'fecha_informe', i.fecha_informe, 'id_area', i.id_area, 'nombre_area', e.nombre_area,
           'estado_informe', 'En Correccion', 'origen_informe', i.origen_informe, 'version_actual', 3),
         'titulo', i.titulo_informe, 'contenido_html', @seed_rich_html,
         'textos', JSON_OBJECT('introduccion', t.introduccion,
           'objetivos_generales', t.objetivos_generales, 'objetivos_especificos', t.objetivos_especificos,
           'conclusiones', t.conclusiones, 'recomendaciones', t.recomendaciones,
           'lecciones_aprendidas', t.lecciones_aprendidas,
           'incluir_objetivos_especificos', t.incluir_objetivos_especificos,
           'incluir_conclusiones', t.incluir_conclusiones,
           'incluir_recomendaciones', t.incluir_recomendaciones,
           'incluir_lecciones_aprendidas', t.incluir_lecciones_aprendidas),
         'objetivos', JSON_OBJECT('generales', JSON_ARRAY('Verificar metrados y calidad de instalacion.'),
           'especificos', JSON_ARRAY('Completar pruebas hidraulicas.', 'Cerrar pendientes de seguridad.')),
         'actividades', JSON_ARRAY(),
         'revision', JSON_OBJECT('observaciones', JSON_ARRAY(
           JSON_OBJECT('seccion', 'Actividades', 'estado_observacion', 'En Proceso'))),
         'informes_diarios', JSON_ARRAY()
       ),
       SHA2(JSON_OBJECT(
         'meta', JSON_OBJECT('id_informe', i.id_informe, 'tipo_informe', 'Semanal',
           'id_asistencia', NULL, 'id_proyecto', i.id_proyecto, 'nombre_proyecto', e.nombre_proyecto,
           'fecha_informe', i.fecha_informe, 'id_area', i.id_area, 'nombre_area', e.nombre_area,
           'estado_informe', 'En Correccion', 'origen_informe', i.origen_informe, 'version_actual', 3),
         'titulo', i.titulo_informe, 'contenido_html', @seed_rich_html,
         'textos', JSON_OBJECT('introduccion', t.introduccion,
           'objetivos_generales', t.objetivos_generales, 'objetivos_especificos', t.objetivos_especificos,
           'conclusiones', t.conclusiones, 'recomendaciones', t.recomendaciones,
           'lecciones_aprendidas', t.lecciones_aprendidas,
           'incluir_objetivos_especificos', t.incluir_objetivos_especificos,
           'incluir_conclusiones', t.incluir_conclusiones,
           'incluir_recomendaciones', t.incluir_recomendaciones,
           'incluir_lecciones_aprendidas', t.incluir_lecciones_aprendidas),
         'objetivos', JSON_OBJECT('generales', JSON_ARRAY('Verificar metrados y calidad de instalacion.'),
           'especificos', JSON_ARRAY('Completar pruebas hidraulicas.', 'Cerrar pendientes de seguridad.')),
         'actividades', JSON_ARRAY(),
         'revision', JSON_OBJECT('observaciones', JSON_ARRAY(
           JSON_OBJECT('seccion', 'Actividades', 'estado_observacion', 'En Proceso'))),
         'informes_diarios', JSON_ARRAY()
       ), 256),
       'Correccion parcial del informe; la prueba pendiente sigue en coordinacion.',
       (SELECT v.id_version FROM `informe_versiones` v
        WHERE v.id_informe = i.id_informe AND v.numero_version = 2 LIMIT 1),
       '2026-12-01 08:05:00'
FROM `informes` i
JOIN `_seed_equipo` e ON e.id_usuario = i.id_usuario AND e.id_proyecto = i.id_proyecto
JOIN `informe_textos` t ON t.id_informe = i.id_informe
WHERE e.dni = '77777701' AND i.tipo_informe = 'Semanal' AND i.semana_inicio = '2026-11-23'
  AND NOT EXISTS (
    SELECT 1 FROM `informe_versiones` v
    WHERE v.id_informe = i.id_informe AND v.numero_version = 3
  );

UPDATE `informes` i
JOIN `_seed_equipo` e ON e.id_usuario = i.id_usuario AND e.id_proyecto = i.id_proyecto
JOIN `informe_versiones` v ON v.id_informe = i.id_informe AND v.numero_version = 3
SET i.version_actual = 3,
    i.estado_informe = 'En Correccion',
    i.id_revisor_actual = e.id_revisor,
    i.fecha_envio = '2026-11-30 09:00:00',
    i.fecha_ultima_revision = '2026-11-30 11:15:00',
    i.fecha_aprobacion = NULL,
    i.observaciones_abiertas = 1,
    i.contenido_html = @seed_rich_html,
    i.hash_contenido = v.hash_contenido
WHERE e.dni = '77777701' AND i.tipo_informe = 'Semanal' AND i.semana_inicio = '2026-11-23';

INSERT INTO `informe_observaciones`
  (`id_informe`, `id_version`, `id_revisor`, `seccion`, `observacion`, `prioridad`,
   `estado_observacion`, `fecha_registro`)
SELECT i.id_informe, v.id_version, i.id_revisor_actual, 'Actividades',
       'Precisar el resultado de la cuarta prueba hidraulica y adjuntar el registro de control de calidad.',
       'Media', 'En Proceso', '2026-11-30 11:20:00'
FROM `informes` i
JOIN `_seed_equipo` e ON e.id_usuario = i.id_usuario AND e.id_proyecto = i.id_proyecto
JOIN `informe_versiones` v ON v.id_informe = i.id_informe AND v.numero_version = 2
WHERE e.dni = '77777701' AND i.tipo_informe = 'Semanal' AND i.semana_inicio = '2026-11-23'
  AND NOT EXISTS (
    SELECT 1 FROM `informe_observaciones` o
    WHERE o.id_informe = i.id_informe AND o.id_version = v.id_version
      AND o.seccion = 'Actividades'
  );

INSERT INTO `informe_observacion_eventos` (`id_observacion`, `id_usuario`, `accion`, `detalle`, `fecha_evento`)
SELECT o.id_observacion, o.id_revisor, 'Creada',
       'La jefatura solicita completar evidencia de la prueba pendiente.',
       '2026-11-30 11:20:00'
FROM `informe_observaciones` o
JOIN `informes` i ON i.id_informe = o.id_informe
JOIN `_seed_equipo` e ON e.id_usuario = i.id_usuario AND e.id_proyecto = i.id_proyecto
WHERE e.dni = '77777701' AND i.tipo_informe = 'Semanal'
  AND i.semana_inicio = '2026-11-23'
  AND NOT EXISTS (
    SELECT 1 FROM `informe_observacion_eventos` ev
    WHERE ev.id_observacion = o.id_observacion AND ev.accion = 'Creada'
  );

INSERT INTO `informe_observacion_eventos` (`id_observacion`, `id_usuario`, `accion`, `detalle`, `fecha_evento`)
SELECT o.id_observacion, i.id_usuario, 'Comentario',
       'Se coordino con control de calidad y se agrego el avance disponible; falta ejecutar la prueba final.',
       '2026-12-01 08:10:00'
FROM `informe_observaciones` o
JOIN `informes` i ON i.id_informe = o.id_informe
JOIN `_seed_equipo` e ON e.id_usuario = i.id_usuario AND e.id_proyecto = i.id_proyecto
WHERE e.dni = '77777701' AND i.tipo_informe = 'Semanal'
  AND i.semana_inicio = '2026-11-23'
  AND NOT EXISTS (
    SELECT 1 FROM `informe_observacion_eventos` ev
    WHERE ev.id_observacion = o.id_observacion AND ev.accion = 'Comentario'
  );

INSERT INTO `informe_cambios`
  (`id_observacion`, `id_version_anterior`, `id_version_nueva`, `seccion`,
   `campo`, `valor_anterior`, `valor_nuevo`, `fecha_cambio`)
SELECT o.id_observacion, v1.id_version, v2.id_version, 'Actividades', 'detalle_pruebas',
       'Avance semanal resumido sin desglose de pruebas hidraulicas.',
       'Se registra el avance por tramos y queda pendiente la cuarta prueba.',
       '2026-11-30 11:15:00'
FROM `informes` i
JOIN `_seed_equipo` e ON e.id_usuario = i.id_usuario AND e.id_proyecto = i.id_proyecto
JOIN `informe_versiones` v1 ON v1.id_informe = i.id_informe AND v1.numero_version = 1
JOIN `informe_versiones` v2 ON v2.id_informe = i.id_informe AND v2.numero_version = 2
LEFT JOIN `informe_observaciones` o ON o.id_informe = i.id_informe AND o.id_version = v2.id_version
WHERE e.dni = '77777701' AND i.tipo_informe = 'Semanal' AND i.semana_inicio = '2026-11-23'
  AND NOT EXISTS (
    SELECT 1 FROM `informe_cambios` c
    WHERE c.id_version_anterior = v1.id_version AND c.id_version_nueva = v2.id_version
      AND c.campo = 'detalle_pruebas'
  );

INSERT INTO `informe_cambios`
  (`id_observacion`, `id_version_anterior`, `id_version_nueva`, `seccion`,
   `campo`, `valor_anterior`, `valor_nuevo`, `fecha_cambio`)
SELECT o.id_observacion, v2.id_version, v3.id_version, 'Fotos', 'evidencia_semanal',
       'Sin imagen ilustrativa ni cuadro consolidado de avance.',
       'Se agregaron imagen ilustrativa, tabla de metrados y formato enriquecido.',
       '2026-12-01 08:05:00'
FROM `informes` i
JOIN `_seed_equipo` e ON e.id_usuario = i.id_usuario AND e.id_proyecto = i.id_proyecto
JOIN `informe_versiones` v2 ON v2.id_informe = i.id_informe AND v2.numero_version = 2
JOIN `informe_versiones` v3 ON v3.id_informe = i.id_informe AND v3.numero_version = 3
LEFT JOIN `informe_observaciones` o ON o.id_informe = i.id_informe AND o.id_version = v2.id_version
WHERE e.dni = '77777701' AND i.tipo_informe = 'Semanal' AND i.semana_inicio = '2026-11-23'
  AND NOT EXISTS (
    SELECT 1 FROM `informe_cambios` c
    WHERE c.id_version_anterior = v2.id_version AND c.id_version_nueva = v3.id_version
      AND c.campo = 'evidencia_semanal'
  );

CREATE TEMPORARY TABLE `_seed_revision_cases` (
  `dni` CHAR(8) NOT NULL PRIMARY KEY,
  `semana_inicio` DATE NOT NULL,
  `version_final` TINYINT UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO `_seed_revision_cases` (`dni`, `semana_inicio`, `version_final`)
VALUES
  ('77777702', '2026-11-23', 3),
  ('77777703', '2026-11-23', 2);

SET @seed_revision_observado_html =
  '<h2>Informe semanal observado</h2><p>Se solicita adjuntar el registro de control de calidad y separar el avance por frente de trabajo.</p>';
SET @seed_revision_corregido_html =
  '<h2>Informe semanal corregido</h2><p>Se incorporó el registro de calidad, el avance por frente y los pendientes del periodo.</p>';

UPDATE `informe_versiones` v1
JOIN `informes` i ON i.id_informe = v1.id_informe
JOIN `_seed_equipo` e ON e.id_usuario = i.id_usuario AND e.id_proyecto = i.id_proyecto
JOIN `_seed_revision_cases` c ON c.dni = e.dni AND c.semana_inicio = i.semana_inicio
SET v1.estado_version = 'Enviado',
    v1.contenido_json = JSON_SET(v1.contenido_json,
      '$.meta.version_actual', 1,
      '$.meta.estado_informe', 'Enviado'),
    v1.hash_contenido = SHA2(JSON_SET(v1.contenido_json,
      '$.meta.version_actual', 1,
      '$.meta.estado_informe', 'Enviado'), 256),
    v1.comentario_cambio = 'Primera entrega enviada por el autor para revision.'
WHERE i.tipo_informe = 'Semanal'
  AND v1.numero_version = 1;

INSERT INTO `informe_versiones`
  (`id_informe`, `numero_version`, `id_autor`, `tipo_version`, `origen`,
   `estado_version`, `contenido_json`, `hash_contenido`, `comentario_cambio`,
   `id_version_origen`, `fecha_creacion`)
SELECT i.id_informe, 2, e.id_revisor, 'Revision', 'Revisor', 'Observado',
       JSON_SET(v1.contenido_json,
         '$.meta.version_actual', 2,
         '$.meta.estado_informe', 'Observado',
         '$.contenido_html', @seed_revision_observado_html,
         '$.revision.observaciones',
         JSON_ARRAY(JSON_OBJECT('seccion', 'Actividades', 'estado_observacion', 'Pendiente'))),
       SHA2(JSON_SET(v1.contenido_json,
         '$.meta.version_actual', 2,
         '$.meta.estado_informe', 'Observado',
         '$.contenido_html', @seed_revision_observado_html,
         '$.revision.observaciones',
         JSON_ARRAY(JSON_OBJECT('seccion', 'Actividades', 'estado_observacion', 'Pendiente'))), 256),
       'Revision: completar evidencia de calidad y desglosar el avance por frente.',
       v1.id_version, '2026-11-30 10:30:00'
FROM `informes` i
JOIN `_seed_equipo` e ON e.id_usuario = i.id_usuario AND e.id_proyecto = i.id_proyecto
JOIN `_seed_revision_cases` c ON c.dni = e.dni AND c.semana_inicio = i.semana_inicio
JOIN `informe_versiones` v1 ON v1.id_informe = i.id_informe AND v1.numero_version = 1
WHERE i.tipo_informe = 'Semanal'
  AND NOT EXISTS (
    SELECT 1 FROM `informe_versiones` v
    WHERE v.id_informe = i.id_informe AND v.numero_version = 2
  );

INSERT INTO `informe_versiones`
  (`id_informe`, `numero_version`, `id_autor`, `tipo_version`, `origen`,
   `estado_version`, `contenido_json`, `hash_contenido`, `comentario_cambio`,
   `id_version_origen`, `fecha_creacion`)
SELECT i.id_informe, 3, i.id_usuario, 'Correccion', 'Autor', 'En Correccion',
       JSON_SET(v2.contenido_json,
         '$.meta.version_actual', 3,
         '$.meta.estado_informe', 'En Correccion',
         '$.contenido_html', @seed_revision_corregido_html,
         '$.revision.observaciones[0].estado_observacion', 'En Proceso'),
       SHA2(JSON_SET(v2.contenido_json,
         '$.meta.version_actual', 3,
         '$.meta.estado_informe', 'En Correccion',
         '$.contenido_html', @seed_revision_corregido_html,
         '$.revision.observaciones[0].estado_observacion', 'En Proceso'), 256),
       'Correccion: se incorporaron evidencias; queda pendiente la validacion final.',
       v2.id_version, '2026-12-01 08:15:00'
FROM `informes` i
JOIN `_seed_equipo` e ON e.id_usuario = i.id_usuario AND e.id_proyecto = i.id_proyecto
JOIN `_seed_revision_cases` c ON c.dni = e.dni AND c.semana_inicio = i.semana_inicio
JOIN `informe_versiones` v2 ON v2.id_informe = i.id_informe AND v2.numero_version = 2
WHERE i.tipo_informe = 'Semanal'
  AND c.version_final = 3
  AND NOT EXISTS (
    SELECT 1 FROM `informe_versiones` v
    WHERE v.id_informe = i.id_informe AND v.numero_version = 3
  );

UPDATE `informes` i
JOIN `_seed_equipo` e ON e.id_usuario = i.id_usuario AND e.id_proyecto = i.id_proyecto
JOIN `_seed_revision_cases` c ON c.dni = e.dni AND c.semana_inicio = i.semana_inicio
JOIN `informe_versiones` v ON v.id_informe = i.id_informe AND v.numero_version = c.version_final
SET i.version_actual = c.version_final,
    i.estado_informe = v.estado_version,
    i.id_revisor_actual = e.id_revisor,
    i.fecha_envio = '2026-11-30 08:30:00',
    i.fecha_ultima_revision = '2026-11-30 10:30:00',
    i.fecha_aprobacion = NULL,
    i.observaciones_abiertas = 1,
    i.contenido_html = JSON_UNQUOTE(JSON_EXTRACT(v.contenido_json, '$.contenido_html')),
    i.hash_contenido = v.hash_contenido
WHERE i.tipo_informe = 'Semanal';

INSERT INTO `informe_historial_estados`
  (`id_informe`, `estado_anterior`, `estado_nuevo`, `id_usuario`, `motivo`, `fecha_cambio`)
SELECT i.id_informe, 'Borrador', 'Enviado', i.id_usuario,
       'El autor envio el informe semanal para revision.',
       '2026-11-30 08:30:00'
FROM `informes` i
JOIN `_seed_equipo` e ON e.id_usuario = i.id_usuario AND e.id_proyecto = i.id_proyecto
JOIN `_seed_revision_cases` c ON c.dni = e.dni AND c.semana_inicio = i.semana_inicio
WHERE i.tipo_informe = 'Semanal'
  AND NOT EXISTS (
    SELECT 1 FROM `informe_historial_estados` h
    WHERE h.id_informe = i.id_informe AND h.estado_nuevo = 'Enviado'
  );

INSERT INTO `informe_historial_estados`
  (`id_informe`, `estado_anterior`, `estado_nuevo`, `id_usuario`, `motivo`, `fecha_cambio`)
SELECT i.id_informe, 'Enviado', 'En Revision', e.id_revisor,
       'La jefatura inicio la revision del informe semanal.',
       '2026-11-30 09:00:00'
FROM `informes` i
JOIN `_seed_equipo` e ON e.id_usuario = i.id_usuario AND e.id_proyecto = i.id_proyecto
JOIN `_seed_revision_cases` c ON c.dni = e.dni AND c.semana_inicio = i.semana_inicio
WHERE i.tipo_informe = 'Semanal'
  AND NOT EXISTS (
    SELECT 1 FROM `informe_historial_estados` h
    WHERE h.id_informe = i.id_informe AND h.estado_nuevo = 'En Revision'
  );

INSERT INTO `informe_historial_estados`
  (`id_informe`, `estado_anterior`, `estado_nuevo`, `id_usuario`, `motivo`, `fecha_cambio`)
SELECT i.id_informe, 'En Revision', 'Observado', e.id_revisor,
       'Se solicitaron evidencias de calidad y el desglose del avance por frente.',
       '2026-11-30 10:30:00'
FROM `informes` i
JOIN `_seed_equipo` e ON e.id_usuario = i.id_usuario AND e.id_proyecto = i.id_proyecto
JOIN `_seed_revision_cases` c ON c.dni = e.dni AND c.semana_inicio = i.semana_inicio
WHERE i.tipo_informe = 'Semanal'
  AND NOT EXISTS (
    SELECT 1 FROM `informe_historial_estados` h
    WHERE h.id_informe = i.id_informe AND h.estado_nuevo = 'Observado'
  );

INSERT INTO `informe_historial_estados`
  (`id_informe`, `estado_anterior`, `estado_nuevo`, `id_usuario`, `motivo`, `fecha_cambio`)
SELECT i.id_informe, 'Observado', 'En Correccion', i.id_usuario,
       'El autor envio una version corregida para nueva revision.',
       '2026-12-01 08:15:00'
FROM `informes` i
JOIN `_seed_equipo` e ON e.id_usuario = i.id_usuario AND e.id_proyecto = i.id_proyecto
JOIN `_seed_revision_cases` c ON c.dni = e.dni AND c.semana_inicio = i.semana_inicio
WHERE i.tipo_informe = 'Semanal'
  AND c.version_final = 3
  AND NOT EXISTS (
    SELECT 1 FROM `informe_historial_estados` h
    WHERE h.id_informe = i.id_informe AND h.estado_nuevo = 'En Correccion'
  );

INSERT INTO `informe_observaciones`
  (`id_informe`, `id_version`, `id_revisor`, `seccion`, `observacion`, `prioridad`,
   `estado_observacion`, `id_version_subsanacion`, `id_usuario_subsana`,
   `comentario_subsanacion`, `fecha_registro`, `fecha_subsanacion`)
SELECT i.id_informe, v2.id_version, e.id_revisor, 'Actividades',
       'Adjuntar el registro de control de calidad y separar el avance por frente de trabajo.',
       'Alta',
       CASE WHEN c.version_final = 3 THEN 'En Proceso' ELSE 'Pendiente' END,
       v3.id_version,
       CASE WHEN c.version_final = 3 THEN i.id_usuario ELSE NULL END,
       CASE WHEN c.version_final = 3 THEN 'Se agregaron las evidencias disponibles; queda pendiente la validacion final.' ELSE NULL END,
       '2026-11-30 10:35:00',
       CASE WHEN c.version_final = 3 THEN '2026-12-01 08:15:00' ELSE NULL END
FROM `informes` i
JOIN `_seed_equipo` e ON e.id_usuario = i.id_usuario AND e.id_proyecto = i.id_proyecto
JOIN `_seed_revision_cases` c ON c.dni = e.dni AND c.semana_inicio = i.semana_inicio
JOIN `informe_versiones` v2 ON v2.id_informe = i.id_informe AND v2.numero_version = 2
LEFT JOIN `informe_versiones` v3 ON v3.id_informe = i.id_informe AND v3.numero_version = 3
WHERE i.tipo_informe = 'Semanal'
  AND NOT EXISTS (
    SELECT 1 FROM `informe_observaciones` o
    WHERE o.id_informe = i.id_informe
      AND o.id_version = v2.id_version
      AND o.seccion = 'Actividades'
  );

INSERT INTO `informe_observacion_eventos`
  (`id_observacion`, `id_usuario`, `accion`, `detalle`, `fecha_evento`)
SELECT o.id_observacion, o.id_revisor, 'Creada',
       'La jefatura solicita completar evidencia de calidad y desglose de actividades.',
       '2026-11-30 10:35:00'
FROM `informe_observaciones` o
JOIN `informes` i ON i.id_informe = o.id_informe
JOIN `_seed_equipo` e ON e.id_usuario = i.id_usuario AND e.id_proyecto = i.id_proyecto
JOIN `_seed_revision_cases` c ON c.dni = e.dni AND c.semana_inicio = i.semana_inicio
WHERE NOT EXISTS (
  SELECT 1 FROM `informe_observacion_eventos` ev
  WHERE ev.id_observacion = o.id_observacion AND ev.accion = 'Creada'
);

INSERT INTO `informe_observacion_eventos`
  (`id_observacion`, `id_usuario`, `accion`, `detalle`, `fecha_evento`)
SELECT o.id_observacion, i.id_usuario, 'Marcada_Subsanada',
       'El autor adjunto las evidencias disponibles y envio una nueva version.',
       '2026-12-01 08:15:00'
FROM `informe_observaciones` o
JOIN `informes` i ON i.id_informe = o.id_informe
JOIN `_seed_equipo` e ON e.id_usuario = i.id_usuario AND e.id_proyecto = i.id_proyecto
JOIN `_seed_revision_cases` c ON c.dni = e.dni AND c.semana_inicio = i.semana_inicio
WHERE c.version_final = 3
  AND NOT EXISTS (
    SELECT 1 FROM `informe_observacion_eventos` ev
    WHERE ev.id_observacion = o.id_observacion AND ev.accion = 'Marcada_Subsanada'
  );

INSERT INTO `informe_cambios`
  (`id_observacion`, `id_version_anterior`, `id_version_nueva`, `seccion`,
   `campo`, `valor_anterior`, `valor_nuevo`, `fecha_cambio`)
SELECT o.id_observacion, v2.id_version, v3.id_version, 'Actividades',
       'evidencia_control_calidad',
       'No se adjunto registro de control de calidad ni avance separado por frente.',
       'Se incorporaron evidencias de calidad y el avance se organizo por frente.',
       '2026-12-01 08:15:00'
FROM `informes` i
JOIN `_seed_equipo` e ON e.id_usuario = i.id_usuario AND e.id_proyecto = i.id_proyecto
JOIN `_seed_revision_cases` c ON c.dni = e.dni AND c.semana_inicio = i.semana_inicio
JOIN `informe_versiones` v2 ON v2.id_informe = i.id_informe AND v2.numero_version = 2
JOIN `informe_versiones` v3 ON v3.id_informe = i.id_informe AND v3.numero_version = 3
JOIN `informe_observaciones` o ON o.id_informe = i.id_informe AND o.id_version = v2.id_version
WHERE c.version_final = 3
  AND NOT EXISTS (
    SELECT 1 FROM `informe_cambios` cambios
    WHERE cambios.id_version_anterior = v2.id_version
      AND cambios.id_version_nueva = v3.id_version
      AND cambios.campo = 'evidencia_control_calidad'
  );

-- Enlace diario <-> semanal dentro de los snapshots de version:
-- 1) Los informes DIARIOS guardan sus actividades (informe_detalles) en el snapshot.
--    MariaDB 10.4 no tiene JSON_ARRAYAGG: se arma el arreglo con GROUP_CONCAT y se
--    incrusta como JSON real con JSON_QUERY(..., '$').
UPDATE `informe_versiones` v
JOIN `informes` i ON i.id_informe = v.id_informe
SET v.contenido_json = JSON_SET(
      v.contenido_json,
      '$.actividades',
      JSON_QUERY(
        COALESCE((
          SELECT CONCAT('[', GROUP_CONCAT(JSON_OBJECT(
            'id_detalle', d.id_detalle,
            'titulo', d.titulo_actividad,
            'descripcion', d.descripcion_actividad,
            'descripcion_es_html', d.descripcion_es_html,
            'orden', d.orden,
            'fotos', JSON_ARRAY())
            ORDER BY d.orden SEPARATOR ','), ']')
          FROM `informe_detalles` d
          WHERE d.id_informe = i.id_informe
        ), '[]'),
        '$')
    )
WHERE i.tipo_informe = 'Diario';

-- 2) Los informes SEMANALES guardan en '$.informes_diarios' el cuerpo de la semana:
--    cada diario ligado (mismo usuario, proyecto y rango lunes..domingo) con sus actividades.
UPDATE `informe_versiones` v
JOIN `informes` i ON i.id_informe = v.id_informe
SET v.contenido_json = JSON_SET(
      v.contenido_json,
      '$.informes_diarios',
      JSON_QUERY(
        COALESCE((
          SELECT CONCAT('[', GROUP_CONCAT(JSON_OBJECT(
            'meta', JSON_OBJECT(
              'id_informe', di.id_informe,
              'tipo_informe', 'Diario',
              'id_proyecto', di.id_proyecto,
              'fecha_informe', di.fecha_informe,
              'estado_informe', di.estado_informe,
              'version_actual', di.version_actual),
            'titulo', di.titulo_informe,
            'contenido_html', di.contenido_html,
            'revision', JSON_OBJECT('observaciones', JSON_ARRAY()))
            ORDER BY di.fecha_informe SEPARATOR ','), ']')
          FROM `informes` di
          WHERE di.id_usuario = i.id_usuario
            AND di.id_proyecto = i.id_proyecto
            AND di.tipo_informe = 'Diario'
            AND di.fecha_informe BETWEEN i.semana_inicio AND i.fecha_informe
        ), '[]'),
        '$')
    )
WHERE i.tipo_informe = 'Semanal';

-- 3) Recalcula los hashes tras enriquecer el contenido de cada version e informe.
UPDATE `informe_versiones` SET hash_contenido = SHA2(contenido_json, 256);

UPDATE `informes` i
JOIN `informe_versiones` v ON v.id_informe = i.id_informe AND v.numero_version = i.version_actual
SET i.hash_contenido = v.hash_contenido;

-- Aviso de envio semanal a Gerencia General y al Residente del proyecto.
INSERT INTO `notificacion_informe`
  (`id_destinatario`, `id_origen`, `id_informe`, `id_proyecto`, `tipo`, `categoria`,
   `asunto`, `mensaje`, `enlace`, `leida`, `fecha_lectura`, `fecha_creacion`)
SELECT t.id_destinatario, h.id_usuario, i.id_informe, i.id_proyecto,
       'informe_enviado', 'Informe', 'Informe semanal pendiente de revisión',
       CONCAT(
         'Envió el informe semanal de la semana del ',
         DATE_FORMAT(DATE_SUB(i.fecha_informe, INTERVAL WEEKDAY(i.fecha_informe) DAY), '%d/%m/%Y'),
         ' al ', DATE_FORMAT(i.fecha_informe, '%d/%m/%Y'),
         '. Proyecto: ', p.nombre_proyecto, '. Título: ', i.titulo_informe,
         '. Requiere revisión.'
       ),
       CONCAT('index.php?uri=informes/validarInforme&id=', i.id_informe),
       CASE WHEN i.estado_informe IN ('Enviado', 'En Revision') THEN 0 ELSE 1 END,
       CASE WHEN i.estado_informe IN ('Enviado', 'En Revision') THEN NULL
            ELSE LEAST(DATE_ADD(h.fecha_cambio, INTERVAL 1 HOUR), '2026-12-04 00:45:00') END,
       LEAST(h.fecha_cambio, '2026-12-04 00:45:00')
FROM `informe_historial_estados` h
JOIN `informes` i ON i.id_informe = h.id_informe AND i.tipo_informe = 'Semanal'
JOIN `proyectos` p ON p.id_proyecto = i.id_proyecto
JOIN (
  SELECT hs.id_historial, ap.id_usuario AS id_destinatario
  FROM `informe_historial_estados` hs
  JOIN `informes` semanal ON semanal.id_informe = hs.id_informe
  JOIN `asignaciones_proyecto` ap ON ap.id_proyecto = semanal.id_proyecto
  JOIN `usuarios` u ON u.id_usuario = ap.id_usuario AND u.estado = 'Activo'
  JOIN `roles` r ON r.id_rol = u.id_rol
  WHERE semanal.tipo_informe = 'Semanal'
    AND hs.estado_nuevo = 'Enviado'
    AND (
      r.nombre_rol = 'Jefe_Proyectos'
      OR (
        ap.es_responsable = 1
        AND r.nombre_rol IN ('Residente_Obra', 'Supervisor_Campo')
      )
    )
  UNION
  SELECT hs.id_historial, gerente.id_usuario AS id_destinatario
  FROM `informe_historial_estados` hs
  JOIN `informes` semanal ON semanal.id_informe = hs.id_informe
  JOIN `usuarios` gerente ON gerente.estado = 'Activo'
  JOIN `roles` rol_gerente ON rol_gerente.id_rol = gerente.id_rol
                           AND rol_gerente.nombre_rol = 'Gerente_General'
  WHERE semanal.tipo_informe = 'Semanal'
    AND hs.estado_nuevo = 'Enviado'
    AND NOT EXISTS (
      SELECT 1
      FROM `asignaciones_proyecto` ap_gerente
      JOIN `usuarios` asignado ON asignado.id_usuario = ap_gerente.id_usuario
                               AND asignado.estado = 'Activo'
      JOIN `roles` rol_asignado ON rol_asignado.id_rol = asignado.id_rol
                                AND rol_asignado.nombre_rol = 'Gerente_General'
      WHERE ap_gerente.id_proyecto = semanal.id_proyecto
    )
) t ON t.id_historial = h.id_historial
WHERE h.estado_nuevo = 'Enviado'
  AND h.id_usuario <> t.id_destinatario
  AND NOT EXISTS (
    SELECT 1 FROM `notificacion_informe` n
    WHERE n.id_destinatario = t.id_destinatario
      AND n.id_informe = i.id_informe
      AND n.id_origen = h.id_usuario
      AND n.tipo = 'informe_enviado'
      AND n.fecha_creacion = LEAST(h.fecha_cambio, '2026-12-04 00:45:00')
  );

-- Aviso al autor cuando la revisión observa o aprueba un informe.
INSERT INTO `notificacion_informe`
  (`id_destinatario`, `id_origen`, `id_informe`, `id_proyecto`, `tipo`, `categoria`,
   `asunto`, `mensaje`, `enlace`, `leida`, `fecha_lectura`, `fecha_creacion`)
SELECT i.id_usuario, h.id_usuario, i.id_informe, i.id_proyecto,
       CASE WHEN h.estado_nuevo = 'Observado' THEN 'informe_observacion' ELSE 'informe_aprobado' END,
       'Informe',
       CASE WHEN h.estado_nuevo = 'Observado' THEN 'Tu informe necesita subsanación'
            ELSE 'Tu informe fue aprobado' END,
       CASE WHEN h.estado_nuevo = 'Observado'
         THEN CONCAT(
           'Registró una revisión con ',
           GREATEST(COALESCE(obs.total, i.observaciones_abiertas, 0), 1),
           ' observación(es) en tu ',
           CASE WHEN i.tipo_informe = 'Semanal' THEN 'informe semanal' ELSE 'informe diario' END,
           ' del ', DATE_FORMAT(i.fecha_informe, '%d/%m/%Y'),
           '. Necesita subsanar las observaciones.'
         )
         ELSE CONCAT(
           'Aprobó tu ',
           CASE WHEN i.tipo_informe = 'Semanal' THEN 'informe semanal' ELSE 'informe diario' END,
           ' del ', DATE_FORMAT(i.fecha_informe, '%d/%m/%Y'), '.'
         )
       END,
       CASE WHEN h.estado_nuevo = 'Observado'
         THEN CASE WHEN i.tipo_informe = 'Semanal'
           THEN CONCAT('index.php?uri=informes/informeSemanal&fecha=', i.fecha_informe, '&proyecto=', i.id_proyecto)
           ELSE CONCAT('index.php?uri=informes/informeDiario&fecha=', i.fecha_informe, '&proyecto=', i.id_proyecto)
         END
         ELSE CASE WHEN i.tipo_informe = 'Semanal'
           THEN CONCAT('index.php?uri=informes/informeSemanalImprimir&id=', i.id_informe, '&proyecto=', i.id_proyecto)
           ELSE CONCAT('index.php?uri=informes/verInformeDiario&id=', i.id_informe)
         END
       END,
       CASE WHEN h.estado_nuevo = 'Observado'
         THEN CASE WHEN i.estado_informe IN ('En Correccion', 'Aprobado') THEN 1 ELSE 0 END
         ELSE CASE WHEN DATE(h.fecha_cambio) < '2026-12-04' THEN 1 ELSE 0 END
       END,
       CASE WHEN (h.estado_nuevo = 'Observado' AND i.estado_informe IN ('En Correccion', 'Aprobado'))
                  OR (h.estado_nuevo = 'Aprobado' AND DATE(h.fecha_cambio) < '2026-12-04')
         THEN LEAST(DATE_ADD(h.fecha_cambio, INTERVAL 1 HOUR), '2026-12-04 00:45:00')
         ELSE NULL
       END,
       LEAST(h.fecha_cambio, '2026-12-04 00:45:00')
FROM `informe_historial_estados` h
JOIN `informes` i ON i.id_informe = h.id_informe
LEFT JOIN (
  SELECT id_informe, COUNT(*) AS total
  FROM `informe_observaciones`
  WHERE estado_observacion NOT IN ('Cerrada', 'Rechazada')
  GROUP BY id_informe
) obs ON obs.id_informe = i.id_informe
WHERE h.estado_nuevo IN ('Observado', 'Aprobado')
  AND i.tipo_informe = 'Semanal'
  AND h.id_usuario <> i.id_usuario
  AND NOT EXISTS (
    SELECT 1 FROM `notificacion_informe` n
    WHERE n.id_destinatario = i.id_usuario
      AND n.id_informe = i.id_informe
      AND n.id_origen = h.id_usuario
      AND n.tipo = CASE WHEN h.estado_nuevo = 'Observado'
                        THEN 'informe_observacion' ELSE 'informe_aprobado' END
      AND n.fecha_creacion = LEAST(h.fecha_cambio, '2026-12-04 00:45:00')
  );

-- Aviso a los revisores cuando el autor subsana una observación.
INSERT INTO `notificacion_informe`
  (`id_destinatario`, `id_origen`, `id_informe`, `id_proyecto`, `tipo`, `categoria`,
   `asunto`, `mensaje`, `enlace`, `fecha_creacion`)
SELECT DISTINCT t.id_destinatario, ev.id_usuario, i.id_informe, i.id_proyecto,
       'informe_subsanado', 'Informe', 'Informe listo para nueva revisión',
       CONCAT(
         'Marcó como subsanada una observación del ',
         CASE WHEN i.tipo_informe = 'Semanal' THEN 'informe semanal' ELSE 'informe diario' END,
         ' del ', DATE_FORMAT(i.fecha_informe, '%d/%m/%Y'),
         '. Está listo para una nueva revisión.'
       ),
       CONCAT('index.php?uri=informes/validarInforme&id=', i.id_informe),
       LEAST(ev.fecha_evento, '2026-12-04 00:45:00')
FROM `informe_observacion_eventos` ev
JOIN `informe_observaciones` o ON o.id_observacion = ev.id_observacion
JOIN `informes` i ON i.id_informe = o.id_informe
JOIN (
  SELECT ev2.id_evento, ap.id_usuario AS id_destinatario
  FROM `informe_observacion_eventos` ev2
  JOIN `informe_observaciones` o2 ON o2.id_observacion = ev2.id_observacion
  JOIN `informes` semanal ON semanal.id_informe = o2.id_informe
  JOIN `asignaciones_proyecto` ap ON ap.id_proyecto = semanal.id_proyecto
  JOIN `usuarios` u ON u.id_usuario = ap.id_usuario AND u.estado = 'Activo'
  JOIN `roles` r ON r.id_rol = u.id_rol
  WHERE ev2.accion = 'Marcada_Subsanada'
    AND (
      r.nombre_rol = 'Jefe_Proyectos'
      OR (
        ap.es_responsable = 1
        AND r.nombre_rol IN ('Residente_Obra', 'Supervisor_Campo')
      )
    )
  UNION
  SELECT ev2.id_evento, gerente.id_usuario AS id_destinatario
  FROM `informe_observacion_eventos` ev2
  JOIN `informe_observaciones` o2 ON o2.id_observacion = ev2.id_observacion
  JOIN `informes` semanal ON semanal.id_informe = o2.id_informe
  JOIN `usuarios` gerente ON gerente.estado = 'Activo'
  JOIN `roles` rol_gerente ON rol_gerente.id_rol = gerente.id_rol
                           AND rol_gerente.nombre_rol = 'Gerente_General'
  WHERE ev2.accion = 'Marcada_Subsanada'
    AND NOT EXISTS (
      SELECT 1
      FROM `asignaciones_proyecto` ap_gerente
      JOIN `usuarios` asignado ON asignado.id_usuario = ap_gerente.id_usuario
                               AND asignado.estado = 'Activo'
      JOIN `roles` rol_asignado ON rol_asignado.id_rol = asignado.id_rol
                                AND rol_asignado.nombre_rol = 'Gerente_General'
      WHERE ap_gerente.id_proyecto = semanal.id_proyecto
    )
) t ON t.id_evento = ev.id_evento
WHERE ev.accion = 'Marcada_Subsanada'
  AND i.tipo_informe = 'Semanal'
  AND ev.id_usuario <> t.id_destinatario
  AND NOT EXISTS (
    SELECT 1 FROM `notificacion_informe` n
    WHERE n.id_destinatario = t.id_destinatario
      AND n.id_informe = i.id_informe
      AND n.id_origen = ev.id_usuario
      AND n.tipo = 'informe_subsanado'
      AND n.fecha_creacion = LEAST(ev.fecha_evento, '2026-12-04 00:45:00')
  );

-- Aviso al autor cuando un revisor reabre una observación.
INSERT INTO `notificacion_informe`
  (`id_destinatario`, `id_origen`, `id_informe`, `id_proyecto`, `tipo`, `categoria`,
   `asunto`, `mensaje`, `enlace`, `fecha_creacion`)
SELECT i.id_usuario, ev.id_usuario, i.id_informe, i.id_proyecto,
       'informe_observacion', 'Informe', 'Se reabrió una observación',
       CONCAT(
         'Reabrió una observación de tu ',
         CASE WHEN i.tipo_informe = 'Semanal' THEN 'informe semanal' ELSE 'informe diario' END,
         ' del ', DATE_FORMAT(i.fecha_informe, '%d/%m/%Y'),
         '. Necesita subsanarla.'
       ),
       CASE WHEN i.tipo_informe = 'Semanal'
         THEN CONCAT('index.php?uri=informes/informeSemanal&fecha=', i.fecha_informe, '&proyecto=', i.id_proyecto)
         ELSE CONCAT('index.php?uri=informes/informeDiario&fecha=', i.fecha_informe, '&proyecto=', i.id_proyecto)
       END,
       LEAST(ev.fecha_evento, '2026-12-04 00:45:00')
FROM `informe_observacion_eventos` ev
JOIN `informe_observaciones` o ON o.id_observacion = ev.id_observacion
JOIN `informes` i ON i.id_informe = o.id_informe
WHERE ev.accion = 'Reabierta'
  AND i.tipo_informe = 'Semanal'
  AND ev.id_usuario <> i.id_usuario
  AND NOT EXISTS (
    SELECT 1 FROM `notificacion_informe` n
    WHERE n.id_destinatario = i.id_usuario
      AND n.id_informe = i.id_informe
      AND n.id_origen = ev.id_usuario
      AND n.tipo = 'informe_observacion'
      AND n.asunto = 'Se reabrió una observación'
      AND n.fecha_creacion = LEAST(ev.fecha_evento, '2026-12-04 00:45:00')
  );

-- ---------------------------------------------------------------------------
-- Fase G: unas faltas recientes y COHERENTES. Se registran en dias de la semana
-- en curso sobre proyectos secundarios (donde no hubo marcacion ni informe), de
-- modo que: no existe informe diario ese dia/proyecto, la asistencia queda en
-- 'Falta' y se notifica a la jefatura (categoria 'Asistencia'). Ademas se deja
-- una solicitud de justificacion 'Pendiente' para probar el flujo de aprobacion.
-- ---------------------------------------------------------------------------
CREATE TEMPORARY TABLE `_seed_faltas` (
  `dni` CHAR(8) NOT NULL,
  `proyecto` VARCHAR(150) NOT NULL,
  `fecha` DATE NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO `_seed_faltas` (`dni`, `proyecto`, `fecha`) VALUES
  ('88888801', 'Rehabilitacion vecinal - Huancane', '2026-12-01'),
  ('44444404', 'Infraestructura educativa - Ilave', '2026-12-03'),
  ('66666602', 'Rehabilitacion vecinal - Huancane', '2026-12-02');

-- Alta de la inasistencia (sin marcacion real).
INSERT INTO `asistencias`
  (`id_usuario`, `id_proyecto`, `id_tipo_horario`, `fecha`, `hora_entrada`, `hora_salida`,
   `observaciones`, `estado_asistencia`)
SELECT e.id_usuario, e.id_proyecto, e.id_tipo_horario, f.fecha, '00:00:00', NULL,
       'Inasistencia registrada para gestion de justificacion', 'Falta'
FROM `_seed_faltas` f
JOIN `_seed_equipo` e
  ON e.dni = f.dni
 AND LOWER(TRIM(CONVERT(e.proyecto USING utf8mb4))) COLLATE utf8mb4_unicode_ci
   = LOWER(TRIM(CONVERT(f.proyecto USING utf8mb4))) COLLATE utf8mb4_unicode_ci
WHERE NOT EXISTS (
  SELECT 1 FROM `asistencias` a
  WHERE a.id_usuario = e.id_usuario AND a.id_proyecto = e.id_proyecto AND a.fecha = f.fecha
)
AND NOT EXISTS (
  SELECT 1 FROM `informes` i
  WHERE i.id_usuario = e.id_usuario AND i.id_proyecto = e.id_proyecto
    AND i.tipo_informe = 'Diario' AND i.fecha_informe = f.fecha
);

-- Una de las nuevas faltas queda con justificacion 'Pendiente' (flujo a probar);
-- las demas quedan sin justificar para que la jefatura las observe como pendientes.
INSERT INTO `justificaciones_asistencia`
  (`id_asistencia`, `id_usuario`, `motivo`, `evidencia_ruta`, `estado_aprobacion`,
   `fecha_solicitud`, `revisado_por`, `comentario_admin`)
SELECT a.id_asistencia, a.id_usuario,
       'El colaborador reporto una emergencia familiar y solicito justificar la inasistencia.',
       NULL, 'Pendiente', TIMESTAMP(a.fecha, '09:15:00'), NULL, NULL
FROM `asistencias` a
JOIN `_seed_faltas` f
  ON f.fecha = a.fecha
JOIN `usuarios` u ON u.id_usuario = a.id_usuario
WHERE a.estado_asistencia = 'Falta'
  AND CONVERT(u.dni USING utf8mb4) COLLATE utf8mb4_unicode_ci = '88888801' COLLATE utf8mb4_unicode_ci
  AND NOT EXISTS (
    SELECT 1 FROM `justificaciones_asistencia` j WHERE j.id_asistencia = a.id_asistencia
  );

-- Notificacion a la jefatura/revisor de cada inasistencia reciente sin aprobar.
INSERT INTO `notificacion_informe`
  (`id_destinatario`, `id_origen`, `id_informe`, `id_proyecto`, `tipo`, `categoria`,
   `asunto`, `mensaje`, `enlace`, `leida`, `fecha_creacion`)
SELECT e.id_revisor, a.id_usuario, NULL, a.id_proyecto,
       'sistema', 'Asistencia', 'Inasistencia registrada',
       CONCAT(
         CONCAT_WS(' ', u.nombres, u.apellidos),
         ' no registro asistencia el ', DATE_FORMAT(a.fecha, '%d/%m/%Y'),
         ' en ', pr.nombre_proyecto,
         '. Inasistencia pendiente de justificacion o revision por la jefatura.'
       ),
       'index.php?uri=asistencia/gestionAsistencias',
       0, TIMESTAMP(a.fecha, '08:00:00')
FROM `asistencias` a
JOIN `_seed_equipo` e ON e.id_usuario = a.id_usuario AND e.id_proyecto = a.id_proyecto
JOIN `usuarios` u ON u.id_usuario = a.id_usuario
JOIN `proyectos` pr ON pr.id_proyecto = a.id_proyecto
WHERE a.estado_asistencia = 'Falta'
  AND a.fecha >= '2026-11-23'
  AND e.id_revisor <> a.id_usuario
  AND NOT EXISTS (
    SELECT 1 FROM `notificacion_informe` n
    WHERE n.id_origen = a.id_usuario AND n.id_proyecto = a.id_proyecto
      AND n.categoria = 'Asistencia' AND n.tipo = 'sistema'
      AND DATE(n.fecha_creacion) = a.fecha
  );

COMMIT;

SELECT 'Usuarios demo' AS resumen, COUNT(*) AS cantidad
FROM `usuarios` u
JOIN `_seed_personal` p ON p.dni = u.dni;

SELECT 'Proyectos Puno y alrededores' AS resumen, COUNT(*) AS cantidad
FROM `proyectos`
WHERE `nombre_proyecto` IN (
  'Proyecto de agua potable - Puno',
  'Mejoramiento vial - Juliaca',
  'Infraestructura educativa - Ilave',
  'Rehabilitacion vecinal - Huancane'
);

SELECT `estado_asistencia`, COUNT(*) AS cantidad
FROM `asistencias` a
JOIN `_seed_equipo` e ON e.id_usuario = a.id_usuario AND e.id_proyecto = a.id_proyecto
GROUP BY `estado_asistencia`
ORDER BY `estado_asistencia`;

SELECT `tipo_informe`, `estado_informe`, COUNT(*) AS cantidad
FROM `informes` i
JOIN `_seed_equipo` e ON e.id_usuario = i.id_usuario AND e.id_proyecto = i.id_proyecto
GROUP BY `tipo_informe`, `estado_informe`
ORDER BY `tipo_informe`, `estado_informe`;

SELECT 'Versiones del semanal enriquecido' AS resumen, COUNT(*) AS cantidad
FROM `informe_versiones` v
JOIN `informes` i ON i.id_informe = v.id_informe
JOIN `_seed_equipo` e ON e.id_usuario = i.id_usuario AND e.id_proyecto = i.id_proyecto
WHERE e.dni = '77777701' AND i.tipo_informe = 'Semanal' AND i.semana_inicio = '2026-11-23';

SELECT 'Notificaciones para usuarios demo' AS resumen, COUNT(*) AS cantidad
FROM `notificacion_informe` n
JOIN `_seed_equipo` e ON e.id_usuario = n.id_destinatario;

SELECT n.tipo, n.leida, COUNT(*) AS cantidad
FROM `notificacion_informe` n
JOIN `_seed_equipo` e ON e.id_usuario = n.id_destinatario
GROUP BY n.tipo, n.leida
ORDER BY n.tipo, n.leida;

DROP TEMPORARY TABLE IF EXISTS `_seed_snapshots`;
DROP TEMPORARY TABLE IF EXISTS `_seed_revision_cases`;
DROP TEMPORARY TABLE IF EXISTS `_seed_dias`;
DROP TEMPORARY TABLE IF EXISTS `_seed_equipo`;
DROP TEMPORARY TABLE IF EXISTS `_seed_project_leads`;
DROP TEMPORARY TABLE IF EXISTS `_seed_personal`;
