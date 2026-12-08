# AiaReportes

Sistema de gestión de asistencias e informes.

## Configuración de la base de datos

Las credenciales ya no se escriben en `config/Database.php`; se leen desde un archivo `.env` en la raíz del proyecto.

1. Copiar `.env.example` como `.env`.
2. Ajustar `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` y `DB_CHARSET`.
3. Crear la base de datos e importar `informes.sql` únicamente en una base vacía.

`informes.sql` incluye el esquema consolidado sin vistas; importarlo no requiere
el privilegio `CREATE VIEW`. Contiene sentencias `DROP TABLE`, por lo que no se
debe importar sobre una base existente. Para actualizar una base existente,
haga primero un respaldo y aplique los cambios de esquema de forma controlada;
este proyecto no distribuye un ejecutor de migraciones.

El dump incluye cuatro horarios y los siete registros iniciales de cargos y
áreas. `datos.sql` es un conjunto separado de datos de demostración para pruebas;
no se importa con `informes.sql`.

El archivo `.env` está excluido del control de versiones. Por compatibilidad, `config/Database.php` también acepta las variables `AIA_DB_HOST`, `AIA_DB_PORT`, `AIA_DB_NAME`, `AIA_DB_USER` y `AIA_DB_PASS`; las variables reales del sistema tienen prioridad sobre el archivo.

## Recordatorios de informes

La interfaz agrupa visualmente las notificaciones por día sin quitar sus enlaces. En el entorno local XAMPP quedó registrada la tarea `AiaReportes-RecordatoriosInformes` para ejecutarse de lunes a viernes a las 08:00 (hora de Lima), con el usuario interactivo actual. La tarea se inicia después del próximo inicio de sesión si el equipo no estaba disponible a la hora programada; el servicio MariaDB de XAMPP debe estar iniciado para que el job se complete.

```text
C:\xampp\htdocs\AiaReportes\scripts\recordatorios_informes.php
```

Use como directorio inicial `C:\xampp\htdocs\AiaReportes` y configure el disparador de lunes a viernes. El comando solo se ejecuta por CLI, omite fines de semana y puede repetirse sin duplicar recordatorios ya enviados. En otro entorno, programe la tarea tras instalar el esquema de `informes.sql`.
