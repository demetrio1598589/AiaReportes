# Plan de Mejora — AiaReportes

**Proyecto:** Optimización del sistema web de gestión de informes, reportes y documentación operativa de AIA Consultores y Constructores E.I.R.L.
**Base:** `docs/Proyecto_Mejora_Entregable_Demetrio.pdf`
**Stack actual:** Vanilla PHP 8.x, MySQL/MariaDB, Apache, HTML/CSS/JS sin framework.
**Fecha de elaboración:** 2026-11-10
**Versión del plan:** 2.0
**Estado:** en ejecución por paquetes. P0, P1, P2, P3, P4, P6, P7 y P8 cerrados y validados; P5 implementado con editor único por informe (documento, imágenes y cámara) y pendiente de aprobación final del usuario.

**Cambios incorporados en esta versión:**

- Edición integral de usuario con carga de todas sus asociaciones.
- Reglas de versiones: guardado normal, botón **Guardar versión**, versión oficial del revisor y conservación de la anterior.
- Espacio de observaciones y consulta de versiones anteriores para el revisor.
- Generación de informes para días sin asistencia.
- Fechas de informes con día de la semana.
- Modernización visual y responsive uniforme como eje transversal, aplicado desde la Fase 0 y auditado al final.

---

## 1. Prioridad 1 — Unificar el registro de usuario en una sola vista

### 1.1 Problema actual

Hoy el alta de un colaborador obliga a recorrer varias pantallas:

- `adminUsuarios/agregarUsuario` → solo datos de cuenta.
- `adminUsuarios/asignarCargo` → cargo.
- `adminUsuarios/asignarArea` → área.
- `adminUsuarios/AsignacionHorario` → horario y proyecto.

Esto produce registros incompletos, navegación redundante y tiempos de alta superiores a 5 minutos (diagnóstico del PDF: 100% del personal administrativo afectado).

### 1.2 Resultado esperado

Una sola vista de **Alta integral de usuario** que permita:

1. Registrar datos personales y credenciales.
2. Asignar rol, cargo, área principal, horario y proyecto.
3. Crear un cargo, área, horario o proyecto nuevo **sin salir de la vista**, mediante ventanas de emergencia (modales).
4. Guardar todo en una sola operación atómica.
5. Reducir el alta a menos de 1 minuto.
6. Reutilizar la misma vista para **editar** un usuario existente: cargar todos sus datos y todas sus asociaciones, permitir corregir las seleccionadas y guardar solo los cambios.

Las ventanas individuales de asignación se conservan para **mantenimiento de usuarios existentes**, no para el alta inicial. La edición integral será la vía principal; las ventanas individuales quedan como acceso rápido o corrección puntual.

### 1.3 Diseño funcional de la vista

Ruta propuesta: `adminUsuarios/altaUsuario` (o evolución de `agregarUsuario`).
Archivo propuesto: `views/adminUsuarios/altaUsuario.php`.

Formulario en pasos visuales dentro de una sola página:

| Bloque | Campos |
|---|---|
| Datos personales | Nombres, apellidos, DNI, teléfono, correo, dirección, género, profesión, foto |
| Cuenta | Rol, contraseña inicial, confirmar contraseña, estado |
| Asignación laboral | Cargo, área principal, horario, proyecto |
| Resumen | Vista previa de lo seleccionado antes de guardar |

Reglas UX:

- Validación en cliente y servidor.
- DNI de 8 dígitos, correo válido, contraseña mínima de 6 caracteres.
- Búsqueda con autocompletado en cargo, área, horario y proyecto.
- Selects con opción **“+ Crear nuevo…”** al final.
- Botón único **Registrar usuario y asignaciones**.
- Mensajes de error por campo y resumen de errores.
- Diseño responsive y accesible (navegación por teclado, etiquetas asociadas).

### 1.4 Ventanas de emergencia (modales)

Se abren desde el formulario y, al guardar, insertan el catálogo y lo seleccionan automáticamente:

| Modal | Campos | Endpoint propuesto |
|---|---|---|
| Crear área | Nombre, descripción | `adminUsuarios/crearAreaRapida` |
| Crear cargo | Nombre, descripción | `adminUsuarios/crearCargoRapido` |
| Crear horario | Nombre, hora de entrada, hora de salida, tolerancia | `adminUsuarios/crearHorarioRapido` |
| Crear proyecto (opcional) | Nombre, ubicación, tipo de lugar | Reutilizar `adminEmpresa/agregarProyecto` o modal rápido |

Condiciones:

- No cerrar el formulario principal ni perder los datos ya ingresados.
- Validar duplicados por nombre antes de insertar.
- Refrescar el select y dejar el nuevo registro seleccionado.
- Registrar el catálogo creado en el historial de auditoría.
- Si la creación falla, mostrar el error dentro del modal.

### 1.5 Cambios técnicos requeridos

1. **Vista unificada (alta y edición)**
   - `views/adminUsuarios/altaUsuario.php`.
   - Controlador `UsuarioController::insertarIntegral()` para alta.
   - Controlador `UsuarioController::actualizarIntegral()` para edición.
   - Controlador `UsuarioController::obtenerIntegral()` para cargar el usuario y sus asociaciones.
   - Modelo `UsuarioModel::crearConAsignaciones()`.
   - Modelo `UsuarioModel::actualizarConAsignaciones()`.

2. **Transacción única**
   - Actualmente `EmpresaModel::asignarUsuarioACargo()`, `EmpresaModel::asignarUsuarioAArea()` y `AsistenciaModel::asignarTodo()` abren sus propias transacciones. Esto impide envolver todo en una sola operación.
   - Refactorizar a métodos sin transacción interna (`asignarUsuarioACargoTx`, `asignarUsuarioAAreaTx`, `asignarHorarioProyectoTx`) y orquestar desde el controlador con una única transacción.
   - Si falla cualquier paso, hacer rollback completo del usuario y sus asignaciones.

3. **Catálogos rápidos**
   - Endpoints AJAX con respuesta JSON.
   - Reutilizar `EmpresaModel::createCargo()` y `createArea()`.
   - Agregar `AsistenciaModel::crearTipoHorario()` o `CatalogoModel`.
   - Agregar validación de permisos: Admin, Gerente General, Administrador de Oficina.

4. **Rutas**
   - `adminUsuarios/altaUsuario` (GET, formulario de alta).
   - `adminUsuarios/altaUsuario?id=ID` (GET, formulario en modo edición).
   - `adminUsuarios/procesarAltaIntegral` (POST, guardado de alta).
   - `adminUsuarios/procesarEdicionIntegral` (POST, guardado de edición).
   - `adminUsuarios/obtenerUsuarioIntegral` (GET/AJAX, carga de datos para edición).
   - `adminUsuarios/crearAreaRapida`, `crearCargoRapido`, `crearHorarioRapido` (POST/AJAX).

5. **Compatibilidad**
   - Mantener `agregarUsuario` como redirección o alias de la nueva vista.
   - Mantener `asignarArea`, `asignarCargo` y `AsignacionHorario` para correcciones puntuales.
   - No eliminar datos ni tablas existentes.

### 1.6 Base de datos necesaria para el alta unificada

No se requieren tablas nuevas, pero sí integridad para las asignaciones actuales:

```sql
-- Verificar y eliminar duplicados antes de aplicar.
ALTER TABLE usuarios_areas
  ADD UNIQUE KEY uq_usuario_area (id_usuario, id_area);

ALTER TABLE usuarios_cargos
  ADD UNIQUE KEY uq_usuario_cargo (id_usuario, id_cargo);
```

Motivo: los métodos actuales usan `ON DUPLICATE KEY UPDATE`, pero las tablas no tienen una clave única que lo active. Sin esta corrección, una asignación puede duplicarse.

También se recomienda:

```sql
ALTER TABLE usuarios_horarios
  ADD KEY idx_horario_activo (id_usuario, activo);
```

### 1.7 Criterios de aceptación

- [ ] Un usuario nuevo se crea con datos, rol, cargo, área, horario y proyecto desde una sola vista.
- [ ] Si falta un área, cargo u horario, se puede crear desde un modal y queda seleccionado.
- [ ] Si falla un paso, no queda un usuario parcialmente creado.
- [ ] El tiempo de alta es menor a 1 minuto en prueba con el personal administrativo.
- [ ] Al editar, se cargan todos los datos y asociaciones actuales del usuario.
- [ ] Al editar, solo se modifican los campos y asociaciones que el administrador cambie.
- [ ] Las ventanas de asignación existentes siguen funcionando para correcciones puntuales.
- [ ] No se rompen los flujos de login, asistencia e informes.

### 1.8 Edición integral de usuario

La misma vista debe funcionar en dos modos: **Alta** y **Edición**.

#### Carga de datos al editar

Al abrir `adminUsuarios/altaUsuario?id=ID`, el sistema debe precargar:

| Dato | Origen |
|---|---|
| Nombres, apellidos, DNI, teléfono, correo, dirección, género, profesión, foto | `usuarios` |
| Rol y estado | `usuarios` + `roles` |
| Cargo actual y cargos anteriores | `usuarios_cargos` + `cargos` |
| Área principal y áreas secundarias | `usuarios_areas` + `areas_empresa` |
| Horario activo e historial | `usuarios_horarios` + `tipos_horario` |
| Proyecto(s) asignado(s) | `asignaciones_proyecto` + `proyectos` |

Reglas de edición:

- Mostrar los valores actuales seleccionados.
- Permitir cambiar o quitar una asociación sin afectar las demás.
- Si se cambia de cargo, área, horario o proyecto, conservar el registro anterior como histórico (inactivar o cerrar vigencia), no borrarlo.
- Si se agrega una nueva área secundaria, mantener la principal existente salvo que el administrador marque otra como principal.
- Si se cambia la contraseña, solicitarla dos veces; si se deja vacía, conservar la actual.
- Guardar en una sola transacción y reportar qué campos cambiaron.
- Registrar en auditoría quién editó, cuándo y qué asociaciones cambió.

#### Criterios de aceptación de edición

- [ ] El formulario abre con todos los datos actuales del usuario.
- [ ] Los selects muestran preseleccionados el rol, cargo, área, horario y proyecto actuales.
- [ ] Se puede corregir solo el cargo sin perder el área, horario o proyecto.
- [ ] Se puede corregir solo el área sin duplicar la asignación anterior.
- [ ] Se puede corregir solo el horario y conservar el historial anterior.
- [ ] Los cambios quedan guardados y visibles al volver a abrir el usuario.
- [ ] Un error en cualquier paso no deja datos a medias.

---

## 2. Prioridad 2 — Base de datos para la mejora de informes

### 2.1 Diagnóstico del modelo actual

El contenido de un informe está repartido en varias tablas:

| Tabla | Uso actual |
|---|---|
| `informes` | Cabecera: usuario, proyecto, tipo, fecha, título y estado |
| `informe_textos` | Introducción, objetivos, conclusiones, recomendaciones |
| `informe_objetivos` | Objetivos generales y específicos |
| `informe_detalles` | Actividades del informe |
| `informe_fotos` | Fotos asociadas a actividades |
| `justificaciones_informes` | Justificaciones y aprobación de faltantes |

Limitaciones para la mejora:

- No existe una columna de contenido HTML para el editor WYSIWYG.
- No existe historial de versiones.
- No existen observaciones formales ligadas a una versión.
- El flujo de revisión solo cambia el estado (`Aprobado` o `En Correccion`) sin sustento.
- No se puede demostrar qué cambió el redactor después de una observación.
- No hay auditoría de estados.
- No existe vínculo histórico explícito del informe con el área.

### 2.2 Objetivo del rediseño

Permitir que cada informe tenga:

1. **Versiones** sucesivas con snapshot completo.
2. **Observaciones** del revisor asociadas a una versión y a una sección.
3. **Evidencia de cambios** entre la versión observada y la versión corregida.
4. **Historial de estados** y responsables.
5. **Vistas de seguimiento** para saber qué observaciones están pendientes, subsanadas o cerradas.

#### Regla de negocio de las versiones

- **Guardado normal del redactor:** actualiza el contenido actual del informe. No crea una versión nueva.
- **Botón “Guardar versión”:** el redactor puede crear un snapshot manual de un momento concreto. Es una acción aparte del guardado normal.
- **Revisor:** al registrar comentarios u observaciones, el sistema genera una nueva versión oficial del informe revisado. Esa versión queda inmutable y es la que se usa para el seguimiento.
- **Versión anterior:** se conserva hasta que el revisor realice una nueva revisión. El redactor sigue trabajando sobre el informe actual.
- **Aprobación:** el sistema puede generar una versión final de aprobación para dejar constancia del contenido aprobado.
- **Regla de decisión:** quien controla la creación de versiones oficiales es el revisor. El redactor solo crea versiones manuales cuando usa el botón específico.

### 2.3 Cambios en la tabla `informes`

```sql
ALTER TABLE informes
  MODIFY COLUMN estado_informe ENUM(
    'Borrador','Enviado','En Revision','Observado',
    'En Correccion','Aprobado','Archivado'
  ) DEFAULT 'Borrador';

ALTER TABLE informes
  ADD COLUMN contenido_html LONGTEXT NULL AFTER titulo_informe,
  ADD COLUMN version_actual INT NOT NULL DEFAULT 1,
  ADD COLUMN id_revisor_actual INT NULL,
  ADD COLUMN id_area INT NULL,
  ADD COLUMN fecha_envio DATETIME NULL,
  ADD COLUMN fecha_ultima_revision DATETIME NULL,
  ADD COLUMN fecha_aprobacion DATETIME NULL,
  ADD COLUMN observaciones_abiertas INT NOT NULL DEFAULT 0,
  ADD COLUMN hash_contenido CHAR(64) NULL,
  ADD COLUMN origen_informe ENUM('Normal','Retroactivo','Sin Asistencia')
    NOT NULL DEFAULT 'Normal',
  ADD COLUMN generado_sin_asistencia TINYINT(1) NOT NULL DEFAULT 0,
  ADD COLUMN motivo_generacion TEXT NULL,
  ADD KEY idx_informes_estado (estado_informe),
  ADD KEY idx_informes_proyecto_fecha (id_proyecto, fecha_informe),
  ADD KEY idx_informes_usuario_fecha (id_usuario, fecha_informe);

ALTER TABLE informes
  ADD CONSTRAINT fk_informes_revisor
    FOREIGN KEY (id_revisor_actual) REFERENCES usuarios(id_usuario)
    ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT fk_informes_area
    FOREIGN KEY (id_area) REFERENCES areas_empresa(id_area)
    ON DELETE SET NULL ON UPDATE CASCADE;
```

Notas:

- `contenido_html` almacena la salida sanitizada del editor WYSIWYG.
- Las tablas `informe_textos`, `informe_detalles` y `informe_fotos` se conservan para compatibilidad y para el snapshot estructurado.
- `id_area` guarda el área al momento de crear el informe; no se debe inferir después porque el usuario puede cambiar de área.
- `origen_informe` y `generado_sin_asistencia` permiten identificar informes creados para días sin asistencia.
- `motivo_generacion` registra la justificación cuando el informe se genera de forma retroactiva o sin asistencia.

### 2.4 Nueva tabla `informe_versiones`

Snapshot completo e inmutable de cada envío o corrección.

```sql
CREATE TABLE informe_versiones (
  id_version INT AUTO_INCREMENT PRIMARY KEY,
  id_informe INT NOT NULL,
  numero_version INT NOT NULL,
  id_autor INT NOT NULL,
  tipo_version ENUM('Manual','Revision','Correccion','Aprobacion','Sistema')
    NOT NULL DEFAULT 'Manual',
  origen ENUM('Autor','Revisor','Sistema') NOT NULL DEFAULT 'Autor',
  estado_version ENUM('Borrador','Enviado','En Revision','Observado','En Correccion','Aprobado')
    NOT NULL,
  contenido_json LONGTEXT NOT NULL,
  hash_contenido CHAR(64) NOT NULL,
  comentario_cambio TEXT NULL,
  id_version_origen INT NULL,
  fecha_creacion TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_informe_version (id_informe, numero_version),
  KEY idx_version_informe_fecha (id_informe, fecha_creacion),
  CONSTRAINT fk_version_informe
    FOREIGN KEY (id_informe) REFERENCES informes(id_informe)
    ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT fk_version_autor
    FOREIGN KEY (id_autor) REFERENCES usuarios(id_usuario)
    ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT fk_version_origen
    FOREIGN KEY (id_version_origen) REFERENCES informe_versiones(id_version)
    ON DELETE SET NULL ON UPDATE CASCADE
);
```

Estructura de `contenido_json`:

```json
{
  "titulo": "Título del informe",
  "textos": {
    "introduccion": "...",
    "conclusiones": "...",
    "recomendaciones": "...",
    "lecciones_aprendidas": "..."
  },
  "objetivos": {
    "generales": ["..."],
    "especificos": ["..."]
  },
  "actividades": [
    {
      "id_detalle": 12,
      "titulo": "Actividad",
      "descripcion": "...",
      "orden": 1,
      "fotos": [
        { "ruta": "12/foto.jpg", "comentario": "..." }
      ]
    }
  ]
}
```

Reglas de creación de versiones:

1. El guardado normal del redactor actualiza `informes` y sus tablas de contenido; **no** crea versión.
2. El botón **Guardar versión** crea un registro en `informe_versiones` con `tipo_version = 'Manual'` y `origen = 'Autor'`.
3. El revisor, al guardar comentarios u observaciones, crea un registro con `tipo_version = 'Revision'` y `origen = 'Revisor'`. Esta es la versión oficial revisada.
4. La aprobación puede crear una versión final con `tipo_version = 'Aprobacion'` y `origen = 'Revisor'`.
5. Una versión no se modifica ni se elimina. Las correcciones del redactor se guardan en el informe actual y la versión anterior permanece hasta la siguiente revisión.

### 2.5 Nueva tabla `informe_observaciones`

Observaciones formales del revisor, ligadas a una versión y a una sección del informe.

```sql
CREATE TABLE informe_observaciones (
  id_observacion INT AUTO_INCREMENT PRIMARY KEY,
  id_informe INT NOT NULL,
  id_version INT NOT NULL,
  id_revisor INT NOT NULL,
  seccion ENUM(
    'General','Introduccion','Objetivos','Actividades',
    'Conclusiones','Recomendaciones','Fotos','Otro'
  ) NOT NULL DEFAULT 'General',
  id_detalle INT NULL,
  observacion TEXT NOT NULL,
  prioridad ENUM('Baja','Media','Alta') NOT NULL DEFAULT 'Media',
  estado_observacion ENUM(
    'Pendiente','En Proceso','Subsanado','Cerrada','Rechazada'
  ) NOT NULL DEFAULT 'Pendiente',
  id_version_subsanacion INT NULL,
  id_usuario_subsana INT NULL,
  comentario_subsanacion TEXT NULL,
  fecha_registro TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  fecha_actualizacion TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  fecha_subsanacion DATETIME NULL,
  KEY idx_obs_informe_estado (id_informe, estado_observacion),
  KEY idx_obs_version (id_version),
  CONSTRAINT fk_obs_informe
    FOREIGN KEY (id_informe) REFERENCES informes(id_informe)
    ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT fk_obs_version
    FOREIGN KEY (id_version) REFERENCES informe_versiones(id_version)
    ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT fk_obs_revisor
    FOREIGN KEY (id_revisor) REFERENCES usuarios(id_usuario)
    ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT fk_obs_detalle
    FOREIGN KEY (id_detalle) REFERENCES informe_detalles(id_detalle)
    ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT fk_obs_version_subsana
    FOREIGN KEY (id_version_subsanacion) REFERENCES informe_versiones(id_version)
    ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT fk_obs_usuario_subsana
    FOREIGN KEY (id_usuario_subsana) REFERENCES usuarios(id_usuario)
    ON DELETE SET NULL ON UPDATE CASCADE
);
```

Regla de negocio: el revisor no puede aprobar un informe con observaciones en estado `Pendiente` o `En Proceso`.

### 2.6 Nueva tabla `informe_observacion_eventos`

Auditoría de cada acción sobre una observación.

```sql
CREATE TABLE informe_observacion_eventos (
  id_evento INT AUTO_INCREMENT PRIMARY KEY,
  id_observacion INT NOT NULL,
  id_usuario INT NOT NULL,
  accion ENUM(
    'Creada','Actualizada','Marcada_Subsanada',
    'Reabierta','Cerrada','Comentario'
  ) NOT NULL,
  detalle TEXT NULL,
  fecha_evento TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_evento_observacion (id_observacion, fecha_evento),
  CONSTRAINT fk_evento_observacion
    FOREIGN KEY (id_observacion) REFERENCES informe_observaciones(id_observacion)
    ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT fk_evento_usuario
    FOREIGN KEY (id_usuario) REFERENCES usuarios(id_usuario)
    ON DELETE RESTRICT ON UPDATE CASCADE
);
```

### 2.7 Nueva tabla `informe_historial_estados`

Auditoría de los cambios de estado del informe.

```sql
CREATE TABLE informe_historial_estados (
  id_historial INT AUTO_INCREMENT PRIMARY KEY,
  id_informe INT NOT NULL,
  estado_anterior VARCHAR(30) NULL,
  estado_nuevo VARCHAR(30) NOT NULL,
  id_usuario INT NOT NULL,
  motivo TEXT NULL,
  fecha_cambio TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_historial_informe_fecha (id_informe, fecha_cambio),
  CONSTRAINT fk_historial_informe
    FOREIGN KEY (id_informe) REFERENCES informes(id_informe)
    ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT fk_historial_usuario
    FOREIGN KEY (id_usuario) REFERENCES usuarios(id_usuario)
    ON DELETE RESTRICT ON UPDATE CASCADE
);
```

### 2.8 Nueva tabla `informe_cambios`

Evidencia objetiva de qué cambió entre dos versiones y a qué observación responde.

```sql
CREATE TABLE informe_cambios (
  id_cambio INT AUTO_INCREMENT PRIMARY KEY,
  id_observacion INT NULL,
  id_version_anterior INT NOT NULL,
  id_version_nueva INT NOT NULL,
  seccion VARCHAR(50) NOT NULL,
  campo VARCHAR(100) NOT NULL,
  valor_anterior MEDIUMTEXT NULL,
  valor_nuevo MEDIUMTEXT NULL,
  fecha_cambio TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_cambio_observacion (id_observacion),
  KEY idx_cambio_versiones (id_version_anterior, id_version_nueva),
  CONSTRAINT fk_cambio_observacion
    FOREIGN KEY (id_observacion) REFERENCES informe_observaciones(id_observacion)
    ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT fk_cambio_version_anterior
    FOREIGN KEY (id_version_anterior) REFERENCES informe_versiones(id_version)
    ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT fk_cambio_version_nueva
    FOREIGN KEY (id_version_nueva) REFERENCES informe_versiones(id_version)
    ON DELETE RESTRICT ON UPDATE CASCADE
);
```

Uso: al guardar una corrección, el sistema compara el snapshot anterior con el nuevo y registra los campos modificados. El revisor ve el diff y puede marcar la observación como subsanada con evidencia.

### 2.9 Tabla opcional recomendada: `informe_adjuntos`

Para documentos e imágenes del editor WYSIWYG que no pertenecen a una actividad específica.

```sql
CREATE TABLE informe_adjuntos (
  id_adjunto INT AUTO_INCREMENT PRIMARY KEY,
  id_informe INT NOT NULL,
  id_version INT NULL,
  tipo ENUM('Imagen','Documento') NOT NULL,
  ruta_archivo VARCHAR(255) NOT NULL,
  nombre_original VARCHAR(255) NULL,
  mime_type VARCHAR(100) NULL,
  tamanio_bytes INT NULL,
  id_usuario INT NOT NULL,
  fecha_subida TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_adjunto_informe (id_informe),
  CONSTRAINT fk_adjunto_informe
    FOREIGN KEY (id_informe) REFERENCES informes(id_informe)
    ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT fk_adjunto_version
    FOREIGN KEY (id_version) REFERENCES informe_versiones(id_version)
    ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT fk_adjunto_usuario
    FOREIGN KEY (id_usuario) REFERENCES usuarios(id_usuario)
    ON DELETE RESTRICT ON UPDATE CASCADE
);
```

### 2.10 “Puntos de vista” para saber si el redactor cumplió las observaciones

Se implementarán en dos niveles.

#### Vistas SQL

| Vista | Propósito |
|---|---|
| `vw_informes_revision` | Informes enviados, observados o en corrección, con revisor, versión y observaciones abiertas |
| `vw_observaciones_seguimiento` | Observaciones con informe, versión, sección, revisor, estado y días abiertos |
| `vw_cumplimiento_observaciones` | Totales por informe: observaciones, subsanadas, pendientes y porcentaje de cumplimiento |
| `vw_versiones_informe` | Línea de tiempo de versiones con autor, tipo, hash y cambios registrados |

Ejemplo de `vw_cumplimiento_observaciones`:

```sql
CREATE VIEW vw_cumplimiento_observaciones AS
SELECT
  o.id_informe,
  COUNT(*) AS total_observaciones,
  SUM(o.estado_observacion = 'Subsanado') AS subsanadas,
  SUM(o.estado_observacion = 'Cerrada') AS cerradas,
  SUM(o.estado_observacion IN ('Pendiente','En Proceso')) AS pendientes,
  ROUND(
    SUM(o.estado_observacion IN ('Subsanado','Cerrada')) / COUNT(*) * 100,
    2
  ) AS porcentaje_cumplimiento
FROM informe_observaciones o
GROUP BY o.id_informe;
```

#### Vistas de interfaz

| Vista UI | Contenido |
|---|---|
| Panel del redactor | Observaciones pendientes, versión observada, enlace al editor y botón “Marcar como subsanado” |
| Panel del revisor | Observaciones por sección, prioridad, historial y botones Aprobar / Observar / Cerrar |
| Línea de tiempo | Versiones del informe con autor, fecha, estado y comentario de cambio |
| Comparador de versiones | Diff lado a lado o unificado por sección y actividad |
| Tablero de cumplimiento | % de observaciones subsanadas por informe, revisor y proyecto |
| Historial por proyecto | Informes agrupados por obra/proyecto, usuario y periodo |

### 2.11 Flujo de revisión y versiones en la interfaz

#### Vista del redactor

- Muestra el informe actual y el número de versión vigente.
- Botón **Guardar**: actualiza el informe actual, sin crear versión.
- Botón **Guardar versión**: crea un snapshot manual y lo deja disponible para consulta.
- Panel de observaciones pendientes con:
  - sección o actividad observada,
  - comentario del revisor,
  - versión en la que se observó,
  - estado,
  - botón **Marcar como subsanado**.
- Historial de versiones anteriores en modo lectura.
- Indicador de “versión revisada” vs. “versión actual en edición”.

#### Vista del revisor

- Espacio específico para escribir observaciones por sección o actividad.
- Al guardar una revisión con comentarios u observaciones, se crea automáticamente una nueva versión oficial.
- Lista de versiones anteriores revisadas, con acceso de solo lectura.
- Historial de observaciones ya registradas y su estado.
- Comparador entre la versión observada y la versión corregida.
- Botón **Aprobar** bloqueado mientras existan observaciones en estado `Pendiente` o `En Proceso`.
- Al aprobar, se registra el estado y se puede generar una versión final de aprobación.

#### Matriz de acciones y versiones

| Acción | Quién | ¿Crea versión? | Efecto |
|---|---|---|---|
| Guardar | Redactor | No | Actualiza el informe actual |
| Guardar versión | Redactor | Sí, `Manual` | Snapshot manual del contenido actual |
| Enviar a revisión | Redactor | No | Cambia el estado a `Enviado`; el revisor revisa el contenido actual |
| Guardar observaciones | Revisor | Sí, `Revision` | Crea la versión oficial revisada y liga las observaciones |
| Corregir informe | Redactor | No | Actualiza el informe actual; la versión observada se conserva |
| Aprobar | Revisor | Sí, `Aprobacion` | Deja constancia del contenido aprobado |

### 2.12 Informes de días sin asistencia

#### Problema actual

El flujo actual exige asistencia para crear el informe del día. Si el colaborador faltó, no existe `id_asistencia` y el sistema no genera el informe, por lo que tampoco se puede redactar la justificación o el reporte de ese día.

#### Solución propuesta

- En la vista del informe diario, cuando la fecha seleccionada no tenga asistencia ni informe, mostrar un botón:
  **“Generar informe de este día”**.
- El botón abre un modal que solicita:
  - fecha,
  - proyecto/obra,
  - motivo o sustento de la generación,
  - confirmación.
- El servidor crea el informe con:
  - `id_asistencia = NULL`,
  - `origen_informe = 'Sin Asistencia'`,
  - `generado_sin_asistencia = 1`,
  - `motivo_generacion = <texto>`,
  - estado `Borrador`,
  - proyecto seleccionado o proyecto activo del usuario.
- Luego redirige al editor para que el usuario complete el informe.
- Reglas:
  - No permitir fechas futuras.
  - No permitir duplicados para la misma fecha, usuario y tipo.
  - Mantener la regla actual para el día de hoy: primero se marca asistencia; si se requiere una excepción, debe quedar con motivo y auditoría.
  - Limitar la generación retroactiva a un rango configurable (por definir, sugerido: 30 días).
  - Registrar en auditoría quién generó el informe y por qué.
- Ruta propuesta: `informes/generarSinAsistencia` (POST).
- El botón debe ser visible para el redactor y, si corresponde, para el administrador.

#### Criterios de aceptación

- [x] Un día pasado sin asistencia permite generar el informe con motivo.
- [x] El informe generado se abre en el editor y se puede guardar.
- [x] No se puede generar dos veces el mismo día.
- [x] No se generan informes con fechas futuras.
- [x] El motivo y el usuario generador quedan auditados.
- [x] El informe se distingue como “Sin asistencia” en los listados.

### 2.13 Fecha con día de la semana

- Crear un helper `app/utils/FechaHelper.php` con:
  - `FechaHelper::conDiaSemana('2026-11-10')` → `Martes 10 de noviembre de 2026`.
  - `FechaHelper::diaSemana('2026-11-10')` → `Martes`.
  - `FechaHelper::formatoCortoConDia('2026-11-10')` → `Mar 10/11/2026`.
- Implementar con arreglos en español para días y meses, con opción de usar `IntlDateFormatter` si está disponible.
- Aplicar en:
  - `views/informes/informeDiario.php`
  - `views/informes/informeSemanal.php`
  - `views/informes/verInformeDiario.php`
  - `views/informes/validarInforme.php`
  - `views/informes/corregirInformeDiario.php`
  - `views/informes/corregirInformeSemanal.php`
  - `views/informes/misInformes.php`
  - `views/informes/historialInformes.php`
  - `views/informes/informeSemanalImprimir.php`
  - listados y selectores de fechas del dashboard.
- Usar `<time datetime="YYYY-MM-DD">` para mantener semántica y evitar ambigüedad.
- Mostrar la fecha con día de la semana en títulos, etiquetas de fecha, listas de días y PDFs.
- No modificar los valores almacenados en la base de datos; el formato es solo de presentación.

#### Criterios de aceptación

- [ ] Todas las fechas de informes muestran el día de la semana.
- [ ] El formato es consistente en pantalla y PDF.
- [ ] No hay desplazamientos de fecha por zona horaria.
- [ ] Los filtros y consultas siguen usando `YYYY-MM-DD`.

### 2.14 Migraciones propuestas

Cumpliendo `docs/reglas_migraciones.md`, cada cambio debe tener su archivo en `/migrations/`:

| Archivo | Contenido |
|---|---|
| `001_add_unique_usuario_asignaciones.sql` | Claves únicas en `usuarios_areas` y `usuarios_cargos`; índice de horario activo |
| `002_alter_informes_contenido_estado.sql` | `contenido_html`, columnas de versión/revisión, origen sin asistencia, nuevos estados, índices y FKs |
| `003_create_informe_versiones.sql` | Tabla de versiones |
| `004_create_informe_observaciones.sql` | Tabla de observaciones |
| `005_create_informe_observacion_eventos.sql` | Auditoría de observaciones |
| `006_create_informe_historial_estados.sql` | Auditoría de estados |
| `007_create_informe_cambios.sql` | Evidencia de cambios entre versiones |
| `008_create_informe_adjuntos.sql` | Adjuntos del editor (opcional) |
| `009_create_vistas_seguimiento.sql` | Vistas SQL de revisión y cumplimiento |
| `010_backfill_versiones_iniciales.php` | Script idempotente que crea la versión 1 de los informes existentes |

Reglas:

- Respaldar la base antes de ejecutar.
- Ejecutar en ambiente local con copia de producción.
- No modificar migraciones ya ejecutadas.
- Cada migración debe poder ejecutarse dos veces sin efectos duplicados cuando sea posible (o registrar su aplicación).
- Verificar integridad referencial después de cada migración.

### 2.15 Criterios de aceptación de la base de datos

- [ ] Todo informe existente tiene al menos una versión inicial.
- [ ] El guardado normal del redactor no crea versiones; solo actualiza el informe actual.
- [ ] El botón **Guardar versión** crea un snapshot manual.
- [ ] El revisor crea una nueva versión al guardar comentarios u observaciones.
- [ ] La versión anterior se conserva hasta una nueva revisión.
- [ ] Cada observación queda ligada a una versión, un revisor y una sección.
- [ ] El sistema registra el cambio entre la versión observada y la corregida.
- [ ] El revisor no puede aprobar con observaciones pendientes.
- [ ] El revisor puede ver las versiones anteriores y las observaciones ya registradas.
- [ ] El redactor ve el historial completo y el estado de cada observación.
- [ ] Se puede consultar cumplimiento por informe, proyecto, usuario y periodo.
- [ ] Se puede generar un informe para un día pasado sin asistencia, con motivo y auditoría.
- [ ] Las fechas de informes muestran el día de la semana.
- [ ] No se pierden informes, textos, actividades ni fotos existentes.

---

## 3. Plan de implementación desde los objetivos

### 3.1 Objetivo general

Optimizar la plataforma web de gestión de informes de AIA Consultores y Constructores E.I.R.L. mediante un editor de texto enriquecido, un módulo de retroalimentación con historial, la trazabilidad por proyecto y usuario, la unificación del alta de usuarios y un centro de ayuda interactivo, garantizando estandarización documental, transparencia y eficiencia administrativa.

### 3.2 Matriz de objetivos específicos

| N.º | Objetivo específico (PDF) | Componente del plan | Entregable | Criterio de aceptación |
|---|---|---|---|---|
| OE1 | Estandarizar la elaboración técnica de informes | Editor WYSIWYG + `contenido_html` + snapshots | Informe editable y maquetable dentro del sistema | Se crean tablas, listas, imágenes y estilos sin Word |
| OE2 | Garantizar trazabilidad e historial de revisiones | Versiones + observaciones + eventos + cambios | Panel de observaciones e historial cronológico | Cada observación tiene estado y evidencia de subsanación |
| OE3 | Estructurar la organización documental por proyecto y usuario | `id_area`, FKs, índices, vistas por proyecto/usuario | Expediente filtrable por obra, proyecto, usuario y periodo | Búsqueda menor a 1 minuto |
| OE4 | Optimizar la administración de accesos | Vista unificada de alta + modales de emergencia | Alta integral en una sola pantalla | Alta menor a 1 minuto y sin registros parciales |
| OE5 | Promover autogestión e inducción | Centro de ayuda contextual | Guías, manuales y ayuda por módulo | Reducción de consultas informales |
| T1 | Modernizar la interfaz y unificar el responsive (requerimiento adicional) | Sistema de diseño, layout, componentes y revisión visual | Aplicativo moderno y uniforme en todos los tamaños | Consistencia visual y uso completo del espacio en móvil |

### 3.3 Eje transversal: diseño moderno y responsive uniforme

Este eje **no se deja al final**. Se inicia en la Fase 0 con el sistema de diseño y el layout base, y se aplica en cada pantalla nueva o modificada. El cierre visual y la auditoría global se realizan en la Fase 7.

Motivo: si el rediseño se deja para el final, el alta unificada, el editor, las observaciones y los reportes tendrían que rehacerse dos veces. Si se hace solo al inicio sin acompañar el desarrollo, las pantallas nuevas romperían la consistencia.

Alcance:

1. **Sistema de diseño base**
   - Tokens de color, tipografía, espaciado, radios, sombras y estados.
   - Variables CSS reutilizables.
   - Componentes base: botones, inputs, selects, cards, badges, alerts, tabs, tablas, modales, toasts y paginación.

2. **Layout general**
   - Header, menú lateral y contenido con comportamiento uniforme.
   - Menú colapsable u off-canvas en tablet y móvil.
   - Contenido a ancho completo en pantallas pequeñas.
   - Barra de acciones fija o inferior en formularios largos.
   - Modales tipo bottom-sheet en móvil cuando sea conveniente.

3. **Responsive uniforme**
   - Breakpoints: 480 px, 768 px, 1024 px y 1280 px.
   - Tipografía fluida con `clamp()`.
   - Tablas: scroll horizontal con primera columna fija o vista de tarjetas en móvil.
   - Formularios de una columna en móvil y dos o tres columnas en escritorio.
   - Botones y acciones apilados y de ancho completo en pantallas pequeñas.
   - Sin scroll horizontal accidental.
   - Aprovechamiento del espacio: evitar contenedores estrechos y márgenes excesivos en móvil.

4. **Modernización visual**
   - Paleta más limpia y coherente.
   - Espaciado aireado y jerarquía clara.
   - Bordes suaves y sombras discretas.
   - Iconografía consistente con Bootstrap Icons.
   - Estados vacíos, de carga y de error bien diseñados.
   - Modo oscuro opcional si el tiempo lo permite.

5. **Accesibilidad**
   - Contraste mínimo AA.
   - Foco visible.
   - Etiquetas asociadas a campos.
   - Navegación por teclado.
   - Mensajes de error claros.
   - Áreas táctiles de al menos 44 px en móvil.

6. **Aplicación por fases**
   - Fase 0: tokens, layout y componentes base.
   - Fase 1: alta/edición de usuario con el nuevo diseño.
   - Fase 3: editor de informes.
   - Fase 4: paneles de revisión, observaciones y versiones.
   - Fase 5: listados, historial y filtros.
   - Fase 6: centro de ayuda.
   - Fase 7: auditoría visual completa y corrección de inconsistencias.

### 3.4 Fases de implementación

| Fase | Semana | Actividades | Entregable |
|---|---|---|---|
| 0. Preparación y diseño base | S1 | Respaldar BD, completar `docs/comparacion.md` (ESTADO INICIAL), revisar migraciones, definir criterios de aceptación, crear tokens y componentes base del sistema de diseño | Línea base documentada y sistema de diseño inicial |
| 1. Alta y edición unificada de usuario | S2–S3 | Vista integral alta/edición, carga de asociaciones, modales de emergencia, endpoints, transacción única, claves únicas, diseño moderno aplicado | Alta y edición de usuario en una vista |
| 2. Base de datos de informes | S1–S2 | Migraciones 002–010, backfill de versiones, modelos y consultas, columnas de origen sin asistencia | Esquema nuevo validado en copia |
| 3. Editor WYSIWYG y fechas | S2–S3 | Integrar TinyMCE/CKEditor, sanitización, guardado de HTML y snapshot, `FechaHelper` con día de semana | Informe maquetado, versionado y fechas legibles |
| 4. Revisión, observaciones y versiones | S3–S4 | Panel del revisor con observaciones por sección, versiones oficiales, botón **Guardar versión**, auditoría, diff, cumplimiento, diseño aplicado | Flujo formal de revisión y versiones |
| 5. Trazabilidad y días sin asistencia | S4 | Vistas por proyecto/usuario/periodo, historial, filtros, botón y flujo **Generar informe de este día** | Expedientes consultables e informes retroactivos |
| 6. Centro de ayuda | S4–S5 | Guías contextuales, manuales y procedimientos | Autogestión del personal |
| 7. Auditoría visual, pruebas y despliegue | S5–S6 | Auditoría visual completa, corrección de inconsistencias responsive, pruebas funcionales, usabilidad, capacitación y pase a producción | Interfaz uniforme y acta de cierre |

La secuencia respeta las dependencias del PDF: primero requerimientos y base de datos, luego módulos, y al final pruebas y capacitación. El eje de diseño (sección 3.3) atraviesa todas las fases: se inicia en la Fase 0 y se aplica en cada pantalla nueva o modificada.

### 3.5 Backlog técnico priorizado

1. **Diseño base (Fase 0)**
   - Definir tokens de color, tipografía, espaciado, radios y sombras.
   - Crear variables CSS y componentes base.
   - Rediseñar layout, header, menú lateral y navegación móvil.
   - Definir breakpoints y reglas responsive uniformes.

2. **Alta y edición unificada**
   - Crear `altaUsuario.php` en modo alta y edición.
   - Crear endpoint de guardado integral y de edición integral.
   - Cargar todas las asociaciones del usuario al editar.
   - Refactorizar transacciones.
   - Implementar modales de área, cargo, horario y proyecto.
   - Pruebas de alta completa, edición selectiva y rollback.

3. **Migraciones de BD**
   - Ejecutar migraciones en orden.
   - Verificar FKs e índices.
   - Backfill de versiones.
   - Validar integridad con consultas de control.

4. **Modelo de informes y versiones**
   - `InformeModel::crearVersion()`.
   - `InformeModel::crearVersionManual()`.
   - `InformeModel::crearVersionRevision()`.
   - `InformeModel::obtenerVersiones()`.
   - `InformeModel::compararVersiones()`.
   - `InformeModel::crearObservacion()`.
   - `InformeModel::actualizarObservacion()`.
   - `InformeModel::registrarCambioEstado()`.

5. **Editor WYSIWYG y fechas**
   - Integrar librería.
   - Sanitizar HTML en servidor.
   - Guardar `contenido_html` y snapshot.
   - Validar XSS y límites de tamaño.
   - Crear `app/utils/FechaHelper.php`.
   - Aplicar el día de la semana en todas las vistas y PDFs de informes.

6. **Revisión y observaciones**
   - Panel del revisor con observaciones por sección.
   - Espacio de observaciones y acceso a versiones anteriores.
   - Creación automática de versión al guardar revisión.
   - Botón **Guardar versión** para el redactor.
   - Validación obligatoria de observaciones al aprobar.
   - Notificaciones internas.
   - Historial y diff.

7. **Días sin asistencia**
   - Botón **Generar informe de este día**.
   - Modal con motivo y confirmación.
   - Endpoint `informes/generarSinAsistencia`.
   - Validaciones de fecha, duplicados y rango.
   - Auditoría del origen.

8. **Consultas y reportes**
   - Filtros por proyecto, usuario, área y periodo.
   - Vistas de cumplimiento.
   - Exportación PDF/Excel si el alcance lo requiere.

9. **Centro de ayuda**
   - Contenido por rol.
   - Ayuda contextual.
   - Guías de alta, revisión y archivo.

### 3.6 Pruebas y aseguramiento de calidad

| Tipo | Alcance |
|---|---|
| Funcionales | Alta integral, edición integral, rollback, versiones, observaciones, aprobación, generación sin asistencia |
| Integridad | FKs, migraciones, backfill, duplicados |
| Seguridad | Sanitización HTML, XSS, SQL injection, permisos por rol |
| Usabilidad | Alta menor a 1 minuto, revisión clara, navegación móvil, fechas con día |
| Responsive | Pantallas de 360, 480, 768, 1024, 1366 y 1920 px; sin scroll horizontal; uso completo del espacio |
| Regresión | Login, asistencia, informes diarios y semanales, perfil |
| Datos | Informes existentes conservan textos, actividades y fotos |

No se declarará una prueba como exitosa sin evidencia de ejecución y resultado.

---

## 4. Agente de diseño UI/UX

### 4.1 Agentes de diseño detectados en el equipo

Se encontraron agentes del plugin Figma instalados en:

`C:\Users\demin\.codex\.tmp\plugins\plugins\figma\agents\`

| Agente | Función |
|---|---|
| `design-parity-review-agent.md` | Compara la interfaz implementada contra el diseño y detecta regresiones visuales |
| `design-system-rules-agent.md` | Genera reglas de diseño reutilizables para el proyecto |
| `figma-implementation-agent.md` | Implementa interfaces a partir de Figma |
| `figma-code-connect-agent.md` | Conecta componentes de Figma con código |

Estos agentes pertenecen al entorno Codex/Figma. OpenCode no los expone automáticamente como subagentes. Por eso se propone un agente de proyecto propio que reutilice sus criterios.

### 4.2 Agente propuesto: `diseno-ui`

**Nombre:** `diseno-ui`
**Tipo:** subagente de diseño y revisión visual.
**Archivo propuesto:** `.opencode/agent/diseno-ui.md`
**Invocación:** antes de implementar una pantalla, después de cada avance de interfaz y antes del QA final.

Responsabilidades:

1. Auditar la interfaz actual y detectar problemas de jerarquía, espaciado, contraste, tipografía y consistencia.
2. Definir o actualizar los tokens visuales del proyecto: colores, tipografía, radios, sombras, espaciado y estados.
3. Liderar la modernización visual del aplicativo: reemplazar la apariencia anticuada por un diseño limpio, actual y coherente.
4. Diseñar la vista unificada de alta/edición de usuario y los paneles de observaciones, versiones, cumplimiento y días sin asistencia.
5. Definir y aplicar un comportamiento responsive uniforme en todas las vistas y tamaños de pantalla.
6. Verificar que en pantallas pequeñas se aproveche todo el espacio disponible, sin márgenes excesivos ni scroll horizontal.
7. Verificar responsive en escritorio, tablet y móvil.
8. Verificar accesibilidad: contraste, foco visible, etiquetas, navegación por teclado y mensajes de error.
9. Comparar la implementación contra capturas o prototipos y reportar diferencias.
10. Proponer mejoras sin alterar reglas de negocio ni funcionalidad existente.
11. Mantener la coherencia con el estilo actual de AiaReportes y Bootstrap Icons ya usados.

Entradas que debe recibir:

- Captura o descripción de la pantalla.
- Archivo de vista y CSS relacionado.
- Roles que usan la pantalla.
- Criterios de aceptación funcionales.

Salidas esperadas:

- Hallazgos ordenados por severidad.
- Propuesta de estructura visual moderna.
- Cambios concretos de HTML/CSS.
- Reglas responsive para la pantalla revisada.
- Checklist de accesibilidad y responsive.
- Evidencia de comparación antes/después.

Reglas del agente:

- No modificar lógica de negocio, controladores ni consultas sin autorización.
- No eliminar componentes existentes sin justificación.
- No introducir dependencias pesadas ni frameworks nuevos.
- Mantener Vanilla PHP, CSS y JS.
- Priorizar claridad sobre decoración.
- Respetar el diseño móvil y el rendimiento.
- Aplicar el mismo lenguaje visual y los mismos breakpoints en todas las pantallas.
- No inventar capturas ni resultados de pruebas.

### 4.3 Flujo de trabajo del agente de diseño

```text
1. Auditoría visual de la pantalla actual
2. Inventario de componentes y tokens
3. Propuesta de wireframe o estructura
4. Implementación de HTML/CSS
5. Revisión responsive y accesibilidad
6. Comparación visual antes/después
7. Reporte de hallazgos y ajustes
8. Aprobación para QA funcional
```

### 4.4 Integración con los agentes Figma existentes

- Si existe un diseño en Figma, usar `figma-implementation-agent` para la implementación y `design-parity-review-agent` para la revisión.
- Si no existe Figma, `diseno-ui` trabaja con capturas, HTML actual y criterios de diseño.
- `design-system-rules-agent` se usa una sola vez para generar las reglas visuales del proyecto y actualizar `AGENTS.md`.

### 4.5 Criterios de aceptación de diseño

- [ ] La vista unificada se entiende sin capacitación previa.
- [ ] El flujo principal se completa en menos de 1 minuto.
- [ ] Los modales de emergencia no pierden datos del formulario.
- [ ] La interfaz se percibe moderna y coherente, sin apariencia anticuada.
- [ ] Todas las vistas usan los mismos tokens, componentes y breakpoints.
- [ ] La interfaz funciona en 360, 480, 768, 1024, 1366 y 1920 px.
- [ ] En móvil se aprovecha el ancho disponible y no aparece scroll horizontal accidental.
- [ ] Contraste y foco cumplen accesibilidad básica.
- [ ] Los paneles de versiones y observaciones muestran la información sin saturación.
- [ ] No hay regresiones visuales en pantallas existentes.

---

## 5. Riesgos y mitigaciones

| Riesgo | Impacto | Mitigación |
|---|---|---|
| Migraciones sobre datos reales | Pérdida de información | Respaldo, copia local, ejecución controlada y rollback |
| Duplicados en asignaciones de usuario | Fallo al agregar claves únicas | Depurar duplicados antes de migrar |
| Nombres de estado inconsistentes | Errores de flujo | Normalizar `En Correccion` y mapear estados antiguos |
| Informes existentes sin versión | Historial incompleto | Backfill de versión 1 con snapshot actual |
| Editor WYSIWYG con XSS | Seguridad | Sanitización en servidor y lista blanca de etiquetas |
| Cambios de UI que rompen flujos | Regresiones | QA funcional y revisión del agente de diseño |
| Modernización visual sin fin | Retraso del alcance funcional | Tokens y componentes cerrados en Fase 0; mejoras por pantalla con checklist |
| Responsive desigual entre vistas | Mala experiencia en móvil | Breakpoints y componentes compartidos; auditoría visual en Fase 7 |
| Edición concurrente del mismo informe | Pérdida de cambios | Versión actual con control de concurrencia y aviso de cambios recientes |
| Exceso de versiones manuales | Ruido en el historial | Botón explícito, comentario opcional y límite configurable |
| Uso indebido de informes sin asistencia | Registros sin sustento | Motivo obligatorio, rango de fechas limitado y auditoría |
| Falta de acceso a producción | Retraso | Trabajar en copia local y programar ventana de despliegue |

---

## 6. Fuera de alcance inicial

- Aplicación móvil nativa.
- Migración a framework (Laravel, React, etc.).
- Single Sign-On o autenticación externa.
- Facturación o módulos contables.
- Cambios funcionales en pantallas fuera de los módulos listados.
- Eliminación de tablas legacy en la primera fase.

La modernización visual y el responsive **sí** alcanzan todas las vistas existentes; lo que queda fuera es reescribir su funcionalidad.

---

## 7. Definición de terminado

Una fase se considera terminada cuando:

1. El código está implementado y sin errores de sintaxis.
2. Las migraciones se ejecutaron en copia local y quedaron registradas.
3. Los criterios de aceptación de la fase se cumplen con evidencia.
4. El agente de diseño aprobó la interfaz correspondiente.
5. La pantalla revisada funciona en los breakpoints definidos y sin scroll horizontal.
6. Las versiones, observaciones y reglas de guardado se probaron con evidencia.
7. La generación de informes sin asistencia quedó auditada cuando aplica.
8. Las fechas de informes muestran el día de la semana.
9. `docs/comparacion.md` se actualizó en su sección ESTADO FINAL.
10. No se rompieron login, asistencia, informes ni perfil.
11. El usuario validó el resultado.

---

## 8. Paquetes de implementación

El trabajo se ejecuta en paquetes cerrados. Cada paquete termina con verificación técnica, actualización del ESTADO FINAL y aprobación antes de iniciar el siguiente.

| Paquete | Nombre | Depende de | Entregable | Estado |
|---|---|---|---|---|
| P0 | Base documental y preparación | — | ESTADO INICIAL y registro de migraciones | Hecho |
| P1 | Sistema de diseño y layout responsive | P0 | Tokens, componentes base, menú móvil y layout moderno | Hecho |
| P2 | Fechas con día de la semana | P1 | `FechaHelper` aplicado a informes y listados | Hecho |
| P3 | Alta y edición integral de usuario | P1 | Vista única con carga de asociaciones y modales de emergencia | Hecho |
| P4 | Esquema de informes, versiones y observaciones | P3 | Migraciones 001–010 y modelos de datos | Hecho |
| P5 | Editor WYSIWYG y versiones manuales | P4 | Editor integrado, guardado normal y botón **Guardar versión** | En revisión |
| P6 | Revisión, observaciones y versiones en interfaz | P5 | Panel del revisor, observaciones y comparador de versiones | Hecho |
| P7 | Días sin asistencia y trazabilidad | P6 | Generación retroactiva y expedientes por proyecto/usuario | Hecho |
| P8 | Centro de ayuda, auditoría visual y QA final | P7 | Ayuda contextual, auditoría responsive y acta de cierre | Hecho |

**Estado al 2026-11-15:** P0, P1, P2, P3, P4, P6, P7 y P8 cerrados y validados. P5 implementado con editor único por informe (texto, actividades como títulos, imágenes y cámara) y pendiente de aprobación final. Se ejecutaron las migraciones 001–014 en la base local con respaldo previo, backfill de los informes existentes y actualización del dump de reinstalación.

### P0 — Base documental y preparación

Alcance:

- Registrar el ESTADO INICIAL en `docs/comparacion.md`.
- Crear el registro de migraciones aplicadas en `migrations/README.md`.
- Definir el protocolo de respaldo previo a cada migración.
- Confirmar criterios generales de aceptación.

Criterio de cierre:

- `docs/comparacion.md` contiene el ESTADO INICIAL completo.
- Existe una convención documentada para nombrar y registrar migraciones.
- No se modificó código funcional ni base de datos en este paquete.

### P1 — Sistema de diseño y layout responsive

Alcance:

- Crear `public/css/design-system.css` con tokens y componentes base.
- Modernizar `public/css/styles.css` y el layout compartido.
- Convertir el menú móvil en un panel deslizante que no reste ancho al contenido.
- Actualizar `views/layout/header.php`, `menu.php` y `footer.php`.
- Actualizar `public/js/menu.js` para escritorio y móvil.
- Mantener compatibilidad con las 47 vistas que usan el layout.
- Agregar arriba del menú un bloque rectangular del ancho del menú con el logo, el texto "Reportes" y enlace al dashboard del usuario.

Criterio de cierre:

- Todas las vistas con layout compartido cargan el sistema de diseño.
- En móvil el contenido usa el ancho completo.
- El menú abre y cierra sin romper la navegación.
- El bloque de marca muestra el logo y el texto "Reportes", y lleva al dashboard del rol.
- No hay errores de sintaxis ni regresiones visibles en escritorio.

### P2 — Fechas con día de la semana

**Estado:** cerrado el 2026-11-10 tras validación del usuario.

Alcance:

- Crear `app/utils/FechaHelper.php`.
- Aplicarlo en informes diarios, semanales, listados y PDFs.
- Mantener `YYYY-MM-DD` en base de datos y filtros.

Criterio de cierre:

- Las fechas visibles muestran el día de la semana.
- El formato es consistente entre pantalla y PDF.
- No hay desplazamientos por zona horaria.

Implementación realizada:

- `app/utils/FechaHelper.php` con `conDiaSemana`, `diaSemana`, `diaSemanaMayusculas`, `diaSemanaCorto`, `formatoCortoConDia`, `formatoMedioConDia`, `formatoDiaMesConDia`, `fechaCorta`, `fechaISO` y `fechaHoraConDia`.
- Fechas de `informes` tratadas como fecha pura en zona `America/Lima`, sin desplazamiento por hora.
- Aplicado en informes diarios, semanales, listados, correcciones, justificaciones, revisión y PDF semanal.
- Corregido el texto fijo "Domingo," en `corregirInformeSemanal.php`.

Verificación realizada:

- `php -l` sin errores en `FechaHelper` y en las 12 vistas modificadas.
- Listados reales verificados a 1366×950: historial, validación, correcciones y reporte semanal.
- PDF semanal verificado: periodo y agrupación por día con nombre en español.
- Las fechas cortas usan espacio duro para no partirse en dos líneas dentro de las tablas.

Ajustes de revisión:

- Tarjetas del dashboard ampliadas a un mínimo de 280 px.
- En pantallas grandes se muestran como máximo 4 tarjetas por fila; la cantidad baja a 3, 2 y 1 de forma progresiva según el ancho.
- Títulos, descripciones y espaciado interno de las tarjetas aumentaron para mejorar la legibilidad.
- Verificado a 1600 px (4 columnas), 1200 px (3 columnas) y 800 px (2 columnas).

### P3 — Alta y edición integral de usuario

**Estado:** cerrado el 2026-11-10 tras validación del usuario.

Alcance:

- Migración para claves únicas de `usuarios_areas` y `usuarios_cargos`.
- Vista `altaUsuario.php` en modo alta y edición.
- Carga integral de datos y asociaciones.
- Modales de emergencia para área, cargo, horario y proyecto.
- Transacción única de alta y edición.
- Auditoría de cambios.

Criterio de cierre:

- Alta completa en una sola pantalla.
- Edición con todos los datos precargados.
- Corrección selectiva sin perder otras asociaciones.
- Rollback completo ante error.

Implementación realizada:

- `views/adminUsuarios/altaUsuario.php` con bloques de datos personales, cuenta, asignación laboral, resumen en vivo e historial de asociaciones en edición.
- Modales de emergencia para área, cargo y horario, con validación de duplicados y selección automática del registro creado.
- Modal de proyecto con nombre, ubicación y tipo de lugar; las coordenadas se registran en 0 y el proyecto queda seleccionado.
- Generador de contraseña segura de 8 caracteres en alta y edición:
  - rellena contraseña y confirmación;
  - permite generar una nueva;
  - muestra la contraseña generada y permite copiarla al portapapeles.
- Áreas secundarias dentro de una sección opcional expandible; se abre automáticamente si el usuario ya tiene áreas secundarias o al crear una nueva.
- Botón de guardado con efecto visual al presionar.
- `UsuarioController::alta()`, `insertarIntegral` vía `procesarAltaIntegral`, `actualizarIntegral` vía `procesarEdicionIntegral`, `obtenerIntegral` y `crearCatalogoRapido`.
- `UsuarioModel::obtenerIntegral()`, `crearConAsignaciones()` y `actualizarConAsignaciones()` con una única transacción y conexión PDO compartida.
- Métodos `EmpresaModel::asignarUsuarioACargoTx()`, `asignarUsuarioAAreaTx()` y `AsistenciaModel::asignarHorarioProyectoTx()` sin transacción interna; los métodos anteriores se conservan como envoltorios.
- Rutas `adminUsuarios/altaUsuario`, `procesarAltaIntegral`, `procesarEdicionIntegral`, `obtenerUsuarioIntegral` y `crearCatalogoRapido`; `agregarUsuario` redirige a la nueva vista.
- Accesos actualizados en `crudUsuarios.php` y `gestionUsuarios.php`.
- Registro de auditoría en `logs/auditoria_usuarios.log` para altas, ediciones y catálogos creados. La auditoría estructurada en base de datos queda para P4.
- Los índices únicos `(id_usuario, id_cargo)` y `(id_usuario, id_area)` ya existían y no había duplicados; no fue necesaria una migración.

Verificación realizada:

- `php -l` sin errores en controlador, modelos, vista, rutas y vistas actualizadas.
- Alta real por HTTP con datos personales, rol, cargo, área principal, dos áreas secundarias, horario y proyecto.
- Edición selectiva real: cambio de cargo y teléfono conservando área, áreas secundarias, horario, proyecto e historial del cargo anterior.
- Rollback verificado con una asignación inexistente: no quedó usuario parcial ni fotografía huérfana.
- Validación de DNI/correo duplicado y de contraseña obligatoria en cliente y servidor.
- Modales verificados: creación de área y horario, reutilización de área existente y selección automática.
- Carga de fotografía verificada (JPG/PNG/WEBP, máximo 2 MB) y limpieza ante rollback.
- Regresión verificada de login, POST directo al controlador antiguo y métodos de asignación individuales.
- Revisión visual a 1366×2300 y 500×2000; sin desbordes horizontales ni errores de consola.
- Generador verificado en alta y edición: 8 caracteres, ambos campos iguales, vista previa visible, regeneración y copia.
- Creación rápida de proyecto verificada por HTTP y por la interfaz: se crea, se selecciona y se reutiliza si el nombre ya existe.
- Alta real con contraseña generada verificada de extremo a extremo; el hash guardado valida la contraseña mostrada.
- Sección opcional de áreas secundarias verificada cerrada por defecto y expandible; sin errores de consola.

### P4 — Esquema de informes, versiones y observaciones

**Estado:** cerrado el 2026-11-10 tras validación del usuario.

Alcance:

- Migraciones 001–010 según `plan.md`.
- Tablas de versiones, observaciones, eventos, historial y cambios.
- Vistas SQL de seguimiento y cumplimiento.
- Backfill de la versión inicial de informes existentes.

Criterio de cierre:

- Todo informe existente tiene versión inicial.
- Las FKs e índices quedan validados.
- Las consultas de control no reportan duplicados ni huérfanos.

Implementación realizada:

- Migraciones `001` a `010` en `migrations/`, ejecutadas en la base local con respaldo previo:
  - `001`: estados ampliados y columnas de contenido HTML, versión, revisor, área, fechas, hash y origen.
  - `002`: índices de estado, proyecto/fecha y usuario/fecha.
  - `003`: FKs de revisor actual y área.
  - `004` a `009`: tablas `informe_versiones`, `informe_observaciones`, `informe_observacion_eventos`, `informe_historial_estados`, `informe_cambios` e `informe_adjuntos`.
  - `010`: vistas `vw_informes_revision`, `vw_observaciones_seguimiento`, `vw_cumplimiento_observaciones` y `vw_versiones_informe`.
- `app/models/InformeVersionModel.php` construye el snapshot completo (cabecera, textos, objetivos, actividades y fotos), lo serializa y calcula el hash SHA-256; también inserta versiones y registra historial de estados.
- `migrations/backfill_versiones_iniciales.php` crea la versión 1 de cada informe existente de forma idempotente y transaccional, y registra su estado inicial en el historial.
- `UsuarioModel::tieneInformes()` y el controlador impiden eliminar usuarios con informes; se sugiere archivarlos para conservar la trazabilidad de las versiones.
- `migrations/migration.php` ejecuta las migraciones pendientes y los scripts de datos, y registra cada aplicación en `schema_migrations` para que sean idempotentes. Incluye `--status`, `--dry-run`, `--baseline`, `--force` y `--no-data`.
- `aiaingen_appusers.sql` se actualizó con el esquema completo de P4 y la tabla `schema_migrations`, de modo que una reinstalación queda lista y solo requiere ejecutar el backfill.
- `config/Database.php` admite variables de entorno opcionales (`AIA_DB_HOST`, `AIA_DB_NAME`, `AIA_DB_USER`, `AIA_DB_PASS`) para probar migraciones en bases alternas sin editar el código.
- Registro completo de migraciones y respaldo documentado en `migrations/README.md`.

Verificación realizada:

- Respaldo previo generado con `mysqldump --single-transaction --routines --triggers`.
- Backfill: 458 informes, 458 versiones iniciales y 458 registros de historial.
- Controles de integridad: 0 informes sin versión, 0 versiones duplicadas, 0 versiones huérfanas, 0 inconsistencias de `version_actual`, 0 hashes inválidos.
- Hash SHA-256 recalculado en las 458 versiones: 0 diferencias; JSON decodificable y con estructura completa en todas.
- Las 377 actividades de la base están presentes en los snapshots (377 en JSON).
- Vistas operativas: 194 informes en revisión, 0 observaciones, 458 filas de cumplimiento y 458 versiones.
- FKs de las siete tablas nuevas y de `informes` verificadas en `information_schema`; índices de `informes` verificados.
- Regresión visual y funcional: dashboard, gestión de informes, visor de informe diario, listado de usuarios y edición integral sin errores de consola.
- `php -l` sin errores en `InformeVersionModel`, backfill, controlador y modelo de usuarios.
- `migration.php --status` lista las 10 migraciones y, en la base local ya migrada, se usó `--baseline` para registrarlas sin reejecutarlas.
- Prueba completa en base limpia: se importó el dump original sin P4 y `migration.php` aplicó las 10 migraciones y creó 456 versiones más 456 registros de historial; una segunda ejecución reportó 0 migraciones y 0 versiones nuevas.
- El dump actualizado se importó en una base de prueba: 26 tablas, 4 vistas, las columnas y FKs nuevas presentes, y 10 registros en `schema_migrations`.

### P5 — Editor WYSIWYG y versiones manuales

**Estado:** implementado el 2026-11-10 con editor por secciones y actividades enriquecidas; pendiente de validación del usuario.

Alcance:

- Integrar el editor elegido.
- Sanitizar HTML en servidor.
- Guardado normal sin crear versión.
- Botón **Guardar versión** con snapshot manual.
- Informe semanal: título al inicio; introducción, objetivos generales y conclusiones siempre incluidas; informes diarios de la semana separados por día; recomendaciones colapsadas con check que habilita y expande; lecciones aprendidas solo para **Practicante**, también colapsadas con check; objetivos específicos solo en informes anteriores (revisión del 2026-11-17).
- Informe diario: sin título opcional y con **Añadir actividad** dentro del editor, cada actividad enmarcada con descripción enriquecida.

Implementación realizada:

- **TinyMCE 7.9.3 autohospedado** en `public/vendor/tinymce`, licencia GPL, sin CDN ni build.
- **Sanitización:** `app/utils/HtmlSanitizer.php` aplica listas blancas de etiquetas, atributos, estilos y esquemas de URL; elimina `script`, `iframe`, `svg`, eventos `on*` y `javascript:`.
- **Informe semanal por secciones:** orden fijo **título → introducción → objetivos generales → objetivos específicos (solo informes anteriores) → informes diarios de la semana separados por día → conclusiones → recomendaciones → lecciones aprendidas**. Cada sección editable usa TinyMCE con la misma configuración que el informe diario (español, formatos, tablas, enlaces e imágenes). La introducción, los objetivos generales y las conclusiones siempre se incluyen; recomendaciones y lecciones se guardan con su check en `informe_textos` y las lecciones solo se muestran a usuarios **Practicante**.
- **Documento semanal compuesto:** al guardar se compone `contenido_html` con introducción, objetivos generales, conclusiones siempre, y las secciones opcionales marcadas; los informes diarios no se duplican dentro del HTML porque se leen de los diarios de la semana. El título queda fuera del contenido y, desde el 2026-11-17, se imprime como primera sección.
- **Impresión semanal:** renderiza título, introducción, objetivos generales, objetivos específicos solo si existían, informes diarios por día con el HTML del diario, conclusiones siempre, recomendaciones y lecciones incluidas; la firma cierra el documento.
- **Informe diario sin título opcional:** se retiraron el check y el campo de título de `informeDiario.php` y de `editarInformeDiarioDeLaSemana.php`.
- **Actividades del diario:** el botón **➕ Añadir actividad** vive en el encabezado de la sección y crea bloques enmarcados con título, descripción y fotos. Cada descripción usa TinyMCE y se guarda como HTML sanitizado con la bandera `descripcion_es_html`; las descripciones históricas en texto plano se convierten a HTML solo para el editor y se siguen mostrando como texto cuando la bandera es 0.
- **Render enriquecido:** `verInformeDiario.php`, `validarInforme.php`, `informeSemanal.php` y `informeSemanalImprimir.php` muestran las descripciones HTML cuando corresponde.
- **Guardado normal:** guarda el HTML sanitizado y no crea versiones.
- **Guardar versión:** botón con modal propio (comentario opcional), snapshot inmutable `Manual`/`Autor`, hash SHA-256 y actualización de `version_actual`. El snapshot incluye los flags de secciones y la bandera `descripcion_es_html` de cada actividad.
- **Panel de versiones:** lista número, tipo, autor, fecha, comentario y estado; disponible en el informe diario y en el semanal.
- **Migración `011_add_campos_editor_secciones.sql`:** agrega los cuatro flags de inclusión a `informe_textos` y `descripcion_es_html` a `informe_detalles`; el backfill conserva visibles las secciones que ya tenían contenido y se replica en el dump de reinstalación.

Verificación realizada:

- **Semanal:** guardado de borrador con el nuevo orden, conclusiones forzada a incluida y recomendaciones con check; `contenido_html` compuesto en orden; **Guardar versión** creó la v1 `Manual` con snapshot completo; impresión con el mismo orden y los informes diarios embebidos.
- **Diario:** sin título opcional; **➕ Añadir actividad** creó un bloque con TinyMCE; el guardado almacenó la descripción HTML con bandera 1; el visor mostró el formato; **Guardar versión** creó la v2 con la actividad en el snapshot.
- **Edición especial de la semana:** sin título opcional, con **Añadir actividad** y editores por actividad.
- **Impresión semanal:** las actividades enriquecidas renderizaron negritas y listas.
- **Sanitizador:** `<script>`, `<iframe>`, `onclick` y `javascript:` eliminados; se conservó el texto y el enlace seguro.
- `php -l` sin errores en controlador, modelos y vistas modificadas; sin errores de consola en las vistas probadas.
- La migración `011` se aplicó localmente y el dump se importó en una base temporal con las columnas y la fila de `schema_migrations`; la base temporal se eliminó.
- Los datos temporales de prueba se eliminaron y la base quedó con 459 informes, 458 versiones y 377 actividades; el informe 458 se restauró a `version_actual = 1`.

Criterio de cierre:

- El informe se edita y guarda con formato.
- El guardado normal no crea versiones.
- El botón **Guardar versión** crea un snapshot consultable.
- El informe semanal respeta las secciones marcadas y el título final.
- El informe diario permite agregar y editar actividades con formato enriquecido.

#### Revisión P5 — Documento único con imágenes y cámara (2026-11-15)

**Estado:** implementado y validado funcionalmente; pendiente de aprobación final del usuario.

Decisiones aprobadas:

- **Caso 1, Opción B:** un solo editor por informe diario. Las actividades pasan a ser títulos dentro del texto y las fotos se insertan en el flujo del documento.
- **Caso 2, Opción A + B con fallback C:** subida nativa de TinyMCE contra un endpoint propio, botón de cámara con `getUserMedia` y respaldo con input `capture` del dispositivo.

Implementación realizada:

- **Migración `014_add_contenido_actualizado.sql`:** agrega `informes.contenido_actualizado_en` para auditar la última edición sin crear versión. Aplicada localmente y replicada en `aiaingen_appusers.sql`.
- **Backfill `backfill_contenido_diario.php`:** construye `contenido_html` para informes diarios con contenido solo en `informe_detalles`/`informe_fotos`. Idempotente: 300 informes actualizados, 0 omitidos; los semanales no se tocan.
- **Partial compartido `views/informes/_editorInformeDiario.php`:** editor único con botones **Insertar actividad**, **Insertar imagen** y **Tomar foto**; compresión en cliente, cámara `getUserMedia`, respaldo con input `capture` y subida vía `images_upload_handler`.
- **Vistas migradas:** `informeDiario.php` y `editarInformeDiarioDeLaSemana.php` usan el partial; se retiraron los bloques de actividades, la galería, la webcam/lightbox, el JS heredado y su CSS asociado.
- **Endpoint `informes/subirImagenEditor`:** valida método, sesión, tamaño (8 MB), MIME real con `getimagesize` (JPG/PNG/WEBP) y `is_uploaded_file`; redimensiona a 1600 px y responde `{location}` con ruta relativa `public/Uploads/informes/{usuario}/editor/{archivo}`.
- **Compatibilidad con el legado:** `guardar()` solo elimina detalles si el formulario envía `detalles`; el editor unificado no los envía, por lo que `informe_detalles` e `informe_fotos` se conservan.
- **Visores:** `verInformeDiario.php` y `validarInforme.php` muestran solo `contenido_html` cuando existe; `versionesInforme.php` no duplica actividades si el snapshot ya tiene HTML.
- **Estilos:** acciones del editor, badges, fecha de edición, figuras del documento y modal de cámara, con ajuste responsive en `public/css/styles.css`.

Verificación realizada:

- **Subida real:** `POST` al endpoint con una imagen 900×600 devolvió `200` y `{location}`; el archivo se guardó como PNG válido, sin contenido PHP.
- **Rechazos:** archivo de texto disfrazado de `.jpg` → `415`; petición sin archivo → `400`; `GET` → `405`.
- **Guardado real:** el HTML con `<figure><img>` y `<figcaption>` persistió sanitizado; `contenido_actualizado_en` se actualizó; un detalle legado insertado a propósito sobrevivió al guardado.
- **Sanitizador:** eliminó `script`, `iframe`, `onerror`, `javascript:` y `data:text/html`, y conservó `figure`, `img` relativa con `alt`/`loading` y `figcaption`.
- **Visor, validador y versiones:** sin duplicar actividades, imagen visible y sin desborde horizontal.
- **Cámara:** al denegarse `getUserMedia`, el modal ocultó el video y mostró **Cámara del dispositivo**; Escape, clic en el fondo y botones cierran el modal liberando el stream.
- **Responsive:** sin desborde horizontal a 375, 640 y 1024 px; botones en dos filas en móvil y una en escritorio.
- **Dump:** `aiaingen_appusers.sql` marcado con `001`–`014`; importado en base limpia (`30` tablas, `14` migraciones), `migration.php --status` sin pendientes y backfills idempotentes al repetir la ejecución.
- `php -l` sin errores en los archivos modificados; sin errores de consola.
- Los datos y archivos de prueba se eliminaron; el informe 462 quedó como Borrador vacío con `version_actual = 1`.

#### Correcciones de interfaz del editor diario (2026-11-15)

Correcciones solicitadas por el usuario y aplicadas sobre la revisión P5:

- **Tercera columna igual que al revisar:** `informeDiario.php` ahora usa `.revision-layout` (contenido + panel lateral de 390 px). El panel lateral muestra primero las **observaciones de revisión** y debajo las **versiones guardadas**, replicando la vista del revisor. A menos de 1100 px el layout se apila en una sola columna.
- **Idioma español:** se agregó el paquete oficial de TinyMCE en `public/vendor/tinymce/langs/es.js` y se configuró `language: 'es'` con `language_url`. Los diálogos nativos (enlace, tabla, código, etc.) se muestran en español.
- **Insertar imagen por defecto desde el equipo:** el botón `image` del toolbar se reemplazó por un split button propio `insertarImagen`. La acción principal abre el selector de archivo del equipo; el menú ofrece **Subir desde el equipo** y **Desde una URL**.
- **Diálogo de URL en español:** se implementó un diálogo propio con **URL de la imagen**, **Texto alternativo** y **Pie de foto (opcional)**. Valida `javascript:`/`vbscript:`/`file:` y `data:` que no sea imagen; inserta `<figure><img alt loading="lazy"><figcaption>`.
- **Error `Failed path (data > src > value)`:** se producía porque el diálogo nativo de imagen abría en la pestaña General sin `src` y validaba antes de subir. Se sustituyó por el flujo propio de subida por defecto, que inserta la imagen después de recibir `{location}`.
- **Menú del split button vacío:** los ítems deben declararse como `type: 'choiceitem'`; con `type: 'choice'` el menú renderizaba vacío.
- **Cache busting:** `styles.css?v=20261116b` en `informeDiario.php`, `editarInformeDiarioDeLaSemana.php`, `verInformeDiario.php` y `validarInforme.php`.

Verificación de las correcciones:

- **Subida desde el equipo:** un JPG real de 800×500 se comprimió en cliente, se subió al endpoint (`200`) y se insertó en el editor con la ruta `public/Uploads/informes/1/editor/...`; el archivo quedó en disco.
- **Layout:** a 1400 px se muestran dos columnas (contenido 679 px + panel 390 px) en el mismo renglón, con observaciones antes que versiones; a 1024, 640 y 375 px se apila sin desborde horizontal.
- **Diálogo de enlace:** textos en español («Insertar/editar enlace», «Texto que mostrar», «Abrir enlace en...», «Ventana actual»).
- **Diálogo de imagen por URL:** etiquetas en español; una URL `javascript:alert(1)` mostró «Ingrese una URL de imagen válida.» y mantuvo el diálogo abierto; una URL válida insertó la figura con pie de foto.
- **Otras vistas:** `informeSemanal`, `verInformeDiario`, `validarInforme` y `versionesInforme` cargan sin errores de consola ni desborde; el nuevo CSS no altera su composición.
- **Limpieza:** se eliminaron el archivo de prueba y las imágenes de editor no referenciadas; el informe 462 conserva `contenido_html` vacío y `version_actual = 1`.

#### Ajustes de usabilidad del editor (2026-11-15)

- **Estado del informe en la columna lateral:** la leyenda `Estado: BORRADOR` que estaba sobre **Días de la semana** se movió al panel lateral como una tarjeta compacta (`.estado-panel`), ubicada **arriba de las observaciones**. El orden del panel queda: estado → observaciones → versiones.
- **Aviso de cambios sin guardar:** el partial `_editorInformeDiario.php` guarda una instantánea del contenido al inicializar TinyMCE y compara con el contenido actual. Si hay diferencias:
  - Al cerrar o recargar la pestaña, `beforeunload` muestra el aviso nativo del navegador.
  - Al pulsar enlaces internos (días de la semana, semana anterior/siguiente, editar, ayuda, menú) se muestra un `confirm` con el mensaje «Tiene cambios sin guardar en el informe. Si sale de esta página, se perderán.»; si se cancela, la navegación se detiene.
  - Al enviar otros formularios de la página (buscador de días, generación de informe) se aplica el mismo aviso.
  - Al enviar el formulario principal (`#form-informe`, incluido **Guardar Borrador**, **Guardar versión** y **Presentar Informe**) no se pregunta: se marca como guardado para no bloquear el envío.
- Funciona igual en `informeDiario.php` y en `editarInformeDiarioDeLaSemana.php`, porque ambos comparten el partial.

Verificación:

- El panel lateral muestra `estado-panel`, `observaciones-panel` y `versiones-panel` en ese orden; la leyenda suelta sobre **Días de la semana** ya no existe.
- Con el editor limpio, `beforeunload` no se cancela; con texto modificado sí se cancela.
- Con cambios pendientes, un clic en un día dispara el `confirm` y no navega; sin cambios no pregunta.
- Enviar el formulario principal no muestra confirmación y desactiva el aviso posterior.
- En la edición especial de la semana el aviso también se activa solo cuando hay cambios.
- Sin errores de consola; `php -l` sin errores.

#### Auditoría de roles: gerente general y residente de obra (2026-11-15)

Solicitud del usuario: la validación de informes la hace el **Gerente General** en todo el sistema; el **Residente de Obra** valida solo los informes de **su proyecto**; la cuenta **Admin es oculta** y el responsable visible es el gerente, por lo que los privilegios del admin deben verse en el gerente en todo el sistema.

Cambios aplicados:

- **Validar Informes:** la tarjeta de `gestionInformes.php` se muestra a `admin`, `gerente_general`, `jefe_proyectos` y `residente_obra`; `validarInforme.php` admite los mismos roles además de `administrador_oficina`.
- **Alcance del residente:** `InformeController::obtenerValidaciones()` filtra por el proyecto actual del residente y devuelve `sin_proyecto` si no tiene asignación; `validarInforme.php` bloquea el detalle de informes de otro proyecto con un aviso explícito.
- **Revisión y aprobación:** `RevisionController` incluye a `residente_obra` en `ROLES_REVISOR` y usa `puedeGestionarInforme()` para validar el proyecto antes de guardar revisión, aprobar, cerrar o reabrir observaciones. Gerente General y Admin mantienen alcance global.
- **Versiones:** `versionesInforme.php` permite al residente consultar versiones solo de informes de su proyecto.
- **Justificaciones:** `InformeModel::obtenerJustificacionesPendientes($proyectoId)` filtra por proyecto; `justificarInformeAprobar.php` valida el proyecto al evaluar y no muestra nada si el residente no tiene asignación. La tarjeta **Aprobar Justificaciones** se muestra también al residente; **Historial General** queda fuera de su alcance.
- **Paridad admin/gerente:** la generación de informes de otro usuario ahora acepta `admin` y `gerente_general`; el cierre/reapertura de observaciones considera a ambos. El gerente general aterriza en `dashboard/superAdmin`, igual que el Admin (login, enlace **Dashboard** del menú y del encabezado, y botón de la página 404); el Administrador de Oficina mantiene `dashboard/admin`. Se revisaron todas las listas de roles del sistema: donde aparece `Admin` también aparece `Gerente_General`, salvo las protecciones de la cuenta oculta (no editable, no eliminable) y las vistas exclusivas de esa cuenta.
- **Seguridad del registro de login:** `AuthController::login()` ya no escribe la contraseña en `logs/login.log`; el campo se registra como `***`. Las entradas anteriores del archivo contienen credenciales en texto plano y conviene rotarlas o purgarlas.
- **Tarjetas por rol:** en `gestionInformes.php` se separaron los bloques para que **Historial General** (admin, gerente, jefe, administrador de oficina) y **Aprobar Justificaciones** (los mismos más residente de obra) tengan visibilidad independiente.

Verificación con sesiones reales (usuarios temporales creados y eliminados al terminar):

- **Gerente General:** mismas tarjetas y menú que el Admin en Gestión de Informes y Gestión de Asistencias; accede a Validar Informes, abre el informe 456 con botones de revisión, y entra a Gestión de Usuarios, Empresa, Asistencias, Ayudas e Historial Maestro.
- **Residente en el proyecto 2:** Validar Informes muestra la lista vacía con el aviso de alcance; el informe 456 responde «No tiene permisos para revisar informes de otro proyecto»; `versionesInforme` bloquea el mismo informe; el `POST` a `procesarRevision` se rechaza sin escribir datos; no ve justificaciones de otros proyectos.
- **Residente en el proyecto 1:** ve los informes pendientes, abre el detalle con botones de revisión, consulta versiones y ve las justificaciones de su proyecto.
- **Residente sin asignación:** Validar Informes muestra «No tiene un proyecto asignado» y Aprobar Justificaciones queda vacío, sin exponer datos de otros proyectos.
- **Admin:** conserva su sesión y las mismas tarjetas que el gerente; usuarios, asignaciones y sesiones de prueba se eliminaron (`0` restos).

### P6 — Revisión, observaciones y versiones en interfaz

Alcance:

- Panel del revisor con observaciones por sección.
- Versión oficial generada al guardar observaciones.
- Consulta de versiones anteriores.
- Comparador y estado de subsanación.
- Bloqueo de aprobación con observaciones pendientes.

Criterio de cierre:

- El revisor registra observaciones y ve versiones previas.
- El redactor ve observaciones y las marca como subsanadas.
- La aprobación exige observaciones cerradas.

#### Informe semanal en tres columnas y navegador de 4 semanas (2026-11-15)

Solicitud del usuario: vista similar a informe diario y validar, con observaciones y versiones en otra columna; mostrar arriba 4 semanas que corresponden a 30 días de edición; y título al inicio con el texto de ayuda `INFORME SEMANAL XX - SUPERVISION DE PROYECTO XX`.

Implementación realizada:

- **Navegador superior de semanas:** `informeSemanal.php` incorpora `.semana-nav` con 4 tiles: la semana consultada y las 3 anteriores (30 días de edición). Cada tile muestra `SEM xx` (semana ISO), el rango `dd/mm - dd/mm` y el estado del informe; la semana activa se resalta. Incluye buscador de fecha y enlaces **4 semanas anteriores / 4 semanas siguientes**, con el enlace siguiente deshabilitado cuando la ventana supera la fecha actual.
- **Layout de tres columnas:** el editor usa `.revision-layout`; el documento y el formulario quedan en `.revision-main` y el panel `.revision-side` muestra estado → observaciones → versiones, reutilizando `_observacionesInforme.php` y `_versionesInforme.php`. Debajo de 1100 px el panel se apila.
- **Título al inicio:** el bloque **Título del informe** se movió del final al inicio del formulario, con la etiqueta **Se muestra al inicio**, el texto de ayuda `INFORME SEMANAL XX - SUPERVISIÓN DE PROYECTO XX` solo como placeholder y el título sugerido precargado (desde el ajuste del 2026-11-17 el campo inicia vacío y el sugerido queda solo como placeholder). Se guarda en `informes.titulo_informe` y no forma parte de `contenido_html`.
- **Encabezado del documento:** el banner muestra primero el **proyecto** y debajo el **periodo**; se retiró el título en grande para no repetirlo con el campo que está justo debajo.
- **Ancho completo:** el editor semanal usa el mismo ancho que el informe diario y la validación (sin `max-width` ni márgenes laterales propios); documento y panel lateral ocupan todo el espacio disponible.
- **Controlador:** `InformeController::gestionarInformeSemanal()` devuelve `titulo_sugerido`, `proyecto`, `numero_semana`, `semanas`, `semanas_anterior` y `semanas_siguiente`; el proyecto sale de la asignación actual y, si no existe, del último informe.
- **Guardado y versiones:** el guardado normal y la corrección no crean versiones; **Guardar versión** mantiene el modal y el snapshot manual. El título se persiste en cada guardado.
- **Impresión:** `informeSemanalImprimir.php` mantuvo el título al final hasta el 2026-11-17; con el nuevo orden el título pasa al inicio y los informes diarios reemplazan a las actividades sueltas.
- **Estilos:** navegador responsive (4 columnas en escritorio, 2 en tablet, 1 en móvil) y contenedor ampliado a 1320 px.

Verificación realizada:

- **Guardado real:** un borrador temporal (informe 467) con título e introducción persistió `titulo_informe` y `informe_textos`, compuso `contenido_html` y no creó versiones, observaciones ni historial.
- **Guardar versión:** creó la v1 `Manual`/`Autor` con snapshot que incluye título, HTML compuesto y textos; el estado siguió en `Borrador`.
- **Título precargado:** un segundo borrador (informe 469) guardó el título sugerido sin editarlo; encabezado y campo conservaron `INFORME SEMANAL 46 - SUPERVISIÓN DE PROYECTO 01` y no se crearon versiones. (Comportamiento reemplazado el 2026-11-17: el campo ya no se precarga.)
- **Navegador:** las semanas 43 a 46 se mostraron con rango y estado; la activa resaltada; buscador y enlaces operativos.
- **Layout:** el ancho del contenido coincide con el informe diario y la validación; a 1920 px → 1022 + 390 px en el mismo renglón, a 1400 px → 679 + 390 px y a 1280 px → 562 + 390 px; de 1100 px hacia abajo se apila sin desborde horizontal.
- **Consola y sintaxis:** sin errores de consola; `php -l` sin errores.
- **Limpieza:** se eliminaron los informes temporales 467 y 469, sus textos y sus versiones; el Admin quedó con 0 semanales y las 4 semanas volvieron a **Sin informe**.

#### Orden definitivo de secciones del informe semanal (2026-11-17)

Solicitud del usuario: cerrar el orden del informe semanal con **título, introducción, objetivos generales** (los objetivos específicos quedan solo para informes anteriores a la implementación), **informes diarios separados por día de la semana, conclusiones, recomendaciones** (colapsadas, el check habilita y expande) y **lecciones aprendidas** (solo para usuarios Practicante, también colapsadas con check). El editor de texto debe ser igual al del informe diario.

Implementación realizada:

- **Orden del documento:** `informeSemanal.php` quedó con las secciones TÍTULO → INTRODUCCIÓN → OBJETIVOS GENERALES → INFORMES DIARIOS DE LA SEMANA → CONCLUSIONES → RECOMENDACIONES → LECCIONES APRENDIDAS. El banner mantiene proyecto arriba y periodo debajo.
- **Objetivos específicos:** solo se renderizan si el informe ya existía y tenía contenido o la marca guardada; los informes nuevos ya no los muestran y el controlador deja la sección vacía. Al guardar se conserva su bandera para no perder informes antiguos.
- **Informes diarios por día:** la sección lee los diarios de la semana desde `InformeModel::obtenerInformesDiariosSemana()` y muestra `contenido_html` de cada diario dentro de una tarjeta con día, fecha y estado; si el HTML está vacío cae a las actividades legadas de `informe_detalles` y, si tampoco hay, indica que no hay contenido.
- **Conclusiones fijas:** dejó de ser opcional. El controlador fuerza `incluir_conclusiones = 1` al guardar y `componerContenidoSemanal()` la coloca siempre después de los informes diarios.
- **Recomendaciones colapsables:** el bloque inicia con la clase `.seccion-colapsada` y el check **Incluir en el informe** lo habilita y expande; al desmarcarlo vuelve a colapsar. Se usa `max-height: 0` en vez de `hidden` para que TinyMCE pueda medir el ancho al inicializar.
- **Lecciones aprendidas por rol:** la sección solo se renderiza cuando `nombre_rol` es **Practicante**, también colapsada con check; para los demás roles no aparece, pero si el informe ya tenía lecciones se conservan mediante campos ocultos al guardar. La impresión también las omite para quien no es practicante.
- **Editor unificado:** los editores del semanal usan la misma configuración que `_editorInformeDiario.php`: TinyMCE 7.9.3 en español, barra con formatos, listas, alineación, enlaces, tablas, imágenes y pantalla completa, y subida de imágenes a `informes/subirImagenEditor`.
- **Impresión:** `informeSemanalImprimir.php` pasó al nuevo orden: título al inicio, introducción, objetivos generales, objetivos específicos solo si existían, informes diarios por día con su `contenido_html`, conclusiones siempre, recomendaciones y lecciones incluidas; la firma cierra el documento. El título queda sin numeración y la introducción abre la numeración romana.

Verificación realizada:

- **Orden renderizado:** Admin con un diario del martes 17/11/2026 mostró las seis secciones en el orden solicitado, la tarjeta **MARTES - 17/11/2026 · BORRADOR** y el HTML del diario embebido; sin objetivos específicos y sin lecciones para Admin.
- **Colapsables:** recomendaciones inició en 85 px y el check la expandió a 479 px; al desmarcar volvió a colapsar. Se confirmó que los cuatro editores TinyMCE del semanal se inicializaron con 360 px de alto.
- **Guardado Admin:** el borrador temporal 472 persistió introducción, objetivos generales, conclusiones y recomendaciones; `informe_textos` guardó `incluir_conclusiones = 1` forzado, `incluir_recomendaciones = 1`, `incluir_objetivos_especificos = 0` y `contenido_html` en el orden nuevo; no se crearon versiones. El informe se eliminó después.
- **Practicante:** un usuario temporal con rol Practicante (id 38) vio **Lecciones aprendidas** colapsada, la expandió con el check y guardó el borrador 474 con `incluir_lecciones_aprendidas = 1`; la impresión incluyó la lección. El usuario y su informe se eliminaron al terminar.
- **Impresión:** el informe temporal 473 imprimió el orden nuevo con el título al inicio y la firma al final; el esquema final deja el título sin numeración y numera desde I. Introducción. Se eliminó después.
- **Responsive y consola:** sin desborde horizontal y sin errores de consola en las vistas probadas; `php -l` sin errores en la vista semanal y su impresión.

#### Navegación por bloques de 4 semanas, título sugerido y estados vacíos del semanal (2026-11-17)

Solicitud del usuario: agregar en el semanal un botón para ir al informe diario, similar al del diario para ir al semanal; al navegar a una semana anterior mantener visibles las 4 semanas de la ventana para no perder la última; mostrar semanas solo desde el inicio de labor del usuario (incluido un usuario nuevo); no listar semanas sin informes diarios; y al abrir una semana sin semanal mostrar un estado vacío con opción de crear solo si hubo diarios, o el mensaje de que no corresponde si no los hubo. Después: agrupar las semanas de 4 en 4 para que ningún bloque muestre solo 1 o 2, y dejar el título únicamente como sugerencia (el campo ya no se rellena automáticamente).

Implementación realizada:

- **Acceso al informe diario:** el panel lateral del semanal incorpora el botón **📝 Ir a informe diario** con el mismo estilo naranja que **🗓️ Ir a informe semanal** del diario. Apunta al último diario de la semana; en la semana actual sin diarios abre la fecha de hoy y, en semanas pasadas, el lunes de la semana.
- **Bloques de 4 semanas con actividad:** `gestionarInformeSemanal()` acepta `fecha` y `ventana`. `InformeModel::obtenerSemanasConActividad()` devuelve los lunes con informe semanal o diario y se agrupan en bloques de 4; las semanas sin actividad no se listan, así cada bloque muestra 4 semanas con informes (la última página puede quedar con menos). Los tiles y el guardado arrastran `ventana`, y las flechas **‹ / ›** recorren los bloques de 4. **↺ Semana actual** aparece cuando la semana activa no es la actual.
- **Inicio de actividad:** `InformeModel::obtenerPrimeraActividad()` devuelve el primer `fecha_informe` del usuario y la navegación no baja de la semana de ese lunes; un usuario nuevo queda anclado a su primera semana con actividad.
- **Estados de cada semana:** cada semana del bloque se evalúa con `obtenerSemanalPorRango()` y `contarInformesDiariosSemana()`. Los estados son **Sin informe semanal** (hay diarios, falta el semanal), **Sin actividad** (semana abierta sin diarios) y el estado real del semanal cuando existe.
- **Estado vacío con creación:** si la semana tiene diarios pero no semanal, el editor no se renderiza; en su lugar aparece **Esta semana aún no tiene informe semanal**, la lista de días con diario y el botón **➕ Crear informe semanal**, que crea el borrador con la ventana conservada.
- **Estado sin diarios:** si la semana no tiene ningún diario se muestra **No corresponde generar un informe semanal**, con el enlace al informe diario y sin botón de creación.
- **Validación en servidor:** `guardarSemanal()` rechaza la creación cuando `contarInformesDiariosSemana()` es 0 y redirige con el aviso; el editor semanal ya no se ofrece vacío y `es_editable` es `false` cuando no hay informe.
- **Título sugerido, no autocompletado:** el campo de título inicia vacío y el texto `INFORME SEMANAL XX - SUPERVISIÓN DE PROYECTO XX` queda solo como `placeholder`; `guardarSemanal()` guarda únicamente lo que escriba el usuario y admite dejarlo vacío.
- **Título impreso y versiones anteriores:** en `informeSemanalImprimir.php` el título va al inicio **sin numeración** y la introducción abre la numeración romana (I, II, …); si no hay título escrito, el bloque de título se omite y el documento empieza en I. Introducción. El historial no cambia: `versionesInforme.php` sigue mostrando el `titulo` y el `contenido_html` guardados en cada snapshot, por lo que los informes y versiones anteriores se consultan con su formato original.

Verificación realizada:

- **Bloques de 4 en 4:** con diarios de prueba en las semanas 43, 44 y 45 más las existentes 46 y 47, el primer bloque mostró **SEM 44, 45, 46 y 47**; **‹ 4 semanas anteriores** abrió el bloque **SEM 16, 17, 37 y 43**, y **4 semanas siguientes** regresó al primero. Al abrir la semana 45 desde su tile se conservó el bloque completo.
- **Filtrado:** las semanas sin actividad (por ejemplo la 40) no aparecen en ningún bloque; la 44 sin diarios quedó como **Sin actividad** solo al abrirla directamente.
- **Estados vacíos:** la semana 46 mostró **Esta semana aún no tiene informe semanal** con los días 09, 10 y 11/11 y el botón de creación; la semana 44 mostró **No corresponde generar un informe semanal** sin botón de creación.
- **Creación y guardado:** el botón creó el semanal 477 de la semana 47 y el borrador 479 de la semana 45 con su diario embebido; ambos conservaron `ventana` en la URL tras guardar. El semanal 477 se editó y guardó su introducción sin errores.
- **Título sugerido:** el semanal 486 se creó sin título; el campo quedó vacío con el placeholder `INFORME SEMANAL 46 - SUPERVISIÓN DE PROYECTO 01`, el guardado mantuvo `titulo_informe` vacío y la impresión omitió el bloque de título, comenzando en **I. Introducción**.
- **Rechazo en servidor:** un POST de creación para la semana 45 sin diarios redirigió con el aviso **No hay informes diarios registrados en esta semana; no corresponde generar el informe semanal** y no abrió el editor.
- **Botón al diario:** en la semana 47 apuntó al diario del 17/11; en una semana pasada con diario, al último diario registrado.
- **Impresión y compatibilidad:** la vista previa mostró **TÍTULO DEL INFORME** sin número, **I. Introducción**, **II. Objetivos generales** y **III. Informes diarios de la semana**. El historial del semanal 433 renderizó sus tres versiones con el título y las secciones guardadas, sin errores.
- **Limpieza y sintaxis:** se eliminaron el semanal 479, el diario 478, los usuarios temporales 39 (DNI `88888888`) y 40 (DNI `77777777`), el borrador 468 del Gerente General, los diarios de prueba 482–484 y el semanal 486; el Admin volvió a 0 semanales. `php -l` sin errores y consola sin errores.

#### Correcciones revisadas, filtros de Mis Informes y lista de generados (2026-11-17)

Solicitud del usuario: en Corregir Diarios y Corregir Semanales mostrar los informes que ya fueron revisados y necesitan corrección; en Mis Informes filtrar por tipo con Semanales por defecto y búsqueda por fecha; reemplazar Aprobar Justificaciones por la lista de informes generados con usuario, día o semana y motivo; y retirar Justificar Informe porque cada usuario ya genera su propio informe.

Implementación realizada:

- **Correcciones revisadas:** `InformeModel::obtenerDiariosFaltantesOCorrecion()` y `obtenerSemanalesFaltantesOCorrecion()` incluyen los estados **Observado** y **En Correccion**, los informes con `observaciones_abiertas > 0` y los diarios de una semana observada. Cada fila trae `categoria` (`correccion` o `faltante`), el número de observaciones abiertas, la última observación y `fecha_ultima_revision`; se ordenan primero las correcciones y luego los faltantes.
- **Vistas de corrección:** `corregirInformeDiario.php` y `corregirInformeSemanal.php` separan **📝 Revisados que necesitan corrección** de **📅 Días/Semanas pendientes**. Las correcciones muestran el motivo, las observaciones abiertas y la última revisión; las semanas se presentan como rango lunes–domingo con su número ISO.
- **Mis Informes:** `misInformes.php` agrega pestañas **Todos / Semanales / Diarios** (Semanales por defecto) y filtros **Desde / Hasta** con validación de formato. Los filtros se envían a `obtenerHistorial()` y se conservan en la paginación; el estado vacío distingue el tipo consultado.
- **Informes generados:** la tarjeta **Aprobar Justificaciones** se reemplazó por **Informes Generados** (`views/informes/generados.php`), que lista los informes con `generado_sin_asistencia = 1`, origen **Sin Asistencia** o una justificación asociada. Muestra generado el, usuario y DNI, día o semana generada, motivo, quién generó, estado y enlace para verlo; admite filtros por tipo y rango de fechas. `InformeModel::obtenerInformesGenerados()` concentra la consulta y respeta el proyecto del Residente de Obra.
- **Justificar Informe retirado:** se quitó la tarjeta de `gestionInformes.php`; la ruta antigua redirige al informe diario y `justificarInformeAprobar` redirige a `informes/generados` para no romper enlaces guardados. La tabla `justificaciones_informes` y sus datos históricos se conservan y alimentan la nueva lista.

Verificación:

- **Correcciones con datos reales:** el semanal 429 del usuario 18 apareció como **Revisado con observaciones** con 2 observaciones abiertas y su fecha de revisión; el diario 281 del usuario 13 apareció como **Devuelto para corrección**. El resto de semanas pendientes se mantuvo en su sección.
- **Mis Informes:** el Admin (0 semanales) abrió Mis Informes en **Semanales** con el estado vacío correcto; **Diarios** mostró sus 9 informes y el rango 01–30/11/2026 filtró 4. Las pestañas y los filtros conservaron el tipo y las fechas.
- **Generados:** la página mostró 18 registros con usuario, DNI, día/semana, motivo, generador, estado y enlace; el filtro **Semanales** devolvió las justificaciones semanales. Las rutas antiguas redirigieron a `informeDiario` y `generados`.
- **Sintaxis:** `php -l` sin errores en modelo, vistas, tarjetas y redirecciones; consola sin errores.

#### Paginación de generados, filtro semanal del historial y calendario mensual (2026-11-17)

Solicitud del usuario: paginar **Informes Generados** como los demás listados; hacer que **Historial Maestro** se filtre por **Semanales** al entrar; y agregar la tarjeta **Calendario de informes** con vista mensual por estado (aprobado, observado, pendiente o sin informe cotejado con asistencia), con acceso a los diarios y semanales.

Implementación realizada:

- **Informes Generados paginado:** `obtenerInformesGenerados()` recibe `$limit`/`$offset`, `contarInformesGenerados()` calcula el total y `condicionesInformesGenerados()` comparte los filtros entre listado y conteo. La vista usa 20 registros por página, muestra “Mostrando X de Y” y conserva tipo y fechas en los enlaces de paginación; el Residente de Obra sigue restringido a su proyecto.
- **Historial Maestro en Semanales:** cuando la URL no envía `tipo`, la vista usa **Semanal**; **Todos los tipos** sigue disponible enviando `tipo=` vacío. El resto de filtros y la paginación no cambian.
- **Calendario mensual:** nueva vista `views/informes/calendarioInformes.php` con cuadrícula lunes–domingo, navegación mes anterior/siguiente y botón **Hoy**. Cada día se colorea como **Aprobado**, **Observado / en corrección**, **Pendiente** (borrador, enviado o en revisión), **Sin informe** (hubo asistencia), **Sin actividad** (sin asistencia ni informe) o **Aún no aplica** (fecha posterior a hoy, que todavía no se puede evaluar). Cada fila de semana muestra su número ISO, rango, estado del semanal y enlace para abrirlo o crearlo; las semanas futuras sin diarios también indican **Aún no aplica**.
- **Enlaces del calendario:** los días abren `informeDiario&fecha=...` y las semanas abren `informeSemanal&fecha=...`; el texto del enlace cambia a **Ver diario**, **Corregir**, **Crear informe**, **Abrir semanal** o **Crear semanal** según el estado.
- **Datos del calendario:** `InformeModel::obtenerDatosCalendario()` devuelve los diarios, semanales y asistencias del rango visible; `InformeController::obtenerCalendarioInformes()` expone la consulta. La vista calcula el rango lunes–domingo que cubre el mes completo y resume solo los días del mes.
- **Tarjeta:** **Calendario de informes** se agregó a `gestionInformes.php` para todos los roles, con la imagen `reportesDeInformes.jpg`.

Verificación:

- **Generados:** la lista mostró “Mostrando 18 de 18 informes generados” sin paginación porque no supera los 20 registros; el conteo y los filtros responden al tipo y al rango de fechas, y una página fuera de rango se ajusta a la última disponible.
- **Historial Maestro:** al entrar sin parámetros, el selector quedó en **Semanal** y las filas mostraron únicamente el distintivo **Semanal**; **Todos los tipos** continúa disponible.
- **Calendario:** noviembre de 2026 se mostró como **Noviembre 2026** con resumen de 4 pendientes, 13 sin actividad y 13 aún no aplica para el Admin; los diarios 9, 10, 11 y 17 abrieron el editor y las semanas 46 y 47 ofrecieron **Crear semanal**. El enlace del semanal abrió la semana del 09/11 sin errores. Los días posteriores al 17/11 mostraron **Aún no aplica** y no se contaron como sin actividad.
- **Sintaxis:** `php -l` sin errores en `InformeModel.php`, `InformeController.php`, `generados.php`, `historialInformes.php`, `calendarioInformes.php` y `gestionInformes.php`.

#### Configuración .env y consolidado de migraciones (2026-11-17)

Solicitud del usuario: corregir la conexión de `config/Database.php` y mover las credenciales a un archivo `.env`; corregir `aia_actualizacion.sql` para que incluya todas las migraciones.

Implementación realizada:

- **Cargador de entorno:** `config/Env.php` lee el archivo `.env` de la raíz sin depender de Composer. Admite comentarios, comillas, `export` y valores vacíos; las variables ya definidas en el sistema operativo tienen prioridad.
- **Conexión:** `config/Database.php` toma `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` y `DB_CHARSET`. Mantiene compatibilidad con `AIA_DB_HOST`, `AIA_DB_PORT`, `AIA_DB_NAME`, `AIA_DB_USER` y `AIA_DB_PASS`. El DSN incluye puerto y `charset=utf8mb4`; el detalle del error se envía a `error_log` y al navegador solo se expone un mensaje genérico.
- **Archivos de entorno:** `.env` contiene la configuración local (XAMPP/MariaDB, usuario `root`, contraseña vacía); `.env.example` sirve de plantilla, `.gitignore` excluye `.env` y sus variantes locales, y `.htaccess` bloquea el acceso web a `.env`.
- **Consolidado SQL:** `aia_actualizacion.sql` conserva los bloques 001–015, pero ahora crea `schema_migrations` al inicio y envuelve cada migración en un procedimiento que la ejecuta **solo si todavía no está registrada**. Las claves foráneas se agregan únicamente cuando no existen y los índices usan `IF NOT EXISTS`, por lo que el archivo puede ejecutarse sobre una base parcialmente actualizada o repetirse sin errores de clave duplicada. Cada bloque registra su checksum SHA-256 al completarse, de modo que `migrations/migration.php --status` reconoce las migraciones aplicadas. El encabezado documenta el comando de importación y los backfills posteriores.
- **Documentación:** `README.md` y `migrations/README.md` explican el uso de `.env`, la compatibilidad con `AIA_DB_*` y el propósito del consolidado.

Verificación:

- **Conexión:** PHP CLI cargó `.env`, conectó con PDO a `aiaingen_appusers` y confirmó `DB_HOST=localhost`, usuario `root` y contraseña vacía. El calendario web y las consultas siguieron funcionando con la nueva conexión. La petición directa a `/.env` devolvió **403**.
- **Consolidado:** se probó sobre una base recién instalada con las 15 migraciones registradas y sobre un respaldo previo con 13 migraciones. En el primer caso dos ejecuciones consecutivas no produjeron errores y conservaron las 15 filas; en el segundo se aplicaron solo 014 y 015 y `schema_migrations` pasó a 15. También se simularon estados parciales: al quitar el registro de 001, 002, 003, 011 y 013 (con columnas, índices y FK ya existentes) el script reaplicó únicamente lo faltante sin duplicar claves foráneas ni índices, y al eliminar la columna, el índice y la FK de 013 los recreó correctamente. En la base local `migration.php --status` muestra las 15 migraciones como **APLICADA**.
- **Sintaxis:** `php -l` sin errores en `config/Env.php` y `config/Database.php`; la página web cargó sin errores PHP ni de consola.

#### Actualizador web de migraciones (2026-11-17)

Solicitud del usuario: actualizar las migraciones en un hosting sin acceso SSH, únicamente desde el navegador (por ejemplo `prueba.aiaingenieros.com/actualizar-bd.php`), sin depender de subir y borrar scripts sueltos.

Implementación realizada:

- **`migrations/MigrationRunner.php`:** se extrajo el ejecutor de migraciones a una clase reutilizable, con registro en `schema_migrations`, checksum SHA-256, división de sentencias con soporte de `DELIMITER` y callbacks de registro para consola o web.
- **`migrations/migration.php`:** quedó como envoltorio de consola; conserva `--status`, `--dry-run`, `--baseline`, `--force` y `--no-data`, y ahora excluye correctamente `migration.php` y `MigrationRunner.php` de los scripts de datos.
- **Backfills reutilizables:** `backfill_versiones_iniciales.php`, `backfill_contenido_diario.php` y `backfill_aprobar_diarios_semanal.php` exponen funciones (`aiaBackfill...`) y mantienen su ejecución directa por consola. El acceso web directo a esos archivos responde **403**.
- **`actualizar-bd.php`:** página web con clave (`UPDATE_KEY` del `.env`), sesión, token CSRF, estado de las 15 migraciones, botones para aplicar pendientes, ejecutar solo backfills o aplicar todo, y registro de la ejecución. No muestra errores internos ni credenciales.
- **Seguridad:** cabeceras `noindex`, `no-store`, `X-Frame-Options: DENY`; cookie de sesión `HttpOnly` y `SameSite=Strict`; clave obligatoria; bloqueo si `UPDATE_KEY` no está definida. El `.htaccess` bloquea la carpeta `migrations/` y la descarga directa de `.sql`. El archivo debe eliminarse del hosting al terminar.
- **Documentación:** `README.md`, `migrations/README.md` y `.env.example` explican la clave, los archivos que deben subirse y los pasos de actualización.

Verificación:

- **Consola:** `migration.php --status` mostró las 15 migraciones aplicadas y `--dry-run` informó 0 ejecutadas y 15 ya aplicadas, sin intentar ejecutar `MigrationRunner.php` como script de datos.
- **Web end-to-end:** sobre una copia con 13 migraciones, la página mostró 2 pendientes (014 y 015); al pulsar **Aplicar todo** aplicó ambas y ejecutó los tres backfills (300 informes diarios actualizados y 4 diarios aprobados). La segunda ejecución informó 0 migraciones ejecutadas y backfills sin cambios.
- **Seguridad:** una clave incorrecta fue rechazada, un token CSRF inválido fue rechazado y el acceso directo a `migrations/migration.php` y a los `backfill_*.php` respondió **403**.
- **Sintaxis:** `php -l` sin errores en el actualizador, la clase, el ejecutor y los tres backfills.

#### Reconciliación de migraciones aplicadas manualmente (2026-11-17)

Problema reportado: al aplicar `003_add_fk_informes_revisor_area.sql` la base respondió `SQLSTATE[HY000]: General error: 1005 ... (errno: 121 "Duplicate key on write or update")`. Las claves foráneas ya existían porque parte de las actualizaciones se había aplicado a mano, pero `schema_migrations` no tenía registrada la 003. El ejecutor solo consulta `schema_migrations`, no los objetos reales.

Solución:

- **`MigrationRunner::runSqlFile()`:** ejecuta un archivo SQL completo con el mismo divisor de sentencias, sin registrar migraciones. Se usa para lanzar `aia_actualizacion.sql`, que verifica columnas, índices y claves foráneas antes de crearlas.
- **Divisor de sentencias:** la detección de `DELIMITER` ahora tolera espacios y saltos de línea previos al directivo, necesario para ejecutar el procedimiento del consolidado desde PDO. Antes el bloque `CREATE PROCEDURE` se habría dividido en los `;` internos.
- **`actualizar-bd.php`:** nueva acción y botón **Verificar y completar 001–015**. Ejecuta el consolidado y después reintenta las migraciones pendientes. Si el consolidado no se subió, el botón igualmente funciona con la verificación integrada.
- **Recuperación automática:** si **Aplicar migraciones pendientes** o **Aplicar todo** falla con un error de objeto duplicado, el actualizador ejecuta la verificación y el completado por su cuenta y reintenta; el usuario no necesita pulsar otro botón.
- **`MigrationRunner::repairAlreadyApplied()`:** completa las migraciones no idempotentes (`003` y `013`) sin procedimientos almacenados. Comprueba en `information_schema` las columnas, el índice y las claves foráneas, crea solo lo que falte y registra la migración con su checksum. Los nombres de clave foránea se verifican en todo el esquema, porque InnoDB los exige únicos por base.
- **Ayuda contextual:** cuando el registro contiene errores de objeto duplicado (`errno: 121`, `Duplicate key`, `Duplicate foreign key`, `Duplicate column`, `already exists`), la página explica que probablemente los cambios se aplicaron manualmente y sugiere usar la verificación.

Verificación:

- **Caso 003:** base de prueba con 13 registros, 003 eliminada de `schema_migrations` pero con `fk_informes_revisor` y `fk_informes_area` existentes. La reconciliación registró la 003 sin duplicar claves foráneas (3 FK en total: las 2 previas más la de 013).
- **Caso 013:** además se eliminó la 013 y se quitaron sus columnas, índice y FK. La reconciliación las recreó, registró la migración y dejó 15 de 15 aplicadas.
- **Sin consolidado:** se repitió el caso de la 003 renombrando temporalmente `aia_actualizacion.sql` y dejando 014 y 015 pendientes. **Aplicar todo** falló en la 003, ejecutó la verificación integrada automáticamente, registró la 003 sin duplicar claves, aplicó 014 y 015 y ejecutó los backfills. Resultado: 15/15 aplicadas.
- **Consolidado inválido:** con un `aia_actualizacion.sql` temporalmente roto (simulando falta de permisos para rutinas), el actualizador registró el error, continuó con la verificación integrada y completó tanto la 003 como la 013.
- **Idempotencia:** ejecutar el consolidado dos veces seguidas no cambió el estado ni duplicó objetos.
- **Aviso de error:** con una migración temporal que repetía `fk_informes_revisor`, la página mostró el error y el aviso que recomienda **Verificar y completar 001–015**.
- **Consola:** `migration.php --status` y `--dry-run` siguen mostrando 15 aplicadas en la base real; las bases y archivos de prueba se eliminaron.

#### Notificaciones de informes y mensajes internos (2026-11-17)

Solicitud del usuario: avisar cuándo se envía un informe semanal, cuándo el revisor aprueba u observa y cuándo el autor subsana; mostrar las novedades en una campana con contador y en una sección propia del menú, con envío manual e historial, preparada para muchos usuarios.

Reglas acordadas:

- Solo los informes **semanales** avisan a revisión. Los diarios se revisan dentro del semanal y no generan avisos.
- Los destinatarios de un semanal son el **Gerente General** y el **Residente de Obra** del mismo proyecto; cualquiera de los dos puede revisarlo. Si el proyecto no tiene gerente asignado se usan los gerentes activos como respaldo.
- El rol **Admin** queda fuera de los avisos automáticos de informes; solo recibe los mensajes dirigidos expresamente a él.
- El autor recibe el aviso de aprobación u observación, y los revisores reciben el aviso cuando el autor subsana o reabre una observación.

Implementación realizada:

- **Migración `015_create_notificacion_informe.sql`:** tabla `notificacion_informe` con destinatario, origen, informe, proyecto, tipo, categoría, asunto, mensaje, enlace, apertura en nueva pestaña, estado de lectura y fecha. Índices por destinatario/fecha y destinatario/leída, además de claves foráneas a usuarios, informes y proyectos. Aplicada a la base local y registrada en `schema_migrations`, en `aia_actualizacion.sql` y en el dump de instalación.
- **`NotificacionModel`:** crea avisos individuales o en lote (transacción), lista y cuenta por usuario con ventana de días, cuenta y marca leídas, obtiene una notificación del destinatario, consulta el historial global con filtros y resuelve destinatarios por proyecto o por grupo manual.
- **`NotificacionController`:** endpoints `listar`, `cargarMas`, `contar` y `marcarLeidas`; apertura con marca de lectura y redirección; envío manual con grupos (revisores, gerentes, administradores) y usuarios específicos; permisos de envío e historial por rol.
- **Avisos automáticos:** `InformeController::registrarEnvioInforme()` llama a `notificarEnvioSemanal()` solo cuando el informe es semanal. `RevisionController` avisa al autor en revisión, aprobación y reapertura, y a los revisores del proyecto en la subsanación. Los avisos nunca bloquean la operación principal.
- **Header:** la campana reemplaza al enlace **Ayuda**; muestra contador rojo de no leídas, las 10 notificaciones más recientes de los últimos 30 días, **Ver más** de 10 en 10, **Marcar todas** y **Ver todas**. Los enlaces externos o marcados para nueva pestaña se abren con `target="_blank"`.
- **Sección Notificaciones:** tarjetas de últimas de 7 días, mis notificaciones, envío manual e historial; listas con paginación de 20, estados de lectura y acceso al informe relacionado. El historial admite filtros por texto, tipo, proyecto y rango de fechas, con 30 registros por página.
- **Estilos y script:** `public/css/header.css` y `public/css/styles.css` agregan el desplegable, tarjetas, listas, formulario, historial y adaptación móvil; `public/js/notificaciones.js` maneja la apertura, la carga incremental y el marcado masivo.
- **Tarjetas uniformes:** las tarjetas de la sección usan el banner `public/img/dashboardCard/notificacion.jpg` con la misma estructura que las demás (`card-img` arriba y `card-info` con título, descripción y detalle). Como la imagen no trae texto, el título se superpone centrado sobre el banner (reglas `.notif-card-banner` y `.notif-card-banner-title`), con tamaño fluido vía `container-type: inline-size` y texto blanco con sombra para mantener la coherencia visual.
- **Rutas:** `/notificaciones` con sus acciones y vistas en `routes/web.php`, y entrada **Notificaciones** en el menú lateral.
- **Cache-busting:** `header.css?v=20261117` en las 55 vistas, `styles.css?v=20261117b` en las vistas de notificaciones y `notificaciones.js?v=20261117`, para que los ajustes de header y tarjetas se sirvan sin caché antigua.

Verificación:

- **Semanal automático:** un informe semanal de prueba generó 2 notificaciones (`informe_enviado`) para los usuarios 2 y 4, con el rango de la semana, el proyecto, el título y el enlace al validador; un informe diario generó 0 avisos. Ambos casos se limpiaron al terminar.
- **Respaldo de gerentes:** un semanal del proyecto 2, sin asignaciones, notificó a los gerentes activos.
- **Envío manual:** desde el Admin se envió un mensaje al grupo Administradores; el contador subió a 1, el desplegable mostró la notificación, **Marcar todas** actualizó el badge y la base quedó con `leida = 1`; `notificaciones/abrir&id=1` redirigió al informe de gestión.
- **Carga incremental:** con 25 notificaciones de prueba, el desplegable mostró 10 iniciales y **Ver más** cargó 10 más y luego las 5 restantes, con `has_more` correcto. Las páginas **Últimas** y **Mis notificaciones** paginaron en 2 páginas de 20 y 5, y el historial mostró 25 registros y 24 al filtrar por texto, tipo y fechas; un filtro sin coincidencias mostró el estado vacío.
- **Permisos:** la matriz confirmó envío para Admin, Gerente, Jefe de Proyectos, Residente de Obra y Administrador de Oficina, e historial solo para Admin y Gerente. Las vistas de envío e historial respondieron 403 a un rol Practicante y cargaron sin errores para Gerencia.
- **Navegador:** las páginas del módulo cargaron sin errores PHP ni de consola y la campana mostró el contador correcto tras marcar todas.
- **Header y tarjetas:** con el ancho de escritorio (1280 px) se confirmó la etiqueta **Notificaciones** junto a la campana, el desplegable de 390 px alineado a la derecha y el badge rojo; en 980/900/640/375 px el header se adapta sin desbordamiento horizontal y el desplegable se reduce hasta 340 px. Las 4 tarjetas cargaron el banner `notificacion.jpg`, mostraron el título centrado (20.8 px en escritorio) y no hubo errores PHP ni de consola. Las cuatro vistas del módulo cargaron con las URLs versionadas.
- **Sintaxis:** `php -l` sin errores en modelos, controladores, vistas, header, menú y rutas.

### P7 — Días sin asistencia y trazabilidad

Alcance:

- Botón **Generar informe de este día**.
- Modal con fecha, proyecto y motivo.
- Validaciones de fecha, duplicados y rango.
- Auditoría del origen.
- Vistas por proyecto, usuario y periodo.

Criterio de cierre:

- Un día pasado sin asistencia permite generar el informe.
- No se duplica ni se generan fechas futuras.
- El origen y el motivo quedan auditados.

Estado de implementación (2026-11-15):

- Tarjeta **Sin informe para este día** y modal con fecha, proyecto y motivo en el editor diario; el editor se oculta cuando no existe informe.
- Navegador **Días de la semana** en el editor diario: siete días con estado (con informe, crear, generar, fuera de rango), buscador de fecha y navegación entre semanas.
- **Automatismo de lunes a viernes:** el login de sede central ya no marca asistencia en sábado ni domingo, y el informe diario no se crea automáticamente esos días. En fin de semana el colaborador marca asistencia manual y decide generar el informe con el botón de la tarjeta respectiva.
- Ruta POST `informes/generarDesdeAsistencia` para crear el informe de un día que ya tiene asistencia, sin motivo y con origen `Normal`.
- Ruta POST `informes/generarSinAsistencia` con validaciones de fecha, rango de 30 días, proyecto, motivo y duplicados.
- `InformeModel::crearInformeSinAsistencia` guarda origen, motivo, generador y fecha; el evento inicial queda en `informe_historial_estados`.
- Historial Maestro con filtros de proyecto, origen y tipo (incluye diarios), columna **Origen** y generador; distintivo **Sin asistencia** en **Mis Informes** y **Validar Informes**.
- Migración `013_add_auditoria_generacion.sql` aplicada y dump de reinstalación actualizado.

### P8 — Centro de ayuda, auditoría visual y QA final

Alcance:

- Guías contextuales por rol.
- Auditoría visual completa en todos los breakpoints.
- Corrección de inconsistencias.
- Pruebas funcionales, de regresión y usabilidad.
- Actualización final de `docs/comparacion.md`.

Criterio de cierre:

- Todas las vistas son consistentes en escritorio, tablet y móvil.
- No hay regresiones en login, asistencia, informes ni perfil.
- El acta de cierre queda registrada.

Estado de implementación (2026-11-15):

- **Centro de Ayuda por rol:** `gestionAyudas.php` se reorganizó en secciones de inicio, asistencia, justificaciones, informe diario, informe semanal, días sin informe, historial, versiones y preguntas frecuentes. **Revisión y observaciones** solo se muestra a Admin, Gerente General, Jefe de Proyectos, Residente de Obra y Supervisor de Campo; **Usuarios y proyectos** solo a Admin, Gerente General y Administrador de Oficina; **Versiones** queda disponible para todos porque el redactor también crea snapshots.
- **Contenido nuevo:** flujo completo del informe diario y semanal, navegador por días, regla de fin de semana, generación sin asistencia y desde asistencia, estados del informe, observaciones por sección, cierre/reapertura, aprobación bloqueada, snapshots, comparador y administración de usuarios/proyectos.
- **Búsqueda y navegación:** buscador insensible a mayúsculas y tildes, con coincidencia por varios términos; muestra título, sección y fragmento, y abre la guía o la pregunta frecuente seleccionada. Las guías se pueden abrir con `?seccion=` o con hash (`#faq`) y la URL se actualiza al navegar.
- **Ayuda contextual:** enlace **? Ayuda** en Informe Diario, edición diaria de la semana, Informe Semanal, Validación de Informes, Historial Maestro, Mis Informes, Historial de versiones, Gestión de Asistencias y Marcar Asistencia. Cada enlace abre la sección correspondiente del Centro de Ayuda.
- **Auditoría responsive:** navegación del Centro de Ayuda en tres columnas al apilarse y dos columnas en móvil; buscador y hero adaptados; tablas de Validación, Historial Maestro y Mis Informes envueltas en contenedores con desplazamiento horizontal; paginación con salto de línea; barras de TinyMCE en modo deslizante y carga de fotos con ajuste; versión de caché `?v=20261115` en las vistas modificadas.
- **Verificación:** las diez vistas modificadas, incluidos el editor diario, la edición especial y el editor semanal, se auditaron con iframes en 360, 480, 768, 1024, 1366 y 1920 px sin desbordes horizontales; las tablas anchas desplazan dentro de su contenedor, la paginación se ajusta en móvil y las barras de herramientas no ensanchan la página.
- **Sin cambios de base de datos:** P8 no requiere migración; se mantiene el esquema y el dump de P7.

### Acta de cierre — P8

- **Alcance entregado:** Centro de Ayuda por rol, ayuda contextual, auditoría responsive y pruebas de regresión.
- **Criterios cumplidos:** todas las secciones de ayuda renderizan sin errores; la visibilidad por rol coincide con los permisos del sistema; no hay desbordes horizontales en los breakpoints auditados; los módulos principales cargan sin errores de PHP ni de consola.
- **Validación del usuario:** aprobada el 2026-11-15; se revisaron el contenido por rol, la búsqueda, los enlaces contextuales y el comportamiento responsive.
- **Paquete cerrado:** P8 pasa a estado **Hecho**.
- **Fecha:** 2026-11-15.

### Ajustes posteriores �?" Informes diarios, calendario y editor (2026-11-18)

Alcance:

- Proyecto preseleccionado en la generaci��n de informes diarios, con buscador para cambiarlo.
- Navegaci��n del informe diario limitada a 5 semanas; las fechas anteriores se consultan desde el calendario.
- Estados del calendario diferenciados por color y color propio para **Requiere subsanaci��n**.
- Diǭlogo de enlaces del editor con URL y texto, apertura en ventana nueva y sin campo **T��tulo**.

Cambios aplicados:

- **Proyecto por defecto:** el modal de generaci��n sin asistencia ordena los proyectos asignados por fecha y preselecciona el proyecto actual del usuario (`AsistenciaModel::obtenerProyectoActual`). Si no hay coincidencia usa el primero de la lista.
- **B��squeda de proyecto:** se agreg�� un campo de bǧsqueda que filtra las opciones por nombre sin distinguir mayǧsculas ni tildes; al no haber coincidencias se conserva el proyecto preseleccionado.
- **Navegaci��n de 5 semanas:** **Semana anterior** se oculta al llegar al l��mite y se muestra un aviso con enlace al calendario. El buscador de d��as usa la misma fecha m��nima. Las URLs directas del calendario siguen abriendo fechas antiguas.
- **Calendario:** se separaron los colores de **Aprobado**, **Requiere subsanaci��n**, **Observado**, **En revisi��n**, **Enviado**, **Borrador**, **Sin informe**, **Sin actividad** y **A��n no aplica**. Se actualizaron el resumen, la leyenda, las semanas y el texto de acci��n (**Subsanar**).
- **Editor de enlaces:** `public/js/editor-enlaces.js` registra un bot��n propio en los editores diario y semanal. El diǭlogo pide **URL de la pǡgina** y **Texto a mostrar**, antepone `https://` cuando falta el esquema e inserta `target="_blank"` con `rel="noopener noreferrer"`. No se muestra el campo **T��tulo**.

Verificaci��n:

- `php -l` sin errores en `informeDiario.php`, `_editorInformeDiario.php`, `informeSemanal.php` y `calendarioInformes.php`; `node --check` sin errores en `editor-enlaces.js`.
- **Proyecto por defecto:** la sesi��n de prueba abri�� el modal del 2026-11-16 con **Sede Administrativa Principal** seleccionada; el buscador filtr�� por nombre y mostr�� el aviso cuando no hubo coincidencias.
- **Navegaci��n:** la semana actual mostr�� **Semana anterior**; la semana del 2026-10-05 qued�� en el l��mite con el aviso y el enlace al calendario.
- **Calendario:** noviembre de 2026 se renderiz�� sin errores PHP y los borradores usaron su color propio; la leyenda y el resumen incluyeron **Requiere subsanaci��n** y **Observado**.
- **Editor:** el bot��n **Insertar o editar enlace** abri�� un diǭlogo con solo URL y texto; al insertar `ejemplo.com/pagina` con el texto **Texto de prueba** gener�� `<a href="https://ejemplo.com/pagina" target="_blank" rel="noopener noreferrer">Texto de prueba</a>` y no se registraron errores de consola.

### Reglas de avance entre paquetes

1. No iniciar un paquete sin cerrar el anterior.
2. Verificar sintaxis PHP de cada archivo modificado.
3. Ejecutar las pruebas del paquete y registrar evidencia.
4. Actualizar el ESTADO FINAL en `docs/comparacion.md`.
5. No declarar un paquete terminado sin validación del usuario.

---

## 9. Próximos pasos sugeridos

1. Revisar y aprobar este plan.
2. Completar el ESTADO INICIAL en `docs/comparacion.md`.
3. Confirmar si el alta unificada reemplaza a `agregarUsuario` o convive como nueva ruta.
4. Confirmar si se usará TinyMCE o CKEditor 5.
5. Confirmar si el centro de ayuda se implementa en esta entrega o en una fase posterior.
6. Confirmar el rango permitido para generar informes de días sin asistencia (sugerido: 30 días).
7. Crear el agente `diseno-ui` y los tokens base antes de la Fase 1.
8. Crear las migraciones y ejecutar la Fase 0 en un ambiente local con respaldo de la base de datos.
