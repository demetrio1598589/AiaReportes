-- Volcado de estructura actual de aiaingen_appusers (MariaDB 10.4).
-- Instalacion limpia: importa este archivo en una base vacia; DROP TABLE
-- reemplaza las tablas existentes. Incluye catalogos iniciales, roles, cuenta Admin y sede central.
-- datos.sql contiene exclusivamente datos de demostracion para pruebas y no forma parte de este dump.
-- Cambie la clave de la cuenta Admin inicial despues del primer acceso.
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
DROP TABLE IF EXISTS `historial_asignaciones_personal`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
SET character_set_client = utf8;
CREATE TABLE `historial_asignaciones_personal` (
  `id_historial` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `id_usuario` int(11) NOT NULL,
  `usuario_nombre` varchar(201) NOT NULL,
  `tipo_asignacion` enum('Area','Cargo','Proyecto','Rol') NOT NULL,
  `accion` enum('Asignado','Liberado','Reasignado') NOT NULL,
  `id_referencia_anterior` int(11) DEFAULT NULL,
  `referencia_anterior_nombre` varchar(255) DEFAULT NULL,
  `id_referencia_nueva` int(11) DEFAULT NULL,
  `referencia_nueva_nombre` varchar(255) DEFAULT NULL,
  `id_actor` int(11) DEFAULT NULL,
  `actor_nombre` varchar(201) NOT NULL,
  `fecha_evento` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id_historial`),
  KEY `idx_historial_personal_fecha` (`id_usuario`,`fecha_evento`),
  KEY `idx_historial_tipo_fecha` (`tipo_asignacion`,`fecha_evento`),
  KEY `idx_historial_referencia_nueva` (`tipo_asignacion`,`id_referencia_nueva`),
  KEY `idx_historial_referencia_anterior` (`tipo_asignacion`,`id_referencia_anterior`)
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
-- Las vistas se omiten: la aplicacion no las consume y el hosting no permite CREATE VIEW.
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

INSERT INTO `areas_empresa` (`id_area`, `nombre_area`, `descripcion_area_empresa`) VALUES
  (1, 'Gerencia General', 'Máxima autoridad ejecutiva, responsable de la toma de decisiones estratégicas y representación legal.'),
  (2, 'Gerencia Administrativa', 'Supervisión de recursos humanos, asuntos legales y soporte administrativo general.'),
  (3, 'Área Técnica', 'Núcleo operativo encargado de la elaboración de expedientes técnicos y ejecución física de obras.'),
  (4, 'Área Comercial', 'Gestión de marketing, ventas, publicidad y atención directa al cliente.'),
  (5, 'Área Sistemas TI', 'Soporte tecnológico, desarrollo de software interno e implementación de soluciones basadas en IA.'),
  (6, 'Área Administrativa y Financiera', 'Control presupuestario, contabilidad, tesorería y gestión de la cadena de suministro (logística).'),
  (7, 'Elaboración de Expedientes', 'Sub-área técnica enfocada en el diseño, planos y presupuestos de proyectos de ingeniería.');

INSERT INTO `cargos` (`id_cargo`, `nombre_cargo`, `descripcion_cargo`) VALUES
  (1, 'Asistente de Gerencia', 'Apoyo directo a la Gerencia General en gestión de agenda y coordinación institucional.'),
  (2, 'Secretaria', 'Gestión documentaria, atención telefónica y recepción de la oficina central.'),
  (3, 'Asesor Legal', 'Consultoría en contratos, normativa vigente y cumplimiento legal de la empresa.'),
  (4, 'Líder de Personal', 'Gestión de planillas, control de asistencia y bienestar del trabajador.'),
  (5, 'Soporte Técnico IA', 'Especialista en mantenimiento de sistemas inteligentes y optimización de procesos mediante tecnología.'),
  (6, 'Desarrollo Web', 'Encargado del mantenimiento y actualización de las plataformas y ecosistema digital de la empresa.'),
  (7, 'Administración de Servidores', 'Gestión de infraestructura en la nube, seguridad de datos y disponibilidad del sistema.');

INSERT INTO `tipos_horario`
  (`id_tipo_horario`, `nombre`, `descripcion`, `hora_entrada_esperada`, `hora_salida_esperada`, `tolerancia_minutos`)
VALUES
  (1, 'Mañana', 'Turno matutino', '08:00:00', '12:00:00', 15),
  (2, 'Tarde', 'Turno vespertino', '14:00:00', '18:00:00', 15),
  (3, 'Completo', 'Jornada integral', '08:00:00', '17:00:00', 15),
  (4, 'Especial', 'Jornada especial', NULL, NULL, 15);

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

COMMIT;

