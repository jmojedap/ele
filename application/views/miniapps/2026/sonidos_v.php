<?php
    // Efectos compartidos para miniapps educativas Vue 3.
    $sonidosMiniapp = array(
        'respuestaCorrecta' => URL_RESOURCES . 'audio/answer_1.mp3',
        'respuestaIncorrecta' => URL_RESOURCES . 'audio/fail_1.mp3',
        'finalCorrecto' => URL_RESOURCES . 'audio/win_1.mp3'
    );
?>
<script>
/**
 * Registrar components: {'miniapp-audio': MiniappAudio} y colocar <miniapp-audio ref="audioMiniapp">.
 * preparar() se llama desde un clic, una tecla o al soltar una ficha.
 * reproducir(evento) se llama después de evaluar el paso; nunca bloquea la práctica.
 * detener() cancela los efectos al reiniciar. El componente limpia al salir.
 */
const MiniappAudio = (() => {
    const sonidos = <?= json_encode($sonidosMiniapp, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
    const preferencia = 'miniapps.sonido';
    return {
        data() {
            let activo = true
            try { activo = localStorage.getItem(preferencia) !== '0' } catch (error) {}
            return {activo, sonidos, version: 0, preparados: [], desmontado: false}
        },
        template: `<div class="miniapp-audio">
            <button type="button" class="miniapp-audio-control" :class="{'is-active': activo}"
                :aria-pressed="activo" aria-label="Sonido" :title="activo ? 'Sonido activado' : 'Sonido desactivado'" @click="alternar">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M11 5 6 9H3v6h3l5 4Z"></path>
                    <path v-if="activo" d="M15 8a6 6 0 0 1 0 8m3-11a10 10 0 0 1 0 14"></path>
                    <path v-else d="m16 9 5 6m0-6-5 6"></path>
                </svg>
                <span class="miniapp-audio-label">Sonido</span>
            </button>
            <audio v-for="(src, evento) in sonidos" :key="evento" :ref="evento" :src="src" preload="auto" hidden></audio>
        </div>`,
        methods: {
            elemento(evento) {
                const ref = this.$refs[evento]
                return Array.isArray(ref) ? ref[0] : ref
            },
            /** Detiene todos los efectos e invalida las preparaciones asíncronas pendientes. */
            detener() {
                this.version++
                Object.keys(sonidos).forEach(evento => {
                    const audio = this.elemento(evento)
                    if (!audio) return
                    try { audio.pause(); audio.currentTime = 0; audio.muted = false } catch (error) {}
                })
            },
            /** Prepara el audio dentro de un gesto del usuario, respetando la preferencia de silencio. */
            preparar() {
                if (!this.activo || this.desmontado) return
                const version = this.version
                // Preparar silenciosamente dentro del gesto del usuario, sin autoplay al cargar.
                Object.keys(sonidos).forEach(evento => {
                    const audio = this.elemento(evento)
                    if (!audio || this.preparados.includes(evento)) return
                    const terminar = () => {
                        // Una promesa antigua no debe detener un acierto que ya está sonando.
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
            /** Reproduce un único efecto a volumen moderado; captura bloqueos y archivos ausentes. */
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
            /** Comparte la preferencia miniapps.sonido entre sesiones de este navegador. */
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
