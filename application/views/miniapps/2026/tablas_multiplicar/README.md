# Tablas de multiplicar · Reto de 60 segundos

Miniapp para practicar las 100 multiplicaciones de **1 × 1 a 10 × 10**.
Ruta: `/quices/miniapps/tablas_multiplicar/`, bajo el directorio de instalación.
En local: `http://localhost/editores/quices/miniapps/tablas_multiplicar/`.

## Archivos e integración

| Archivo | Responsabilidad |
| --- | --- |
| `tablas_multiplicar_v.php` | Plano SVG, estado del juego, respuesta lateral, teclado y resultado. |
| `tablas_multiplicar_vue_v.php` | Práctica local, comunicación con la API, reloj, recuperación y limpieza de eventos. |
| `tablas_multiplicar_style_v.php` | Estilos propios, adaptación a pantallas pequeñas y movimiento reducido. |
| `../sonidos_v.php` | Componente compartido `MiniappAudio`, cargado por la plantilla. |
| `application/controllers/api/Miniapps.php` | API autenticada: saldo, inicio, respuesta y estado de la partida. |
| `application/models/Miniapp_model.php` | Gestión compartida de partidas y reglas específicas de Tablas y Multiplicar. |
| `application/models/Usuario_punto_model.php` | Reservas, confirmación única de recompensas y consulta del saldo. |
| `application/models/App_model.php` | Consulta del saldo activo y actualización de los puntos de sesión. |

Las rutas que empiezan por `application/` son relativas a la raíz del proyecto.

`Quices::miniapps()` registra `tablas_multiplicar` en la lista de vistas permitidas.
Se utiliza la misma plantilla y Vue 3 que en `multiplicar`, sin dependencias adicionales.
Los cambios de esta miniapp no requieren modificar la miniapp de referencia.

Las nuevas partidas duran **60 segundos**, tanto en el navegador como en el servidor.
Las partidas ya iniciadas conservan su hora de cierre original al reanudarse.

## Funcionamiento

1. La pantalla inicial muestra las reglas y un ejemplo **3 × 8**, como en la imagen de referencia.
   El reloj espera hasta pulsar **Comenzar**.
2. Al comenzar se sortea una operación. Ambos factores son enteros del 1 al 10.
   Con sesión, la primera operación se elige entre las 100 combinaciones; dentro de la partida se
   excluye la operación inmediatamente anterior y las otras 99 son equiprobables.
   En práctica local también se excluye el ejemplo o la última operación al comenzar otra partida.
3. El primer factor determina las columnas y el segundo las filas del rectángulo coral.
   El rectángulo parte del origen inferior izquierdo. El plano conserva siempre sus **100 celdas**,
   los límites 0 y 10, y las etiquetas de los factores; no imprime el producto antes de responder.
   Los factores se leen en los ejes del plano, con cifras coral de mayor tamaño y grosor.
   El panel de respuesta no presenta la operación escrita; el texto bajo el plano tampoco repite
   las cantidades de columnas y filas. La descripción accesible del SVG conserva ambos factores.
4. El estudiante escribe hasta tres cifras y pulsa **Enter** o **Comprobar**. También puede usar
   el teclado numérico de la pantalla, borrar una cifra o limpiar la respuesta.
5. Cada respuesta correcta suma **1 punto** y cambia inmediatamente de multiplicación.
   Un error conserva la operación, selecciona la respuesta para corregirla y no resta puntos.
6. Al cumplirse **60 segundos** se detiene el reloj, desaparecen los controles de respuesta y se
   muestra el puntaje con un mensaje. Con sesión se confirma el guardado antes de habilitar
   **Volver a jugar**. Una nueva partida reinicia únicamente los puntos de esa partida.

## Tiempo y puntaje

El reloj compara `Date.now()` con una hora de cierre fija. El intervalo de 100 ms refresca la pantalla;
no determina la duración descontando llamadas. Las acciones de respuesta y los cambios de visibilidad
también comprueban el cierre. Una respuesta recibida a los 60 segundos o después no suma puntos,
aunque el navegador haya retrasado el intervalo al dejar la pestaña en segundo plano.
Cambiar de pestaña no pausa la partida. Al abandonar la página se cierra la ronda en la interfaz
y se intenta confirmar el estado en el servidor. El plazo oficial permanece fijo: una recarga con
sesión puede recuperar el tiempo restante o confirmar el resultado si ya venció.
Sin sesión, abandonar la página termina la práctica y una recarga vuelve a la pantalla inicial.
Al desmontarse se eliminan temporizador y eventos.

## Guardado y acumulación de puntos

Con sesión iniciada, `api/Miniapps::tablas_multiplicar` delega en `Miniapp_model::procesar_tablas()`:
el servidor sortea los ejercicios, fija el cierre de 60 segundos y valida cada respuesta.
El navegador no envía puntos ni identidad. Cada acierto confirmado suma un punto; las respuestas
duplicadas se deduplican por número de pregunta. Durante la validación se bloquea el envío.
La latencia de red consume tiempo de la ronda; el límite lo aplica el servidor al recibir la respuesta.

Al cerrar se actualiza una reserva propia en `usuario_punto`, tipo `miniapp_tablas_multiplicar`,
sin crear tablas. El UPDATE condicionado por `intentos = 0` registra cada partida una sola vez,
incluidas las de cero puntos. Se conserva el estado activo de la fila. `puntos_posibles` es NULL,
pues no existe un máximo fijo de preguntas. El saldo total procede de `App_model::actualizar_puntos_sesion`.
No se suman puntos de cuenta anticipadamente en el navegador.

El encabezado conserva el **tiempo restante** y **Total**, el saldo activo del estudiante en toda
la plataforma. Los puntos de la partida se muestran únicamente en la barra de la columna derecha.
Al abrir se consulta el total; durante la partida solo crece el puntaje de la ronda.
Al confirmar el guardado se vuelve a consultar el total y se muestra **Puntos guardados**.
Cada nueva partida utiliza otra reserva, por lo que sus puntos se acumulan a los de las anteriores.
Las filas desactivadas no se reactivan y no aportan al saldo activo.

Durante la partida, la columna derecha muestra una barra horizontal dorada con el contador
**Esta partida** y una estrella por punto ganado. Parte vacía y cada acierto añade una estrella;
los errores no añaden ni eliminan estrellas. Usa `points`, confirmado por el servidor con sesión
iniciada, y anuncia los cambios mediante una región de estado accesible. No crea otro contador
ni registra recompensas.
Cuando las estrellas exceden el ancho, la barra permite desplazamiento horizontal y muestra
automáticamente la última ganada; el total numérico permanece visible. Al comenzar otra partida
se reinicia junto con el puntaje. Se respeta la preferencia de movimiento reducido.

Se comprobó en navegador el paso **0 → 1 → 2 puntos**, mostrando exactamente dos estrellas.
La barra y Comprobar permanecieron visibles en **1024 × 480** y en el espacio de teclado simulado
de **360 × 300** con input enfocado.

### API y prevención de duplicados

Todas las acciones requieren POST y usuario autenticado. La identidad procede de la sesión.
La ruta base es `api/miniapps/tablas_multiplicar/`:

| Acción | Función |
| --- | --- |
| `saldo` | Consulta el saldo actual sin crear una partida. |
| `iniciar` | Crea o recupera la partida con la misma `clave`; devuelve ID, ejercicio, puntos y tiempo restante. |
| `responder` | Valida `ciclo_id`, `numero` y `respuesta` contra los datos oficiales de sesión. |
| `estado` | Consulta el avance y, cuando vence el plazo, guarda o confirma la recompensa existente. |

La clave de inicio evita crear dos reservas al repetir una petición cuya respuesta se perdió.
El número de pregunta impide volver a puntuar un acierto ya procesado. El guardado final usa
`UPDATE ... WHERE ... intentos = 0`: el primer guardado establece los puntos y `intentos = 1`;
los siguientes conservan ese registro. No se incrementa el saldo sumando otra vez el resultado enviado.

Si el fallo ocurre antes de escribir, el reintento completa la reserva pendiente. Si ocurre después
de escribir y antes de confirmar la respuesta, el reintento reconoce el mismo puntaje guardado.
Las partidas de cero puntos también se cierran con un único intento registrado.

### Recargas y recuperación

La clave de inicio se conserva en `localStorage`, bajo `tablas.partida.<APP_UID>`; la sesión del servidor conserva
los ejercicios, el cierre y los puntos. Una recarga reanuda la misma partida o confirma su cierre,
sin reiniciar el reloj ni crear una recompensa duplicada. Si falla el guardado se ofrece
**Reintentar puntos**; no se habilita otra partida hasta confirmar la anterior. Con almacenamiento
local bloqueado, la recuperación sigue disponible mientras permanezca abierta la página.
Sin sesión se permite practicar con puntaje local, mostrando que es necesario iniciar sesión para acumularlo.

Tras confirmar el guardado se elimina la clave local. Recargar después muestra el saldo actual y
la pantalla inicial, sin conceder de nuevo los puntos de la partida terminada.
La clave local no sustituye la sesión: si esta caduca o pierde la partida, la clave por sí sola no
permite reconstruir los aciertos ni canjear una recompensa. Se conservan las partidas pendientes y
las últimas 30 confirmadas en la sesión del servidor. Las solicitudes tienen un límite de 15 segundos.

## Organización compartida del servidor

`Miniapp_model` centraliza el registro cerrado de miniapps, lectura y escritura de partidas,
validación del propietario y la reserva existente, deduplicación por clave y conservación de
pendientes. Las reglas de ejercicios, respuestas y cierre siguen en métodos específicos de cada
actividad. Los métodos anteriores `iniciar()`, `ciclo()` y `completar()` conservan su contrato para
Multiplicar; Tablas usa `procesar_tablas()` desde la misma ruta API de antes.

El SQL de partidas reside exclusivamente en `Usuario_punto_model::reservar_partida_miniapp()` y
`completar_partida_miniapp()`. El tipo y máximo proceden del servidor: Multiplicar usa 7 y Tablas
NULL. La reserva no concede puntos; el cierre compara propietario, tipo, ID, máximo y estado
pendiente en el UPDATE. El reintento verifica monto y máximo del registro ya confirmado.
Los métodos anteriores `reservar_ciclo_multiplicar()` y `completar_ciclo_multiplicar()` delegan
en estos métodos compartidos para conservar compatibilidad.

Se conservan exactamente las claves `miniapp_multiplicar_ciclos` y `tablas_multiplicar_partidas`,
los campos de propietario originales (`usuario_id` y `usuario`), tipos de recurso, IDs y claves
locales. La refactorización no reinicia el plazo ni cambia el contenido de partidas antiguas.
No requiere migraciones de base de datos ni borrar sesiones. Las partidas pendientes se retienen
junto con las últimas 30 confirmadas; las antiguas sin indicador de confirmación se retienen
hasta poder confirmar su estado. Tablas utiliza directamente el modelo común, sin un modelo propio.
Una pendiente antigua que se confirma pasa al final de la lista de confirmadas; así no se elimina
inmediatamente al superar 30 partidas y su cierre puede reintentarse sin duplicar puntos.

Para otra miniapp, registrar su configuración en `Miniapp_model`, añadir sus reglas y conectar
su acción API; se reutilizan los helpers de sesión y los métodos de puntos, sin copiar el SQL
ni crear obligatoriamente otro modelo. El registro de miniapps no se construye desde rutas o
nombres de clase proporcionados por el navegador.

## Accesibilidad y sonido

### Pista por casilla

Pasar el cursor sobre una casilla muestra el producto de su columna por su fila, contando desde
1 en la esquina inferior izquierda. Por ejemplo, **columna 8, fila 4 → 32**. La casilla recibe
un borde morado y dos guías punteadas llegan a los ejes, con las coordenadas destacadas.
El rectángulo coral sigue representando la pregunta original. La etiqueta del producto se amplía
cuando el plano es pequeño para mantener la lectura de resultados de hasta tres cifras.

Con ratón, la pista sigue el cursor y se cierra al salir del plano. Con toque o lápiz se muestra
al presionar una casilla, permanece al levantar el dedo y se cierra al tocar fuera. No se captura
el arrastre táctil para permitir el desplazamiento normal; `pointercancel` cancela la pista.
El plano tiene un único punto de tabulación: flechas para explorar, Inicio para 1 × 1, Fin para
10 × 10, Enter/espacio para consultar y Escape para cerrar. Se anuncia el producto a lectores
de pantalla. La capa gráfica no intercepta eventos, evitando parpadeos al pasar sobre el número.

La pista funciona antes de comenzar y durante la partida. Se limpia al acertar y cambiar de
pregunta, al comenzar otra partida y al terminar el tiempo; al finalizar no se abre de nuevo.
No rellena la respuesta, no envía peticiones y no modifica puntos, saldo, plazo ni tiempo restante.
El reloj continúa normalmente mientras se consulta; también se puede consultar el producto del
ejercicio actual. Las coordenadas del puntero se convierten al espacio del SVG para respetar
el escalado responsive. Los eventos externos se retiran al desmontar la app.

### Controles y presentación

La interfaz incluye etiquetas para el input y el plano, foco al empezar/responder/terminar,
avisos de acierto/error, anuncios de tiempo a los 10 y 5 segundos, teclado y movimiento reducido.
En pantallas pequeñas el plano y el panel de respuesta se apilan en una vista compacta.
Durante la partida se ocultan la introducción y los textos secundarios; la cuadrícula ajusta
su tamaño a la altura de pantalla. El input y **Comprobar** comparten una fila y el teclado
de la app se distribuye en dos filas, con botones de al menos 44 px de alto.
El teclado del teléfono no se abre automáticamente al empezar ni al usar los botones numéricos:
se puede abrir tocando el input. Así el estudiante puede responder con el teclado de la app
manteniendo el plano visible. En móviles de poca altura se oculta el encabezado durante el juego;
en horizontal, cuando hay ancho suficiente, el plano y la respuesta se colocan lado a lado.
`MiniappAudio` respeta la preferencia compartida de silencio y solo se prepara tras una interacción.
No se reproducen sonidos al cargar. Un fallo de audio no bloquea la práctica.

## Verificación

Desde la raíz del proyecto:

```powershell
node --test tests/miniapps/tablas-multiplicar.test.cjs
php tests/miniapps/tablas-multiplicar-points.test.php
php tests/miniapps/multiplicar-points.test.php --memory
php -l application/controllers/Quices.php
php -l application/controllers/api/Miniapps.php
php -l application/models/Miniapp_model.php
php -l application/models/Usuario_punto_model.php
php -l application/views/miniapps/2026/tablas_multiplicar/tablas_multiplicar_v.php
php -l application/views/miniapps/2026/tablas_multiplicar/tablas_multiplicar_vue_v.php
php -l application/views/miniapps/2026/tablas_multiplicar/tablas_multiplicar_style_v.php
```

### Pruebas automatizadas realizadas

- **Node: 13 pruebas aprobadas**, usando el módulo nativo, sin paquetes adicionales. Cubren las
  100 operaciones, área sombreada, sorteo, errores, entradas inválidas, teclado, duplicados,
  límite exacto de 60 segundos, intervalos retrasados, cierre, reinicio y limpieza. El caso con
  sesión comprueba ejercicios del servidor, saldo confirmado, fallo de red, recuperación con el
  mismo ID y eliminación de la clave local después del guardado.
  Las tres pruebas de pista cubren las 100 coordenadas con SVG escalado, 8 × 4 = 32,
  permanencia del toque y cierre fuera del plano, salida del cursor, navegación con teclado y
  límites, limpieza al acertar/reiniciar/terminar, y ausencia de cambios en respuesta, puntos y reloj.
- **PHP de tablas: aprobado con almacenamiento simulado.** Comprueba reserva, deduplicación del
  inicio, identidad, errores, aciertos repetidos, respuestas tardías y partidas de cero puntos.
  Sobre un saldo de prueba de 1 punto ejecuta cinco partidas de **2, 3, 0, 4 y 1 puntos**:
  los totales son **3 → 6 → 6 → 10 → 11**. Por cada partida repite cinco veces la consulta de
  estado y la recuperación por clave, conservando el total exacto e `intentos = 1`.
  También simula un fallo antes de escribir y una conexión perdida después de escribir:
  ambos reintentos terminan con una sola recompensa.
- **API compartida: 78 comprobaciones aprobadas** con `php tests/miniapps/multiplicar-points.test.php --memory`. Incluye las dos rutas, partidas anteriores a la refactorización, plazos conservados y recuperación de confirmaciones perdidas.
- **API y SQL real: 49 comprobaciones aprobadas** ejecutando el mismo archivo sin `--memory`,
  sobre una tabla temporal de MySQL local. No se modificaron puntos permanentes. Las diferencias
  de conteo se deben a comprobaciones adicionales del doble de almacenamiento en memoria.
- **Sintaxis PHP:** sin errores en el controlador, la API, `Miniapp_model`,
  `Usuario_punto_model` y las vistas comprobadas. Tablas no requiere un modelo propio.

La prueba PHP específica de Tablas simula la base de datos; la suite de API compartida también
se ejecutó con SQL real. No se probó concurrencia de conexiones ni fallos de red reales. Los fallos antes y después del guardado se inyectan en el doble de prueba.

### Pruebas realizadas en navegador local

Los registros históricos de partidas y revisiones visuales de esta sección se obtuvieron con
la duración anterior de 30 segundos. El cambio a 60 segundos se comprueba en las pruebas
automatizadas: duración inicial del servidor y aceptación/rechazo en el nuevo límite.

Se comprobó la cuadrícula de 100 celdas, el ejemplo 3 × 8 con 24 celdas sombreadas, el error sin
descuento, el acierto con cambio de pregunta, el cierre automático, el resultado y el reinicio.
La consola no mostró errores ni advertencias en las revisiones realizadas.

Se comprobó visualmente el hover **8 × 4 = 32**, con número, casilla y ambas guías; también
**10 × 10 = 100** mediante Fin, su legibilidad en 360 × 640 y el cierre con Escape.
El comportamiento de eventos táctiles está cubierto por pruebas simuladas; no se ha probado en
un teléfono físico.

Con una sesión iniciada se verificó primero una partida de 1 punto: **21 → 22**, conservando el
saldo al recargar. En la comprobación posterior de partidas consecutivas se observó:

| Acción | Puntos de la partida | Total de cuenta |
| --- | --- | --- |
| Saldo inicial de esa comprobación | — | 31 |
| Primera partida completada | 1 | 32 |
| Segunda partida completada desde «Volver a jugar» | 2 | 34 |
| Recarga después de guardar | 0, pantalla inicial | 34 |

Durante la primera partida se recargó después del acierto: se recuperaron **1 punto**, la siguiente
pregunta y el tiempo restante, sin reiniciar el plazo de la partida. Las partidas verificadas en navegador
usaron el guardado real de la instalación local. Los reintentos con fallos de guardado se verificaron
mediante las pruebas automatizadas descritas arriba.

### Verificación tras retirar el modelo de Tablas

Ambas rutas se probaron en el navegador local con `Miniapp_model`. En Tablas se respondió
correctamente una pregunta y se recargó durante la partida. Se recuperaron el punto, la
pregunta siguiente y el tiempo restante. Al terminar, el saldo pasó de **163 a 164**;
otra recarga mostró **164**, sin una segunda suma.

En Multiplicar se recargó durante un reto y se recuperaron el mismo ejercicio y paso.
Una segunda recarga conservó los **3 de 7 puntos** del ciclo tras completar dos retos.
Esta revisión en navegador llegó al tercer reto. Las pruebas automatizadas de la API
compartida cubren el cierre y los reintentos de ambas actividades, incluidos los registros
pendientes anteriores a la refactorización. Los fallos de escritura y de respuesta se
simulan en las pruebas de Tablas; no se forzó una pérdida de conexión en el navegador.

### Revisión de la interfaz móvil

Se verificó la vista de juego en tamaños de navegador **360 × 640**, **320 × 568** y
**667 × 375** (horizontal). En los tres, la cuadrícula, el input, Comprobar y el teclado de la app
quedaron dentro de la pantalla, sin desplazamiento horizontal ni vertical durante la partida.
En 360 × 640, antes del ajuste el input estaba a unos 981 px del inicio; después quedó a unos
425 px y el teclado terminó antes de los 595 px. Se introdujo **42** usando los botones para
**7 × 6**, se confirmó el acierto y se comprobó que el plano seguía visible al cambiar de pregunta.
También se revisó la distribución de escritorio al restaurar el tamaño habitual, sin errores de consola.
Estas comprobaciones usan tamaños móviles en el navegador; no constituyen pruebas en dispositivos
físicos ni de la interacción con todos los teclados nativos de Android/iOS.

### Espacio de trabajo en PC y laptop

Desde 768 px de ancho, el encabezado y el marcador usan menos altura. Se retiran los títulos
promocionales redundantes y se coloca la instrucción breve debajo del área de juego.
El plano ajusta su tamaño a la altura disponible sin recortar sus celdas; la respuesta y
Comprobar comparten una fila y el teclado se distribuye en dos filas de seis botones.
También se compacta el resultado final y se reduce el espacio reservado al logo inferior.

Se verificó el área interactiva en **1024 × 600**, **1280 × 600**, **1366 × 650** y
**1536 × 864** de viewport. Durante la partida, el plano, el input, Comprobar y todo el teclado
quedaron visibles sin desplazamiento vertical; la altura de página coincidió con la del viewport.
En 1024 × 600 el teclado terminó aproximadamente en y=455 y el plano en y=480.
También se revisó nuevamente la vista móvil con input enfocado en 360 × 640.
Los tamaños son del área útil del navegador: las barras de una laptop pueden reducir esa área.

Para revisar la distribución equivalente al zoom del **125 %**, se dividieron las dimensiones
del área útil entre 1,25: **1366 × 650 → 1093 × 520**, **1280 × 600 → 1024 × 480** y
**1024 × 600 → 819 × 480**. Durante una partida se midieron los límites de la cuadrícula,
el input y Comprobar: los tres quedaron dentro del viewport, sin recortes ni desbordamiento
horizontal. El texto inferior puede requerir un pequeño desplazamiento en estas alturas.
No fue necesario modificar los estilos. Esta revisión simula el espacio CSS disponible al
125 %; no cambia el zoom real del navegador ni comprueba su rasterización a esa escala.

### Input enfocado y teclado nativo

Al tocar el input en móvil se activa una vista ajustada a `window.visualViewport.height` y
`offsetTop`, que se actualizan con los eventos `resize` y `scroll` de ese viewport y `resize`
de la ventana. Si no existe `visualViewport`, se usa `innerHeight`. La zona de juego ocupa el
espacio visible: conserva tiempo, puntos, plano, respuesta y **Comprobar**, y oculta
el teclado numérico de la app mientras el input tiene el foco. El plano reduce su tamaño para
dejar sitio a los controles. Al salir del input se recupera la distribución habitual.
El botón Comprobar evita robar el foco en `pointerdown`, permitiendo seguir escribiendo tras
validar una respuesta sin cerrar y abrir el teclado en cada ejercicio.

Se verificó el input enfocado con alturas disponibles simuladas de **360 × 300** y **320 × 260**:
el plano y el botón quedaron dentro del área visible. En 360 × 300, el plano ocupó aproximadamente
de y=51 a y=199 y el botón de y=245 a y=291. Se respondió **10 × 2 = 20** y se conservó el foco
al pasar a la siguiente pregunta. La prueba automatizada adicional comprueba que se siguen los
cambios de `visualViewport` aunque `innerHeight` permanezca igual, los desplazamientos del viewport
y la eliminación de los listeners al desmontar. La apertura del teclado de un teléfono físico
no se ha verificado en este entorno; la revisión de diseño simula el espacio libre sobre él.
