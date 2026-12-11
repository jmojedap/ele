<?php
    $preguntasTipo1 = array();
    foreach ($elementos->result() as $elementoTipo1) {
        $detalleTipo1 = json_decode($elementoTipo1->detalle, TRUE);
        $opcionesTipo1 = array();
        if ( is_array($detalleTipo1) ) {
            foreach ($detalleTipo1 as $valorTipo1 => $textoTipo1) {
                if ( ctype_digit((string) $valorTipo1) && (is_string($textoTipo1) || is_numeric($textoTipo1)) ) {
                    $opcionesTipo1[] = array('valor' => (int) $valorTipo1, 'texto' => (string) $textoTipo1);
                }
            }
        }

        $preguntasTipo1[] = array(
            'id' => (int) $elementoTipo1->id,
            'texto' => str_replace('#casilla', '<span class="badge bg-primary">CASILLA</span>', $elementoTipo1->texto),
            'opciones' => $opcionesTipo1
        );
    }

    $datosTipo1 = array(
        'id' => (int) $row->id,
        'titulo' => $row_tema->nombre_tema ?? $row->nombre_quiz,
        'enunciado' => strlen(trim($row->texto_enunciado ?? '')) > 0
            ? $row->texto_enunciado
            : ($row_tipo_quiz->enunciado ?? 'Selecciona una respuesta para cada pregunta.'),
        'imagen' => $imagen['src'] ?? '',
        'preguntas' => $preguntasTipo1
    );
?>

<div id="resolverQuizTipo1" class="quiz-v1b mx-auto">
    <div v-cloak>
        <header class="quiz-header card mb-3">
            <div class="card-body">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                    <p class="quiz-eyebrow mb-0">Evidencia de aprendizaje</p>
                    <div class="d-flex flex-wrap align-items-center gap-2">
                        <span v-if="configuracionValida" class="quiz-count badge rounded-pill" aria-live="polite">{{ etiquetaAvance }}</span>
                        <quiz-audio ref="audioQuiz"></quiz-audio>
                    </div>
                </div>
                <h1 class="quiz-title mb-2">{{ quiz.titulo }}</h1>
                <div class="quiz-texto quiz-instructions" v-html="quiz.enunciado"></div>
                <div class="quiz-progress progress mt-3" role="progressbar" aria-label="Avance de la ronda"
                    :aria-valuenow="progreso" aria-valuemin="0" aria-valuemax="100">
                    <div class="progress-bar" :style="{width: progreso + '%'}"></div>
                </div>
            </div>
        </header>
        <div v-if="quiz.imagen" class="quiz-figure text-center mb-3">
            <img :src="quiz.imagen" class="quiz-imagen img-fluid rounded-3" alt="Imagen de apoyo para responder la evidencia">
        </div>
        <div v-if="!configuracionValida" class="alert alert-warning" role="alert">Esta evidencia no tiene preguntas u opciones para resolverla. Consulta a tu docente.</div>
        <form v-else @submit.prevent="fase === 'final' ? verificarRespuestas() : comprobarPregunta()" novalidate :aria-busy="loading">
            <!-- Paso 1: solo se renderiza la pregunta actual, conservando su índice original. -->
            <fieldset v-if="fase !== 'final' && preguntaActual" :key="fase + '-' + preguntaActual.id"
                class="quiz-question card mb-3" :disabled="loading || feedback !== null">
                <legend class="visually-hidden">Pregunta {{ indiceActual + 1 }}</legend>
                <div class="card-body">
                    <p class="quiz-question-label mb-2">Pregunta {{ indiceActual + 1 }}</p>
                    <div class="quiz-texto quiz-question-text" id="enunciado-tipo1" ref="enunciadoActual" tabindex="-1" v-html="preguntaActual.texto"></div>
                    <div class="d-grid gap-2" role="radiogroup" aria-labelledby="enunciado-tipo1">
                        <label v-for="opcion in preguntaActual.opciones" :key="opcion.valor"
                            class="quiz-opcion d-flex align-items-center border rounded-3" :class="{'is-selected': respuestas[indiceActual] === opcion.valor}">
                            <input class="form-check-input flex-shrink-0 mt-0 me-3" type="radio" required
                                :name="'respuesta-tipo1-' + quiz.id + '-' + indiceActual" :value="opcion.valor"
                                v-model="respuestas[indiceActual]" @change="errorGuardado = ''">
                            <span class="quiz-texto flex-grow-1" v-html="opcion.texto"></span>
                        </label>
                    </div>
                </div>
            </fieldset>
            <!-- Paso 2: la comprobación de la API se muestra antes de iniciar los 1,5 segundos de espera. -->
            <div aria-live="polite" aria-atomic="true">
                <div v-if="feedback !== null" class="alert" :class="feedback ? 'alert-success' : 'alert-danger'">
                    {{ feedback ? '¡Muy bien! Respuesta correcta.' : (fase === 'primera' ? 'Esta respuesta no es correcta. Tendrás otra oportunidad.' : 'Esta respuesta no es correcta.') }}
                </div>
                <div v-if="aviso" class="alert alert-info">{{ aviso }}</div>
                <div v-if="fase === 'final' && resultado === null" class="alert alert-info">Terminaste las preguntas. {{ loading ? 'Estamos validando tu resultado…' : 'Falta confirmar tu resultado con el servidor.' }}</div>
                <div v-if="resultado !== null" class="alert" :class="resultado === 1 ? 'alert-success' : 'alert-warning'">
                    {{ resultado === 1 ? '¡Correcto, felicitaciones!' : 'Hay respuestas incorrectas. Puedes iniciar una nueva actividad.' }} Tu resultado se guardó.
                </div>
            </div>
            <div v-if="errorGuardado" class="alert alert-danger" role="alert">{{ errorGuardado }}</div>
            <div class="quiz-actions d-flex justify-content-end gap-2">
                <button type="button" class="quiz-reset btn btn-light" @click="reiniciar" :disabled="loading || feedback !== null" aria-label="Reiniciar todas las respuestas">Reiniciar</button>
                <button type="submit" class="btn btn-primary"
                    :disabled="loading || feedback !== null || (fase !== 'final' && respuestas[indiceActual] === null) || (guardado && !recompensaPendiente)">
                    <span v-if="loading" class="spinner-border spinner-border-sm me-2" aria-hidden="true"></span>
                    {{ loading ? (fase === 'final' ? 'Validando resultado…' : 'Comprobando…') : (fase !== 'final' ? 'Comprobar' : (recompensaPendiente ? 'Reintentar puntos' : (guardado ? 'Resultado guardado' : 'Reintentar validación'))) }}
                </button>
            </div>
        </form>
    </div>
</div>

<script>
var resolverQuizTipo1 = createApp({
    components: {'quiz-audio': QuizAudio},
    /** Paso 1: preparar primera ronda, respuestas finales y cola vacía. Implementación: 2026-12-08. */
    data() {
        const quiz = <?= json_encode($datosTipo1, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_INVALID_UTF8_SUBSTITUTE) ?>;
        return {quiz, respuestas: quiz.preguntas.map(() => null), fase: 'primera', posicion: 0,
            segundaOportunidad: [], feedback: null, temporizador: null, desmontado: false,
            loading: false, resultado: null, guardado: false, recompensaPendiente: false, aviso: '', errorGuardado: '', audioFinalReproducido: false}
    },
    computed: {
        configuracionValida() { return this.quiz.preguntas.length > 0 && this.quiz.preguntas.every(p => p.opciones.length > 0) },
        colaActual() { return this.fase === 'primera' ? this.quiz.preguntas.map((p, i) => i) : this.segundaOportunidad },
        indiceActual() { return this.colaActual[this.posicion] },
        preguntaActual() { return this.quiz.preguntas[this.indiceActual] },
        respuestasCompletas() { return this.configuracionValida && this.respuestas.every(r => r !== null) },
        etiquetaAvance() {
            if (this.fase === 'final') return 'Actividad completada'
            return (this.fase === 'primera' ? 'Primera ronda' : 'Segunda oportunidad') + ' · ' + (this.posicion + 1) + ' de ' + this.colaActual.length
        },
        progreso() {
            if (this.fase === 'final') return 100
            return this.colaActual.length ? Math.round((this.posicion + (this.feedback !== null ? 1 : 0)) / this.colaActual.length * 100) : 0
        }
    },
    methods: {
        // API común de audio: los demás tipos pueden usar los mismos eventos. 2026-12-08.
        audioQuiz(accion, evento) {
            if (this.$refs.audioQuiz) this.$refs.audioQuiz[accion](evento)
        },
        /** Reinicia una actividad completa, sin borrar resultados ya guardados en el servidor. 2026-12-08. */
        reiniciar() {
            if (this.loading) return
            this.audioQuiz('detener')
            this.audioFinalReproducido = false
            clearTimeout(this.temporizador)
            this.temporizador = null
            this.respuestas = this.quiz.preguntas.map(() => null)
            this.segundaOportunidad = []
            this.fase = 'primera'
            this.posicion = 0
            this.feedback = null
            this.resultado = null
            this.guardado = false
            this.recompensaPendiente = false
            this.aviso = ''
            this.errorGuardado = ''
            this.enfocarPregunta()
        },
        mensajeError(error) {
            const data = error.response && error.response.data
            if (data && typeof data.message === 'string') return data.message
            return error.response && error.response.status === 401 ? 'Tu sesión terminó. Inicia sesión nuevamente.' : 'No pudimos conectar con el servidor. Vuelve a intentarlo.'
        },
        enfocarPregunta() {
            this.$nextTick(() => {
                if (!this.desmontado && this.$refs.enunciadoActual) this.$refs.enunciadoActual.focus()
            })
        },
        /** Paso 2: comprobar solo esta pregunta. No guarda intentos ni concede puntos. 2026-12-08. */
        async comprobarPregunta() {
            if (this.loading || this.feedback !== null || this.fase === 'final' || !this.preguntaActual || this.respuestas[this.indiceActual] === null) return
            this.audioQuiz('preparar')
            this.errorGuardado = ''
            this.loading = true
            const indice = this.indiceActual
            const form = new FormData()
            form.append('respuesta', JSON.stringify({elemento_id: this.preguntaActual.id, valor: this.respuestas[indice]}))
            try {
                const response = await axios.post(URL_API + 'quices/comprobar_respuesta/' + this.quiz.id, form)
                const data = response.data
                if (!data || data.status !== 1 || data.elemento_id !== this.quiz.preguntas[indice].id || typeof data.correcta !== 'boolean') throw new Error('Respuesta inválida')
                if (this.desmontado) return
                this.feedback = data.correcta
                this.audioQuiz('reproducir', data.correcta ? 'respuestaCorrecta' : 'respuestaIncorrecta')
                // Paso 3: encolar cada fallo solo en la primera ronda y una única vez.
                if (!data.correcta && this.fase === 'primera' && !this.segundaOportunidad.includes(indice)) this.segundaOportunidad.push(indice)
                // Esperar a que Vue pinte el mensaje; después contar 1,5 segundos.
                await this.$nextTick()
                if (!this.desmontado) this.temporizador = setTimeout(() => this.avanzar(), 1500)
            } catch (error) {
                if (!this.desmontado) this.errorGuardado = this.mensajeError(error)
            } finally { this.loading = false }
        },
        /** Paso 4: avanzar; los fallos de la segunda ronda no generan una tercera. 2026-12-08. */
        avanzar() {
            this.temporizador = null
            if (this.desmontado) return
            this.feedback = null
            this.posicion++
            if (this.posicion >= this.colaActual.length) {
                if (this.fase === 'primera' && this.segundaOportunidad.length) {
                    this.fase = 'segunda'
                    this.posicion = 0
                } else {
                    this.fase = 'final'
                    this.verificarRespuestas()
                    return
                }
            }
            // En la segunda ronda se reemplaza la selección anterior: hay que volver a elegir.
            if (this.fase === 'segunda') this.respuestas[this.indiceActual] = null
            this.enfocarPregunta()
        },
        mostrarResultado(evaluacion) {
            const correcto = evaluacion.resultado === 1
            // Celebrar solo el primer resultado guardado; reintentar puntos no repite el efecto.
            if (!this.audioFinalReproducido) {
                this.audioQuiz('reproducir', correcto ? 'finalCorrecto' : 'finalIncorrecto')
                this.audioFinalReproducido = true
            }
            const resumen = evaluacion.correctas + ' de ' + evaluacion.total + ' respuestas correctas.'
            const recompensa = evaluacion.recompensa
            let mensajePuntos = ''
            if (recompensa && recompensa.status === 1 && recompensa.updated === true && recompensa.activo === 1) {
                mensajePuntos = ' Puntaje actualizado de este quiz: ' + recompensa.puntos_registrados + ' puntos.'
            } else if (recompensa && recompensa.status === 1 && recompensa.created === true
                && Number(recompensa.puntos_agregados) > 0) {
                mensajePuntos = ' ¡Ganaste ' + recompensa.puntos_agregados + ' puntos!'
            } else if (this.recompensaPendiente) {
                mensajePuntos = ' No pudimos registrar los puntos. Puedes reintentarlo con el botón «Reintentar puntos».'
            }
            Swal.fire({
                type: correcto ? 'success' : 'info',
                title: correcto ? '¡Correcto, felicitaciones!' : '¡Sigue intentándolo!',
                text: resumen + ' Tu resultado se guardó.' + mensajePuntos,
                confirmButtonText: 'Continuar',
                confirmButtonColor: '#108DF3',
                customClass: {popup: 'quiz-result-modal'},
                heightAuto: false
            })
        },
        /** Paso 5: una respuesta final por ID. Solo esta petición guarda intento y puntos. 2026-12-08. */
        async verificarRespuestas() {
            if (this.loading || this.fase !== 'final' || !this.respuestasCompletas || (this.guardado && !this.recompensaPendiente)) return
            this.audioQuiz('preparar')
            this.errorGuardado = ''
            this.loading = true
            const form = new FormData()
            form.append('respuestas', JSON.stringify(this.quiz.preguntas.map((p, i) => ({elemento_id: p.id, valor: this.respuestas[i]}))))
            let evaluacion = null
            try {
                const response = await axios.post(URL_API + 'quices/validar_resultado/' + this.quiz.id, form)
                const data = response.data
                if (!data || data.status !== 1 || !(Number(data.saved_id) > 0) || ![0, 1].includes(data.resultado)
                    || !Number.isInteger(data.total) || data.total <= 0 || !Number.isInteger(data.correctas) || data.correctas < 0 || data.correctas > data.total) throw new Error('Respuesta inválida')
                if (this.desmontado) return
                evaluacion = data
                this.resultado = data.resultado
                this.guardado = true
                this.recompensaPendiente = !!data.recompensa && data.recompensa.status === 0
            } catch (error) {
                if (!this.desmontado) this.errorGuardado = this.mensajeError(error)
            } finally { this.loading = false }
            // Paso 6: el modal utiliza exclusivamente los aciertos y puntos de la evaluación final.
            if (evaluacion) this.mostrarResultado(evaluacion)
        }
    },
    /** Cancelar el avance si se abandona la vista. Implementación: 2026-12-08. */
    beforeUnmount() { this.desmontado = true; clearTimeout(this.temporizador) }
}).mount('#resolverQuizTipo1')
</script>
