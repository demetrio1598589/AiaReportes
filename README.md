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
3. Subir `actualizar-bd.php` y `aia_actualizacion.sql` a la raíz del proyecto (donde está `index.php`), junto con la carpeta `migrations/` completa.
4. Abrir `https://su-dominio/actualizar-bd.php`, ingresar la clave y usar **Aplicar todo (migraciones + backfills)**.
5. Confirmar que todas las migraciones figuren como **APLICADA**.
6. Eliminar `actualizar-bd.php` del hosting y quitar `UPDATE_KEY` del `.env`.

Si una migración falla porque la columna, el índice o la clave foránea **ya existe** (por ejemplo, tras aplicar parte de los cambios manualmente), el actualizador lo detecta y ejecuta solo la verificación y el completado: registra las migraciones cuyos objetos ya estaban creados y continúa con las pendientes, sin duplicar claves foráneas. También puede ejecutarse manualmente con **Verificar y completar 001–015**, que funciona aunque no se haya subido `aia_actualizacion.sql`.

El actualizador no crea respaldos por sí mismo. Si el hosting corta la ejecución por tiempo, aplicar primero las migraciones y después ejecutar solo los backfills.

El actualizador es para bases existentes con el esquema base. Para una instalación nueva, importar primero `aiaingen_appusers.sql` desde phpMyAdmin.

El archivo `.env` está excluido del control de versiones. Por compatibilidad, `config/Database.php` también acepta las variables `AIA_DB_HOST`, `AIA_DB_PORT`, `AIA_DB_NAME`, `AIA_DB_USER` y `AIA_DB_PASS`; las variables reales del sistema tienen prioridad sobre el archivo.

## Recordatorios de informes

La migración `017_recordatorios_informes.sql` agrega el registro idempotente de cada aviso individual. La interfaz agrupa visualmente las notificaciones por día sin quitar sus enlaces. En el entorno local XAMPP quedó registrada la tarea `AiaReportes-RecordatoriosInformes` para ejecutarse de lunes a viernes a las 08:00 (hora de Lima), con el usuario interactivo actual. La tarea se inicia después del próximo inicio de sesión si el equipo no estaba disponible a la hora programada; el servicio MariaDB de XAMPP debe estar iniciado para que el job se complete.

```text
C:\xampp\htdocs\AiaReportes\scripts\recordatorios_informes.php
```

Use como directorio inicial `C:\xampp\htdocs\AiaReportes` y configure el disparador de lunes a viernes. El comando solo se ejecuta por CLI, omite fines de semana y puede repetirse sin duplicar recordatorios ya enviados. En otro entorno, programe la tarea después de aplicar la migración 017.
