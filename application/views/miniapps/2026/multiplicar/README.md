# Multiplicar paso a paso

Miniapp para practicar multiplicaciones de dos cifras por una cifra, dirigida a niños de 7 a 9 años.
Ruta local: `/quices/miniapps/multiplicar/` (bajo el directorio de instalación de la plataforma).

## Archivos

| Archivo | Responsabilidad |
| --- | --- |
| `multiplicar_v.php` | Interfaz Vue: operación en columnas, cálculo parcial, teclado, fichas y ventanas de ayuda. |
| `multiplicar_vue_v.php` | Generación de ejercicios, pasos, evaluación, arrastre, puntaje, guardado y control de ventanas. |
| `multiplicar_style_v.php` | Estilos propios, colores, tipografía, avisos y adaptación a pantallas pequeñas. |
| `../sonidos_v.php` | Componente compartido `MiniappAudio` para aciertos, reintentos y celebraciones. |
| `../../../templates/miniapps/main.php` y `head.php` | Estructura de página y carga de Vue 3, SweetAlert2, estilos de plataforma y audio. |

La entrada de servidor es `Quices::miniapps()`. El navegador guía los pasos; con sesión iniciada,
`api/Miniapps` genera los ejercicios oficiales y registra los puntos al validar el ciclo completo.
Sin sesión se puede practicar, pero no se registran recompensas en una cuenta.

## Ciclo y pasos

Cada ciclo genera tres ejercicios aleatorios con operandos entre 10 y 99 y multiplicadores entre 2 y 9:

1. **Sin llevadas:** producto de unidades menor de 10 y resultado menor de 100; gana 1 punto.
2. **Con llevadas:** producto de unidades de al menos 10 y resultado menor de 100; gana 2 puntos.
3. **Hasta centenas:** resultado de al menos 100, con o sin llevadas de unidades; gana 4 puntos.

`belongsToLevel()` define estas categorías y valida también los ejercicios guardados.
`createExercises()` genera ejercicios para la práctica sin sesión. Con sesión, `Miniapp_model::iniciar()`
los sortea en el servidor. Ambos excluyen el ejercicio anterior de cada tipo, también al pulsar
«Volver a jugar». `buildSteps()` produce de 4 a 7 pasos:
calcular unidades, colocarlas, llevar si corresponde, calcular decenas, sumar lo llevado,
colocar decenas y colocar centenas si existen.

`checkAnswer()` conserva el paso ante un error y avanza inmediatamente ante un acierto.
`placeDigit()` acepta exclusivamente la ficha del paso activo. Cuando un resultado parcial tiene dos
cifras, `placementDigits` muestra ambas, pero habilita primero la cifra que va abajo y luego la llevada
o la centena. Se puede arrastrar, tocar la casilla o colocar con Enter/espacio.

`advanceStep()` centraliza limpieza, guardado y foco. `nextExercise()` solo permite continuar después
de terminar el reto. Los puntos se derivan de los retos completados: 0 → 1 → 3 → 7, sin incrementos
independientes que puedan duplicarse. `showCycleResult()` abre SweetAlert2 al terminar el ciclo;
usa la API de la versión 8 compartida con quices (`type` y `result.value`). «Volver a jugar» llama a
`startRound()`, que genera tres ejercicios nuevos y reinicia el avance y el puntaje.

## Registro de puntos sin tablas nuevas

- `application/controllers/api/Miniapps.php` exige POST y usuario autenticado para iniciar y completar.
- `application/models/Miniapp_model.php` conserva las partidas pendientes y las últimas 30 confirmadas en la sesión, vinculadas al usuario,
  con los operandos oficiales. Valida tres resultados enteros contra esos operandos; no acepta puntos
  ni identidades del cliente. Si la sesión pierde un ciclo, no puede recuperarse solo con su ID.
- `Usuario_punto_model::reservar_ciclo_multiplicar()` reserva una fila de la tabla existente
  `usuario_punto`, con tipo `miniapp_multiplicar`, `recurso_id = time()`, puntos 0, posibles 7 e intentos 0.
  El índice único existente impide colisiones. Si otro ciclo ocupa ese segundo, prueba el siguiente,
  hasta 120 candidatos. No se crean tablas ni se altera el esquema. Una partida abandonada queda con 0 puntos.
- `completar_ciclo_multiplicar()` actualiza a 7 puntos e intentos 1 solo cuando la fila sigue reservada.
  La condición está en el UPDATE, por lo que reenvíos simultáneos o posteriores no vuelven a conceder puntos.
  Nunca reactiva filas desactivadas. Cada ciclo nuevo tiene una fila distinta y acumula otros 7 puntos.
- El inicio también es reintentable: `cycleRequestKey` conserva la misma reserva si se pierde la primera
  respuesta. El identificador real siempre procede del servidor; esta clave solo deduplica el inicio.
- `registerCyclePoints()` conserva `cycleId` y los tres resultados hasta confirmar el registro. Un fallo
  ofrece «Reintentar puntos», con el mismo ID. Las peticiones tienen un límite de 15 segundos.
  Si una respuesta se perdió después del UPDATE, el siguiente envío devuelve el registro existente.
- `App_model::actualizar_puntos_sesion()` refresca el saldo activo; SweetAlert2 muestra la confirmación
  y el total de cuenta cuando está disponible. «Volver a jugar» se habilita después de confirmar los puntos.

## Modelo compartido con otras miniapps

`Miniapp_model` gestiona también Tablas de multiplicar. Comparte validación de claves, recuperación
de partidas propias, comprobación de reservas y almacenamiento de sesión; conserva los métodos
`iniciar()`, `ciclo()` y `completar()` y el formato anterior de Multiplicar. Los ciclos antiguos sin
indicador `guardada` se conservan; al completar se añade ese indicador sin cambiar ID ni ejercicios.
El plazo de Tablas y su clave de sesión se mantienen independientes de Multiplicar.

`Usuario_punto_model` concentra el SQL en `reservar_partida_miniapp()` y
`completar_partida_miniapp()`. Los métodos anteriores de Multiplicar quedan como delegadores de
compatibilidad. El UPDATE conserva el índice y el cierre único, sin reactivar puntos inactivos.
La suite PHP existente incluye ahora las dos rutas y recuperación de partidas previas:
78 comprobaciones con almacenamiento simulado y 49 con SQL real en tabla temporal.

## Ayudas y presentación

- **Ver con grupos:** representa el multiplicando completo en tantos grupos como indica el multiplicador.
  Cada grupo tiene filas completas de diez y una fila de unidades, hasta el caso 99 × 9.
- **Pista:** representa la multiplicación parcial mediante grupos y un total dibujado en decenas/unidades.
  El número del resultado se omite para que el estudiante cuente. En el paso de decenas, cada punto
  representa una decena; una fila de diez representa una centena.
- Los factores activos usan azul/naranja; el valor posicional usa morado/verde/dorado y las llevadas, rosa.
- Rubik se hereda de la plantilla para textos. Trebuchet MS se aplica a operaciones, respuestas,
  botones numéricos y fichas. Los botones con texto conservan Rubik.
- La franja superior muestra **Total** (saldo activo de toda la cuenta, confirmado por el servidor)
  y **Ciclo** (avance local de 0 a 7). El total se consulta al abrir/reanudar y se actualiza al confirmar
  una recompensa; empezar otra partida reinicia únicamente el contador del ciclo. No se anticipan
  puntos de cuenta mientras el guardado esté pendiente. Sin sesión solo se muestra el ciclo.
- Los avisos correctos duran 2,6 segundos; los errores, 4,5 segundos en la esquina inferior derecha.
  Se cancelan al editar, sustituirse, cambiar de reto o reiniciar, según el tipo de aviso. El resultado final limpia los avisos.
- Los modales nativos conservan el ejercicio, se cierran con Escape o al pulsar fuera y devuelven el foco.
  Su contenido puede desplazarse sin perder los controles de cierre. Se respeta la preferencia de movimiento reducido.

## Persistencia y sonido

### Total de cuenta y puntos del ciclo

Son dos valores independientes: `accountPoints` procede del saldo activo de toda la cuenta en el
servidor; `points` se deriva de los retos completados en el ciclo visible. No se suman entre sí.
Ejemplo con un saldo inicial de 20 puntos:

| Acción | Total de cuenta | Ciclo | Identificador |
| --- | --- | --- | --- |
| Iniciar una partida | 20 | 0 / 7 | Nuevo |
| Terminar el primer y segundo reto | 20 | 1 / 7 y luego 3 / 7 | El mismo |
| Recargar una partida a medias | Saldo actual consultado en servidor | Conserva 0, 1 o 3 según el avance | El mismo |
| Completar los tres retos y confirmar el guardado | 27 | 7 / 7 | El mismo, recompensado una vez |
| Pulsar «Volver a jugar» | 27 | 0 / 7 | Nuevo |
| Recargar después de un guardado confirmado | 27 | 0 / 7 | Nuevo |
| Completar otro ciclo | 34 | 7 / 7 | Otro ciclo recompensado una vez |

Si la respuesta final se pierde, el ciclo conserva **7 / 7** y su ID. Al recargar, se verifica ese
ciclo y se reintenta su registro. Si el servidor ya había concedido los puntos, devuelve la misma
recompensa sin sumarlos otra vez. El total puede reflejar ya esos puntos al consultar el saldo antes
del reintento; no se vuelve a incrementar al recibir la confirmación.

`iniciar_multiplicar` y `completar_multiplicar` devuelven `puntos_actuales` y `puntos_actualizados`.
`updateAccountPoints()` sustituye el total únicamente con un entero no negativo confirmado por el
servidor (`puntos_actualizados = true`). No lee un saldo del almacenamiento local ni lo calcula con
el puntaje parcial. Durante la primera consulta muestra «…»; si una consulta posterior falla,
conserva el último total confirmado. Al reanudar un ciclo antiguo, consulta el saldo **actual** de
la cuenta, que puede incluir otros ciclos o actividades completadas después.

### Guardado local y recuperación

`saveProgress()` guarda ejercicios e índices en `multiplica.paso-a-paso.v1`, con formato **version: 2**.
`restoreProgress()` valida formato, categorías e índices antes de restaurar. El antiguo formato de cinco
retos se descarta. La respuesta aún sin comprobar y las ventanas abiertas no se guardan. `stepSolved`
se conserva para interpretar guardados que esperaban una confirmación; ahora los aciertos avanzan directamente.
El puntaje se recalcula al restaurar. Si el almacenamiento está bloqueado o dañado, se puede seguir jugando.
Con sesión se guardan también el propietario, ID del ciclo, clave de inicio, resultados completados y
confirmación de puntos. Los guardados de otro usuario o de la versión sin recompensas no se canjean.
Al abrir la app, un ciclo guardado sin empezar o ya terminado se sustituye por tres ejercicios nuevos
y el contador vuelve a cero. Solo se reanudan ciclos a medias; una recarga no vuelve a mostrar el premio
del ciclo terminado.
La excepción es un ciclo completo con puntos pendientes: se reanuda y reintenta su mismo registro,
sin generar una nueva recompensa. Si el almacenamiento no está disponible, los reintentos funcionan
mientras permanezca abierta la página; una recarga puede perder el ID pendiente.

`MiniappAudio` prepara el audio únicamente tras una interacción; nunca reproduce efectos al cargar.
`reproducir()` detiene el efecto anterior y captura errores de reproducción. Un contador de versión
impide que una preparación asíncrona antigua interrumpa un efecto nuevo. La preferencia de silencio se
guarda en `miniapps.sonido`; el componente detiene sonidos al salir y limpia sus eventos al desmontarse.

## Verificación

Desde la raíz del proyecto:

```powershell
node --test tests/miniapps/multiplicar.test.cjs
& 'D:\xampp\php\php.exe' tests/miniapps/multiplicar-points.test.php --memory
```

La segunda prueba ejecuta la API y los modelos PHP con almacenamiento simulado. Para comprobar el
SQL con MySQL local disponible, ejecutar el mismo archivo sin `--memory`: verifica el índice único
real y usa una tabla **temporal** que oculta `usuario_punto` solo en esa conexión, sin cambiar filas permanentes.
Si la tabla original no permite consultar su índice, `--temporary-only` verifica el índice de la tabla
temporal y ejecuta las mismas comprobaciones con SQL real. Ese modo comprueba la lógica y las consultas,
pero no confirma que la tabla permanente esté disponible o que conserve su índice.
Para comprobar una tabla original recién reconstruida y vacía, usar `--permanent-rollback`: ejecuta
los ciclos sobre esa tabla dentro de una transacción, verifica 7 → 7 → 14 → 14 y revierte los datos
al terminar. También comprueba que las sesiones antiguas no reanuden reservas que ya no existen.

Las pruebas ejecutan la lógica Vue en un entorno aislado, sin paquetes adicionales. Cubren las 720
operaciones admitidas, categorías, ciclo y puntaje, restauración, arrastre, foco, pistas, sonidos y avisos.
La regresión de puntos autenticados comprueba recargas dentro de una multiplicación, después de los
retos de 1 y 2 puntos, después de un guardado confirmado y con una respuesta de guardado perdida.
También verifica «Volver a jugar», conservación del total, consulta de saldos actuales al reanudar,
rechazo de saldos locales manipulados y ausencia de recompensas duplicadas.
La comprobación visual en navegador complementa estas pruebas: completar los tres tipos, reiniciar desde
SweetAlert2, abrir/cerrar las ayudas, probar el silencio y revisar los modales en una pantalla pequeña.
