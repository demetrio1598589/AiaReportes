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

**Última actualización:** 2026-11-15
**Versión funcional:** Paquetes 0 a 4, 6, 7 y 8 cerrados y validados. Paquete 5 implementado, pendiente de validación del usuario.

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
- **Informe semanal por secciones:** orden fijo **título → introducción → objetivos generales → objetivos específicos (solo informes anteriores) → informes diarios de la semana separados por día → conclusiones → recomendaciones → lecciones aprendidas**. Cada sección editable usa TinyMCE con la misma configuración que el informe diario. Introducción, objetivos generales y conclusiones siempre se incluyen; recomendaciones y lecciones se guardan con su check y las lecciones solo se muestran a usuarios **Practicante**. Al guardar se compone `contenido_html` en ese orden y se guarda sanitizado para versiones e impresión.
- **Título del informe semanal:** el campo de título queda separado del contenido y, desde la revisión del 2026-11-15, se edita al inicio del formulario; el texto de ayuda `INFORME SEMANAL XX - SUPERVISIÓN DE PROYECTO XX` se muestra solo como placeholder del campo. Desde el 2026-11-17 el campo inicia vacío: el título sugerido es solo una sugerencia y no se guarda si no se escribe. No forma parte de `contenido_html` y se imprime al inicio sin numeración.
- **Impresión semanal:** usa el mismo orden del editor, con los informes diarios por día tomados de `contenido_html`, conclusiones siempre, recomendaciones y lecciones incluidas, y la firma al final.
- **Snapshots:** las versiones guardan los textos con sus cuatro flags de inclusión y la bandera `descripcion_es_html` de cada actividad, además del `contenido_html` compuesto.
- **Migración `011_add_campos_editor_secciones.sql`:** agrega `incluir_objetivos_especificos`, `incluir_conclusiones`, `incluir_recomendaciones` e `incluir_lecciones_aprendidas` a `informe_textos`, y `descripcion_es_html` a `informe_detalles`. El backfill marcó como incluidas las secciones que ya tenían contenido (29 objetivos específicos, 52 conclusiones, 28 recomendaciones y 21 lecciones aprendidas de 63 textos).
- El panel de versiones lista número, tipo, autor, fecha, comentario y estado; está disponible en el informe diario y en el semanal.

### Verificación del Paquete 5

- `php -l` sin errores en controlador, modelos, sanitizador y las vistas modificadas.
- Sanitizador probado con XSS, `javascript:`, `onclick`, `onerror`, `iframe`, `svg`, `style` malicioso, tablas, listas e imágenes `data:`; el HTML resultante conserva únicamente la lista blanca.
- **Semanal probado por HTTP:** el guardado de borrador persistió el nuevo orden, con conclusiones forzada a incluida y recomendaciones con check; `contenido_html` compuesto en orden. **Guardar versión** creó la v1 `Manual` con comentario y snapshot con textos, flags y HTML compuesto.
- **Impresión semanal verificada:** encabezados I a VI con título al inicio, introducción, objetivos generales, informes diarios de la semana, conclusiones y recomendaciones; el HTML del diario se renderizó y la firma quedó al final. Sin errores de consola.
- **Diario probado por HTTP:** sin check ni campo de título; el botón **➕ Añadir actividad** creó un bloque nuevo con editor TinyMCE; el guardado almacenó la actividad con `descripcion_es_html = 1` y HTML sanitizado.
- **Visor diario verificado:** muestra la actividad con formato enriquecido y ya no muestra el título del informe.
- **Versión diaria verificada:** **Guardar versión** creó la v2 y el snapshot incluyó la actividad con `descripcion_es_html`, orden y fotos.
- **Edición especial de la semana verificada:** sin título opcional, con **➕ Añadir actividad** y editors TinyMCE por actividad.
- **Impresión semanal con actividad enriquecida:** el bloque diario renderizó negritas y listas dentro de la actividad.
- Los datos temporales de prueba se eliminaron: el informe semanal de prueba y su versión, la actividad de prueba y la versión v2 del diario. La base quedó con 459 informes, 458 versiones y 377 actividades, con el informe 458 restaurado a `version_actual = 1`.

### Revisión del Paquete 5 — Documento único (2026-11-15)

Decisiones aprobadas:

- **Caso 1, Opción B:** un solo editor por informe diario; las actividades son títulos dentro del texto y las fotos se insertan en el flujo del documento.
- **Caso 2, Opción A + B con fallback C:** subida nativa de TinyMCE contra un endpoint propio, botón de cámara con `getUserMedia` y respaldo con input `capture` del dispositivo.

Cambios aplicados:

- `views/informes/_editorInformeDiario.php`: partial compartido con editor único, botones **Insertar actividad**, **Insertar imagen** y **Tomar foto**, compresión en cliente y cámara con respaldo.
- `informeDiario.php` y `editarInformeDiarioDeLaSemana.php` usan el partial; se retiraron los bloques de actividades, la galería, la webcam/lightbox, el JS heredado y su CSS asociado. El formulario solo envía `contenido_html`.
- `InformeController::subirImagenEditor()` y la ruta `informes/subirImagenEditor`: validan método, sesión, tamaño (8 MB), MIME real y `is_uploaded_file`; redimensionan a 1600 px y devuelven `{location}` con ruta relativa `public/Uploads/informes/{usuario}/editor/{archivo}`.
- `guardar()` solo elimina detalles si el formulario envía `detalles`; el editor unificado no los envía, así que el legado se conserva para versiones e historial.
- `verInformeDiario.php` y `validarInforme.php` muestran solo `contenido_html` cuando existe; `versionesInforme.php` no duplica actividades si el snapshot ya tiene HTML.
- Migración `014_add_contenido_actualizado.sql` y backfill `backfill_contenido_diario.php` (300 informes diarios actualizados; semanales intactos).

Verificación:

- **Subida real:** `200` con `{location}`; archivo PNG 900×600 válido y sin código PHP incrustado.
- **Rechazos:** texto disfrazado de `.jpg` → `415`; sin archivo → `400`; `GET` → `405`.
- **Guardado real:** el documento con `<figure><img>` y `<figcaption>` persistió sanitizado, `contenido_actualizado_en` se actualizó y el detalle legado sobrevivió.
- **Sanitizador:** eliminó `script`, `iframe`, `onerror`, `javascript:` y `data:text/html`; conservó figuras, imágenes relativas y tablas.
- **Visor, validador y versiones:** sin actividades duplicadas y con la imagen visible.
- **Cámara:** al denegarse `getUserMedia` apareció el respaldo **Cámara del dispositivo**; Escape, fondo y botones cierran el modal liberando el stream.
- **Responsive:** sin desborde horizontal a 375, 640 y 1024 px.
- **Dump:** importado en base limpia con `001`–`014`, sin migraciones pendientes y con backfills idempotentes.
- Los datos y archivos de prueba se eliminaron; el informe 462 quedó como Borrador vacío con `version_actual = 1`.

Correcciones de interfaz aplicadas el 2026-11-15:

- **Tercera columna en el editor diario:** `informeDiario.php` usa `.revision-layout` con contenido a la izquierda y panel de 390 px a la derecha; el panel muestra primero las observaciones y debajo las versiones. Se apila a menos de 1100 px.
- **TinyMCE en español:** se agregó `public/vendor/tinymce/langs/es.js` y `language: 'es'`; los diálogos nativos se muestran en español.
- **Imagen por defecto desde el equipo:** split button `insertarImagen` con acción principal que abre el selector de archivo y menú **Subir desde el equipo** / **Desde una URL**.
- **Diálogo de URL propio:** campos **URL de la imagen**, **Texto alternativo** y **Pie de foto (opcional)**; valida esquemas peligrosos e inserta `<figure>` con `<figcaption>`.
- **Error `Failed path (data > src > value)`:** el diálogo nativo abría en General sin `src`; el flujo propio sube primero y luego inserta la imagen.
- **Menú vacío del split button:** los ítems requieren `type: 'choiceitem'`.
- **Verificación:** subida real de un JPG 800×500 con inserción correcta; layout de dos columnas a 1400 px (679 + 390) y apilado sin desborde a 1024/640/375 px; diálogos en español; `informeSemanal`, `verInformeDiario`, `validarInforme` y `versionesInforme` sin errores ni desborde.
- **Limpieza:** archivo e imágenes de prueba eliminados; el informe 462 conserva `contenido_html` vacío y `version_actual = 1`.

Ajustes de usabilidad aplicados el 2026-11-15:

- **Estado del informe en la columna lateral:** la leyenda `Estado: BORRADOR` se movió del encabezado a una tarjeta `.estado-panel` al inicio del panel lateral, **antes de las observaciones**. Orden final: estado → observaciones → versiones.
- **Aviso de cambios sin guardar:** al inicializar TinyMCE se guarda una instantánea; si el contenido difiere, `beforeunload` avisa al cerrar o recargar, un `confirm` avisa al pulsar enlaces internos (días, semanas, editar, ayuda, menú) y al enviar otros formularios. Si se cancela, la navegación se detiene. El formulario principal no pregunta y desactiva el aviso al enviarse.
- Funciona en `informeDiario.php` y `editarInformeDiarioDeLaSemana.php` por compartir el partial.
- **Verificación:** orden del panel correcto, aviso solo con cambios, clic en día bloqueado al cancelar, envío principal sin confirmación, sin errores de consola y `php -l` sin errores.

Auditoría de roles aplicada el 2026-11-15:

- **Gerente General como responsable visible:** se revisaron todas las listas de roles del sistema y, donde aparece `Admin`, también se incluye `Gerente_General`. La cuenta Admin queda oculta y protegida (no editable ni eliminable desde la interfaz). El gerente aterriza en `dashboard/superAdmin`, igual que el Admin, y el enlace **Dashboard** de menú y encabezado apunta a la misma vista.
- **Validar Informes:** la tarjeta se muestra a Admin, Gerente General, Jefe de Proyectos y Residente de Obra; el listado y el detalle aceptan esos roles y Administrador de Oficina.
- **Residente de Obra con alcance por proyecto:** el listado de validación se filtra por su proyecto actual; el detalle, las versiones y las justificaciones bloquean informes de otros proyectos; sin asignación no ve datos y recibe un aviso.
- **Revisión y aprobación:** `RevisionController` incluye al residente en los revisores y valida el proyecto antes de guardar observaciones, aprobar, cerrar o reabrir. Admin y Gerente General mantienen alcance global.
- **Tarjetas por rol:** **Historial General** (Admin, Gerente, Jefe, Administrador de Oficina) y **Aprobar Justificaciones** (los mismos más Residente de Obra) se separaron en bloques independientes.
- **Verificación con sesiones reales:** el gerente ve el mismo menú, las mismas tarjetas y el mismo dashboard que el admin en Gestión de Informes, Gestión de Asistencias y `dashboard/superAdmin`, y accede a usuarios, empresa, asistencias, ayudas e historial; el residente en otro proyecto recibe bloqueo en listado, detalle, versiones y `POST` de revisión, y al reasignarlo a un proyecto con informes ve la lista y las justificaciones correspondientes. Usuarios y sesiones de prueba eliminados sin restos.
- **Registro de login:** la contraseña ya no se escribe en `logs/login.log` (se guarda como `***`); las entradas anteriores con credenciales en texto plano deben rotarse o purgarse.

### Cambios aplicados — Paquete 6

- Se creó `app/models/InformeRevisionModel.php` con la lógica de observaciones por sección, eventos de auditoría, subsanación, cierre, reapertura, historial de estados y aprobación.
- Se creó `app/controller/RevisionController.php` y se interceptaron las acciones POST `informes/procesarRevision`, `informes/procesarObservacion` e `informes/aprobarInforme` en `routes/web.php`.
- **Panel del revisor:** `validarInforme.php` ahora muestra el contenido completo del informe (diario o semanal), las actividades y fotos, las versiones, el historial de estados y un formulario para registrar una o varias observaciones por sección con prioridad.
- **Versión oficial:** al guardar una revisión se crea una versión `Revision`/`Revisor` con snapshot completo, se ligan las observaciones a esa versión y el informe pasa a `Observado`.
- **Aprobación:** crea una versión `Aprobacion`/`Revisor` y pasa el informe a `Aprobado`. El botón queda deshabilitado mientras existan observaciones `Pendiente` o `En Proceso`.
- **Panel del redactor:** el informe diario, el semanal y el visor diario muestran las observaciones pendientes, la versión observada y el botón **Marcar como subsanado**. La corrección no crea versión.
- **Cierre y reapertura:** el revisor puede cerrar una observación subsanada o reabrirla; cada acción queda registrada en `informe_observacion_eventos`.
- **Consulta y comparador:** se creó `views/informes/versionesInforme.php` y se amplió `_versionesInforme.php` con enlaces **Consultar** y **Comparar**. El comparador muestra, por sección y actividad, el texto anterior y el nuevo, e indica si no hubo cambios.
- **Envío a revisión:** el envío diario y semanal registra `fecha_envio` y el cambio de estado en `informe_historial_estados`.
- **Listado del revisor:** incluye el estado `En Revision` y el conteo de observaciones abiertas y totales por informe.
- **Filtro rápido del listado:** pestañas **Todos / Diarios / Semanales** que filtran por `tipo_informe` conservando la búsqueda y la paginación.
- **Distribución de la revisión:** en pantallas grandes el visor del informe queda a la izquierda y la tarjeta de revisión (observaciones, nueva revisión y aprobación) a la derecha; en pantallas pequeñas la tarjeta se mantiene debajo del contenido.

### Verificación del Paquete 6

- `php -l` sin errores en modelos, controlador, rutas y vistas modificadas.
- **Revisión probada en navegador:** se registró una observación por sección con prioridad Alta; el sistema creó la versión `Revision` v2, ligó la observación, cambió el estado a `Observado` y bloqueó la aprobación.
- **Aprobación bloqueada verificada:** el botón **Aprobar Informe** permaneció deshabilitado y mostró el conteo de observaciones abiertas.
- **Subsanación verificada:** el autor marcó la observación como `Subsanado` desde el panel del redactor; no se creó una versión nueva y el porcentaje de cumplimiento se actualizó.
- **Cierre y reapertura verificados:** el revisor cerró la observación (`Cerrada`) y luego la reabrió (`Pendiente`); el bloqueo de aprobación volvió a activarse.
- **Aprobación verificada:** sin observaciones abiertas, la aprobación creó la versión `Aprobacion` v3 y dejó el informe en `Aprobado`.
- **Comparador verificado:** la consulta de versiones mostró los snapshots, las observaciones ligadas a la versión y el diff por sección; sin cambios mostró el mensaje correspondiente.
- **Informe semanal verificado:** el visor del revisor renderizó introducción, objetivos y demás secciones del documento, además de las actividades diarias.
- **Filtro por tipo verificado:** las pestañas **Diarios** y **Semanales** devuelven solo el tipo seleccionado (148 diarios y 46 semanales en revisión), conservan la búsqueda por nombre y la paginación.
- **Distribución verificada:** con 1400 px de ancho el contenido mide ~679 px a la izquierda y la tarjeta de revisión 390 px a la derecha; por debajo de 1100 px la tarjeta pasa debajo del informe.
- Los datos temporales de prueba se eliminaron: observaciones, eventos, versiones de revisión/aprobación e historial creado durante las pruebas. No quedan observaciones ni eventos; los informes reales conservan su versión inicial.

#### Informe semanal en tres columnas y navegador de 4 semanas (2026-11-15)

Solicitud del usuario: la vista del informe semanal debía parecerse a las de informe diario y validar, con las observaciones y las versiones en otra columna; mostrar arriba 4 semanas equivalentes a 30 días de edición; y colocar el título al inicio con el texto de ayuda `INFORME SEMANAL XX - SUPERVISION DE PROYECTO XX`.

Cambios aplicados:

- **Navegador de semanas:** `informeSemanal.php` muestra arriba una tarjeta `.semana-nav` con 4 tiles (`.semana-tile`): semana actual y las 3 anteriores, es decir, el periodo de edición de 30 días. Cada tile muestra `SEM xx`, el rango `dd/mm - dd/mm`, el estado del informe, resalta la semana activa y permite abrirla. Incluye buscador de fecha y enlaces **4 semanas anteriores / 4 semanas siguientes**; el enlace siguiente se desactiva si la ventana supera la fecha actual.
- **Tres columnas:** el editor usa `.revision-layout`; el documento y el formulario quedan en `.revision-main` y el panel lateral `.revision-side` muestra, en orden, estado del informe (`.estado-panel`), observaciones de revisión (`_observacionesInforme.php`) y versiones guardadas (`_versionesInforme.php`). A menos de 1100 px el panel se apila debajo del documento.
- **Título al inicio:** el bloque **Título del informe** se movió del final al inicio del formulario, antes de **Introducción**, con la etiqueta **Se muestra al inicio** y el texto de ayuda solicitado. El campo sigue siendo `titulo_informe` y se guarda en `informes.titulo_informe`.
- **Encabezado del documento:** el banner muestra primero el **proyecto** y debajo el **periodo**; se retiró el título en grande para no repetirlo con el campo que está justo debajo. El título sugerido se compone como `INFORME SEMANAL {semana ISO} - SUPERVISIÓN DE PROYECTO {id a 2 dígitos}` y, desde el 2026-11-17, se muestra solo como placeholder del campo vacío.
- **Ancho completo:** el editor semanal usa el mismo ancho que el informe diario y la validación, sin `max-width` ni márgenes laterales propios, para aprovechar todo el espacio disponible.
- **Controlador:** `InformeController::gestionarInformeSemanal()` devuelve `titulo_sugerido`, `proyecto`, `numero_semana`, `semanas`, `semanas_anterior` y `semanas_siguiente`, además de los datos que ya entregaba. El proyecto se toma de la asignación actual y, si no existe, del último informe del usuario.
- **Guardado:** el guardado normal y la corrección siguen sin crear versiones; **Guardar versión** conserva su modal y crea el snapshot manual. El título se persiste en cada guardado.
- **Impresión:** `informeSemanalImprimir.php` mantuvo el título al final hasta el 2026-11-17; con el nuevo orden el título pasa al inicio y los informes diarios reemplazan a las actividades sueltas.
- **Estilos:** navegador de semanas responsive (4 columnas en escritorio, 2 en tablet, 1 en móvil) y ancho del contenedor ampliado a 1320 px para que documento y panel compartan renglón en escritorio.

Verificación realizada:

- **Guardado real:** se creó un borrador semanal temporal (informe 467) con el título `INFORME SEMANAL 46 - SUPERVISIÓN DE PROYECTO 01` y una introducción; el guardado respondió **Borrador guardado correctamente**, persistió `titulo_informe`, actualizó `informe_textos` y compuso `contenido_html`; no se crearon versiones, observaciones ni historial.
- **Guardar versión:** el botón abrió el modal, se registró un comentario y se creó la versión v1 `Manual`/`Autor` con snapshot que incluye el título, el HTML compuesto y los textos. El estado permaneció en `Borrador`.
- **Título precargado:** un segundo borrador temporal (informe 469) guardó el título sugerido sin editarlo; el encabezado y el campo conservaron `INFORME SEMANAL 46 - SUPERVISIÓN DE PROYECTO 01` y no se crearon versiones. (Reemplazado el 2026-11-17: el campo ya no se precarga.)
- **Navegador:** las 4 semanas se mostraron como `SEM 43` a `SEM 46` con sus rangos y estados; la semana activa quedó resaltada; el buscador y los enlaces de navegación respondieron.
- **Layout medido:** el contenido ocupa el mismo ancho que el informe diario y la validación; a 1920 px el documento mide 1022 px y el panel 390 px en el mismo renglón; a 1400 px, 679 px + 390 px; a 1280 px, 562 px + 390 px; de 1100 px hacia abajo se apila en una columna sin desborde horizontal.
- **Consola y sintaxis:** sin errores de consola; `php -l` sin errores en `informeSemanal.php` e `InformeController.php`.
- **Limpieza:** se eliminaron los informes temporales 467 y 469, sus textos y sus versiones; el Admin quedó con 0 informes semanales y las 4 semanas volvieron a **Sin informe**.

#### Orden definitivo de secciones del informe semanal (2026-11-17)

Solicitud del usuario: ordenar el semanal con título, introducción, objetivos generales (objetivos específicos solo para informes anteriores), informes diarios separados por día, conclusiones, recomendaciones colapsadas con check y lecciones aprendidas solo para Practicante, también colapsadas con check. El editor de texto debe ser igual al del informe diario.

Cambios aplicados:

- **Vista semanal:** TÍTULO → INTRODUCCIÓN → OBJETIVOS GENERALES → INFORMES DIARIOS DE LA SEMANA → CONCLUSIONES → RECOMENDACIONES → LECCIONES APRENDIDAS. El banner mantiene proyecto arriba y periodo debajo.
- **Objetivos específicos:** solo se muestran en informes que ya los tenían (contenido o marca guardada); los informes nuevos no los incluyen. Al guardar se conserva su bandera para no perder datos antiguos.
- **Informes diarios por día:** se cargan con `InformeModel::obtenerInformesDiariosSemana()` y se muestra el `contenido_html` de cada diario en una tarjeta con día, fecha y estado; si está vacío se usan las actividades legadas y, si tampoco hay, un aviso de contenido no registrado.
- **Conclusiones fijas:** el controlador fuerza `incluir_conclusiones = 1` y `componerContenidoSemanal()` la coloca siempre después de los informes diarios.
- **Recomendaciones y lecciones colapsables:** usan `.seccion-colapsada` con `max-height: 0`; el check **Incluir en el informe** habilita y expande el editor. Las lecciones solo se renderizan para **Practicante**; en otros roles se conservan con campos ocultos si ya existían.
- **Editor unificado:** TinyMCE 7.9.3 en español con la misma barra y formatos que `_editorInformeDiario.php`, subida de imágenes a `informes/subirImagenEditor`.
- **Impresión:** `informeSemanalImprimir.php` sigue el mismo orden, con el título al inicio, los diarios por día, conclusiones siempre y la firma al final. El título va sin numeración y la introducción es la sección I.

Verificación realizada:

- **Render:** las seis secciones aparecieron en orden, con la tarjeta **MARTES - 17/11/2026 · BORRADOR** y el HTML del diario; sin objetivos específicos ni lecciones para Admin.
- **Colapsables:** recomendaciones pasó de 85 px a 479 px al marcar el check y volvió a colapsar al desmarcarlo; los cuatro editores TinyMCE se inicializaron correctamente.
- **Guardado Admin:** el borrador 472 guardó introducción, objetivos generales, conclusiones y recomendaciones; `incluir_conclusiones = 1` forzado, `incluir_recomendaciones = 1`, sin objetivos específicos y 0 versiones. Se eliminó después.
- **Practicante:** el usuario temporal 38 vio lecciones colapsadas, las expandió y guardó el borrador 474 con `incluir_lecciones_aprendidas = 1`; la impresión incluyó la lección. Usuario e informe eliminados.
- **Impresión:** el informe 473 mostró el título al inicio, introducción, objetivos generales, informes diarios, conclusiones y recomendaciones, con el HTML del diario y la firma. El esquema final deja el título sin numeración y numera desde I. Introducción. Se eliminó después.
- **Responsive y consola:** sin desborde horizontal ni errores de consola; `php -l` sin errores en la vista y su impresión.

#### Navegación por bloques de 4 semanas, título sugerido y estados vacíos del informe semanal (2026-11-17)

Solicitud del usuario: agregar en el semanal un botón para ir al informe diario (equivalente al del diario hacia el semanal); conservar la ventana de 4 semanas al abrir una semana anterior; mostrar semanas solo desde el inicio de actividad del usuario; ocultar las semanas sin informes diarios; y mostrar un estado vacío con creación solo cuando la semana tiene diarios, o un mensaje de que no corresponde cuando no los tiene. Después: agrupar las semanas de 4 en 4 para que ningún bloque muestre solo 1 o 2, y dejar el título únicamente como sugerencia (campo vacío, sin autocompletar).

Cambios aplicados:

- **Botón al informe diario:** el panel lateral del semanal muestra **📝 Ir a informe diario**, con el estilo del botón **🗓️ Ir a informe semanal** del diario. El destino es el último diario de la semana; si no hay, la fecha de hoy en la semana actual o el lunes de la semana consultada.
- **Bloques de 4 semanas con actividad:** `gestionarInformeSemanal()` recibe `fecha` y `ventana`, y `InformeModel::obtenerSemanasConActividad()` devuelve los lunes con informe semanal o diario. Esas semanas se agrupan en bloques de 4; las semanas sin actividad no se listan, así cada bloque muestra 4 semanas con informes (la última página puede quedar con menos). Los tiles, el guardado, las versiones y la redirección conservan `ventana`, y las flechas recorren los bloques de 4. **↺ Semana actual** aparece cuando la semana activa no es la actual.
- **Desde el inicio de actividad:** `InformeModel::obtenerPrimeraActividad()` fija el lunes más antiguo navegable; un usuario nuevo solo ve desde su primera semana con informes.
- **Estados por semana:** cada semana del bloque consulta `obtenerSemanalPorRango()` y `contarInformesDiariosSemana()`. Estados: **Sin informe semanal** (hay diarios), **Sin actividad** (semana abierta sin diarios) o el estado real del semanal.
- **Estado vacío con creación:** sin semanal pero con diarios, el editor no se renderiza; se muestra **Esta semana aún no tiene informe semanal**, la lista de días con diario y **➕ Crear informe semanal**.
- **Estado sin diarios:** sin ningún diario se muestra **No corresponde generar un informe semanal**, con enlace al informe diario y sin creación.
- **Validación del servidor:** `guardarSemanal()` rechaza crear un semanal sin diarios en la semana y devuelve el aviso por redirección; `es_editable` queda en `false` cuando no existe informe.
- **Título solo como sugerencia:** el campo de título inicia vacío; `INFORME SEMANAL XX - SUPERVISIÓN DE PROYECTO XX` queda como `placeholder` y `guardarSemanal()` guarda únicamente lo escrito (admite vacío). La impresión omite el bloque de título cuando no hay texto.
- **Título impreso y versiones anteriores:** en `informeSemanalImprimir.php` el título va al inicio **sin numeración**; la introducción es la sección I. El historial conserva su formato: `versionesInforme.php` muestra el `titulo` y el `contenido_html` guardados en cada snapshot, por lo que las versiones anteriores se siguen consultando sin cambios.

Verificación realizada:

- **Bloques de 4:** con diarios de prueba en las semanas 43, 44 y 45 más las 46 y 47, el primer bloque mostró **SEM 44, 45, 46 y 47**; **‹ 4 semanas anteriores** abrió **SEM 16, 17, 37 y 43** y **4 semanas siguientes** regresó; abrir la semana 45 desde su tile conservó el bloque.
- **Filtrado:** las semanas sin actividad (por ejemplo la 40) no aparecen; la 44 sin diarios quedó como **Sin actividad** solo al abrirla.
- **Estados:** la semana 46 mostró el estado de creación con los días 09, 10 y 11/11; la semana 44 mostró **No corresponde generar un informe semanal** sin botón.
- **Creación y guardado:** el botón creó el semanal 477 (semana 47) y el borrador 479 (semana 45) con su diario; ambos conservaron `ventana` al guardar y el 477 guardó su introducción.
- **Título sugerido:** el semanal 486 se creó sin título; el campo quedó vacío con el placeholder `INFORME SEMANAL 46 - SUPERVISIÓN DE PROYECTO 01`, el guardado mantuvo `titulo_informe` vacío y la impresión empezó en **I. Introducción**, sin bloque de título.
- **Rechazo:** un POST de creación para la semana 45 sin diarios redirigió con el aviso **No hay informes diarios registrados en esta semana; no corresponde generar el informe semanal**.
- **Botón al diario:** apuntó al diario del 17/11 en la semana actual y al último diario en una semana pasada.
- **Impresión y compatibilidad:** la vista previa mostró **TÍTULO DEL INFORME** sin número, **I. Introducción**, **II. Objetivos generales** y **III. Informes diarios**; el historial del semanal 433 renderizó sus tres versiones con el título y las secciones guardadas, sin errores.
- **Limpieza y sintaxis:** se eliminaron el semanal 479, el diario 478, los usuarios temporales 39 y 40, el borrador 468 del Gerente General, los diarios de prueba 482–484 y el semanal 486; el Admin quedó con 0 semanales. `php -l` y consola sin errores.

#### Correcciones revisadas, filtros de Mis Informes e informes generados (2026-11-17)

Solicitud del usuario: mostrar en Corregir Diarios y Corregir Semanales los informes revisados que necesitan corrección; filtrar Mis Informes por tipo con Semanales por defecto y búsqueda por fecha; reemplazar Aprobar Justificaciones por la lista de informes generados con usuario, día o semana y motivo; y retirar Justificar Informe porque cada usuario ya genera su propio informe.

Cambios aplicados:

- **Listas de corrección:** `obtenerDiariosFaltantesOCorrecion()` y `obtenerSemanalesFaltantesOCorrecion()` ahora devuelven también los informes **Observado**, los que tienen observaciones abiertas y los diarios de una semana observada. Cada fila incluye `categoria` (`correccion`/`faltante`), observaciones abiertas, última observación y fecha de última revisión, con las correcciones primero.
- **Dos secciones por vista:** Corregir Diarios y Corregir Semanales muestran **📝 Revisados que necesitan corrección** (fecha, motivo, estado, última revisión y acción) y **📅 Días/Semanas pendientes** (faltantes). Las semanas se muestran como rango lunes–domingo y número ISO.
- **Mis Informes:** pestañas **Todos / Semanales / Diarios**, con **Semanales** por defecto, y búsqueda **Desde / Hasta**. Los filtros viajan a `obtenerHistorial()` y se mantienen al paginar; el mensaje vacío cambia según el tipo.
- **Informes Generados:** nueva vista `views/informes/generados.php` en lugar de Aprobar Justificaciones. Lista los informes generados sin asistencia o con justificación, con usuario, DNI, día/semana, motivo, quién generó, estado y enlace para verlos; incluye filtros por tipo y fechas. `obtenerInformesGenerados()` aplica la restricción por proyecto del Residente de Obra.
- **Justificar Informe:** se retiró del módulo de informes. Las rutas antiguas redirigen a `informeDiario` y a `generados`; se conservan la tabla y los datos históricos de justificaciones.

Verificación:

- **Correcciones:** el semanal 429 (usuario 18, Observado con 2 observaciones) y el diario 281 (usuario 13, En Correccion) se mostraron en sus secciones con motivo, estado, observaciones y fecha de revisión.
- **Mis Informes:** por defecto mostró Semanales; Diarios listó 9 informes del Admin y el rango 01–30/11/2026 dejó 4; las pestañas y la paginación conservaron los filtros.
- **Generados:** la lista mostró 18 registros con usuario, día/semana y motivo; el filtro Semanales devolvió las justificaciones semanales; las rutas antiguas redirigieron correctamente.
- **Sintaxis:** `php -l` y consola sin errores.

#### Paginación de generados, filtro semanal del historial y calendario mensual (2026-11-17)

Solicitud del usuario: paginar Informes Generados, filtrar Historial Maestro por Semanales al entrar y agregar una tarjeta de calendario mensual con estados y acceso a diarios y semanales.

Cambios aplicados:

- **Paginación de Informes Generados:** `obtenerInformesGenerados()` acepta límite y desplazamiento; `contarInformesGenerados()` y `condicionesInformesGenerados()` comparten filtros y restricción por proyecto. La vista pagina de 20 en 20, muestra el total y mantiene tipo y fechas en la navegación.
- **Historial Maestro:** sin parámetro `tipo` se consulta **Semanal** por defecto; **Todos los tipos** se conserva enviando `tipo=` vacío.
- **Calendario de informes:** `views/informes/calendarioInformes.php` presenta el mes en una cuadrícula lunes–domingo con colores por estado: **Aprobado**, **Observado / en corrección**, **Pendiente**, **Sin informe** (con asistencia), **Sin actividad** y **Aún no aplica** para fechas posteriores a hoy. Incluye resumen del mes, leyenda, navegación anterior/siguiente/Hoy y el estado del semanal de cada semana con enlace para abrirlo o crearlo; las semanas futuras sin diarios también indican **Aún no aplica**.
- **Acceso a informes:** cada día enlaza al editor diario con su fecha y cada semana al editor semanal con el lunes de la semana; el texto cambia según el estado (**Ver diario**, **Corregir**, **Crear informe**, **Abrir semanal**, **Crear semanal**).
- **Datos:** `obtenerDatosCalendario()` reúne diarios, semanales y asistencias del rango visible; `obtenerCalendarioInformes()` los expone a la vista. La tarjeta **Calendario de informes** se agregó a la gestión de informes para todos los roles.

Verificación:

- **Generados:** mostró “Mostrando 18 de 18 informes generados” y conservó los filtros; el conteo y el ajuste de página funcionan aunque la paginación no se muestre con menos de 20 registros.
- **Historial:** el selector quedó en **Semanal** al entrar sin parámetros y las filas fueron todas semanales.
- **Calendario:** noviembre de 2026 mostró 4 pendientes, 13 días sin actividad y 13 fechas aún no aplicables para el Admin; los diarios abrieron su editor y las semanas con diarios ofrecieron crear el semanal. La semana del 09/11 abrió sin errores desde el calendario y los días posteriores al 17/11 mostraron **Aún no aplica** sin contarse como sin actividad.
- **Sintaxis:** `php -l` sin errores en modelo, controlador, tarjetas y las tres vistas.

#### Configuración .env y consolidado de migraciones (2026-11-17)

Solicitud del usuario: sacar las credenciales de `config/Database.php` a un `.env` y corregir `aia_actualizacion.sql` con todas las migraciones.

Cambios aplicados:

- **`.env`:** nuevo cargador `config/Env.php` sin dependencias externas. `config/Database.php` lee `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` y `DB_CHARSET` desde la raíz del proyecto, con compatibilidad para `AIA_DB_*` y prioridad para las variables reales del sistema.
- **Conexión:** DSN con puerto y `charset=utf8mb4`, `PDO::ERRMODE_EXCEPTION`, conexión reutilizada dentro de la misma instancia y error genérico al navegador con detalle en `error_log`.
- **Archivos:** `.env` local, `.env.example` como plantilla, `.gitignore` para excluir las credenciales y regla en `.htaccess` para denegar el acceso web a `.env`.
- **Consolidado:** `aia_actualizacion.sql` incluye los bloques 001–015, crea `schema_migrations` al inicio y ejecuta cada migración solo si aún no está registrada; las FK se validan contra `information_schema` y los índices usan `IF NOT EXISTS`, así que puede repetirse sin errores de clave duplicada. El encabezado indica el comando de importación y los backfills que deben ejecutarse después.
- **Documentación:** `README.md` y `migrations/README.md` describen la configuración y la actualización de una base existente.

Verificación:

- **Conexión:** PDO conectó a `aiaingen_appusers` usando el `.env` local; el calendario y las consultas web siguieron funcionando sin errores. La petición directa a `/.env` devolvió **403**.
- **Consolidado:** se probó sobre una base recién instalada con las 15 migraciones registradas y sobre un respaldo previo con 13; en el primer caso dos ejecuciones consecutivas no dieron errores y conservaron las 15 filas, y en el segundo solo se aplicaron 014 y 015. Al quitar los registros de 001, 002, 003, 011 y 013 con columnas, índices y FK ya existentes, el script reaplicó solo lo faltante sin duplicar claves foráneas ni índices, y al eliminar la columna, el índice y la FK de 013 los recreó. En la base local `migration.php --status` muestra las 15 migraciones como aplicadas.
- **Sintaxis:** `php -l` sin errores en `config/Env.php` y `config/Database.php`.

#### Actualizador web de migraciones (2026-11-17)

Solicitud del usuario: actualizar las migraciones en un hosting sin SSH, solo desde el navegador, con un único punto de entrada.

Cambios aplicados:

- **Clase reutilizable:** `migrations/MigrationRunner.php` concentra el registro en `schema_migrations`, los checksums, la división de sentencias y los callbacks de salida. `migrations/migration.php` queda como envoltorio de consola.
- **Backfills:** los tres scripts de datos exponen funciones invocables (`aiaBackfill...`) y conservan su modo consola; el acceso web directo responde **403**.
- **`actualizar-bd.php`:** interfaz web protegida por `UPDATE_KEY`, sesión y CSRF. Muestra el estado, permite aplicar migraciones pendientes, ejecutar solo backfills o ambas cosas, y presenta el registro de la ejecución. No expone credenciales ni errores internos.
- **Documentación:** `README.md`, `migrations/README.md` y `.env.example` describen la configuración, los archivos a subir, los pasos y la eliminación del actualizador al terminar.

Verificación:

- **Consola:** `--status` y `--dry-run` siguen funcionando; el ejecutor ya no intenta procesar `MigrationRunner.php` como script de datos.
- **Web:** sobre una copia con 13 migraciones se detectaron 014 y 015 como pendientes; **Aplicar todo** las ejecutó y corrió los backfills (300 informes diarios y 4 aprobaciones). La segunda ejecución no repitió migraciones ni cambios de datos.
- **Seguridad:** clave incorrecta y CSRF inválido rechazados; acceso directo a `migration.php` y a los backfills respondió **403**.
- **Sintaxis:** `php -l` sin errores en el actualizador, la clase, el ejecutor y los backfills.

#### Reconciliación de migraciones aplicadas manualmente (2026-11-17)

Problema: la migración 003 falló con `errno: 121 "Duplicate key on write or update"` porque las claves foráneas ya existían por actualizaciones manuales, aunque `schema_migrations` no las registraba.

Cambios:

- **`MigrationRunner::runSqlFile()`:** ejecuta un archivo SQL completo sin registrar migraciones; se usa con `aia_actualizacion.sql`, que comprueba objetos antes de crearlos.
- **Divisor de sentencias:** `DELIMITER` se detecta aunque haya espacios o saltos de línea acumulados, de modo que el procedimiento del consolidado se ejecuta como un solo bloque desde PDO.
- **`actualizar-bd.php`:** botón **Verificar y completar 001–015**, que ejecuta el consolidado y luego reintenta las pendientes. Aviso contextual cuando el error es por FK, índice o columna duplicados.
- **Recuperación automática:** al fallar una migración por objeto duplicado, el actualizador ejecuta la verificación y el completado sin requerir otra acción del usuario.
- **`MigrationRunner::repairAlreadyApplied()`:** completa 003 y 013 sin procedimientos almacenados comprobando columnas, índice y claves foráneas reales; se usa cuando el consolidado no está o no puede ejecutarse.

Verificación:

- Base de prueba con 003 no registrada y FK existentes: quedó registrada sin duplicar claves foráneas.
- Base de prueba con 013 no registrada y sus columnas, índice y FK eliminados: la reconciliación los recreó y dejó 15/15 aplicadas.
- Base sin `aia_actualizacion.sql`: **Aplicar todo** falló en 003, se recuperó automáticamente, registró 003 sin duplicar FK, aplicó 014 y 015 y ejecutó los backfills.
- Consolidado inválido (simulando falta de permisos para rutinas): continuó con la verificación integrada y completó 003 y 013.
- Dos ejecuciones consecutivas del consolidado no cambiaron el estado ni duplicaron objetos.
- Una migración temporal que repetía una FK mostró el error y el aviso de reconciliación.
- La base real conserva sus 15 migraciones y las bases de prueba fueron eliminadas.

#### Notificaciones de informes y mensajes internos (2026-11-17)

Solicitud del usuario: avisar cuándo se envía un informe semanal, cuándo el revisor aprueba u observa y cuándo el autor subsana; mostrar las novedades en una campana con contador y en una sección propia del menú, con envío manual e historial, preparada para muchos usuarios.

Reglas de negocio:

- Solo los informes **semanales** avisan a revisión; los diarios se revisan dentro del semanal y no generan avisos.
- Los destinatarios de un semanal son el **Gerente General** y el **Residente de Obra** del mismo proyecto, y cualquiera de los dos puede revisarlo. Si el proyecto no tiene gerente asignado se usan los gerentes activos.
- El rol **Admin** queda fuera de los avisos automáticos de informes y solo recibe los mensajes dirigidos expresamente a él.
- El autor recibe los avisos de aprobación, observación y reapertura; los revisores reciben el aviso cuando el autor subsana.

Cambios aplicados:

- **Base de datos:** migración `015_create_notificacion_informe.sql` con la tabla `notificacion_informe` (destinatario, origen, informe, proyecto, tipo, categoría, asunto, mensaje, enlace, apertura en nueva pestaña, lectura y fecha), índices por destinatario/fecha y destinatario/leída, y claves foráneas a usuarios, informes y proyectos.
- **Modelo y controlador:** `NotificacionModel` crea avisos individuales o en lote, lista, cuenta, marca leídas, resuelve destinatarios por proyecto o grupo y consulta el historial con filtros. `NotificacionController` expone `listar`, `cargarMas`, `contar`, `marcarLeidas`, `abrir` y `procesarEnvio`, con permisos por rol.
- **Avisos automáticos:** el envío de un semanal notifica a sus revisores; la revisión, aprobación y reapertura avisan al autor; la subsanación avisa a los revisores. Las notificaciones nunca bloquean la operación principal.
- **Header:** la campana reemplaza al enlace **Ayuda**, muestra el contador de no leídas, las 10 notificaciones más recientes de los últimos 30 días, **Ver más** de 10 en 10, **Marcar todas** y **Ver todas**; los enlaces marcados para nueva pestaña se abren con `target="_blank"`.
- **Sección del menú:** tarjetas de últimas de 7 días, mis notificaciones, envío manual e historial. Las listas paginan de 20 en 20 y el historial de 30 en 30 con filtros por texto, tipo, proyecto y fechas.
- **Interfaz:** estilos del desplegable en `public/css/header.css`, estilos de las vistas en `public/css/styles.css` y comportamiento en `public/js/notificaciones.js`; entrada **Notificaciones** en el menú y rutas `/notificaciones`.
- **Tarjetas uniformes:** las tarjetas usan el banner `notificacion.jpg` con la estructura del resto de tarjetas (imagen arriba y `card-info` con título, descripción y detalle). El título se superpone centrado sobre el banner mediante `.notif-card-banner` y `.notif-card-banner-title`, con tamaño fluido y texto blanco con sombra.
- **Cache-busting:** `header.css?v=20261117` en las 55 vistas, `styles.css?v=20261117b` en las vistas de notificaciones y `notificaciones.js?v=20261117`.

Verificación:

- **Semanal automático:** un informe semanal de prueba generó 2 avisos `informe_enviado` para los usuarios 2 y 4, con rango de semana, proyecto, título y enlace al validador; un diario generó 0 avisos y un semanal de un proyecto sin asignaciones notificó a los gerentes activos. Los datos de prueba se eliminaron.
- **Envío manual:** el Admin envió un mensaje al grupo Administradores; el contador, el desplegable, **Marcar todas** y la apertura con redirección funcionaron, y la fila quedó con `leida = 1`.
- **Paginación:** con 25 notificaciones de prueba, **Ver más** cargó de 10 en 10 y las páginas **Últimas** y **Mis notificaciones** paginaron en 2 páginas; el historial mostró 25 registros, 24 al filtrar y el estado vacío sin coincidencias.
- **Permisos:** envío disponible para Admin, Gerente, Jefe de Proyectos, Residente de Obra y Administrador de Oficina; historial solo para Admin y Gerente. Las vistas respondieron 403 a un rol Practicante y cargaron sin errores para Gerencia.
- **Navegador y sintaxis:** las páginas del módulo cargaron sin errores PHP ni de consola; `php -l` no reportó errores en modelos, controladores, vistas, header, menú ni rutas. En escritorio (1280 px) se confirmaron la etiqueta **Notificaciones**, el badge y el desplegable de 390 px; en 980, 900, 640 y 375 px no hubo desbordamiento horizontal y las tarjetas mostraron el banner con el título centrado.

### Cambios aplicados — Paquete 7

- **Generación de informes sin asistencia:** cuando la fecha consultada no tiene asistencia ni informe, el editor diario muestra la tarjeta **“Sin informe para este día”** con el botón **Generar informe de este día**.
- **Navegación por días:** el editor diario incluye un bloque **Días de la semana** con los siete días de la semana consultada. Cada día se marca como **con informe**, **Crear informe** (hubo asistencia), **Generar** (sin asistencia, dentro del rango) o **Fuera de rango**; además hay un buscador de fecha y enlaces de semana anterior/siguiente. Así el usuario llega al día sin informe sin editar la URL.
- **Modal de generación:** solicita fecha, proyecto/obra y motivo o sustento. Valida en cliente y servidor las fechas futuras, el rango máximo de 30 días y el motivo mínimo de 10 caracteres.
- **Creación del informe:** se registra con `id_asistencia = NULL`, `origen_informe = 'Sin Asistencia'`, `generado_sin_asistencia = 1`, `motivo_generacion`, estado `Borrador` y el proyecto seleccionado; luego redirige al editor del día.
- **Duplicados:** se rechaza la generación si ya existe asistencia o un informe diario para la misma fecha y usuario.
- **Auditoría:** se guardan `id_usuario_generador` y `fecha_generacion`, y se registra el evento inicial en `informe_historial_estados` con el motivo. El editor muestra un banner con el origen, la fecha, quién generó y el motivo.
- **Permisos:** cada usuario genera su propio informe; un `Admin` puede indicar otro usuario mediante `id_usuario`.
- **Automatismo solo de lunes a viernes:** el login automático de asistencia para sede central y la creación automática del informe diario se ejecutan únicamente de lunes a viernes. Sábado y domingo no crean asistencia ni informe por sí solos.
- **Decisión en fin de semana:** si el colaborador labora un sábado o domingo, marca su asistencia manualmente y luego decide generar el informe desde la tarjeta **Asistencia registrada sin informe**. El informe se crea con su `id_asistencia` y origen `Normal`, sin exigir motivo.
- **Vistas por proyecto, usuario, origen y periodo:** el **Historial Maestro de Informes** incorpora filtros de proyecto y origen, incluye los informes diarios y muestra la columna **Origen** con el distintivo **Sin asistencia** y el generador.
- **Distintivos en listados:** **Mis Informes** y **Validar Informes** marcan los informes con origen **Sin asistencia**; las acciones de los diarios abren el visor diario en lugar de la impresión semanal.

### Verificación del Paquete 7

- `php -l` sin errores en el controlador, modelo, rutas y vistas modificadas.
- **Generación verificada:** para el 2026-11-14, sin asistencia ni informe, el modal generó el informe 464 y redirigió al editor con el mensaje de éxito y el banner de origen.
- **Auditoría verificada:** el informe 464 quedó con `id_asistencia = NULL`, origen `Sin Asistencia`, generador y fecha de generación, motivo registrado y evento inicial en `informe_historial_estados`.
- **Duplicado verificado:** un segundo envío para la misma fecha devolvió “Ya existe un informe diario para esa fecha.”.
- **Validaciones verificadas:** fecha futura (2026-12-01) y fecha fuera del rango de 30 días (2026-09-01) fueron rechazadas; el motivo menor a 10 caracteres también.
- **Filtros verificados:** el historial filtró por `tipo=Diario`, `proyecto=1` y `origen=Sin Asistencia` y mostró una fila con el distintivo y el generador; **Mis Informes** mostró el distintivo en la fecha generada.
- **Navegación por días verificada:** el bloque **Días de la semana** mostró los siete días con su estado (Borrador, Generar, etc.), marcó el día activo, permitió cambiar de semana y el buscador de fecha llevó al día seleccionado.
- **Fin de semana verificado:** con asistencia temporal el sábado 2026-11-07, el editor no creó el informe automáticamente y mostró la tarjeta **Asistencia registrada sin informe**; al confirmar, creó el informe con `id_asistencia` y origen `Normal`. El viernes 2026-11-06 con asistencia sí se creó automáticamente al abrir.
- **Login de fin de semana verificado:** la marcación automática de asistencia devolvió `false` en domingo sin crear asistencia ni informe.
- Los datos temporales de estas pruebas (asistencias y informes de los días 6 y 7 de noviembre) se eliminaron.
- **Dump verificado:** la importación de `aiaingen_appusers.sql` en una base temporal creó las columnas `id_usuario_generador` y `fecha_generacion`, el índice `idx_informes_origen_fecha`, la FK `fk_informes_generador` y la fila `013` de `schema_migrations`.

### Cambios aplicados — Paquete 8

- **Centro de Ayuda ampliado:** `views/ayudas/gestionAyudas.php` ahora incluye guías de inicio, asistencia, justificaciones, informe diario, informe semanal, días sin informe, historial, versiones, revisión y administración, además de preguntas frecuentes. Cada sección explica el procedimiento, las validaciones y los estados del módulo.
- **Contenido por rol:** el encabezado identifica el rol de la sesión. **Revisión y observaciones** se muestra solo a Admin, Gerente General, Jefe de Proyectos, Residente de Obra y Supervisor de Campo. **Usuarios y proyectos** se muestra solo a Admin, Gerente General y Administrador de Oficina. **Versiones** se mantiene para todos porque el redactor también guarda snapshots. Empleados y practicantes ven únicamente las guías de su trabajo diario y la FAQ.
- **Buscador de ayuda:** filtra por varios términos, sin distinguir mayúsculas ni tildes. Muestra el título del bloque, la sección y un fragmento; al seleccionar un resultado abre la sección y, si es una pregunta frecuente, despliega la respuesta.
- **Apertura directa:** las guías aceptan `?seccion=informe-diario` o un hash como `#faq`; la URL se actualiza con `history.replaceState` al cambiar de sección, sin recargar la página.
- **Ayuda contextual:** se agregó el enlace **? Ayuda** en `informeDiario.php`, `editarInformeDiarioDeLaSemana.php`, `informeSemanal.php`, `validarInforme.php` (listado y visor), `historialInformes.php`, `misInformes.php`, `versionesInforme.php`, `gestionAsistencias.php` y `marcarAsistencia.php`. Cada enlace abre la sección correspondiente del Centro de Ayuda.
- **Diseño responsive del Centro de Ayuda:** navegación lateral fija en escritorio; al apilarse usa tres columnas en tablet y dos en móvil. El buscador, el hero, las tarjetas informativas, los pasos y las preguntas frecuentes se adaptan a pantallas de 360 px o más.
- **Correcciones visuales:** las tablas de **Validación de Informes**, **Historial Maestro** y **Mis Informes** se envolvieron en `.tabla-responsive` para desplazarse horizontalmente dentro de su contenedor; la paginación usa `flex-wrap`; los estilos compartidos de `.help-context-link` y `.tabla-responsive` se agregaron a `public/css/styles.css`.
- **Editores en móvil:** los editores TinyMCE del informe diario, la edición especial y el informe semanal usan `toolbar_mode: 'sliding'`; los bloques y campos de actividad reciben `min-width: 0`; la carga de fotos usa `flex-wrap` y el campo de archivo se contrae, evitando que la barra de herramientas o el botón de webcam ensanchen la página.
- **Caché de estilos:** las vistas modificadas referencian `styles.css?v=20261115` para asegurar que el navegador cargue los estilos nuevos del enlace contextual y de las tablas.
- **Sin migraciones:** P8 no modifica el esquema ni los datos; se mantiene el dump de reinstalación de P7.

### Verificación del Paquete 8

- `php -l` sin errores en el Centro de Ayuda y en las diez vistas modificadas.
- **Visibilidad por rol simulada:** con rol Empleado no aparecen **Revisión y observaciones** ni **Usuarios y proyectos**; con Residente de Obra aparece Revisión pero no Administración; con Administrador de Oficina aparece Administración pero no Revisión. **Versiones** aparece en los tres casos.
- **Secciones verificadas:** las once secciones (`inicio`, `asistencia`, `justificaciones`, `informe-diario`, `informe-semanal`, `generacion`, `historial`, `versiones`, `revision`, `administracion`, `faq`) se abrieron con `?seccion=` y mostraron el título correcto, sin errores PHP y sin desbordes.
- **Búsqueda verificada:** “version inmutable” abrió la guía de Informe Semanal; “sabado domingo” devolvió cinco resultados y abrió la guía de Asistencia. El acordeón de la FAQ abre y cierra correctamente.
- **Ayuda contextual verificada:** desde Informe Diario, el enlace **? Ayuda** abrió el Centro de Ayuda con la sección `informe-diario` activa y la URL con `?uri=ayudas/gestionAyudas&seccion=informe-diario`.
- **Auditoría responsive:** se cargaron las diez vistas modificadas (incluido el editor diario, la edición especial de la semana y el editor semanal) en iframes de 360, 480, 768, 1024, 1366 y 1920 px. Todas quedaron con desborde horizontal `0`; las tablas anchas mostraron desplazamiento interno, la paginación se ajustó en móvil y las barras de TinyMCE no ensancharon la página.
- **Regresión de módulos:** login (sesión activa), asistencia, marcar asistencia, informe diario, informe semanal, validación, historial maestro, mis informes, versiones y Centro de Ayuda cargaron sin errores PHP ni mensajes de consola.
- **Datos:** no se crearon ni eliminaron informes, asistencias, versiones u observaciones durante P8; la base conserva 460 informes y 460 versiones.

### Acta de cierre — Paquete 8

- **Validación del usuario:** aprobada el 2026-11-15. Se revisaron el contenido de ayuda por rol, la búsqueda, los enlaces contextuales y el comportamiento responsive.
- **Estado:** P8 cerrado. El Centro de Ayuda y la auditoría visual quedan como línea base para los siguientes paquetes.
- **Sin cambios de base de datos:** se mantiene el esquema y el dump de P7.

### Base de datos

- Sin cambios en los paquetes 0, 1 y 2.
- En el paquete 3 no se ejecutaron migraciones: los índices únicos requeridos ya existían y no había duplicados.
- En el paquete 4 se ejecutaron las migraciones `001`–`010` y el backfill de versiones iniciales; el detalle consta en `migrations/README.md`.
- En el paquete 5 se aplicó la migración `011_add_campos_editor_secciones.sql`: flags de inclusión de secciones en `informe_textos`, bandera `descripcion_es_html` en `informe_detalles` y backfill de visibilidad. El dump de reinstalación incluye el esquema y la fila `011` de `schema_migrations`.
- En el paquete 6 se aplicó la migración `012_extend_observaciones_secciones.sql`, que amplía el enum `informe_observaciones.seccion` con `Titulo` y `Lecciones`. El dump de reinstalación incluye el enum actualizado y la fila `012` de `schema_migrations`.
- En el paquete 7 se aplicó la migración `013_add_auditoria_generacion.sql`, que agrega `id_usuario_generador` y `fecha_generacion` a `informes`, la FK `fk_informes_generador` y el índice `idx_informes_origen_fecha`. El dump de reinstalación incluye el esquema y la fila `013` de `schema_migrations`.
- En el paquete 8 no se ejecutaron migraciones: la auditoría visual y el Centro de Ayuda no requieren cambios de esquema ni de datos.
- En la revisión del paquete 5 se aplicó la migración `014_add_contenido_actualizado.sql`, que agrega `informes.contenido_actualizado_en`, y se ejecutó el backfill `backfill_contenido_diario.php` (300 informes diarios). El dump de reinstalación incluye el esquema y la fila `014` de `schema_migrations`.
- En la revisión del 2026-11-17 se aplicó `015_create_notificacion_informe.sql`, que crea la tabla `notificacion_informe` con sus índices y claves foráneas. El consolidado, el dump de instalación y `schema_migrations` incluyen el bloque y el checksum de la migración `015`.
- La auditoría estructurada de usuarios ya utiliza las tablas de historial creadas en P4 y la interfaz de revisión de P6.

#### Ajustes de informes diarios, calendario y editor de enlaces (2026-11-18)

Solicitud del usuario: preseleccionar el proyecto del usuario en los informes diarios y permitir buscar otro; limitar la navegación del informe diario a 5 semanas; diferenciar por color los estados del calendario y agregar uno para los informes que requieren subsanación; y pedir URL y texto al insertar enlaces, abriéndolos en una ventana nueva y sin el campo **Título**.

Cambios aplicados:

- **Proyecto por defecto:** el modal de generación sin asistencia ordena los proyectos asignados por fecha y preselecciona el proyecto actual del usuario (`AsistenciaModel::obtenerProyectoActual`). Si no hay coincidencia usa el primero de la lista.
- **Búsqueda de proyecto:** campo de búsqueda que filtra por nombre sin distinguir mayúsculas ni tildes. Si no hay coincidencias se conserva el proyecto preseleccionado y se muestra un aviso.
- **Navegación de 5 semanas:** **Semana anterior** se oculta al llegar al límite y aparece un aviso con enlace al calendario. El buscador de días usa la misma fecha mínima; las URLs directas del calendario siguen abriendo fechas antiguas.
- **Calendario:** se separaron los colores de **Aprobado**, **Requiere subsanación**, **Observado**, **En revisión**, **Enviado**, **Borrador**, **Sin informe**, **Sin actividad** y **Aún no aplica**. Se actualizaron el resumen, la leyenda, las semanas y el texto de acción (**Subsanar**).
- **Editor de enlaces:** `public/js/editor-enlaces.js` registra un botón propio en los editores diario y semanal. El diálogo pide **URL de la página** y **Texto a mostrar**, antepone `https://` cuando falta el esquema e inserta `target="_blank"` con `rel="noopener noreferrer"`. No se muestra el campo **Título**.

Verificación:

- `php -l` sin errores en `informeDiario.php`, `_editorInformeDiario.php`, `informeSemanal.php` y `calendarioInformes.php`; `node --check` sin errores en `editor-enlaces.js`.
- **Proyecto por defecto:** la sesión de prueba abrió el modal del 2026-11-16 con **Sede Administrativa Principal** seleccionada; el buscador filtró por nombre y mostró el aviso cuando no hubo coincidencias.
- **Navegación:** la semana actual mostró **Semana anterior**; la semana del 2026-10-05 quedó en el límite con el aviso y el enlace al calendario.
- **Calendario:** noviembre de 2026 se renderizó sin errores PHP y los borradores usaron su color propio; la leyenda y el resumen incluyeron **Requiere subsanación** y **Observado**.
- **Editor:** el botón **Insertar o editar enlace** abrió un diálogo con solo URL y texto; al insertar `ejemplo.com/pagina` con el texto **Texto de prueba** generó `<a href="https://ejemplo.com/pagina" target="_blank" rel="noopener noreferrer">Texto de prueba</a>` y no se registraron errores de consola.
