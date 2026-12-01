# Migraciones de base de datos

Toda modificación futura del esquema debe agregarse como un archivo SQL
secuencial `NNN_descripcion_breve.sql`. Una migración que ya se aplicó no debe
modificarse ni renombrarse.

## Punto de inicio actual

El historial anterior se consolidó en `informes.sql`; las migraciones antiguas
y sus backfills ya no se distribuyen. El dump contiene el esquema base completo
y no crea vistas, por lo que su importación no requiere el privilegio
`CREATE VIEW`.

- `000_baseline_informes.sql` identifica el esquema consolidado.
- `001_create_historial_asignaciones_personal.sql` crea la tabla de historial
  de asignaciones. Es idempotente y se mantiene por compatibilidad con bases
  existentes; `informes.sql` ya incluye la tabla y los registros de ambas
  migraciones.

`informes.sql` contiene sentencias `DROP TABLE`: importar únicamente en una
base de datos vacía. No usarlo para actualizar una base que ya tenga datos.
En una base existente, ejecutar el actualizador para aplicar la migración
`001`; no borrar ni modificar las filas históricas de `schema_migrations`.

## Ejecutor

La conexión se toma del `.env` de la raíz (`DB_HOST`, `DB_PORT`,
`DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`, `DB_CHARSET`). Las variables del
sistema tienen prioridad; también se conservan los nombres anteriores
`AIA_DB_HOST`, `AIA_DB_PORT`, `AIA_DB_NAME`, `AIA_DB_USER` y `AIA_DB_PASS`.

```powershell
# Aplicar migraciones pendientes
C:\xampp\php\php.exe migrations\migration.php

# Consultar el estado
C:\xampp\php\php.exe migrations\migration.php --status

# Simular la ejecución
C:\xampp\php\php.exe migrations\migration.php --dry-run
```

`schema_migrations` conserva el checksum de cada migración aplicada. `--force`
permite continuar si cambió el checksum; úselo solo tras verificar el cambio.
`--baseline` registra las migraciones pendientes sin ejecutarlas y no es el
flujo normal de actualización.

## Actualización web en hosting sin SSH

1. Hacer un respaldo desde el panel del hosting.
2. Agregar `UPDATE_KEY=<clave larga y aleatoria>` al `.env`.
3. Subir `actualizar-bd.php`, la carpeta `migrations/` y los archivos
   `config/Env.php` y `config/Database.php`, conservando las rutas.
4. Abrir `https://su-dominio/actualizar-bd.php`, ingresar la clave y aplicar
   las migraciones pendientes.
5. Confirmar que no queden migraciones pendientes y revisar el registro.
6. Eliminar `actualizar-bd.php` del hosting y quitar `UPDATE_KEY` del `.env`.

El actualizador no genera respaldos automáticos. Para una instalación nueva,
importar `informes.sql` en una base vacía; el actualizador web se usa para
bases existentes.

## Respaldo sugerido

```powershell
C:\xampp\mysql\bin\mysqldump.exe -u root aiaingen_appusers > respaldo_aiaingen_appusers.sql
```
