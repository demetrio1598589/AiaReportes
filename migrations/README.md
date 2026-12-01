# Registro de migraciones

Toda modificación de base de datos debe registrarse aquí y ejecutarse mediante un archivo dentro de esta carpeta.

## Convención de nombres

```text
NNN_descripcion_breve.sql
```

- `NNN`: número secuencial de tres dígitos.
- `descripcion_breve`: texto en minúsculas separado por guiones bajos.
- Las migraciones ya ejecutadas no se modifican ni se renombran.
- Cada migración debe incluir al inicio un comentario con objetivo, fecha y autor.
- Los scripts de datos idempotentes pueden usar extensión `.php`.

## Ejecutor de migraciones

`migration.php` aplica las migraciones pendientes y ejecuta los scripts de datos idempotentes (por ejemplo, el backfill de versiones). Registra cada migración aplicada en la tabla `schema_migrations` para no repetirla.

```powershell
# Aplicar todas las migraciones pendientes
C:\xampp\php\php.exe migrations\migration.php

# Consultar el estado antes de ejecutar
C:\xampp\php\php.exe migrations\migration.php --status

# Simular la ejecución sin tocar la base
C:\xampp\php\php.exe migrations\migration.php --dry-run

# Marcar como aplicadas las migraciones que ya se ejecutaron manualmente
C:\xampp\php\php.exe migrations\migration.php --baseline
```

Opciones adicionales:

- `--force`: continúa aunque cambie el checksum de una migración ya aplicada.
- `--no-data`: omite los scripts de datos.
- `--help`: muestra la ayuda.

La conexión se toma del archivo `.env` de la raíz (`DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`, `DB_CHARSET`). Las variables del sistema tienen prioridad sobre el archivo y se mantienen los nombres anteriores `AIA_DB_HOST`, `AIA_DB_PORT`, `AIA_DB_NAME`, `AIA_DB_USER` y `AIA_DB_PASS` por compatibilidad. No es necesario editar `config/Database.php`.

## Dump de reinstalación

`aiaingen_appusers.sql` contiene la instalación base y, al final, el esquema de las migraciones `001`–`015` con la tabla `schema_migrations` marcada como aplicada. Incluye el backfill de visibilidad de secciones del informe semanal, las secciones ampliadas de observaciones, la auditoría de generación sin asistencia, la marca de última edición del documento (`contenido_actualizado_en`) y la tabla de notificaciones. Para reinstalar:

1. Importar `aiaingen_appusers.sql`.
2. Ejecutar `php migrations/migration.php`: aplica las migraciones pendientes y ejecuta los backfills (`backfill_versiones_iniciales.php` y `backfill_contenido_diario.php`). Ambos son idempotentes y pueden repetirse sin duplicar datos.

El backfill `backfill_contenido_diario.php` construye `contenido_html` para los informes diarios que aún guardan su contenido en `informe_detalles`/`informe_fotos`; no modifica los informes semanales ni borra el legado.

## Actualización de una base existente

`aia_actualizacion.sql` consolida las migraciones `001`–`015` para una base creada antes del esquema de revisiones. Crea `schema_migrations` al inicio y ejecuta cada bloque **solo si su migración todavía no está registrada**; las claves foráneas se agregan únicamente cuando no existen y los índices usan `IF NOT EXISTS`. Por eso el script puede ejecutarse sobre una base parcialmente actualizada o repetirse sin errores de clave duplicada. Cada bloque registra su checksum al completarse, de modo que `migration.php --status` las reconozca como aplicadas. Se recomienda respaldo previo y ejecutar después los backfills de datos indicados en el encabezado.

`actualizar-bd.php` también usa ese archivo para reconciliar bases donde parte de las actualizaciones se aplicó manualmente: `MigrationRunner::runSqlFile()` lo ejecuta sentencia por sentencia (incluido el procedimiento con `DELIMITER`) y después reintenta las migraciones pendientes. Es la opción **Verificar y completar 001–015**.

Además, `MigrationRunner::repairAlreadyApplied()` completa sin procedimientos almacenados las migraciones no idempotentes (`003` y `013`): comprueba las columnas, el índice y las claves foráneas reales, crea solo lo que falte y registra la migración. El actualizador la ejecuta automáticamente cuando una migración falla por un objeto duplicado, y también desde el botón de verificación si `aia_actualizacion.sql` no está disponible o no puede ejecutarse (por ejemplo, si el usuario de la base no puede crear rutinas).

## Actualización por web (hosting sin SSH)

`actualizar-bd.php` permite aplicar las migraciones y ejecutar los backfills desde el navegador. Usa la misma clase `MigrationRunner` que el ejecutor de consola y aplica únicamente las migraciones pendientes.

Requisitos en el hosting:

- `actualizar-bd.php` en la raíz del proyecto (junto a `index.php`).
- `aia_actualizacion.sql` en la raíz del proyecto, necesario para la opción **Verificar y completar 001–015**.
- Carpeta `migrations/` completa: migraciones `001`–`015`, `MigrationRunner.php`, `migration.php` y los tres `backfill_*.php`.
- `config/Env.php`, `config/Database.php`, `autoload.php` y los modelos/utilidades que usan los backfills (parte normal de la aplicación).
- `UPDATE_KEY=<clave larga y aleatoria>` en `.env`.

Pasos:

1. Respaldar la base desde cPanel/phpMyAdmin.
2. Subir los archivos conservando la estructura de carpetas.
3. Abrir `https://su-dominio/actualizar-bd.php` e ingresar la clave.
4. Revisar el estado y pulsar **Aplicar todo (migraciones + backfills)**. Si el hosting limita el tiempo, aplicar primero las migraciones y luego **Ejecutar solo backfills de datos**.
5. Si una migración falla porque el objeto ya existe (por ejemplo, una clave foránea duplicada), el actualizador ejecuta la verificación y el completado de forma automática y continúa. También puede forzarse con **Verificar y completar 001–015**: comprueba columnas, índices y claves foráneas, registra las migraciones ya aplicadas manualmente y luego reintenta las pendientes.
6. Confirmar que todas las migraciones figuren como **APLICADA** y que el registro no muestre errores.
7. Eliminar `actualizar-bd.php` del hosting y quitar `UPDATE_KEY` del `.env`.

El acceso directo a `migrations/migration.php` y a los `backfill_*.php` responde **403**; solo se ejecutan por consola o desde `actualizar-bd.php`. El `.htaccess` de la raíz también bloquea la descarga directa de archivos `.sql`, incluido `aia_actualizacion.sql`. El actualizador no genera respaldos automáticos.

Para una instalación nueva, importar primero `aiaingen_appusers.sql` desde phpMyAdmin; el actualizador está pensado para bases existentes con el esquema base.

## Registro de migraciones aplicadas

| N.º | Archivo | Objetivo | Fecha de aplicación | Ambiente | Ejecutó | Resultado |
|---|---|---|---|---|---|---|
| 001 | `001_alter_informes_estado_y_columnas.sql` | Ampliar estados y agregar columnas de versión, revisión, área y trazabilidad | 2026-11-10 | Local XAMPP / MariaDB 10.4.32 | Implementación P4 | Aplicada |
| 002 | `002_add_indices_informes.sql` | Índices de estado, proyecto/fecha y usuario/fecha | 2026-11-10 | Local XAMPP / MariaDB 10.4.32 | Implementación P4 | Aplicada |
| 003 | `003_add_fk_informes_revisor_area.sql` | FKs de revisor actual y área del informe | 2026-11-10 | Local XAMPP / MariaDB 10.4.32 | Implementación P4 | Aplicada |
| 004 | `004_create_informe_versiones.sql` | Historial inmutable de versiones con snapshot JSON y hash | 2026-11-10 | Local XAMPP / MariaDB 10.4.32 | Implementación P4 | Aplicada |
| 005 | `005_create_informe_observaciones.sql` | Observaciones del revisor por versión y sección | 2026-11-10 | Local XAMPP / MariaDB 10.4.32 | Implementación P4 | Aplicada |
| 006 | `006_create_informe_observacion_eventos.sql` | Auditoría de acciones sobre observaciones | 2026-11-10 | Local XAMPP / MariaDB 10.4.32 | Implementación P4 | Aplicada |
| 007 | `007_create_informe_historial_estados.sql` | Auditoría de cambios de estado del informe | 2026-11-10 | Local XAMPP / MariaDB 10.4.32 | Implementación P4 | Aplicada |
| 008 | `008_create_informe_cambios.sql` | Evidencia de cambios entre versiones | 2026-11-10 | Local XAMPP / MariaDB 10.4.32 | Implementación P4 | Aplicada |
| 009 | `009_create_informe_adjuntos.sql` | Adjuntos del editor no ligados a una actividad | 2026-11-10 | Local XAMPP / MariaDB 10.4.32 | Implementación P4 | Aplicada |
| 010 | `010_create_vistas_seguimiento.sql` | Vistas de revisión, observaciones, cumplimiento y versiones | 2026-11-10 | Local XAMPP / MariaDB 10.4.32 | Implementación P4 | Aplicada |
| 011 | `011_add_campos_editor_secciones.sql` | Flags de inclusión de secciones del informe semanal y descripciones HTML de actividades | 2026-11-10 | Local XAMPP / MariaDB 10.4.32 | Implementación P5 | Aplicada (checksum `7f1834a778d4394e657b23e91b5df5beb6385587023e3f2b905b70b04a1d2732`) |
| 012 | `012_extend_observaciones_secciones.sql` | Ampliar las secciones de observaciones con `Titulo` y `Lecciones` | 2026-11-11 | Local XAMPP / MariaDB 10.4.32 | Implementación P6 | Aplicada (checksum `d93d5389c4f39c365b2db470e551fcce7c4d0a0c9b887a9866a3f82c8c3f0c11`) |
| 013 | `013_add_auditoria_generacion.sql` | Auditoría de generación sin asistencia: `id_usuario_generador`, `fecha_generacion`, FK e índice por origen/fecha | 2026-11-15 | Local XAMPP / MariaDB 10.4.32 | Implementación P7 | Aplicada (checksum `149a7e0f7c488c8b682ced7e650c95be38e6df3256f56371170ce7c3b1172134`) |
| 014 | `014_add_contenido_actualizado.sql` | Marca `contenido_actualizado_en` para auditar la última edición del documento sin crear versión | 2026-11-15 | Local XAMPP / MariaDB 10.4.32 | Implementación P5 (revisión) | Aplicada (checksum `98643905ac9e8a62d711af4263776f9dcab7707271e24cecc26040c654ec76f8`) |
| 015 | `015_create_notificacion_informe.sql` | Tabla `notificacion_informe` para avisos por usuario, informe, proyecto, enlace y estado de lectura | 2026-11-17 | Local XAMPP / MariaDB 10.4.32 | Implementación de notificaciones | Aplicada (checksum `780866c607af84103837671a116c9ff1690f615a7bf1be5716ddf718103d1aa6`) |
| 016 | `016_link_observaciones_derivadas.sql` | Vincular observaciones diarias con la observación semanal que las originó | 2026-11-30 | Local XAMPP / MariaDB 10.4.32 | Implementación de trazabilidad | Aplicada (checksum `7c308d3ba299140d58e923f8b1eecbba3dbd2e2a58e89a823a54ca3cdaeedec1`) |
| 017 | `017_recordatorios_informes.sql` | Registro idempotente de recordatorios individuales por destinatario y evento | 2026-11-30 | Local XAMPP / MariaDB 10.4.32 | Implementación de recordatorios de informes | Aplicada (checksum `34d02107d12d4b8d69f778f53f23ca7346af214e0ecce216f16b4ee3434479c9`) |
| 018 | `018_rango_vigencia_proyectos.sql` | Registrar la fecha de fin indeterminada y completar la vigencia de proyectos existentes | 2026-11-30 | Local XAMPP / MariaDB 10.4.32 | Validación de integración | Aplicada manualmente; esquema y backfill verificados, registrada con `--baseline` |
| 019 | `019_semanales_por_proyecto.sql` | Guardar el lunes de cada semana y evitar duplicados semanales por usuario/proyecto/semana | 2026-11-30 | Local XAMPP / MariaDB 10.4.32 | Validación de integración | Aplicada manualmente; índice y backfill verificados, registrada con `--baseline` |
| 020 | `020_trazabilidad_archivo_informes.sql` | Auditar archivo de informes vencidos incompletos o sin corrección | 2026-11-30 | Local XAMPP / MariaDB 10.4.32 | Validación de integración | Aplicada manualmente; tabla y claves foráneas verificadas, registrada con `--baseline` |
| Datos | `backfill_versiones_iniciales.php` | Versión inicial y estado inicial de informes existentes | 2026-11-10 | Local XAMPP / MariaDB 10.4.32 | Implementación P4 | 456 versiones y 456 estados creados; idempotente |
| Datos | `backfill_contenido_diario.php` | Construir `contenido_html` de informes diarios desde `informe_detalles`/`informe_fotos` | 2026-11-15 | Local XAMPP / MariaDB 10.4.32 | Implementación P5 (revisión) | 300 informes actualizados; idempotente |

Respaldo previo P5 (revisión): `backup_aiaingen_appusers_pre_p5_revision.sql` (generado con `mysqldump --single-transaction --routines --triggers`).

Respaldo previo: `backup_aiaingen_appusers_pre_p4.sql` (generado con `mysqldump --single-transaction --routines --triggers`).

## Protocolo previo a ejecutar

1. Confirmar respaldo de la base de datos.
2. Ejecutar en copia local o ambiente de pruebas.
3. Verificar que la migración pueda ejecutarse sin errores.
4. Validar integridad referencial e índices.
5. Registrar la fila correspondiente en la tabla anterior.
6. Actualizar el ESTADO FINAL en `docs/comparacion.md`.

## Protocolo de respaldo sugerido

```powershell
# Ejemplo con XAMPP en Windows
C:\xampp\mysql\bin\mysqldump.exe -u root aiaingen_appusers > respaldo_aiaingen_appusers.sql
```

No ejecutar migraciones destructivas sin autorización.
