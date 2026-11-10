REGLAS DE MIGRACIONES Y COMPARACIÓN FUNCIONAL
1. MIGRACIONES DE BASE DE DATOS

Toda modificación realizada en la base de datos debe registrarse obligatoriamente mediante una migración dentro de la carpeta raíz:

/migrations/

Esto incluye:

Creación, modificación y eliminación de tablas.
Agregar, modificar o eliminar columnas.
Relaciones, claves foráneas e índices.
Vistas, procedimientos y triggers.
Cambios en datos iniciales o de configuración cuando corresponda.
Reglas obligatorias
Cada cambio debe generar una nueva migración.
Nunca modificar migraciones que ya fueron ejecutadas.
Utilizar nombres descriptivos y orden secuencial.
No duplicar migraciones ya ejecutadas.
Mantener un registro de las migraciones aplicadas.
Las migraciones deben permitir actualizar la base de datos de manera ordenada.
No realizar cambios directos en la base de datos sin generar su migración correspondiente.
No eliminar ni modificar datos importantes sin autorización.

2. COMPARACIÓN FUNCIONAL

Mantener el archivo:

/docs/comparacion.md

Este documento tendrá únicamente dos secciones:

ESTADO INICIAL

Registrar el funcionamiento original del sistema antes de realizar modificaciones. Esta información debe conservarse y nunca sobrescribirse.

ESTADO FINAL

Registrar el funcionamiento actual del sistema después de implementar los cambios.

Regla importante: El estado final debe actualizarse y sobrescribirse cada vez que existan nuevas modificaciones. Siempre debe mostrar únicamente la última versión funcional del sistema, nunca acumular versiones intermedias.

La comparación siempre será entre el ESTADO INICIAL y el ESTADO FINAL.

No realizar comparaciones entre cambios intermedios.

3. REGLAS DE TRABAJO PARA LA IA

Antes de modificar el proyecto:

Analizar el funcionamiento existente.
Identificar los cambios necesarios.
Revisar las migraciones existentes.

Después de cada modificación:

Actualizar el código.
Crear las migraciones necesarias.
Verificar que las migraciones puedan ejecutarse.
Mantener sincronizada la base de datos.
Actualizar el estado final en docs/comparacion.md.
Verificar que el sistema continúe funcionando.

4. REGLA OBLIGATORIA
Ningún cambio de base de datos debe quedar sin migración.
Nunca modificar migraciones previamente ejecutadas.
No perder la información del estado inicial.
El estado final siempre debe representar la última versión del sistema.
No inventar funcionalidades ni declarar pruebas exitosas sin verificarlas.
No realizar operaciones destructivas sin autorización.

Objetivo: Mantener el código y la base de datos sincronizados mediante migraciones y disponer siempre de una comparación actualizada entre el funcionamiento inicial y el funcionamiento final del proyecto.

5. ESTRUCTURA

AiaReportes/
│
├── migrations/
│   ├── 001_...
│   ├── 002_...
│   └── 003_...
│
├── docs/
│   ├── comparacion.md
│   ├── Proyecto_Mejora_Entregable_Demetrio.pdf
│   └── reglas_migraciones.md
│
├── REGLAS_MIGRACIONES.md
│
└── resto del proyecto