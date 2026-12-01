PLAN MAESTRO: NUEVA VISTA DEL SISTEMA
1. Objetivo general
Establecer que todas las nuevas modificaciones, mejoras y funcionalidades se desarrollen exclusivamente sobre la nueva vista del sistema.

La nueva interfaz deberá ofrecer una experiencia moderna, intuitiva, consistente, fluida y profesional, tomando como referencia principal la filosofía de diseño e ingeniería de interfaces de Emil Kowalski.

2. Nueva vista como única base de desarrollo
Todas las actualizaciones deberán implementarse sobre la nueva interfaz, dejando por completo el uso de imagenes.
No realizar modificaciones ni agregar funcionalidades en la vista anterior.
Conservar la vista anterior únicamente como referencia histórica y funcional.
Reutilizar código, consultas, servicios, controladores y lógica de negocio cuando sean compatibles.
Mantener consistencia visual y arquitectónica en todos los módulos.
3. Referencia principal: Emil Kowalski
Aplicar los principios de Design Engineering de Emil Kowalski para elevar la calidad visual y funcional de la nueva interfaz.

3.1. Diseño visual y minimalismo
Interfaces limpias, modernas y bien organizadas.
Jerarquía visual clara entre títulos, subtítulos, contenidos y acciones.
Uso equilibrado de espacios, márgenes y alineaciones.
Evitar elementos decorativos innecesarios.
Utilizar colores, tipografías, bordes y sombras de manera consistente.
Priorizar la legibilidad y facilidad de uso.
3.2. Microinteracciones
Botones con respuestas visuales al pasar el cursor y al hacer clic.
Estados visuales claros para elementos seleccionados.
Transiciones suaves en menús, pestañas, desplegables y ventanas.
Retroalimentación inmediata ante las acciones del usuario.
Indicadores de carga, éxito, advertencia y error.
Notificaciones modernas y discretas.
3.3. Animaciones y movimiento
Incorporar animaciones únicamente cuando aporten utilidad.
Utilizar transiciones naturales y rápidas.
Evitar movimientos exagerados o innecesarios.
Aplicar curvas de aceleración y desaceleración bien cuidadas.
Mantener las interacciones rápidas, generalmente entre 100 y 300 ms.
Respetar la preferencia de movimiento reducido del sistema operativo.
Evitar animaciones que retrasen acciones frecuentes.
3.4. Calidad de los componentes
Diseñar componentes reutilizables.
Mantener consistencia entre botones, formularios, tarjetas, tablas y ventanas.
Cuidar estados hover, focus, active, disabled y loading.
Evitar cambios bruscos de dimensiones y desplazamientos inesperados.
Garantizar que cada componente responda correctamente a las interacciones.
3.5. Experiencia de formularios
Formularios claros y fáciles de completar.
Validaciones visuales en los campos.
Mensajes de error comprensibles.
Indicadores de campos obligatorios.
Confirmaciones de guardado y actualización.
Evitar recargar innecesariamente toda la pantalla.
3.6. Rendimiento percibido
Priorizar respuestas inmediatas a las interacciones.
Incorporar skeletons o indicadores de carga cuando corresponda.
Evitar animaciones pesadas.
Prevenir saltos visuales durante la carga.
Mantener una navegación fluida incluso con grandes volúmenes de información.
4. Implementación de navegación Breadcrumb
Incorporar una barra de navegación Breadcrumb en la parte superior de todas las pantallas de la nueva vista.

Comportamiento
Mostrar la ruta jerárquica del módulo y la pantalla actual.
Cada nivel anterior debe ser clicable.
La última opción representa la ubicación actual y no debe ser clicable.
Actualizar automáticamente la ruta al ingresar a formularios, consultas, modificaciones, registros y detalles.
Mantener la misma ubicación y presentación en todos los módulos.
Conservar la ruta de procedencia al navegar entre un listado o sección y sus pantallas hijas; el Breadcrumb debe incluir el nivel intermedio correspondiente (por ejemplo: Empresa / Cargos / Crear cargo), en lugar de regresar siempre al inicio del módulo.
Los enlaces de regreso y cancelación deben volver a la pantalla desde la que se abrió el formulario. Si se accede directamente, usar un destino padre predeterminado y coherente con la tarea; cuando no exista una sección de origen, regresar al inicio del módulo.
La ruta de procedencia debe validarse contra pantallas internas permitidas del mismo módulo; nunca aceptar destinos externos ni perder el destino al enviar formularios.
Ejemplos
Gestión de usuarios / Alta de usuario.
Gestión de usuarios / Modificación.
Gestión de usuarios / Listado.
Gestión de usuarios / Detalle de usuario.
Gestión de roles / Alta de rol.
Gestión de roles / Modificación.
El Breadcrumb debe tener una apariencia discreta, elegante y consistente con la nueva interfaz.

5. Sistema visual unificado
Definir un lenguaje visual común para toda la aplicación:

Paleta de colores y tokens semánticos.
Tipografías y escalas de tamaños.
Espaciados y dimensiones estandarizados.
Bordes, radios y sombras consistentes.
Iconografía uniforme.
Componentes reutilizables.
Estados de interacción compartidos.
Evitar implementar estilos aislados para cada módulo.

5.1. Módulo de informes
Unificar la gestión, revisión, historial, trazabilidad, informes generados y consultas propias bajo los componentes de la nueva vista.
Usar iconografía vectorial y eliminar imágenes decorativas de las tarjetas de navegación.
En consultas de gestión, filtrar en cascada por proyecto y luego por los usuarios con informes de ese proyecto; al elegir un usuario, mostrar únicamente sus informes.
Aplicar los alcances de proyecto definidos por rol tanto en la interfaz como en el servidor; rechazar proyectos o usuarios fuera del alcance autorizado.
Paginar los listados y mostrar el rango de resultados de la página actual (por ejemplo, 21–40 de 137), conservando los filtros al cambiar de página o volver del detalle.
Mantener visibles el estado, el autor, el proyecto, la versión y los enlaces a observaciones e historial cuando correspondan.
Permitir asignar varios proyectos a una persona y mantener diarios, semanales y calendarios separados por el proyecto seleccionado; no sustituir asignaciones existentes al agregar otra.
Generar informes solo dentro de la vigencia del proyecto. Los diarios automáticos se crean únicamente para días laborables con asistencia; los semanales requieren al menos un diario del mismo proyecto en esa semana. No generar informes de proyectos finalizados antes de la semana seleccionada.
Bloquear edición y guardado de informes con más de 30 días. El revisor puede archivar un informe vencido incompleto o sin corrección, conservando el informe, sus versiones y el registro de motivo, autor y fecha del archivo.
Evitar más de un informe semanal por usuario, proyecto y semana; antes de crear la restricción, comprobar duplicados existentes.

6. Adaptabilidad y accesibilidad
Diseño adaptable a computadoras, tablets y móviles.
Navegación compatible con teclado.
Indicadores visibles de enfoque.
Contraste adecuado.
Áreas táctiles cómodas.
Respeto por las preferencias de accesibilidad.
7. Validación de cada actualización
Antes de finalizar cada desarrollo:

Verificar que se haya trabajado exclusivamente sobre la nueva vista.
Revisar la consistencia visual.
Validar las microinteracciones y animaciones.
Comprobar los estados de los componentes.
Verificar la navegación Breadcrumb.
Probar formularios, tablas, botones y ventanas.
Revisar el comportamiento responsive.
Comprobar rendimiento y ausencia de errores.
8. Regla obligatoria
TODA ACTUALIZACIÓN FUTURA SE REALIZARÁ EXCLUSIVAMENTE SOBRE LA NUEVA VISTA.

No se deberá continuar desarrollando ni modificando la vista anterior.

Emil Kowalski será la referencia principal para los criterios de calidad visual, diseño de interacción, microanimaciones y pulido de componentes. Sus principios deberán aplicarse con criterio, sin copiar literalmente un diseño específico ni sacrificar la identidad visual del sistema.

9. Resultado esperado
Construir una nueva interfaz profesional, moderna y coherente, donde cada interacción se sienta natural, cada componente tenga un comportamiento cuidado y el usuario pueda navegar por todo el sistema de forma intuitiva.

La prioridad no será solamente que el sistema funcione, sino que se sienta bien construido, rápido, preciso y agradable de utilizar.