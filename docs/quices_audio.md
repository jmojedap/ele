# Audio compartido de quices Vue 3

Implementación: **2026-12-08**.

`application/views/quices/resolver_v1b/resolver_audio_v.php` define el componente `QuizAudio`. La plantilla `templates/evidencias1b/head.php` lo carga una vez, después de Vue 3. Los siguientes tipos de quiz que usen esta plantilla pueden registrarlo sin copiar la implementación ni volver a cargar la vista.

```javascript
createApp({
    components: {'quiz-audio': QuizAudio},
    // Datos y lógica del tipo de quiz.
})
```

Colocar el componente dentro de la aplicación Vue, por ejemplo en el encabezado:

```html
<quiz-audio ref="audioQuiz"></quiz-audio>
```

## Contrato común

| Método | Momento de llamada |
| --- | --- |
| `this.$refs.audioQuiz.preparar()` | Dentro de la interacción del usuario, antes de consultar la API. Prepara los audios silenciosamente, sin autoplay al cargar. |
| `this.$refs.audioQuiz.reproducir(evento)` | Después de recibir la evaluación del servidor. No devuelve una promesa que el quiz deba esperar. |
| `this.$refs.audioQuiz.detener()` | Al reiniciar una actividad. El componente también detiene los efectos al desmontarse o abandonar la página. |

| Evento | Archivo relativo a `URL_RESOURCES` |
| --- | --- |
| `respuestaCorrecta` | `audio/answer_1.mp3` |
| `respuestaIncorrecta` | `audio/fail_1.mp3` |
| `finalCorrecto` | `audio/win_1.mp3` |
| `finalIncorrecto` | `audio/game_over_1.mp3` |

Se reutilizan los sonidos de los V2, con `fail_1.mp3` para el error individual; su implementación anterior no se modifica. Cada efecto detiene el anterior y comienza desde cero, con volumen 0.5. El componente maneja archivos ausentes, bloqueos de reproducción y almacenamiento no disponible sin interrumpir el quiz. Las preparaciones pendientes no detienen un efecto posterior.

La casilla compacta «Sonido» permite activar o desactivar los sonidos; toda la etiqueta es pulsable. La preferencia se guarda en `localStorage` con la clave `quices.sonido` (`0` desactivado, `1` activado). Sin preferencia se inicia activado. No reproduce nada al montar. Los mensajes visuales siguen presentes en modo silencioso.

## Integración del tipo 1

1. El estudiante elige una opción y pulsa «Comprobar». Se prepara el audio antes de esperar la API.
2. Solo una comprobación válida reproduce `respuestaCorrecta` o `respuestaIncorrecta`, junto al mensaje verde o rojo. Aplica a ambas rondas.
3. El avance conserva su temporizador de **1,5 segundos**, independiente de la duración del sonido.
4. Tras guardar la validación final se reproduce `finalCorrecto` o `finalIncorrecto` al mostrar el modal, según `resultado` del servidor.
5. `audioFinalReproducido` evita repetir el efecto en un reintento de puntos. Reiniciar limpia esta bandera y detiene el sonido.
6. Un error de red o guardado no dispara sonidos de acierto, error de respuesta ni celebración. La actividad funciona aunque el navegador no permita reproducir audio.

## Verificación

```powershell
node .tmp/quiz-audio.cjs
node .tmp/quiz-two-rounds.cjs
node .tmp/quiz-points-view.cjs
```

Cubren preferencia, modo silencioso, preparación, efectos sin superposición, reinicio, salida, bloqueos, archivos ausentes, respuestas inválidas y flujo de ambas rondas. También se verificó en navegador una actividad con datos simulados: cuatro archivos cargados, efecto de acierto, finales correcto e incorrecto, segunda oportunidad y persistencia de la preferencia. No se modificaron registros de usuarios para esta prueba.
