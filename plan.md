PLAN MAESTRO: NUEVA VISTA DEL SISTEMA
1. Objetivo general
Establecer que todas las nuevas modificaciones, mejoras y funcionalidades se desarrollen exclusivamente sobre la nueva vista del sistema.

La nueva interfaz deberá ofrecer una experiencia moderna, intuitiva, consistente, fluida y profesional, tomando como referencia principal la filosofía de diseño e ingeniería de interfaces de Emil Kowalski.

2. Nueva vista como única base de desarrollo
Todas las actualizaciones deberán implementarse sobre la nueva interfaz, dejando por completo el uso de imagenes.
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

Emil Kowalski será la referencia principal para los criterios de calidad visual, diseño de interacción, microanimaciones y pulido de componentes. Sus principios deberán aplicarse con criterio, sin copiar literalmente un diseño específico ni sacrificar la identidad visual del sistema.

9. Gestión integral de Sede Central y consistencia del perfil
Completar Sede Central con accesos a la administración del equipo y responsables, trazabilidad y configuración, además de informes semanales y asistencias.
Excluir el usuario Admin de recuperación de las listas y métricas de personal de Sede Central.
Organizar al personal por roles, mostrar Gerencia General primero y destacarla como principal.
Hacer que las tarjetas del perfil se estiren a la altura de la tarjeta más alta en cada fila.
Asegurar que la trazabilidad de Sede Central excluya al Admin de recuperación, destaque Gerencia General y vuelva a la gestión de la sede.
