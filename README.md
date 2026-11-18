# AiaReportes

Sistema de gestión de asistencias e informes.

## Configuración de la base de datos

Las credenciales ya no se escriben en `config/Database.php`; se leen desde un archivo `.env` en la raíz del proyecto.

1. Copiar `.env.example` como `.env`.
2. Ajustar `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` y `DB_CHARSET`.
3. Crear o actualizar la base de datos:
   - Instalación nueva: importar `aiaingen_appusers.sql`.
   - Base existente: importar `aia_actualizacion.sql` y ejecutar los backfills indicados en su encabezado.
4. Verificar las migraciones con `php migrations/migration.php --status`.

El archivo `.env` está excluido del control de versiones. Por compatibilidad, `config/Database.php` también acepta las variables `AIA_DB_HOST`, `AIA_DB_PORT`, `AIA_DB_NAME`, `AIA_DB_USER` y `AIA_DB_PASS`; las variables reales del sistema tienen prioridad sobre el archivo.
