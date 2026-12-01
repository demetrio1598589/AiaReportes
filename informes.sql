-- Volcado de estructura actual de aiaingen_appusers (MariaDB 10.4).
-- Instalacion limpia: importa este archivo en una base vacia; DROP TABLE
-- reemplaza las tablas existentes. Solo se conservan roles, cuenta Admin y sede central.
-- Login de Admin: DNI 00000000; clave inicial: Kalel123.
-- Las contrasenas se almacenan con password_hash compatible con PHP.

/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;
DROP TABLE IF EXISTS `areas_empresa`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `areas_empresa` (
  `id_area` int(11) NOT NULL AUTO_INCREMENT,
  `nombre_area` varchar(100) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `descripcion_area_empresa` text CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  PRIMARY KEY (`id_area`),
  UNIQUE KEY `nombre_area` (`nombre_area`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `asignaciones_proyecto`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `asignaciones_proyecto` (
  `id_asignacion` int(11) NOT NULL AUTO_INCREMENT,
  `id_proyecto` int(11) NOT NULL,
  `id_usuario` int(11) NOT NULL,
  `fecha_asignacion` timestamp NULL DEFAULT current_timestamp(),
  `es_responsable` tinyint(1) DEFAULT 0,
  PRIMARY KEY (`id_asignacion`),
  UNIQUE KEY `id_proyecto` (`id_proyecto`,`id_usuario`),
  KEY `idx_asignaciones_usuario` (`id_usuario`),
  KEY `idx_asignaciones_proyecto` (`id_proyecto`),
  CONSTRAINT `asignaciones_proyecto_ibfk_1` FOREIGN KEY (`id_proyecto`) REFERENCES `proyectos` (`id_proyecto`) ON DELETE CASCADE,
  CONSTRAINT `asignaciones_proyecto_ibfk_2` FOREIGN KEY (`id_usuario`) REFERENCES `usuarios` (`id_usuario`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `asistencias`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `asistencias` (
  `id_asistencia` int(11) NOT NULL AUTO_INCREMENT,
  `id_usuario` int(11) NOT NULL,
  `id_proyecto` int(11) NOT NULL,
  `id_tipo_horario` int(11) DEFAULT NULL,
  `fecha` date NOT NULL,
  `hora_entrada` time NOT NULL,
  `hora_salida` time DEFAULT NULL,
  `latitud_entrada` decimal(10,8) DEFAULT NULL,
  `longitud_entrada` decimal(11,8) DEFAULT NULL,
  `latitud_salida` decimal(10,8) DEFAULT NULL,
  `longitud_salida` decimal(11,8) DEFAULT NULL,
  `observaciones` text CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `estado_asistencia` enum('Puntual','Tardanza','Falta','Permiso','Justificada') CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT 'Puntual',
  PRIMARY KEY (`id_asistencia`),
  KEY `id_tipo_horario` (`id_tipo_horario`),
  KEY `idx_asistencias_usuario_fecha` (`id_usuario`,`fecha`),
  KEY `idx_asistencias_proyecto` (`id_proyecto`),
  CONSTRAINT `asistencias_ibfk_1` FOREIGN KEY (`id_usuario`) REFERENCES `usuarios` (`id_usuario`) ON DELETE CASCADE,
  CONSTRAINT `asistencias_ibfk_2` FOREIGN KEY (`id_proyecto`) REFERENCES `proyectos` (`id_proyecto`),
  CONSTRAINT `asistencias_ibfk_3` FOREIGN KEY (`id_tipo_horario`) REFERENCES `tipos_horario` (`id_tipo_horario`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `cargos`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `cargos` (
  `id_cargo` int(11) NOT NULL AUTO_INCREMENT,
  `nombre_cargo` varchar(100) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `descripcion_cargo` text CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  PRIMARY KEY (`id_cargo`),
  UNIQUE KEY `nombre_cargo` (`nombre_cargo`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `informe_adjuntos`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `informe_adjuntos` (
  `id_adjunto` int(11) NOT NULL AUTO_INCREMENT,
  `id_informe` int(11) NOT NULL,
  `id_version` int(11) DEFAULT NULL,
  `tipo` enum('Imagen','Documento') NOT NULL,
  `ruta_archivo` varchar(255) NOT NULL,
  `nombre_original` varchar(255) DEFAULT NULL,
  `mime_type` varchar(100) DEFAULT NULL,
  `tamanio_bytes` int(11) DEFAULT NULL,
  `id_usuario` int(11) NOT NULL,
  `fecha_subida` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id_adjunto`),
  KEY `idx_adjunto_informe` (`id_informe`),
  KEY `fk_adjunto_version` (`id_version`),
  KEY `fk_adjunto_usuario` (`id_usuario`),
  CONSTRAINT `fk_adjunto_informe` FOREIGN KEY (`id_informe`) REFERENCES `informes` (`id_informe`) ON UPDATE CASCADE,
  CONSTRAINT `fk_adjunto_usuario` FOREIGN KEY (`id_usuario`) REFERENCES `usuarios` (`id_usuario`) ON UPDATE CASCADE,
  CONSTRAINT `fk_adjunto_version` FOREIGN KEY (`id_version`) REFERENCES `informe_versiones` (`id_version`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `informe_archivos`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `informe_archivos` (
  `id_archivo` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `id_informe` int(11) NOT NULL,
  `id_version` int(11) DEFAULT NULL,
  `id_usuario_archiva` int(11) NOT NULL,
  `estado_anterior` varchar(40) NOT NULL,
  `motivo` enum('Incompleto','Sin correccion') NOT NULL,
  `comentario` text DEFAULT NULL,
  `fecha_archivo` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id_archivo`),
  UNIQUE KEY `uq_archivo_informe` (`id_informe`),
  KEY `idx_archivo_usuario_fecha` (`id_usuario_archiva`,`fecha_archivo`),
  KEY `idx_archivo_version` (`id_version`),
  CONSTRAINT `fk_archivo_informe` FOREIGN KEY (`id_informe`) REFERENCES `informes` (`id_informe`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_archivo_usuario` FOREIGN KEY (`id_usuario_archiva`) REFERENCES `usuarios` (`id_usuario`) ON UPDATE CASCADE,
  CONSTRAINT `fk_archivo_version` FOREIGN KEY (`id_version`) REFERENCES `informe_versiones` (`id_version`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `informe_cambios`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `informe_cambios` (
  `id_cambio` int(11) NOT NULL AUTO_INCREMENT,
  `id_observacion` int(11) DEFAULT NULL,
  `id_version_anterior` int(11) NOT NULL,
  `id_version_nueva` int(11) NOT NULL,
  `seccion` varchar(50) NOT NULL,
  `campo` varchar(100) NOT NULL,
  `valor_anterior` mediumtext DEFAULT NULL,
  `valor_nuevo` mediumtext DEFAULT NULL,
  `fecha_cambio` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id_cambio`),
  KEY `idx_cambio_observacion` (`id_observacion`),
  KEY `idx_cambio_versiones` (`id_version_anterior`,`id_version_nueva`),
  KEY `fk_cambio_version_nueva` (`id_version_nueva`),
  CONSTRAINT `fk_cambio_observacion` FOREIGN KEY (`id_observacion`) REFERENCES `informe_observaciones` (`id_observacion`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_cambio_version_anterior` FOREIGN KEY (`id_version_anterior`) REFERENCES `informe_versiones` (`id_version`) ON UPDATE CASCADE,
  CONSTRAINT `fk_cambio_version_nueva` FOREIGN KEY (`id_version_nueva`) REFERENCES `informe_versiones` (`id_version`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `informe_detalles`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `informe_detalles` (
  `id_detalle` int(11) NOT NULL AUTO_INCREMENT,
  `id_informe` int(11) NOT NULL,
  `titulo_actividad` varchar(255) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `descripcion_actividad` text CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `descripcion_es_html` tinyint(1) NOT NULL DEFAULT 0,
  `orden` int(11) DEFAULT 1,
  PRIMARY KEY (`id_detalle`),
  KEY `id_informe` (`id_informe`),
  CONSTRAINT `informe_detalles_ibfk_1` FOREIGN KEY (`id_informe`) REFERENCES `informes` (`id_informe`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `informe_fotos`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `informe_fotos` (
  `id_foto` int(11) NOT NULL AUTO_INCREMENT,
  `id_detalle` int(11) NOT NULL,
  `ruta_archivo` varchar(255) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `comentario` varchar(255) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `fecha_subida` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id_foto`),
  KEY `id_detalle` (`id_detalle`),
  CONSTRAINT `informe_fotos_ibfk_1` FOREIGN KEY (`id_detalle`) REFERENCES `informe_detalles` (`id_detalle`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `informe_historial_estados`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `informe_historial_estados` (
  `id_historial` int(11) NOT NULL AUTO_INCREMENT,
  `id_informe` int(11) NOT NULL,
  `estado_anterior` varchar(30) DEFAULT NULL,
  `estado_nuevo` varchar(30) NOT NULL,
  `id_usuario` int(11) NOT NULL,
  `motivo` text DEFAULT NULL,
  `fecha_cambio` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id_historial`),
  KEY `idx_historial_informe_fecha` (`id_informe`,`fecha_cambio`),
  KEY `fk_historial_usuario` (`id_usuario`),
  CONSTRAINT `fk_historial_informe` FOREIGN KEY (`id_informe`) REFERENCES `informes` (`id_informe`) ON UPDATE CASCADE,
  CONSTRAINT `fk_historial_usuario` FOREIGN KEY (`id_usuario`) REFERENCES `usuarios` (`id_usuario`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `informe_objetivos`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `informe_objetivos` (
  `id_objetivo` int(11) NOT NULL AUTO_INCREMENT,
  `id_texto` int(11) NOT NULL,
  `descripcion_objetivo` text CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `tipo_objetivo` enum('General','Especifico') CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT 'Especifico',
  PRIMARY KEY (`id_objetivo`),
  KEY `id_texto` (`id_texto`),
  CONSTRAINT `informe_objetivos_ibfk_1` FOREIGN KEY (`id_texto`) REFERENCES `informe_textos` (`id_texto`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `informe_observacion_eventos`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `informe_observacion_eventos` (
  `id_evento` int(11) NOT NULL AUTO_INCREMENT,
  `id_observacion` int(11) NOT NULL,
  `id_usuario` int(11) NOT NULL,
  `accion` enum('Creada','Actualizada','Marcada_Subsanada','Reabierta','Cerrada','Comentario') NOT NULL,
  `detalle` text DEFAULT NULL,
  `fecha_evento` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id_evento`),
  KEY `idx_evento_observacion` (`id_observacion`,`fecha_evento`),
  KEY `fk_evento_usuario` (`id_usuario`),
  CONSTRAINT `fk_evento_observacion` FOREIGN KEY (`id_observacion`) REFERENCES `informe_observaciones` (`id_observacion`) ON UPDATE CASCADE,
  CONSTRAINT `fk_evento_usuario` FOREIGN KEY (`id_usuario`) REFERENCES `usuarios` (`id_usuario`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `informe_observaciones`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `informe_observaciones` (
  `id_observacion` int(11) NOT NULL AUTO_INCREMENT,
  `id_informe` int(11) NOT NULL,
  `id_version` int(11) NOT NULL,
  `id_revisor` int(11) NOT NULL,
  `seccion` enum('General','Titulo','Introduccion','Objetivos','Actividades','Conclusiones','Recomendaciones','Lecciones','Fotos','Otro') NOT NULL DEFAULT 'General',
  `id_detalle` int(11) DEFAULT NULL,
  `observacion` text NOT NULL,
  `prioridad` enum('Baja','Media','Alta') NOT NULL DEFAULT 'Media',
  `estado_observacion` enum('Pendiente','En Proceso','Subsanado','Cerrada','Rechazada') NOT NULL DEFAULT 'Pendiente',
  `id_version_subsanacion` int(11) DEFAULT NULL,
  `id_observacion_origen` int(11) DEFAULT NULL,
  `id_usuario_subsana` int(11) DEFAULT NULL,
  `comentario_subsanacion` text DEFAULT NULL,
  `fecha_registro` timestamp NOT NULL DEFAULT current_timestamp(),
  `fecha_actualizacion` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp(),
  `fecha_subsanacion` datetime DEFAULT NULL,
  PRIMARY KEY (`id_observacion`),
  KEY `idx_obs_informe_estado` (`id_informe`,`estado_observacion`),
  KEY `idx_obs_version` (`id_version`),
  KEY `fk_obs_revisor` (`id_revisor`),
  KEY `fk_obs_detalle` (`id_detalle`),
  KEY `fk_obs_version_subsana` (`id_version_subsanacion`),
  KEY `fk_obs_usuario_subsana` (`id_usuario_subsana`),
  KEY `idx_obs_origen` (`id_observacion_origen`),
  CONSTRAINT `fk_obs_detalle` FOREIGN KEY (`id_detalle`) REFERENCES `informe_detalles` (`id_detalle`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_obs_informe` FOREIGN KEY (`id_informe`) REFERENCES `informes` (`id_informe`) ON UPDATE CASCADE,
  CONSTRAINT `fk_obs_origen` FOREIGN KEY (`id_observacion_origen`) REFERENCES `informe_observaciones` (`id_observacion`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_obs_revisor` FOREIGN KEY (`id_revisor`) REFERENCES `usuarios` (`id_usuario`) ON UPDATE CASCADE,
  CONSTRAINT `fk_obs_usuario_subsana` FOREIGN KEY (`id_usuario_subsana`) REFERENCES `usuarios` (`id_usuario`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_obs_version` FOREIGN KEY (`id_version`) REFERENCES `informe_versiones` (`id_version`) ON UPDATE CASCADE,
  CONSTRAINT `fk_obs_version_subsana` FOREIGN KEY (`id_version_subsanacion`) REFERENCES `informe_versiones` (`id_version`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `informe_textos`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `informe_textos` (
  `id_texto` int(11) NOT NULL AUTO_INCREMENT,
  `id_informe` int(11) NOT NULL,
  `introduccion` text CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `objetivos_generales` text CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `objetivos_especificos` text CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `incluir_objetivos_especificos` tinyint(1) NOT NULL DEFAULT 0,
  `conclusiones` text CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `incluir_conclusiones` tinyint(1) NOT NULL DEFAULT 0,
  `recomendaciones` text CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `incluir_recomendaciones` tinyint(1) NOT NULL DEFAULT 0,
  `lecciones_aprendidas` text CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `incluir_lecciones_aprendidas` tinyint(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id_texto`),
  KEY `id_informe` (`id_informe`),
  CONSTRAINT `informe_textos_ibfk_1` FOREIGN KEY (`id_informe`) REFERENCES `informes` (`id_informe`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `informe_versiones`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `informe_versiones` (
  `id_version` int(11) NOT NULL AUTO_INCREMENT,
  `id_informe` int(11) NOT NULL,
  `numero_version` int(11) NOT NULL,
  `id_autor` int(11) NOT NULL,
  `tipo_version` enum('Manual','Revision','Correccion','Aprobacion','Sistema') NOT NULL DEFAULT 'Manual',
  `origen` enum('Autor','Revisor','Sistema') NOT NULL DEFAULT 'Autor',
  `estado_version` enum('Borrador','Enviado','En Revision','Observado','En Correccion','Aprobado') NOT NULL,
  `contenido_json` longtext NOT NULL,
  `hash_contenido` char(64) NOT NULL,
  `comentario_cambio` text DEFAULT NULL,
  `id_version_origen` int(11) DEFAULT NULL,
  `fecha_creacion` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id_version`),
  UNIQUE KEY `uq_informe_version` (`id_informe`,`numero_version`),
  KEY `idx_version_informe_fecha` (`id_informe`,`fecha_creacion`),
  KEY `fk_version_autor` (`id_autor`),
  KEY `fk_version_origen` (`id_version_origen`),
  CONSTRAINT `fk_version_autor` FOREIGN KEY (`id_autor`) REFERENCES `usuarios` (`id_usuario`) ON UPDATE CASCADE,
  CONSTRAINT `fk_version_informe` FOREIGN KEY (`id_informe`) REFERENCES `informes` (`id_informe`) ON UPDATE CASCADE,
  CONSTRAINT `fk_version_origen` FOREIGN KEY (`id_version_origen`) REFERENCES `informe_versiones` (`id_version`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `informes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `informes` (
  `id_informe` int(11) NOT NULL AUTO_INCREMENT,
  `id_asistencia` int(11) DEFAULT NULL,
  `id_usuario` int(11) NOT NULL,
  `tipo_informe` enum('Diario','Semanal','Mensual') CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT 'Diario',
  `id_proyecto` int(11) NOT NULL,
  `fecha_informe` date NOT NULL,
  `semana_inicio` date DEFAULT NULL,
  `titulo_informe` varchar(255) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `contenido_html` longtext DEFAULT NULL,
  `contenido_actualizado_en` datetime DEFAULT NULL,
  `version_actual` int(11) NOT NULL DEFAULT 1,
  `id_revisor_actual` int(11) DEFAULT NULL,
  `id_area` int(11) DEFAULT NULL,
  `fecha_envio` datetime DEFAULT NULL,
  `fecha_ultima_revision` datetime DEFAULT NULL,
  `fecha_aprobacion` datetime DEFAULT NULL,
  `observaciones_abiertas` int(11) NOT NULL DEFAULT 0,
  `hash_contenido` char(64) DEFAULT NULL,
  `origen_informe` enum('Normal','Retroactivo','Sin Asistencia') NOT NULL DEFAULT 'Normal',
  `generado_sin_asistencia` tinyint(1) NOT NULL DEFAULT 0,
  `motivo_generacion` text DEFAULT NULL,
  `id_usuario_generador` int(11) DEFAULT NULL,
  `fecha_generacion` datetime DEFAULT NULL,
  `estado_informe` enum('Borrador','Enviado','En Revision','Observado','En Correccion','Aprobado','Archivado') DEFAULT 'Borrador',
  `fecha_creacion` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id_informe`),
  UNIQUE KEY `uq_informe_semanal_proyecto` (`id_usuario`,`id_proyecto`,`semana_inicio`),
  KEY `id_asistencia` (`id_asistencia`),
  KEY `idx_informes_usuario_fecha` (`id_usuario`,`fecha_informe`),
  KEY `idx_informes_proyecto` (`id_proyecto`),
  KEY `idx_informes_estado` (`estado_informe`),
  KEY `idx_informes_proyecto_fecha` (`id_proyecto`,`fecha_informe`),
  KEY `fk_informes_revisor` (`id_revisor_actual`),
  KEY `fk_informes_area` (`id_area`),
  KEY `fk_informes_generador` (`id_usuario_generador`),
  KEY `idx_informes_origen_fecha` (`origen_informe`,`fecha_informe`),
  CONSTRAINT `fk_informes_area` FOREIGN KEY (`id_area`) REFERENCES `areas_empresa` (`id_area`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_informes_generador` FOREIGN KEY (`id_usuario_generador`) REFERENCES `usuarios` (`id_usuario`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_informes_revisor` FOREIGN KEY (`id_revisor_actual`) REFERENCES `usuarios` (`id_usuario`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `informes_ibfk_1` FOREIGN KEY (`id_asistencia`) REFERENCES `asistencias` (`id_asistencia`) ON DELETE SET NULL,
  CONSTRAINT `informes_ibfk_2` FOREIGN KEY (`id_proyecto`) REFERENCES `proyectos` (`id_proyecto`),
  CONSTRAINT `informes_ibfk_3` FOREIGN KEY (`id_usuario`) REFERENCES `usuarios` (`id_usuario`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `justificaciones_asistencia`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `justificaciones_asistencia` (
  `id_justificacion` int(11) NOT NULL AUTO_INCREMENT,
  `id_asistencia` int(11) NOT NULL,
  `id_usuario` int(11) NOT NULL,
  `motivo` text CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `evidencia_ruta` varchar(255) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `estado_aprobacion` enum('Pendiente','Aprobado','Rechazado') CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT 'Pendiente',
  `fecha_solicitud` timestamp NULL DEFAULT current_timestamp(),
  `revisado_por` int(11) DEFAULT NULL,
  `comentario_admin` text CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  PRIMARY KEY (`id_justificacion`),
  UNIQUE KEY `id_asistencia` (`id_asistencia`,`id_usuario`),
  KEY `id_usuario` (`id_usuario`),
  KEY `revisado_por` (`revisado_por`),
  KEY `idx_just_asistencia` (`id_asistencia`),
  CONSTRAINT `justificaciones_asistencia_ibfk_1` FOREIGN KEY (`id_asistencia`) REFERENCES `asistencias` (`id_asistencia`) ON DELETE CASCADE,
  CONSTRAINT `justificaciones_asistencia_ibfk_2` FOREIGN KEY (`id_usuario`) REFERENCES `usuarios` (`id_usuario`),
  CONSTRAINT `justificaciones_asistencia_ibfk_3` FOREIGN KEY (`revisado_por`) REFERENCES `usuarios` (`id_usuario`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `justificaciones_informes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `justificaciones_informes` (
  `id_justificacion` int(11) NOT NULL AUTO_INCREMENT,
  `id_informe` int(11) NOT NULL,
  `id_usuario` int(11) NOT NULL,
  `motivo` text CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `evidencia_ruta` varchar(255) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `estado_aprobacion` enum('Pendiente','Aprobado','Rechazado') CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT 'Pendiente',
  `fecha_solicitud` timestamp NULL DEFAULT current_timestamp(),
  `revisado_por` int(11) DEFAULT NULL,
  `comentario_admin` text CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  PRIMARY KEY (`id_justificacion`),
  UNIQUE KEY `id_informe` (`id_informe`,`id_usuario`),
  KEY `id_usuario` (`id_usuario`),
  KEY `revisado_por` (`revisado_por`),
  KEY `idx_just_informe` (`id_informe`),
  CONSTRAINT `justificaciones_informes_ibfk_1` FOREIGN KEY (`id_informe`) REFERENCES `informes` (`id_informe`) ON DELETE CASCADE,
  CONSTRAINT `justificaciones_informes_ibfk_2` FOREIGN KEY (`id_usuario`) REFERENCES `usuarios` (`id_usuario`),
  CONSTRAINT `justificaciones_informes_ibfk_3` FOREIGN KEY (`revisado_por`) REFERENCES `usuarios` (`id_usuario`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `notificacion_informe`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `notificacion_informe` (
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
  CONSTRAINT `fk_notif_informe` FOREIGN KEY (`id_informe`) REFERENCES `informes` (`id_informe`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_notif_origen` FOREIGN KEY (`id_origen`) REFERENCES `usuarios` (`id_usuario`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_notif_proyecto` FOREIGN KEY (`id_proyecto`) REFERENCES `proyectos` (`id_proyecto`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `notificacion_recordatorio_log`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `notificacion_recordatorio_log` (
  `id_destinatario` int(11) NOT NULL,
  `clave_evento` varchar(160) NOT NULL,
  `id_notificacion` bigint(20) unsigned DEFAULT NULL,
  `fecha_procesamiento` date NOT NULL,
  PRIMARY KEY (`id_destinatario`,`clave_evento`),
  KEY `idx_recordatorio_fecha` (`id_destinatario`,`fecha_procesamiento`),
  KEY `idx_recordatorio_notificacion` (`id_notificacion`),
  CONSTRAINT `fk_recordatorio_destinatario` FOREIGN KEY (`id_destinatario`) REFERENCES `usuarios` (`id_usuario`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_recordatorio_notificacion` FOREIGN KEY (`id_notificacion`) REFERENCES `notificacion_informe` (`id_notificacion`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `proyectos`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `proyectos` (
  `id_proyecto` int(11) NOT NULL AUTO_INCREMENT,
  `nombre_proyecto` varchar(150) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `ubicacion_nombre` varchar(255) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `latitud_centro` decimal(10,8) NOT NULL,
  `longitud_centro` decimal(11,8) NOT NULL,
  `radio_permitido_metros` int(11) DEFAULT 100,
  `tipo_lugar` enum('Obra','Oficina','Remoto') CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT 'Obra',
  `estado_proyecto` enum('Activo','Finalizado','Pausado') CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT 'Activo',
  `fecha_inicio` date DEFAULT NULL,
  `fecha_fin_estimada` date DEFAULT NULL,
  `fecha_fin_indeterminada` tinyint(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id_proyecto`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `roles`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `roles` (
  `id_rol` int(11) NOT NULL AUTO_INCREMENT,
  `nombre_rol` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `descripcion_rol` text CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  PRIMARY KEY (`id_rol`),
  UNIQUE KEY `nombre_rol` (`nombre_rol`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `schema_migrations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `schema_migrations` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `migracion` varchar(255) NOT NULL,
  `checksum` char(64) NOT NULL,
  `fecha_aplicacion` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_schema_migrations_migracion` (`migracion`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `sessiones`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `sessiones` (
  `id_sesion` int(11) NOT NULL AUTO_INCREMENT,
  `id_usuario` int(11) NOT NULL,
  `token_sesion` varchar(255) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `ip_acceso` varchar(45) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `dispositivo_info` varchar(255) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `ultima_actividad` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `fecha_expiracion` timestamp NULL DEFAULT (current_timestamp() + interval 3 month),
  PRIMARY KEY (`id_sesion`),
  UNIQUE KEY `token_sesion` (`token_sesion`),
  KEY `idx_sessiones_usuario` (`id_usuario`),
  CONSTRAINT `sessiones_ibfk_1` FOREIGN KEY (`id_usuario`) REFERENCES `usuarios` (`id_usuario`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `tipos_horario`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `tipos_horario` (
  `id_tipo_horario` int(11) NOT NULL AUTO_INCREMENT,
  `nombre` varchar(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `descripcion` text CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `hora_entrada_esperada` time DEFAULT NULL,
  `hora_salida_esperada` time DEFAULT NULL,
  `tolerancia_minutos` int(11) DEFAULT 15,
  PRIMARY KEY (`id_tipo_horario`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `usuarios`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `usuarios` (
  `id_usuario` int(11) NOT NULL AUTO_INCREMENT,
  `id_rol` int(11) NOT NULL,
  `nombres` varchar(100) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `apellidos` varchar(100) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `genero` enum('Masculino','Femenino','Sin asignar','Otro') CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT 'Sin asignar',
  `dni` char(8) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `password_hash` varchar(255) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `telefono` varchar(20) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `direccion` varchar(255) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `correo` varchar(150) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `profesion` varchar(100) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `foto_perfil` varchar(255) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT 'default_user.png',
  `firma_digital` varchar(255) CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `estado` enum('Activo','Inactivo','Suspendido','Archivado') CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT 'Activo',
  `fecha_registro` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id_usuario`),
  UNIQUE KEY `dni` (`dni`),
  UNIQUE KEY `correo` (`correo`),
  KEY `idx_usuarios_rol` (`id_rol`),
  CONSTRAINT `usuarios_ibfk_1` FOREIGN KEY (`id_rol`) REFERENCES `roles` (`id_rol`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `usuarios_areas`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `usuarios_areas` (
  `id_usuario_area` int(11) NOT NULL AUTO_INCREMENT,
  `id_usuario` int(11) NOT NULL,
  `id_area` int(11) NOT NULL,
  `es_principal` tinyint(1) DEFAULT 1,
  PRIMARY KEY (`id_usuario_area`),
  UNIQUE KEY `id_usuario` (`id_usuario`,`id_area`),
  KEY `id_area` (`id_area`),
  CONSTRAINT `usuarios_areas_ibfk_1` FOREIGN KEY (`id_usuario`) REFERENCES `usuarios` (`id_usuario`) ON DELETE CASCADE,
  CONSTRAINT `usuarios_areas_ibfk_2` FOREIGN KEY (`id_area`) REFERENCES `areas_empresa` (`id_area`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `usuarios_cargos`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `usuarios_cargos` (
  `id_usuario_cargo` int(11) NOT NULL AUTO_INCREMENT,
  `id_usuario` int(11) NOT NULL,
  `id_cargo` int(11) NOT NULL,
  `estado_cargo` enum('Activo','Inactivo') CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT 'Activo',
  PRIMARY KEY (`id_usuario_cargo`),
  UNIQUE KEY `id_usuario` (`id_usuario`,`id_cargo`),
  KEY `id_cargo` (`id_cargo`),
  CONSTRAINT `usuarios_cargos_ibfk_1` FOREIGN KEY (`id_usuario`) REFERENCES `usuarios` (`id_usuario`) ON DELETE CASCADE,
  CONSTRAINT `usuarios_cargos_ibfk_2` FOREIGN KEY (`id_cargo`) REFERENCES `cargos` (`id_cargo`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `usuarios_horarios`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `usuarios_horarios` (
  `id_usuario_horario` int(11) NOT NULL AUTO_INCREMENT,
  `id_usuario` int(11) NOT NULL,
  `id_tipo_horario` int(11) NOT NULL,
  `fecha_inicio` date DEFAULT NULL,
  `fecha_fin` date DEFAULT NULL,
  `activo` tinyint(1) DEFAULT 1,
  PRIMARY KEY (`id_usuario_horario`),
  KEY `id_tipo_horario` (`id_tipo_horario`),
  KEY `id_usuario` (`id_usuario`,`fecha_inicio`,`fecha_fin`),
  CONSTRAINT `usuarios_horarios_ibfk_1` FOREIGN KEY (`id_usuario`) REFERENCES `usuarios` (`id_usuario`) ON DELETE CASCADE,
  CONSTRAINT `usuarios_horarios_ibfk_2` FOREIGN KEY (`id_tipo_horario`) REFERENCES `tipos_horario` (`id_tipo_horario`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `vw_cumplimiento_observaciones`;
/*!50001 DROP VIEW IF EXISTS `vw_cumplimiento_observaciones`*/;
SET @saved_cs_client     = @@character_set_client;
SET character_set_client = utf8;
/*!50001 CREATE VIEW `vw_cumplimiento_observaciones` AS SELECT
 1 AS `id_informe`,
  1 AS `fecha_informe`,
  1 AS `id_proyecto`,
  1 AS `estado_informe`,
  1 AS `total_observaciones`,
  1 AS `subsanadas`,
  1 AS `cerradas`,
  1 AS `pendientes`,
  1 AS `porcentaje_cumplimiento` */;
SET character_set_client = @saved_cs_client;
DROP TABLE IF EXISTS `vw_informes_revision`;
/*!50001 DROP VIEW IF EXISTS `vw_informes_revision`*/;
SET @saved_cs_client     = @@character_set_client;
SET character_set_client = utf8;
/*!50001 CREATE VIEW `vw_informes_revision` AS SELECT
 1 AS `id_informe`,
  1 AS `titulo_informe`,
  1 AS `tipo_informe`,
  1 AS `fecha_informe`,
  1 AS `estado_informe`,
  1 AS `id_usuario`,
  1 AS `autor`,
  1 AS `id_proyecto`,
  1 AS `nombre_proyecto`,
  1 AS `id_area`,
  1 AS `nombre_area`,
  1 AS `id_revisor_actual`,
  1 AS `revisor`,
  1 AS `version_actual`,
  1 AS `observaciones_abiertas`,
  1 AS `tipo_ultima_version`,
  1 AS `fecha_ultima_version`,
  1 AS `fecha_envio`,
  1 AS `fecha_ultima_revision`,
  1 AS `fecha_aprobacion` */;
SET character_set_client = @saved_cs_client;
DROP TABLE IF EXISTS `vw_observaciones_seguimiento`;
/*!50001 DROP VIEW IF EXISTS `vw_observaciones_seguimiento`*/;
SET @saved_cs_client     = @@character_set_client;
SET character_set_client = utf8;
/*!50001 CREATE VIEW `vw_observaciones_seguimiento` AS SELECT
 1 AS `id_observacion`,
  1 AS `id_informe`,
  1 AS `fecha_informe`,
  1 AS `estado_informe`,
  1 AS `id_proyecto`,
  1 AS `nombre_proyecto`,
  1 AS `id_version`,
  1 AS `numero_version`,
  1 AS `tipo_version`,
  1 AS `origen`,
  1 AS `id_revisor`,
  1 AS `revisor`,
  1 AS `seccion`,
  1 AS `id_detalle`,
  1 AS `observacion`,
  1 AS `prioridad`,
  1 AS `estado_observacion`,
  1 AS `id_version_subsanacion`,
  1 AS `id_usuario_subsana`,
  1 AS `comentario_subsanacion`,
  1 AS `fecha_registro`,
  1 AS `fecha_actualizacion`,
  1 AS `fecha_subsanacion`,
  1 AS `dias_abiertos` */;
SET character_set_client = @saved_cs_client;
DROP TABLE IF EXISTS `vw_versiones_informe`;
/*!50001 DROP VIEW IF EXISTS `vw_versiones_informe`*/;
SET @saved_cs_client     = @@character_set_client;
SET character_set_client = utf8;
/*!50001 CREATE VIEW `vw_versiones_informe` AS SELECT
 1 AS `id_version`,
  1 AS `id_informe`,
  1 AS `fecha_informe`,
  1 AS `titulo_informe`,
  1 AS `id_proyecto`,
  1 AS `nombre_proyecto`,
  1 AS `numero_version`,
  1 AS `id_autor`,
  1 AS `autor`,
  1 AS `tipo_version`,
  1 AS `origen`,
  1 AS `estado_version`,
  1 AS `hash_contenido`,
  1 AS `comentario_cambio`,
  1 AS `id_version_origen`,
  1 AS `fecha_creacion`,
  1 AS `cambios_registrados` */;
SET character_set_client = @saved_cs_client;
/*!50001 DROP VIEW IF EXISTS `vw_cumplimiento_observaciones`*/;
/*!50001 SET @saved_cs_client          = @@character_set_client */;
/*!50001 SET @saved_cs_results         = @@character_set_results */;
/*!50001 SET @saved_col_connection     = @@collation_connection */;
/*!50001 SET character_set_client      = utf8mb4 */;
/*!50001 SET character_set_results     = utf8mb4 */;
/*!50001 SET collation_connection      = utf8mb4_general_ci */;
/*!50001 CREATE ALGORITHM=UNDEFINED */
/*!50013 SQL SECURITY INVOKER */
/*!50001 VIEW `vw_cumplimiento_observaciones` AS select `i`.`id_informe` AS `id_informe`,`i`.`fecha_informe` AS `fecha_informe`,`i`.`id_proyecto` AS `id_proyecto`,`i`.`estado_informe` AS `estado_informe`,count(`o`.`id_observacion`) AS `total_observaciones`,coalesce(sum(`o`.`estado_observacion` = 'Subsanado'),0) AS `subsanadas`,coalesce(sum(`o`.`estado_observacion` = 'Cerrada'),0) AS `cerradas`,coalesce(sum(`o`.`estado_observacion` in ('Pendiente','En Proceso')),0) AS `pendientes`,case when count(`o`.`id_observacion`) = 0 then 0 else round(sum(`o`.`estado_observacion` in ('Subsanado','Cerrada')) / count(`o`.`id_observacion`) * 100,2) end AS `porcentaje_cumplimiento` from (`informes` `i` left join `informe_observaciones` `o` on(`o`.`id_informe` = `i`.`id_informe`)) group by `i`.`id_informe`,`i`.`fecha_informe`,`i`.`id_proyecto`,`i`.`estado_informe` */;
/*!50001 SET character_set_client      = @saved_cs_client */;
/*!50001 SET character_set_results     = @saved_cs_results */;
/*!50001 SET collation_connection      = @saved_col_connection */;
/*!50001 DROP VIEW IF EXISTS `vw_informes_revision`*/;
/*!50001 SET @saved_cs_client          = @@character_set_client */;
/*!50001 SET @saved_cs_results         = @@character_set_results */;
/*!50001 SET @saved_col_connection     = @@collation_connection */;
/*!50001 SET character_set_client      = utf8mb4 */;
/*!50001 SET character_set_results     = utf8mb4 */;
/*!50001 SET collation_connection      = utf8mb4_general_ci */;
/*!50001 CREATE ALGORITHM=UNDEFINED */
/*!50013 SQL SECURITY INVOKER */
/*!50001 VIEW `vw_informes_revision` AS select `i`.`id_informe` AS `id_informe`,`i`.`titulo_informe` AS `titulo_informe`,`i`.`tipo_informe` AS `tipo_informe`,`i`.`fecha_informe` AS `fecha_informe`,`i`.`estado_informe` AS `estado_informe`,`i`.`id_usuario` AS `id_usuario`,concat_ws(' ',`u`.`nombres`,`u`.`apellidos`) AS `autor`,`i`.`id_proyecto` AS `id_proyecto`,`p`.`nombre_proyecto` AS `nombre_proyecto`,`i`.`id_area` AS `id_area`,`a`.`nombre_area` AS `nombre_area`,`i`.`id_revisor_actual` AS `id_revisor_actual`,concat_ws(' ',`r`.`nombres`,`r`.`apellidos`) AS `revisor`,`i`.`version_actual` AS `version_actual`,`i`.`observaciones_abiertas` AS `observaciones_abiertas`,`v`.`tipo_version` AS `tipo_ultima_version`,`v`.`fecha_creacion` AS `fecha_ultima_version`,`i`.`fecha_envio` AS `fecha_envio`,`i`.`fecha_ultima_revision` AS `fecha_ultima_revision`,`i`.`fecha_aprobacion` AS `fecha_aprobacion` from (((((`informes` `i` join `usuarios` `u` on(`u`.`id_usuario` = `i`.`id_usuario`)) left join `usuarios` `r` on(`r`.`id_usuario` = `i`.`id_revisor_actual`)) left join `proyectos` `p` on(`p`.`id_proyecto` = `i`.`id_proyecto`)) left join `areas_empresa` `a` on(`a`.`id_area` = `i`.`id_area`)) left join `informe_versiones` `v` on(`v`.`id_informe` = `i`.`id_informe` and `v`.`numero_version` = `i`.`version_actual`)) where `i`.`estado_informe` in ('Enviado','En Revision','Observado','En Correccion') */;
/*!50001 SET character_set_client      = @saved_cs_client */;
/*!50001 SET character_set_results     = @saved_cs_results */;
/*!50001 SET collation_connection      = @saved_col_connection */;
/*!50001 DROP VIEW IF EXISTS `vw_observaciones_seguimiento`*/;
/*!50001 SET @saved_cs_client          = @@character_set_client */;
/*!50001 SET @saved_cs_results         = @@character_set_results */;
/*!50001 SET @saved_col_connection     = @@collation_connection */;
/*!50001 SET character_set_client      = utf8mb4 */;
/*!50001 SET character_set_results     = utf8mb4 */;
/*!50001 SET collation_connection      = utf8mb4_general_ci */;
/*!50001 CREATE ALGORITHM=UNDEFINED */
/*!50013 SQL SECURITY INVOKER */
/*!50001 VIEW `vw_observaciones_seguimiento` AS select `o`.`id_observacion` AS `id_observacion`,`o`.`id_informe` AS `id_informe`,`i`.`fecha_informe` AS `fecha_informe`,`i`.`estado_informe` AS `estado_informe`,`i`.`id_proyecto` AS `id_proyecto`,`p`.`nombre_proyecto` AS `nombre_proyecto`,`o`.`id_version` AS `id_version`,`v`.`numero_version` AS `numero_version`,`v`.`tipo_version` AS `tipo_version`,`v`.`origen` AS `origen`,`o`.`id_revisor` AS `id_revisor`,concat_ws(' ',`u`.`nombres`,`u`.`apellidos`) AS `revisor`,`o`.`seccion` AS `seccion`,`o`.`id_detalle` AS `id_detalle`,`o`.`observacion` AS `observacion`,`o`.`prioridad` AS `prioridad`,`o`.`estado_observacion` AS `estado_observacion`,`o`.`id_version_subsanacion` AS `id_version_subsanacion`,`o`.`id_usuario_subsana` AS `id_usuario_subsana`,`o`.`comentario_subsanacion` AS `comentario_subsanacion`,`o`.`fecha_registro` AS `fecha_registro`,`o`.`fecha_actualizacion` AS `fecha_actualizacion`,`o`.`fecha_subsanacion` AS `fecha_subsanacion`,case when `o`.`estado_observacion` in ('Pendiente','En Proceso') then to_days(curdate()) - to_days(cast(`o`.`fecha_registro` as date)) else 0 end AS `dias_abiertos` from ((((`informe_observaciones` `o` join `informes` `i` on(`i`.`id_informe` = `o`.`id_informe`)) join `usuarios` `u` on(`u`.`id_usuario` = `o`.`id_revisor`)) join `informe_versiones` `v` on(`v`.`id_version` = `o`.`id_version`)) left join `proyectos` `p` on(`p`.`id_proyecto` = `i`.`id_proyecto`)) */;
/*!50001 SET character_set_client      = @saved_cs_client */;
/*!50001 SET character_set_results     = @saved_cs_results */;
/*!50001 SET collation_connection      = @saved_col_connection */;
/*!50001 DROP VIEW IF EXISTS `vw_versiones_informe`*/;
/*!50001 SET @saved_cs_client          = @@character_set_client */;
/*!50001 SET @saved_cs_results         = @@character_set_results */;
/*!50001 SET @saved_col_connection     = @@collation_connection */;
/*!50001 SET character_set_client      = utf8mb4 */;
/*!50001 SET character_set_results     = utf8mb4 */;
/*!50001 SET collation_connection      = utf8mb4_general_ci */;
/*!50001 CREATE ALGORITHM=UNDEFINED */
/*!50013 SQL SECURITY INVOKER */
/*!50001 VIEW `vw_versiones_informe` AS select `v`.`id_version` AS `id_version`,`v`.`id_informe` AS `id_informe`,`i`.`fecha_informe` AS `fecha_informe`,`i`.`titulo_informe` AS `titulo_informe`,`i`.`id_proyecto` AS `id_proyecto`,`p`.`nombre_proyecto` AS `nombre_proyecto`,`v`.`numero_version` AS `numero_version`,`v`.`id_autor` AS `id_autor`,concat_ws(' ',`u`.`nombres`,`u`.`apellidos`) AS `autor`,`v`.`tipo_version` AS `tipo_version`,`v`.`origen` AS `origen`,`v`.`estado_version` AS `estado_version`,`v`.`hash_contenido` AS `hash_contenido`,`v`.`comentario_cambio` AS `comentario_cambio`,`v`.`id_version_origen` AS `id_version_origen`,`v`.`fecha_creacion` AS `fecha_creacion`,(select count(0) from `informe_cambios` `c` where `c`.`id_version_nueva` = `v`.`id_version`) AS `cambios_registrados` from (((`informe_versiones` `v` join `informes` `i` on(`i`.`id_informe` = `v`.`id_informe`)) join `usuarios` `u` on(`u`.`id_usuario` = `v`.`id_autor`)) left join `proyectos` `p` on(`p`.`id_proyecto` = `i`.`id_proyecto`)) */;
/*!50001 SET character_set_client      = @saved_cs_client */;
/*!50001 SET character_set_results     = @saved_cs_results */;
/*!50001 SET collation_connection      = @saved_col_connection */;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

START TRANSACTION;

INSERT INTO `roles` (`id_rol`, `nombre_rol`, `descripcion_rol`) VALUES
  (1, 'Admin', 'Administracion general del sistema'),
  (2, 'Gerente_General', 'Direccion general de la empresa'),
  (3, 'Jefe_Proyectos', 'Gestion y seguimiento de proyectos'),
  (4, 'Residente_Obra', 'Responsable tecnico residente de obra'),
  (5, 'Supervisor_Campo', 'Supervision de actividades en campo'),
  (6, 'Administrador_Oficina', 'Administracion de oficina y soporte operativo'),
  (7, 'Empleado', 'Personal operativo y tecnico'),
  (8, 'Practicante', 'Personal en formacion profesional');

INSERT INTO `usuarios`
  (`id_usuario`, `id_rol`, `nombres`, `apellidos`, `genero`, `dni`,
   `password_hash`, `profesion`, `foto_perfil`, `estado`, `fecha_registro`)
VALUES
  (1, 1, 'Administrador', 'AIA', 'Sin asignar', '00000000',
   '$2y$10$tz/jboZkqY.KyZkHTIDR5.mRZW3ArvoEivFZsxzOoY6jbQcIMm1ZW',
   'Administracion de sistemas', 'default_user.png', 'Activo', '2026-10-12 08:00:00');

INSERT INTO `proyectos`
  (`id_proyecto`, `nombre_proyecto`, `ubicacion_nombre`, `latitud_centro`,
   `longitud_centro`, `radio_permitido_metros`, `tipo_lugar`, `estado_proyecto`,
   `fecha_inicio`, `fecha_fin_estimada`, `fecha_fin_indeterminada`)
VALUES
  (1, 'Sede Central AIA - Puno', 'Puno, Puno, Peru',
   -15.84020000, -70.02190000, 150, 'Oficina', 'Activo',
   '2026-10-12', NULL, 1);

INSERT INTO `asignaciones_proyecto` (`id_proyecto`, `id_usuario`, `es_responsable`)
VALUES (1, 1, 1);

INSERT INTO `schema_migrations` (`migracion`, `checksum`, `fecha_aplicacion`) VALUES
  ('001_alter_informes_estado_y_columnas.sql', 'ccda120e5f8722f57d5bf0529b7675f35d812b22a79deeba4a78ec57db408fec', '2026-12-01 00:00:00'),
  ('002_add_indices_informes.sql', '20080f6731382981757a96855c36d41427978cd26b4ad8b5c701016e9855ab59', '2026-12-01 00:00:00'),
  ('003_add_fk_informes_revisor_area.sql', '78f8841fa87c8de70e93d857f7235e1dc1c087ec82a193847e2c963787e2178f', '2026-12-01 00:00:00'),
  ('004_create_informe_versiones.sql', '577ddcc53370c14435548c3c6848c6c9fa4422bc30a93bd5da716384cc230b9a', '2026-12-01 00:00:00'),
  ('005_create_informe_observaciones.sql', 'ce3e3674434f4e11a22b1aa99cfa565d0e95c311f52dc30370f986e294e54fe9', '2026-12-01 00:00:00'),
  ('006_create_informe_observacion_eventos.sql', '1ef4f5c04ca839682b5ee30ada19dc638065c0cba685aecffcf7791f9bbec5cc', '2026-12-01 00:00:00'),
  ('007_create_informe_historial_estados.sql', '63618e10926103cca209527df9f886bb4d7705f0489c623c41a08c2b60f6e3a1', '2026-12-01 00:00:00'),
  ('008_create_informe_cambios.sql', 'aeb380732ad1bfa3f6e3337ad2487cfe231fffe09317387ed7bc75333a1524ff', '2026-12-01 00:00:00'),
  ('009_create_informe_adjuntos.sql', 'c8399c333a8a3208830f3ed660c522e1c2f1babe35a8bcf5b1047232e2f913dd', '2026-12-01 00:00:00'),
  ('010_create_vistas_seguimiento.sql', 'd07b4a0055e05137c9c7583954d76a8a5a06ef84cb21242ba622ea71411c0b0e', '2026-12-01 00:00:00'),
  ('011_add_campos_editor_secciones.sql', '7f1834a778d4394e657b23e91b5df5beb6385587023e3f2b905b70b04a1d2732', '2026-12-01 00:00:00'),
  ('012_extend_observaciones_secciones.sql', 'd93d5389c4f39c365d2b470e551fcce7c4d0a0c9b887a9866a3f82c8c3f0c11', '2026-12-01 00:00:00'),
  ('013_add_auditoria_generacion.sql', '149a7e0f7c488c8b682ced7e650c95be38e6df3256f56371170ce7c3b1172134', '2026-12-01 00:00:00'),
  ('014_add_contenido_actualizado.sql', '98643905ac9e8a62d711af4263776f9dcab7707271e24cecc26040c654ec76f8', '2026-12-01 00:00:00'),
  ('015_create_notificacion_informe.sql', '780866c607af84103837671a116c9ff1690f615a7bf1be5716ddf718103d1aa6', '2026-12-01 00:00:00'),
  ('016_link_observaciones_derivadas.sql', '7c308d3ba299140d58e923f8b1eecbba3dbd2e2a58e89a823a54ca3cdaeedec1', '2026-12-01 00:00:00'),
  ('017_recordatorios_informes.sql', '34d02107d12d4b8d69f778f53f23ca7346af214e0ecce216f16b4ee3434479c9', '2026-12-01 00:00:00'),
  ('018_rango_vigencia_proyectos.sql', '0361f889ee213010597d4679b500a7afc8d947758b325b8bed0288bb440b1f36', '2026-12-01 00:00:00'),
  ('019_semanales_por_proyecto.sql', '0ecd34ed63170a82d4dcb1129ec15d3e5b5194b880850eeb201addd1de3392b8', '2026-12-01 00:00:00'),
  ('020_trazabilidad_archivo_informes.sql', '7e42492763a884cbd1bdeebb27fe061c073b556c199d64aeaa1bec1874113695', '2026-12-01 00:00:00');

COMMIT;

