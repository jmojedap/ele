<?php
    // Audios comunes para cualquier quiz Vue 3 de evidencias1b. Implementación: 2026-12-08.
    $sonidosQuiz = array(
        'respuestaCorrecta' => URL_RESOURCES . 'audio/answer_1.mp3',
        'respuestaIncorrecta' => URL_RESOURCES . 'audio/fail_1.mp3',
        'finalCorrecto' => URL_RESOURCES . 'audio/win_1.mp3',
        'finalIncorrecto' => URL_RESOURCES . 'audio/game_over_1.mp3'
    );
?>
<script>
/**
 * Registrar components: {'quiz-audio': QuizAudio} y colocar <quiz-audio ref="audioQuiz">.
 * preparar() se llama desde el gesto del usuario, antes de consultar la API.
 * reproducir(evento) solo después de recibir su evaluación; nunca bloquea el quiz.
 * detener() cancela los efectos al reiniciar. El componente limpia al salir.
 */
const QuizAudio = (() => {
    const sonidos = <?= json_encode($sonidosQuiz, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
    const preferencia = 'quices.sonido';
    return {
        data() {
            let activo = true
            try { activo = localStorage.getItem(preferencia) !== '0' } catch (error) {}
            return {activo, sonidos, version: 0, preparados: [], desmontado: false}
        },
        template: `<div class="quiz-audio">
            <label class="quiz-audio-control d-inline-flex align-items-center gap-2 mb-0"
                :title="activo ? 'Sonido activado' : 'Sonido desactivado'">
                <input type="checkbox" class="form-check-input float-none m-0" :checked="activo" @change="alternar">
                <span>Sonido</span>
            </label>
            <audio v-for="(src, evento) in sonidos" :key="evento" :ref="evento" :src="src" preload="auto" hidden></audio>
        </div>`,
        methods: {
            elemento(evento) {
                const ref = this.$refs[evento]
                return Array.isArray(ref) ? ref[0] : ref
            },
            detener() {
                this.version++
                Object.keys(sonidos).forEach(evento => {
                    const audio = this.elemento(evento)
                    if (!audio) return
                    try { audio.pause(); audio.currentTime = 0; audio.muted = false } catch (error) {}
                })
            },
            preparar() {
                if (!this.activo || this.desmontado) return
                const version = this.version
                // Preparar silenciosamente dentro del gesto del usuario, sin autoplay al cargar.
                Object.keys(sonidos).forEach(evento => {
                    const audio = this.elemento(evento)
                    if (!audio || this.preparados.includes(evento)) return
                    const terminar = () => {
                        if (!this.desmontado && this.version === version) {
                            try { audio.pause(); audio.currentTime = 0; audio.muted = false } catch (error) {}
                        }
                    }
                    try {
                        audio.muted = true
                        Promise.resolve(audio.play()).then(() => {
                            if (!this.desmontado && !this.preparados.includes(evento)) this.preparados.push(evento)
                            terminar()
                        }).catch(terminar)
                    } catch (error) { terminar() }
                })
            },
            reproducir(evento) {
                if (!this.activo || this.desmontado || !Object.prototype.hasOwnProperty.call(sonidos, evento)) return
                this.detener() // Un único efecto a la vez; cada reproducción comienza desde cero.
                const audio = this.elemento(evento)
                if (!audio) return
                try {
                    audio.volume = 0.5
                    Promise.resolve(audio.play()).catch(() => {})
                } catch (error) {} // Archivo ausente o reproducción bloqueada: continuar sin sonido.
            },
            alternar() {
                this.activo = !this.activo
                this.detener()
                try { localStorage.setItem(preferencia, this.activo ? '1' : '0') } catch (error) {}
                if (this.activo) this.preparar()
            }
        },
        mounted() {
            this.alSalir = () => this.detener()
            window.addEventListener('pagehide', this.alSalir)
        },
        beforeUnmount() {
            this.desmontado = true
            this.detener()
            window.removeEventListener('pagehide', this.alSalir)
        }
    }
})()
</script>
