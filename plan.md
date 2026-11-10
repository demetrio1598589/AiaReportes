# Plan de Mejora — AiaReportes

**Proyecto:** Optimización del sistema web de gestión de informes, reportes y documentación operativa de AIA Consultores y Constructores E.I.R.L.
**Base:** `docs/Proyecto_Mejora_Entregable_Demetrio.pdf`
**Stack actual:** Vanilla PHP 8.x, MySQL/MariaDB, Apache, HTML/CSS/JS sin framework.
**Fecha de elaboración:** 2026-11-10
**Versión del plan:** 2.0
**Estado:** propuesta para revisión. No ejecutar cambios hasta aprobación.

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

- [ ] Un día pasado sin asistencia permite generar el informe con motivo.
- [ ] El informe generado se abre en el editor y se puede guardar.
- [ ] No se puede generar dos veces el mismo día.
- [ ] No se generan informes con fechas futuras.
- [ ] El motivo y el usuario generador quedan auditados.
- [ ] El informe se distingue como “Sin asistencia” en los listados.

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

## 8. Próximos pasos sugeridos

1. Revisar y aprobar este plan.
2. Completar el ESTADO INICIAL en `docs/comparacion.md`.
3. Confirmar si el alta unificada reemplaza a `agregarUsuario` o convive como nueva ruta.
4. Confirmar si se usará TinyMCE o CKEditor 5.
5. Confirmar si el centro de ayuda se implementa en esta entrega o en una fase posterior.
6. Confirmar el rango permitido para generar informes de días sin asistencia (sugerido: 30 días).
7. Crear el agente `diseno-ui` y los tokens base antes de la Fase 1.
8. Crear las migraciones y ejecutar la Fase 0 en un ambiente local con respaldo de la base de datos.
