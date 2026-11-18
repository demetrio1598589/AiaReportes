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

### Actualización en hosting sin SSH

Para actualizar una base existente desde el navegador:

1. Hacer un respaldo de la base desde cPanel/phpMyAdmin.
2. Agregar `UPDATE_KEY=<clave larga y aleatoria>` al archivo `.env` del hosting.
3. Subir `actualizar-bd.php` a la raíz del proyecto (donde está `index.php`) y la carpeta `migrations/` completa.
4. Abrir `https://su-dominio/actualizar-bd.php`, ingresar la clave y usar **Aplicar todo (migraciones + backfills)**.
5. Confirmar que todas las migraciones figuren como **APLICADA**.
6. Eliminar `actualizar-bd.php` del hosting y quitar `UPDATE_KEY` del `.env`.

El actualizador no crea respaldos por sí mismo. Si el hosting corta la ejecución por tiempo, aplicar primero las migraciones y después ejecutar solo los backfills.

El actualizador es para bases existentes con el esquema base. Para una instalación nueva, importar primero `aiaingen_appusers.sql` desde phpMyAdmin.

El archivo `.env` está excluido del control de versiones. Por compatibilidad, `config/Database.php` también acepta las variables `AIA_DB_HOST`, `AIA_DB_PORT`, `AIA_DB_NAME`, `AIA_DB_USER` y `AIA_DB_PASS`; las variables reales del sistema tienen prioridad sobre el archivo.
