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

La conexión puede apuntarse a otra base sin editar `config/Database.php` mediante las variables de entorno `AIA_DB_HOST`, `AIA_DB_NAME`, `AIA_DB_USER` y `AIA_DB_PASS`.

## Dump de reinstalación

`aiaingen_appusers.sql` contiene la instalación base y, al final, el esquema de las migraciones `001`–`012` con la tabla `schema_migrations` marcada como aplicada. Incluye el backfill de visibilidad de secciones del informe semanal y las secciones ampliadas de observaciones. Para reinstalar:

1. Importar `aiaingen_appusers.sql`.
2. Ejecutar `php migrations/migration.php` para generar las versiones iniciales de los informes existentes (si el dump no las incluye).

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
| Datos | `backfill_versiones_iniciales.php` | Versión inicial y estado inicial de informes existentes | 2026-11-10 | Local XAMPP / MariaDB 10.4.32 | Implementación P4 | 458 versiones y 458 estados creados |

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
