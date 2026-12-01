-- Migración 017
-- Objetivo: registrar cada recordatorio por destinatario para evitar duplicados.
-- Fecha: 2026-12-01
-- Autor: Implementación de recordatorios de informes

CREATE TABLE IF NOT EXISTS `notificacion_recordatorio_log` (
  `id_destinatario` int(11) NOT NULL,
  `clave_evento` varchar(160) NOT NULL,
  `id_notificacion` bigint(20) unsigned DEFAULT NULL,
  `fecha_procesamiento` date NOT NULL,
  PRIMARY KEY (`id_destinatario`, `clave_evento`),
  KEY `idx_recordatorio_fecha` (`id_destinatario`, `fecha_procesamiento`),
  KEY `idx_recordatorio_notificacion` (`id_notificacion`),
  CONSTRAINT `fk_recordatorio_destinatario`
    FOREIGN KEY (`id_destinatario`) REFERENCES `usuarios` (`id_usuario`)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_recordatorio_notificacion`
    FOREIGN KEY (`id_notificacion`) REFERENCES `notificacion_informe` (`id_notificacion`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
