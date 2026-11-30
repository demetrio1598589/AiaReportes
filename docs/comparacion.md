# Comparación funcional — AiaReportes

> Este documento mantiene dos secciones: **ESTADO INICIAL** y **ESTADO FINAL**.
> El ESTADO INICIAL se conserva y nunca se sobrescribe.
> El ESTADO FINAL se actualiza después de cada modificación y siempre refleja la última versión funcional.

**Fecha de registro del estado inicial:** 2026-11-10
**Base del proyecto:** `docs/Proyecto_Mejora_Entregable_Demetrio.pdf`
**Plan de trabajo:** `plan.md`

---

## ESTADO INICIAL

### 1. Identificación del sistema

- **Nombre:** AiaReportes / appusers.
- **Stack:** Vanilla PHP 8.x, MySQL/MariaDB, Apache (XAMPP), HTML/CSS/JS sin framework.
- **Base de datos:** `aiaingen_appusers`.
- **Punto de entrada:** `index.php` con enrutamiento por `?uri=`.
- **Autenticación:** sesiones PHP y `AuthMiddleware`.

### 2. Módulos funcionales existentes

| Módulo | Ruta principal | Funcionalidad actual |
|---|---|---|
| Autenticación | `/login`, `/logout` | Inicio y cierre de sesión con DNI y contraseña |
| Dashboard | `/dashboard/{rol}` | Paneles diferenciados por rol |
| Usuarios | `/adminUsuarios/gestionUsuarios` | Listado, alta, edición y eliminación de usuarios |
| Asignación de área | `/adminUsuarios/asignarArea` | Ventana independiente para asignar área |
| Asignación de cargo | `/adminUsuarios/asignarCargo` | Ventana independiente para asignar cargo |
| Asignación de horario/proyecto | `/adminUsuarios/AsignacionHorario` | Ventana independiente para asignar horario y proyecto |
| Empresa | `/adminEmpresa/gestionEmpresa` | Áreas, cargos, proyectos y roles |
| Asistencia | `/asistencia/gestionAsistencias` | Registro, justificación, evaluación y asignaciones |
| Informes | `/informes/gestionInformes` | Informes diarios, semanales y mensuales |
| Perfil | `/perfil/perfilUsuario` | Datos personales, actualización y contraseña |
| Ayudas | `/ayudas/gestionAyudas` | Centro de Ayuda por rol, búsqueda y ayuda contextual |

### 3. Flujo actual de alta de usuario

1. El administrador registra los datos personales y la cuenta en `agregarUsuario`.
2. Luego navega a `asignarCargo` para asignar el cargo.
3. Luego navega a `asignarArea` para asignar el área.
4. Luego navega a `AsignacionHorario` para asignar horario y proyecto.
5. Cada ventana guarda por separado y abre su propia transacción.

Consecuencias observadas:

- Navegación fragmentada en varias pantallas.
- Riesgo de usuarios creados sin cargo, área, horario o proyecto.
- Tiempo de alta superior a un minuto.
- Sin carga integral de todas las asociaciones al editar.

### 4. Flujo actual de informes

1. El colaborador marca asistencia del día.
2. El sistema habilita la generación del informe diario asociado a la asistencia.
3. El colaborador redacta textos, objetivos, actividades y fotos.
4. Puede guardar como `Borrador` o enviar como `Enviado`.
5. El revisor aprueba (`Aprobado`) o rechaza (`En Correccion`).
6. No existe historial formal de versiones ni observaciones ligadas a una versión.
7. Si el colaborador no marcó asistencia, el sistema no genera el informe de ese día.
8. Las fechas se muestran en formato numérico, sin día de la semana.

### 5. Modelo de datos actual

Tablas existentes:

- `usuarios`, `roles`
- `areas_empresa`, `cargos`
- `usuarios_areas`, `usuarios_cargos`
- `usuarios_horarios`, `tipos_horario`
- `proyectos`, `asignaciones_proyecto`
- `asistencias`, `justificaciones_asistencia`
- `informes`, `informe_textos`, `informe_objetivos`
- `informe_detalles`, `informe_fotos`
- `justificaciones_informes`
- `sessiones`

Características relevantes:

- `informes` no tiene columna de contenido HTML ni control de versiones.
- El contenido del informe está repartido entre `informe_textos`, `informe_objetivos`, `informe_detalles` y `informe_fotos`.
- `usuarios_areas` y `usuarios_cargos` no tienen clave única, por lo que `ON DUPLICATE KEY UPDATE` no evita duplicados.
- No existen tablas de versiones, observaciones, eventos de observación, historial de estados ni cambios entre versiones.
- No existe vínculo histórico explícito del informe con el área del usuario.

### 6. Interfaz y experiencia actual

- Hojas de estilo separadas: `styles.css`, `header.css`, `footer.css`, `login.css`, `proyectos.css`.
- Layout compartido: `views/layout/header.php`, `menu.php`, `footer.php`.
- Menú lateral fijo en escritorio y riel estrecho de iconos en móvil.
- En pantallas pequeñas el menú ocupa ancho horizontal y reduce el espacio útil del contenido.
- Los estilos de cada módulo se declaran dentro de las vistas, con variedad de colores, tamaños y espaciados.
- No hay un sistema de tokens ni una biblioteca uniforme de componentes.
- El diseño se percibe antiguo y desigual entre pantallas.

### 7. Limitaciones que justifican la mejora

1. Alta de usuario dispersa en varias ventanas.
2. Edición de usuario sin carga integral de asociaciones.
3. Ausencia de versiones y observaciones formales en informes.
4. Imposibilidad de demostrar la subsanación de observaciones.
5. Imposibilidad de generar informes de días sin asistencia.
6. Fechas sin día de la semana.
7. Falta de un sistema de diseño moderno y responsive uniforme.
8. Estilos y comportamientos distintos entre vistas.

### 8. Evidencia técnica verificada

- `views/adminUsuarios/agregarUsuario.php` contiene solo el alta de datos y cuenta.
- `app/controller/UsuarioController.php::insertar()` crea el usuario sin asignaciones.
- `app/controller/InformeController.php::gestionarInformeDiario()` bloquea el informe del día cuando falta asistencia.
- `app/controller/InformeController.php::guardar()` exige `informe_id` para guardar.
- `app/models/InformeModel.php::crearInformeRetroactivo()` existe pero no está expuesto en la interfaz.
- `app/models/EmpresaModel.php` y `app/models/AsistenciaModel.php` abren transacciones propias en sus métodos de asignación.
- La carpeta `migrations/` está vacía al momento de este registro.
- `docs/comparacion.md` estaba vacío antes de este registro.

### 9. Regla de conservación

Esta sección **ESTADO INICIAL** no debe modificarse ni sobrescribirse. Cualquier cambio posterior se documenta únicamente en **ESTADO FINAL**.

---

## ESTADO FINAL

**Última actualización:** 2026-11-29
**Estado:** Se conserva el flujo existente de AiaReportes y se completa el ciclo de observación, corrección y comparación de versiones.

### Funcionalidad vigente

- La aplicación incluye autenticación por sesión, módulos de usuarios y empresa, asistencia, informes, perfil, notificaciones y ayudas, con acceso controlado por roles.
- Las vistas compartidas usan un diseño responsive; los informes incluyen navegación por fechas y semanas, edición diaria/semanal, vista previa e historial.
- Los revisores pueden consultar informes, registrar observaciones por sección, seguir su estado, cerrar o reabrir observaciones y aprobar informes.
- Al guardar una observación se captura una versión inmutable del informe y las observaciones quedan vinculadas a esa versión.
- Los cambios y borradores del autor durante una corrección generan versiones `Correccion`; al reenviar se registra una nueva versión en estado `Enviado`. Las versiones anteriores no se editan.
- Autores y revisores pueden consultar versiones en modo de solo lectura y comparar cualquier par. Por defecto, el comparador abre la última observación y la última versión enviada; el contenido retirado se resalta en rojo y el agregado en verde.
- El editor muestra el historial de versiones para consultar y recuperar información anterior sin sobrescribir los snapshots.
- La base de datos cuenta con migraciones SQL numeradas en `migrations/`; el flujo de versiones utiliza el esquema existente y no requiere una migración nueva.

### Verificación de este cambio

- `php -l` pasó en 105 archivos PHP del proyecto.
- Se verificó el resaltado de contenido agregado/eliminado y el escape de HTML en el comparador.
- No se ejecutó una prueba de integración contra una base de datos; la secuencia completa de revisión y corrección debe validarse en el ambiente de pruebas antes de desplegar.