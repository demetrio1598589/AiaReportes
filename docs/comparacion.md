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
| Ayudas | `/ayudas/gestionAyudas` | Contenido de ayuda del sistema |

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

**Última actualización:** 2026-11-10
**Versión funcional:** Paquetes 0 a 4 cerrados y validados. Paquete 5 implementado con editor por secciones y actividades enriquecidas; pendiente de validación del usuario.

### Funcionalidad vigente

- Se mantiene toda la funcionalidad existente de login, dashboard, usuarios, empresa, asistencia, informes, perfil y ayudas.
- El layout compartido ahora usa el sistema de diseño base.
- El menú lateral funciona como panel deslizante en móvil y como menú colapsable en escritorio.
- El contenido ocupa el ancho completo en pantallas pequeñas.
- El menú marca la sección activa con `aria-current="page"`.
- Arriba del menú se muestra un bloque rectangular con el logo, el texto "Reportes" y enlace al dashboard del rol.
- Las fechas de informes muestran el día de la semana en pantalla y en el PDF.
- El alta y la edición de usuario se realizan en una sola vista integral, con datos personales, cuenta, cargo, área principal y secundarias, horario, proyecto y resumen previo.
- Los catálogos de área, cargo, horario y proyecto pueden crearse desde la misma vista sin perder los datos ingresados.
- La contraseña puede generarse automáticamente con 8 caracteres, mostrarse y copiarse tanto en alta como en edición.
- Las áreas secundarias se muestran en una sección opcional expandible.
- Las tarjetas del dashboard ajustan las imágenes al ancho, muestran el contenido completo y llegan a un máximo de 4 por fila en pantallas grandes.
- La base de datos ya dispone de versiones inmutables, observaciones, eventos, historial de estados, cambios y adjuntos para los informes; los informes existentes tienen su versión inicial.

### Cambios aplicados — Paquete 0

- Se completó el ESTADO INICIAL en `docs/comparacion.md`.
- Se creó `migrations/README.md` con convención de nombres, registro de migraciones y protocolo de respaldo.
- No se modificó la base de datos.

### Cambios aplicados — Paquete 1

- Se creó `public/css/design-system.css` con:
  - tokens de color, tipografía, espaciado, radios y sombras;
  - botones, formularios, paneles, badges, alertas, tablas, modales, toasts y estados vacíos;
  - utilidades responsive y reglas de accesibilidad.
- Se modernizó `public/css/styles.css`:
  - layout con tokens;
  - menú lateral de escritorio;
  - menú deslizante en móvil;
  - contenido a ancho completo en pantallas pequeñas;
  - tarjetas del dashboard con borde y sombra suaves.
- Se actualizó `views/layout/header.php`:
  - botón hamburguesa accesible para móvil;
  - eliminación del `<head>` vacío dentro del cuerpo.
- Se actualizó `views/layout/menu.php`:
  - fondo y cierre para el panel móvil;
  - estado activo de la sección actual;
  - etiquetas accesibles.
- Se actualizó `public/js/menu.js`:
  - colapso en escritorio con persistencia en `localStorage`;
  - apertura y cierre del panel móvil;
  - cierre con fondo, botón, tecla Escape y clic en un enlace;
  - manejo de `aria-expanded`, `aria-hidden` e `inert`.
- Se actualizaron `public/css/header.css` y `public/css/footer.css` para integrar los tokens y el nuevo botón de menú.
- Se agregó el bloque de marca `menu-brand` arriba del menú:
  - logo `public/img/logoByN.png` dentro de un rectángulo del ancho del menú;
  - texto "Reportes" debajo del logo;
  - enlace calculado por rol hacia `dashboard/superAdmin`, `dashboard/admin` o `dashboard/empleado`;
  - se oculta al colapsar el menú en escritorio y se mantiene visible en el panel móvil.

### Cambios aplicados — Paquete 2

- Se creó `app/utils/FechaHelper.php` con:
  - `conDiaSemana` para fechas largas (Martes 10 de noviembre de 2026);
  - `diaSemana`, `diaSemanaMayusculas` y `diaSemanaCorto`;
  - `formatoCortoConDia` (Mar 10/11/2026), `formatoMedioConDia` y `formatoDiaMesConDia` (Mar 10/11);
  - `fechaCorta` para cuando el día se muestra por separado;
  - `fechaISO` y `fechaHoraConDia`.
- El helper usa zona `America/Lima` y arreglos en español, sin depender de la configuración regional del servidor.
- Se aplicó en:
  - `views/informes/informeDiario.php`;
  - `views/informes/editarInformeDiarioDeLaSemana.php`;
  - `views/informes/informeSemanal.php`;
  - `views/informes/informeSemanalImprimir.php`;
  - `views/informes/verInformeDiario.php`;
  - `views/informes/validarInforme.php`;
  - `views/informes/misInformes.php`;
  - `views/informes/historialInformes.php`;
  - `views/informes/corregirInformeDiario.php`;
  - `views/informes/corregirInformeSemanal.php`;
  - `views/informes/justificarInforme.php`;
  - `views/informes/justificarInformeAprobar.php`.
- Se eliminaron los arreglos manuales `$dias_esp` y `$diasNombres` y el uso de `date('l')`.
- Se corrigió el texto fijo "Domingo," en `corregirInformeSemanal.php`; ahora muestra el día real de la fecha.
- Se ampliaron las tarjetas del dashboard: ancho mínimo de 280 px, títulos y descripciones mayores.
- La cuadrícula muestra como máximo 4 tarjetas por fila en pantallas grandes y reduce a 3, 2 y 1 columnas de forma progresiva.

### Cambios aplicados — Paquete 3

- Se creó `views/adminUsuarios/altaUsuario.php` como vista única de alta y edición, con:
  - bloques de datos personales, cuenta y acceso, asignación laboral y resumen en vivo;
  - precarga de datos y asociaciones actuales al editar;
  - historial de cargos, horarios, áreas y proyectos;
  - validación en cliente y mensajes de error por campo;
  - carga opcional de fotografía JPG, PNG o WEBP de hasta 2 MB.
- Se agregaron modales de emergencia para área, cargo, horario y proyecto:
  - validan duplicados por nombre;
  - crean el catálogo y lo dejan seleccionado;
  - refrescan el formulario sin perder los datos ya ingresados.
  - el modal de proyecto solicita nombre, ubicación y tipo de lugar; registra latitud y longitud en 0.
- Se incorporó un generador de contraseña segura de 8 caracteres:
  - usa `crypto.getRandomValues` y garantiza mayúscula, minúscula, número y símbolo;
  - completa contraseña y confirmación;
  - permite generar una nueva, muestra el valor y lo copia al portapapeles.
- Las áreas secundarias quedaron dentro de una sección opcional expandible, abierta por defecto solo cuando el usuario ya tiene áreas secundarias.
- El botón de guardado y los botones principales tienen efecto visual al presionar.
- Se agregaron endpoints y rutas:
  - `adminUsuarios/altaUsuario` y `adminUsuarios/altaUsuario&id=ID`;
  - `adminUsuarios/procesarAltaIntegral` y `adminUsuarios/procesarEdicionIntegral`;
  - `adminUsuarios/obtenerUsuarioIntegral`;
  - `adminUsuarios/crearCatalogoRapido` con alias `crearAreaRapida`, `crearCargoRapido`, `crearHorarioRapido` y `crearProyectoRapido`.
- `adminUsuarios/agregarUsuario` redirige a la nueva vista integral.
- `UsuarioController` incorpora `alta()`, `obtenerIntegral()` y `crearCatalogoRapido()`, además del guardado integral de alta y edición.
- `UsuarioModel` incorpora `obtenerIntegral()`, `crearConAsignaciones()` y `actualizarConAsignaciones()`:
  - una sola transacción por operación;
  - rollback completo ante cualquier error;
  - conexión PDO compartida con los modelos de empresa y asistencia.
- `EmpresaModel` incorpora `asignarUsuarioACargoTx()` y `asignarUsuarioAAreaTx()`.
- `AsistenciaModel` incorpora `asignarHorarioProyectoTx()`.
- Los métodos anteriores `asignarUsuarioACargo()`, `asignarUsuarioAArea()` y `asignarTodo()` se conservan como envoltorios, por lo que las ventanas individuales siguen funcionando.
- Se actualizaron los accesos en `crudUsuarios.php` y `gestionUsuarios.php`: el botón de alta y el de edición llevan a la vista integral.
- Se registra auditoría de altas, ediciones y catálogos creados en `logs/auditoria_usuarios.log`. La auditoría estructurada de usuarios queda para una fase posterior; P4 crea las tablas de historial de informes.
- Los índices únicos de `usuarios_cargos` y `usuarios_areas` ya existían y no había duplicados; no se requirió migración.

### Verificación

- `php -l` sin errores en `views/layout/header.php`, `views/layout/menu.php` e `index.php`.
- Vista de escritorio verificada a 1366×900: menú lateral, bloque de marca, encabezado, tarjetas y pie de página correctos.
- Vista móvil verificada a 390×844: contenido a ancho completo, sin scroll horizontal y con encabezado ajustado.
- Panel móvil verificado: bloque de marca visible, apertura, etiquetas, fondo oscuro y botón de cierre.
- Consola del navegador sin errores durante las pruebas.
- Las 47 vistas que incluyen el layout compartido heredan el sistema de diseño a través de `styles.css`.
- `php -l` sin errores en `FechaHelper` y en las 12 vistas de informes modificadas.
- Listados reales verificados a 1366×950: historial, validación, correcciones y reporte semanal.
- PDF semanal verificado: periodo y agrupación por día con nombres en español.
- Prueba del helper con fechas de lunes a domingo, fin de año y fecha con hora, sin desplazamientos por zona horaria.
- `php -l` sin errores en controlador, modelos, rutas, vista integral y vistas de acceso.
- Alta real verificada por HTTP con datos personales, rol, cargo, área principal, dos áreas secundarias, horario, proyecto y fotografía.
- Edición selectiva verificada: cambio de cargo y teléfono conservando área principal, áreas secundarias, horario, proyecto y el cargo anterior como histórico.
- Rollback verificado con una asignación inexistente: no quedó usuario parcial ni fotografía huérfana.
- Validación verificada de DNI duplicado, correo inválido y contraseña obligatoria.
- Modales verificados con creación real de área y horario, y reutilización de un área existente.
- Creación rápida de proyecto verificada por HTTP y desde la interfaz, incluida la reutilización por nombre duplicado.
- Generador de contraseña verificado en alta y edición: 8 caracteres, confirmación sincronizada, regeneración, vista previa y copia.
- Alta real con contraseña generada verificada: el hash almacenado valida la contraseña mostrada.
- Sección de áreas secundarias verificada como opcional, cerrada por defecto y expandible.
- Tarjetas verificadas a 1600 px (4 columnas), 1200 px (3 columnas) y 800 px (2 columnas).
- Regresión verificada de login, POST directo al controlador antiguo y métodos de asignación individuales.
- Revisión visual a 1366×2300 y 500×2000: formulario, resumen, historial y modales sin desbordes ni errores de consola.

### Estado del paquete

- Paquetes 2, 3 y 4 cerrados y validados por el usuario el 2026-11-10.
- Paquete 5 implementado y pendiente de validación del usuario.

### Cambios aplicados — Paquete 4

- Se ejecutaron las migraciones `001` a `010` en la base local, con respaldo previo:
  - ampliación de estados de `informes` y nuevas columnas de versión, revisor, área, fechas, hash y origen;
  - índices de estado, proyecto/fecha y usuario/fecha;
  - FKs de revisor actual y área;
  - tablas `informe_versiones`, `informe_observaciones`, `informe_observacion_eventos`, `informe_historial_estados`, `informe_cambios` e `informe_adjuntos`;
  - vistas `vw_informes_revision`, `vw_observaciones_seguimiento`, `vw_cumplimiento_observaciones` y `vw_versiones_informe`.
- Se creó `app/models/InformeVersionModel.php` para construir el snapshot completo del informe (cabecera, textos, objetivos, actividades y fotos), serializarlo, calcular su hash SHA-256, insertar versiones y registrar historial de estados.
- Se creó `migrations/backfill_versiones_iniciales.php`, idempotente y transaccional, para generar la versión inicial y el estado inicial de los informes existentes.
- Se creó `migrations/migration.php`, ejecutor de migraciones con registro en `schema_migrations` y opciones `--status`, `--dry-run`, `--baseline`, `--force` y `--no-data`.
- Se actualizó `aiaingen_appusers.sql` con el esquema completo de P4 y la tabla `schema_migrations`, para que una reinstalación quede lista y solo requiera ejecutar el backfill.
- Se actualizó `migrations/README.md` con el registro completo de migraciones, el respaldo, el uso del ejecutor y el procedimiento de reinstalación.
- Se protegió la eliminación de usuarios con informes mediante `UsuarioModel::tieneInformes()`; el sistema sugiere archivarlos para conservar la trazabilidad.

### Verificación del Paquete 4

- Respaldo previo generado con `mysqldump --single-transaction --routines --triggers`.
- Backfill ejecutado sobre 458 informes: 458 versiones iniciales y 458 registros de historial.
- Sin informes sin versión, versiones duplicadas, versiones huérfanas ni inconsistencias de `version_actual`.
- Hash SHA-256 recalculado en las 458 versiones: 0 diferencias; JSON válido y con estructura completa en todas.
- Las 377 actividades almacenadas en `informe_detalles` están incluidas en los snapshots.
- Vistas operativas: 194 informes en revisión, 0 observaciones, 458 filas de cumplimiento y 458 versiones.
- FKs de las siete tablas nuevas y de `informes` verificadas en `information_schema`; índices de `informes` verificados.
- Regresión visual y funcional sin errores de consola en dashboard, gestión de informes, visor de informe diario, listado de usuarios y edición integral.
- `migration.php` probado en base limpia: aplicó las 10 migraciones y generó 456 versiones y 456 registros de historial; una segunda ejecución no repitió nada.
- El dump actualizado se importó en una base de prueba: 26 tablas, 4 vistas, columnas y FKs nuevas y 10 registros en `schema_migrations`.

### Cambios aplicados — Paquete 5

- Se instaló TinyMCE 7.9.3 autohospedado en `public/vendor/tinymce` con licencia GPL y configuración sin dependencias externas.
- Se creó `app/utils/HtmlSanitizer.php` con lista blanca de etiquetas, atributos, estilos y esquemas de URL; descarta `script`, `iframe`, `svg`, eventos `on*` y `javascript:`.
- El informe diario usa `informes.contenido_html` para el contenido enriquecido. El guardado normal lo sanitiza y no crea versiones; el botón **Guardar versión** abre un modal propio, crea un snapshot `Manual`/`Autor` y actualiza `version_actual` y `hash_contenido`.
- **Informe diario sin título opcional:** se retiraron el check y el campo de título tanto del editor diario como de la edición especial de la semana.
- **Actividades del diario:** el botón **➕ Añadir actividad** está en el encabezado de la sección; cada actividad se muestra en un bloque enmarcado con título, descripción y fotos. Las descripciones usan TinyMCE, se guardan como HTML sanitizado con la bandera `descripcion_es_html` y se renderizan enriquecidas en el visor, la validación, el informe semanal y su impresión. Las descripciones históricas en texto plano se convierten a HTML solo para el editor y siguen mostrándose como texto cuando la bandera es 0.
- **Informe semanal por secciones:** cada sección tiene su propio editor TinyMCE (introducción, objetivos generales, objetivos específicos, conclusiones, recomendaciones y lecciones aprendidas). La introducción y los objetivos generales siempre se incluyen; las otras cuatro tienen un check **Incluir en el informe**. Al guardar se compone `contenido_html` solo con las secciones incluidas y se guarda sanitizado para versiones e impresión.
- **Título del informe semanal:** el campo de título queda separado del contenido y se imprime como última sección del documento. No forma parte de `contenido_html`.
- **Impresión semanal:** usa las secciones y sus marcas de inclusión, las actividades diarias y, al final, el título del informe.
- **Snapshots:** las versiones guardan los textos con sus cuatro flags de inclusión y la bandera `descripcion_es_html` de cada actividad, además del `contenido_html` compuesto.
- **Migración `011_add_campos_editor_secciones.sql`:** agrega `incluir_objetivos_especificos`, `incluir_conclusiones`, `incluir_recomendaciones` e `incluir_lecciones_aprendidas` a `informe_textos`, y `descripcion_es_html` a `informe_detalles`. El backfill marcó como incluidas las secciones que ya tenían contenido (29 objetivos específicos, 52 conclusiones, 28 recomendaciones y 21 lecciones aprendidas de 63 textos).
- El panel de versiones lista número, tipo, autor, fecha, comentario y estado; está disponible en el informe diario y en el semanal.

### Verificación del Paquete 5

- `php -l` sin errores en controlador, modelos, sanitizador y las vistas modificadas.
- Sanitizador probado con XSS, `javascript:`, `onclick`, `onerror`, `iframe`, `svg`, `style` malicioso, tablas, listas e imágenes `data:`; el HTML resultante conserva únicamente la lista blanca.
- **Semanal probado por HTTP:** el guardado de borrador persistió las seis secciones, las cuatro marcas de inclusión y el título; `contenido_html` incluyó solo las secciones marcadas. **Guardar versión** creó la v1 `Manual` con comentario y snapshot con textos, flags y HTML compuesto.
- **Impresión semanal verificada:** encabezados I a V con introducción, objetivos generales, objetivos específicos y conclusiones incluidas; actividades diarias y título del informe al final. Sin errores de consola.
- **Diario probado por HTTP:** sin check ni campo de título; el botón **➕ Añadir actividad** creó un bloque nuevo con editor TinyMCE; el guardado almacenó la actividad con `descripcion_es_html = 1` y HTML sanitizado.
- **Visor diario verificado:** muestra la actividad con formato enriquecido y ya no muestra el título del informe.
- **Versión diaria verificada:** **Guardar versión** creó la v2 y el snapshot incluyó la actividad con `descripcion_es_html`, orden y fotos.
- **Edición especial de la semana verificada:** sin título opcional, con **➕ Añadir actividad** y editors TinyMCE por actividad.
- **Impresión semanal con actividad enriquecida:** el bloque diario renderizó negritas y listas dentro de la actividad.
- Los datos temporales de prueba se eliminaron: el informe semanal de prueba y su versión, la actividad de prueba y la versión v2 del diario. La base quedó con 459 informes, 458 versiones y 377 actividades, con el informe 458 restaurado a `version_actual = 1`.

### Cambios aplicados — Paquete 6

- Se creó `app/models/InformeRevisionModel.php` con la lógica de observaciones por sección, eventos de auditoría, subsanación, cierre, reapertura, historial de estados y aprobación.
- Se creó `app/controller/RevisionController.php` y se interceptaron las acciones POST `informes/procesarRevision`, `informes/procesarObservacion` e `informes/aprobarInforme` en `Routes/web.php`.
- **Panel del revisor:** `validarInforme.php` ahora muestra el contenido completo del informe (diario o semanal), las actividades y fotos, las versiones, el historial de estados y un formulario para registrar una o varias observaciones por sección con prioridad.
- **Versión oficial:** al guardar una revisión se crea una versión `Revision`/`Revisor` con snapshot completo, se ligan las observaciones a esa versión y el informe pasa a `Observado`.
- **Aprobación:** crea una versión `Aprobacion`/`Revisor` y pasa el informe a `Aprobado`. El botón queda deshabilitado mientras existan observaciones `Pendiente` o `En Proceso`.
- **Panel del redactor:** el informe diario, el semanal y el visor diario muestran las observaciones pendientes, la versión observada y el botón **Marcar como subsanado**. La corrección no crea versión.
- **Cierre y reapertura:** el revisor puede cerrar una observación subsanada o reabrirla; cada acción queda registrada en `informe_observacion_eventos`.
- **Consulta y comparador:** se creó `views/informes/versionesInforme.php` y se amplió `_versionesInforme.php` con enlaces **Consultar** y **Comparar**. El comparador muestra, por sección y actividad, el texto anterior y el nuevo, e indica si no hubo cambios.
- **Envío a revisión:** el envío diario y semanal registra `fecha_envio` y el cambio de estado en `informe_historial_estados`.
- **Listado del revisor:** incluye el estado `En Revision` y el conteo de observaciones abiertas y totales por informe.

### Verificación del Paquete 6

- `php -l` sin errores en modelos, controlador, rutas y vistas modificadas.
- **Revisión probada en navegador:** se registró una observación por sección con prioridad Alta; el sistema creó la versión `Revision` v2, ligó la observación, cambió el estado a `Observado` y bloqueó la aprobación.
- **Aprobación bloqueada verificada:** el botón **Aprobar Informe** permaneció deshabilitado y mostró el conteo de observaciones abiertas.
- **Subsanación verificada:** el autor marcó la observación como `Subsanado` desde el panel del redactor; no se creó una versión nueva y el porcentaje de cumplimiento se actualizó.
- **Cierre y reapertura verificados:** el revisor cerró la observación (`Cerrada`) y luego la reabrió (`Pendiente`); el bloqueo de aprobación volvió a activarse.
- **Aprobación verificada:** sin observaciones abiertas, la aprobación creó la versión `Aprobacion` v3 y dejó el informe en `Aprobado`.
- **Comparador verificado:** la consulta de versiones mostró los snapshots, las observaciones ligadas a la versión y el diff por sección; sin cambios mostró el mensaje correspondiente.
- **Informe semanal verificado:** el visor del revisor renderizó introducción, objetivos y demás secciones del documento, además de las actividades diarias.
- Los datos temporales de prueba se eliminaron: observaciones, eventos, versiones de revisión/aprobación e historial creado durante las pruebas. La base quedó con 460 informes, 460 versiones, 0 observaciones y 460 registros de historial.

### Base de datos

- Sin cambios en los paquetes 0, 1 y 2.
- En el paquete 3 no se ejecutaron migraciones: los índices únicos requeridos ya existían y no había duplicados.
- En el paquete 4 se ejecutaron las migraciones `001`–`010` y el backfill de versiones iniciales; el detalle consta en `migrations/README.md`.
- En el paquete 5 se aplicó la migración `011_add_campos_editor_secciones.sql`: flags de inclusión de secciones en `informe_textos`, bandera `descripcion_es_html` en `informe_detalles` y backfill de visibilidad. El dump de reinstalación incluye el esquema y la fila `011` de `schema_migrations`.
- En el paquete 6 se aplicó la migración `012_extend_observaciones_secciones.sql`, que amplía el enum `informe_observaciones.seccion` con `Titulo` y `Lecciones`. El dump de reinstalación incluye el enum actualizado y la fila `012` de `schema_migrations`.
- La auditoría estructurada de usuarios ya utiliza las tablas de historial creadas en P4 y la interfaz de revisión de P6.

