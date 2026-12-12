# Multiplicar paso a paso

Miniapp para practicar multiplicaciones de dos cifras por una cifra, dirigida a niños de 7 a 9 años.
Ruta local: `/quices/miapp/2026/multiplicar/` (bajo el directorio de instalación de la plataforma).

## Archivos

| Archivo | Responsabilidad |
| --- | --- |
| `multiplicar_v.php` | Interfaz Vue: operación en columnas, cálculo parcial, teclado, fichas y ventanas de ayuda. |
| `multiplicar_vue_v.php` | Generación de ejercicios, pasos, evaluación, arrastre, puntaje, guardado y control de ventanas. |
| `multiplicar_style_v.php` | Estilos propios, colores, tipografía, avisos y adaptación a pantallas pequeñas. |
| `../sonidos_v.php` | Componente compartido `MiniappAudio` para aciertos, reintentos y celebraciones. |
| `../../../templates/miniapps/main.php` y `head.php` | Estructura de página y carga de Vue 3, SweetAlert2, estilos de plataforma y audio. |

La entrada de servidor es `Quices::miapp()`. La práctica y el puntaje se gestionan en el navegador;
esta versión no registra puntos ni intentos en la base de datos.

## Ciclo y pasos

Cada ciclo genera tres ejercicios aleatorios con operandos entre 10 y 99 y multiplicadores entre 2 y 9:

1. **Sin llevadas:** producto de unidades menor de 10 y resultado menor de 100; gana 1 punto.
2. **Con llevadas:** producto de unidades de al menos 10 y resultado menor de 100; gana 2 puntos.
3. **Hasta centenas:** resultado de al menos 100, con o sin llevadas de unidades; gana 4 puntos.

`belongsToLevel()` define estas categorías y valida también los ejercicios guardados.
`createExercises()` elige un ejercicio de cada categoría. `buildSteps()` produce de 4 a 7 pasos:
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

## Ayudas y presentación

- **Ver con grupos:** representa el multiplicando completo en tantos grupos como indica el multiplicador.
  Cada grupo tiene filas completas de diez y una fila de unidades, hasta el caso 99 × 9.
- **Pista:** representa la multiplicación parcial mediante grupos y un total dibujado en decenas/unidades.
  El número del resultado se omite para que el estudiante cuente. En el paso de decenas, cada punto
  representa una decena; una fila de diez representa una centena.
- Los factores activos usan azul/naranja; el valor posicional usa morado/verde/dorado y las llevadas, rosa.
- Rubik se hereda de la plantilla para textos. Trebuchet MS se aplica a operaciones, respuestas,
  botones numéricos y fichas. Los botones con texto conservan Rubik.
- Los avisos correctos duran 2,6 segundos; los errores, 4,5 segundos en la esquina inferior derecha.
  Se cancelan al editar, sustituirse, cambiar de reto o reiniciar, según el tipo de aviso. El resultado final limpia los avisos.
- Los modales nativos conservan el ejercicio, se cierran con Escape o al pulsar fuera y devuelven el foco.
  Su contenido puede desplazarse sin perder los controles de cierre. Se respeta la preferencia de movimiento reducido.

## Persistencia y sonido

`saveProgress()` guarda ejercicios e índices en `multiplica.paso-a-paso.v1`, con formato **version: 2**.
`restoreProgress()` valida formato, categorías e índices antes de restaurar. El antiguo formato de cinco
retos se descarta. La respuesta aún sin comprobar y las ventanas abiertas no se guardan. `stepSolved`
se conserva para interpretar guardados que esperaban una confirmación; ahora los aciertos avanzan directamente.
El puntaje se recalcula al restaurar. Si el almacenamiento está bloqueado o dañado, se puede seguir jugando.

`MiniappAudio` prepara el audio únicamente tras una interacción; nunca reproduce efectos al cargar.
`reproducir()` detiene el efecto anterior y captura errores de reproducción. Un contador de versión
impide que una preparación asíncrona antigua interrumpa un efecto nuevo. La preferencia de silencio se
guarda en `miniapps.sonido`; el componente detiene sonidos al salir y limpia sus eventos al desmontarse.

## Verificación

Desde la raíz del proyecto:

```powershell
node --test tests/miniapps/multiplicar.test.cjs
```

Las pruebas ejecutan la lógica Vue en un entorno aislado, sin paquetes adicionales. Cubren las 720
operaciones admitidas, categorías, ciclo y puntaje, restauración, arrastre, foco, pistas, sonidos y avisos.
La comprobación visual en navegador complementa estas pruebas: completar los tres tipos, reiniciar desde
SweetAlert2, abrir/cerrar las ayudas, probar el silencio y revisar los modales en una pantalla pequeña.
