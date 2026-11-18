-- Migración 015
-- Objetivo: registrar las notificaciones dirigidas a cada usuario, con origen,
--           informe y proyecto relacionados, enlace opcional y estado de lectura.
--           La tabla está pensada para crecer con muchos usuarios: el destinatario
--           y la fecha forman el índice principal de consulta.
-- Fecha: 2026-11-17
-- Autor: Implementación de notificaciones AiaReportes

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
