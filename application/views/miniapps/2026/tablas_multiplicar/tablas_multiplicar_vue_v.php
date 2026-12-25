<script>
(function () {
    'use strict';

    const ROUND_SECONDS = 60;
    // Las 100 combinaciones tienen la misma probabilidad. Excluir la anterior evita repeticiones inmediatas.
    function randomExercise(previous) {
        const pool = [];
        for (let a = 1; a <= 10; a++) {
            for (let b = 1; b <= 10; b++) {
                if (!previous || a !== previous.a || b !== previous.b) pool.push({ a, b });
            }
        }
        return pool[Math.floor(Math.random() * pool.length)];
    }

    createApp({
        components: { 'miniapp-audio': MiniappAudio },
        data() {
            return {
                status: 'idle', exercise: { a: 3, b: 8 }, answer: '', points: 0,
                nativeInputFocused: false, visibleHeight: 0, visibleTop: 0,
                hintCell: null, hintSource: '', hintScale: 1,
                serverMode: typeof APP_UID !== 'undefined' && Number(APP_UID) > 0,
                accountPoints: null, cycleId: null, requestKey: null, questionNumber: 1,
                initializing: false, savingPoints: false, pointsSaved: false, saveError: '', answerPending: false,
                millisecondsLeft: ROUND_SECONDS * 1000, deadline: null, timerId: null,
                feedbackMessage: '', feedbackTone: '', answerLocked: false, timeAnnouncement: '',
                cells: Array.from({ length: 100 }, (_, id) => ({ id, column: id % 10, row: Math.floor(id / 10) }))
            };
        },
        computed: {
            hintGeometry() {
                if (!this.hintCell) return null;
                const x = 54 + (this.hintCell.column - 1) * 36;
                const y = 388 - this.hintCell.row * 36;
                return { x, y, cx: x + 18, cy: y + 18, size: Math.min(100, Math.max(32, 27 * this.hintScale)) };
            },
            secondsLeft() { return Math.ceil(this.millisecondsLeft / 1000); },
            timeProgress() { return this.millisecondsLeft / (ROUND_SECONDS * 1000) * 100; },
            resultTitle() { return this.points > 0 ? '¡Buen trabajo!' : '¡Sigue practicando!'; },
            resultMessage() {
                return this.points > 0
                    ? 'Cada respuesta cuenta. ¡Inténtalo otra vez y supera tu puntaje!'
                    : 'Cuenta los cuadraditos del rectángulo y vuelve a intentarlo. ¡Tú puedes!';
            }
        },
        watch: {
            points() {
                this.$nextTick(() => {
                    const stars = this.$refs.earnedStars;
                    if (stars) stars.scrollLeft = stars.scrollWidth;
                });
            }
        },
        methods: {
            clearHint() { this.hintCell = null; this.hintSource = ''; },
            setHint(column, row, source = 'keyboard') {
                if (this.status === 'finished' || column < 1 || column > 10 || row < 1 || row > 10) return;
                this.hintCell = { column, row };
                this.hintSource = source;
                const plane = this.$refs.hintPlane;
                const matrix = plane?.getScreenCTM();
                this.hintScale = matrix ? 1 / Math.hypot(matrix.a, matrix.b) : 1;
            },
            onPlanePointer(event, pressed = false) {
                if (event.pointerType !== 'mouse' && !pressed) return;
                const plane = this.$refs.hintPlane;
                const matrix = plane?.getScreenCTM();
                if (!matrix) return;
                const point = plane.createSVGPoint();
                point.x = event.clientX; point.y = event.clientY;
                const local = point.matrixTransform(matrix.inverse());
                // SVG coordinates remain correct with responsive sizing, zoom and letterboxing.
                if (local.x < 54 || local.x >= 414 || local.y <= 28 || local.y > 388) { this.clearHint(); return; }
                this.setHint(Math.floor((local.x - 54) / 36) + 1, Math.floor((388 - local.y) / 36) + 1, event.pointerType || 'mouse');
            },
            onPlaneLeave(event) { if (event.pointerType === 'mouse') this.clearHint(); },
            onPlaneKeydown(event) {
                if (!['ArrowLeft', 'ArrowRight', 'ArrowUp', 'ArrowDown', 'Home', 'End', 'Escape', 'Enter', ' '].includes(event.key)) return;
                event.preventDefault();
                if (event.key === 'Escape') { this.clearHint(); return; }
                let column = this.hintCell?.column || this.exercise.a;
                let row = this.hintCell?.row || this.exercise.b;
                if (event.key === 'Home') { column = 1; row = 1; }
                if (event.key === 'End') { column = 10; row = 10; }
                if (event.key === 'ArrowLeft') column--;
                if (event.key === 'ArrowRight') column++;
                if (event.key === 'ArrowUp') row++;
                if (event.key === 'ArrowDown') row--;
                this.setHint(Math.max(1, Math.min(10, column)), Math.max(1, Math.min(10, row)));
            },
            updateVisibleViewport() {
                this.visibleHeight = window.visualViewport?.height || window.innerHeight || 0;
                this.visibleTop = window.visualViewport?.offsetTop || 0;
                if (this.hintCell) this.setHint(this.hintCell.column, this.hintCell.row, this.hintSource);
            },
            onNativeInputFocus() {
                this.updateVisibleViewport();
                this.nativeInputFocused = true;
            },
            storageKey() { return 'tablas.partida.' + APP_UID; },
            rememberRound(remove = false) {
                try {
                    if (remove) localStorage.removeItem(this.storageKey());
                    else localStorage.setItem(this.storageKey(), this.requestKey);
                } catch (error) {}
            },
            async serverRequest(action, extra = {}) {
                const form = new FormData();
                const payload = { ciclo_id: this.cycleId, clave: this.requestKey, ...extra };
                Object.entries(payload).forEach(([key, value]) => { if (value !== null) form.append(key, value); });
                const { data } = await axios.post(URL_API + 'miniapps/tablas_multiplicar/' + action, form, { timeout: 15000 });
                if (!data || data.status !== 1 || !Number.isInteger(data.puntos) || !Number.isInteger(data.ciclo_id) || !data.ejercicio || !Number.isInteger(data.restante)) throw new Error('Respuesta de partida no válida.');
                this.cycleId = data.ciclo_id;
                if (this.exercise.a !== data.ejercicio.a || this.exercise.b !== data.ejercicio.b) this.clearHint();
                this.points = data.puntos;
                this.exercise = data.ejercicio;
                this.questionNumber = data.numero;
                this.pointsSaved = data.guardada === true;
                if (data.puntos_actualizados === true && Number.isSafeInteger(data.puntos_actuales)) this.accountPoints = data.puntos_actuales;
                if (this.pointsSaved) this.rememberRound(true);
                return data;
            },
            async startServerRound() {
                if (this.initializing || this.savingPoints || (this.status === 'finished' && !this.pointsSaved)) return;
                this.clearHint();
                this.initializing = true;
                this.saveError = '';
                if (!this.requestKey || this.pointsSaved) this.requestKey = Date.now() + '_' + Math.random().toString(36).slice(2);
                this.rememberRound();
                try {
                    const data = await this.serverRequest('iniciar');
                    this.answer = ''; this.answerLocked = false;
                    this.feedbackMessage = ''; this.feedbackTone = '';
                    this.millisecondsLeft = data.restante;
                    this.deadline = Date.now() + data.restante;
                    this.status = 'playing';
                    this.$refs.audioMiniapp?.preparar();
                    if (data.restante === 0) this.finishRound();
                    else {
                        this.timerId = window.setInterval(() => this.updateClock(), 100);
                        this.focusAnswer();
                    }
                } catch (error) { this.saveError = error.response?.data?.message || error.message; }
                finally { this.initializing = false; }
            },
            async submitServerAnswer() {
                this.answerLocked = true; this.answerPending = true; this.saveError = '';
                const answer = this.answer;
                const solved = this.exercise;
                try {
                    const data = await this.serverRequest('responder', { numero: this.questionNumber, respuesta: answer });
                    if (this.status === 'playing') {
                        this.millisecondsLeft = Math.min(this.millisecondsLeft, data.restante);
                        this.deadline = Math.min(this.deadline, Date.now() + data.restante);
                        this.feedbackTone = data.correcta === false ? 'retry' : 'success';
                        this.feedbackMessage = data.correcta === false ? 'Todavía no. Vuelve a intentarlo.' : '¡Correcto! ' + solved.a + ' × ' + solved.b + ' = ' + answer + '. +1 punto';
                        this.$refs.audioMiniapp?.reproducir(data.correcta === false ? 'respuestaIncorrecta' : 'respuestaCorrecta');
                        if (data.correcta !== false) this.answer = '';
                        if (data.restante === 0) this.finishRound();
                    }
                } catch (error) { this.saveError = error.response?.data?.message || 'No pudimos comprobar la respuesta. Reintenta.'; }
                finally {
                    this.answerPending = false;
                    this.answerLocked = this.status !== 'playing';
                    if (this.status === 'finished' && !this.pointsSaved) this.saveRound();
                    else this.focusAnswer(this.feedbackTone === 'retry');
                }
            },
            async saveRound() {
                if (this.savingPoints || this.answerPending || this.pointsSaved) return;
                this.savingPoints = true; this.saveError = '';
                try {
                    const data = await this.serverRequest('estado');
                    if (!data.guardada) this.saveError = 'El servidor está cerrando la partida. Pulsa Reintentar puntos.';
                } catch (error) { this.saveError = error.response?.data?.message || 'No pudimos guardar tus puntos. Reintenta.'; }
                finally { this.savingPoints = false; }
            },
            startRound() {
                if (this.status === 'playing') return;
                this.clearHint();
                if (this.serverMode) { this.startServerRound(); return; }
                this.stopTimer();
                this.$refs.audioMiniapp?.detener();
                this.$refs.audioMiniapp?.preparar();
                this.points = 0;
                this.answer = '';
                this.answerLocked = false;
                this.feedbackMessage = '';
                this.feedbackTone = '';
                this.exercise = randomExercise(this.exercise);
                this.millisecondsLeft = ROUND_SECONDS * 1000;
                this.deadline = Date.now() + this.millisecondsLeft;
                this.status = 'playing';
                this.timeAnnouncement = 'Partida iniciada. Tienes 60 segundos.';
                this.timerId = window.setInterval(() => this.updateClock(), 100);
                this.focusAnswer();
            },
            stopTimer() {
                if (this.timerId !== null) window.clearInterval(this.timerId);
                this.timerId = null;
            },
            // Se compara con una hora de cierre, no se descuentan intervalos: las pestañas inactivas también consumen tiempo.
            updateClock() {
                if (this.status !== 'playing') return;
                this.millisecondsLeft = Math.max(0, this.deadline - Date.now());
                if (this.millisecondsLeft === 0) this.finishRound();
                else if (this.secondsLeft <= 10 && this.secondsLeft > 5) this.timeAnnouncement = 'Quedan 10 segundos.';
                else if (this.secondsLeft <= 5) this.timeAnnouncement = 'Quedan 5 segundos.';
            },
            canAnswer() {
                this.updateClock();
                return this.status === 'playing' && !this.answerLocked;
            },
            onAnswerInput(event) {
                if (!this.canAnswer()) return;
                this.answer = event.target.value.replace(/[^0-9]/g, '').slice(0, 3);
                event.target.value = this.answer;
                this.clearRetry();
            },
            submitWithKeyboard(event) {
                if (!event.repeat && !event.isComposing) this.checkAnswer();
            },
            checkAnswer() {
                // Comprobar el límite antes de puntuar impide aceptar una respuesta si el intervalo se retrasó.
                if (!this.canAnswer()) return;
                if (!/^[0-9]{1,3}$/.test(this.answer)) {
                    this.feedbackTone = 'retry';
                    this.feedbackMessage = 'Escribe un número para responder.';
                    this.focusAnswer();
                    return;
                }
                this.$refs.audioMiniapp?.preparar();
                if (this.serverMode) { this.submitServerAnswer(); return; }
                if (Number(this.answer) !== this.exercise.a * this.exercise.b) {
                    this.feedbackTone = 'retry';
                    this.feedbackMessage = 'Todavía no. Cuenta los cuadrados y vuelve a intentarlo.';
                    this.$refs.audioMiniapp?.reproducir('respuestaIncorrecta');
                    this.focusAnswer(true);
                    return;
                }
                this.answerLocked = true;
                const solved = this.exercise;
                this.points++;
                this.feedbackTone = 'success';
                this.feedbackMessage = '¡Correcto! ' + solved.a + ' × ' + solved.b + ' = ' + this.answer + '. +1 punto';
                this.$refs.audioMiniapp?.reproducir('respuestaCorrecta');
                this.exercise = randomExercise(solved);
                this.clearHint();
                this.answer = '';
                this.$nextTick(() => {
                    this.answerLocked = false;
                    this.focusAnswer();
                });
            },
            appendDigit(digit) {
                if (!this.canAnswer() || this.answer.length >= 3) return;
                this.answer += String(digit);
                this.clearRetry();
                this.focusAnswer();
            },
            eraseDigit() {
                if (!this.canAnswer()) return;
                this.answer = this.answer.slice(0, -1);
                this.clearRetry();
                this.focusAnswer();
            },
            clearAnswer() {
                if (!this.canAnswer()) return;
                this.answer = '';
                this.clearRetry();
                this.focusAnswer();
            },
            clearRetry() {
                if (this.feedbackTone === 'retry') {
                    this.feedbackTone = '';
                    this.feedbackMessage = '';
                }
            },
            focusAnswer(select = false) {
                this.$nextTick(() => {
                    if (this.status !== 'playing') return;
                    // En móvil el teclado de la app permite responder sin tapar el plano.
                    // El teclado nativo solo se abre cuando el estudiante toca el input.
                    if (window.matchMedia?.('(max-width: 767.98px)').matches && document.activeElement !== this.$refs.answerInput) return;
                    this.$refs.answerInput?.focus({ preventScroll: true });
                    if (select) this.$refs.answerInput?.select();
                });
            },
            finishRound() {
                if (this.status !== 'playing') return;
                this.clearHint();
                this.stopTimer();
                this.millisecondsLeft = 0;
                this.deadline = null;
                this.status = 'finished';
                this.answer = '';
                this.answerLocked = true;
                this.feedbackMessage = '';
                this.feedbackTone = '';
                this.timeAnnouncement = 'Tiempo terminado. ' + this.points + (this.points === 1 ? ' punto.' : ' puntos.');
                this.$refs.audioMiniapp?.detener();
                if (this.points > 0) this.$refs.audioMiniapp?.reproducir('finalCorrecto');
                this.$nextTick(() => this.$refs.resultTitle?.focus({ preventScroll: true }));
                if (this.serverMode && !this.pointsSaved) this.saveRound();
            }
        },
        mounted() {
            document.title = 'Tablas de multiplicar · Reto de 60 segundos';
            this.onHintOutside = event => {
                if (!this.$refs.hintPlane?.contains(event.target)) this.clearHint();
            };
            document.addEventListener('pointerdown', this.onHintOutside);
            this.onViewportChange = () => this.updateVisibleViewport();
            this.updateVisibleViewport();
            window.addEventListener('resize', this.onViewportChange);
            window.visualViewport?.addEventListener('resize', this.onViewportChange);
            window.visualViewport?.addEventListener('scroll', this.onViewportChange);
            this.onVisibilityChange = () => this.updateClock();
            this.onPageHide = () => {
                if (this.status === 'playing') this.finishRound();
                this.$refs.audioMiniapp?.detener();
            };
            document.addEventListener('visibilitychange', this.onVisibilityChange);
            window.addEventListener('pageshow', this.onVisibilityChange);
            window.addEventListener('pagehide', this.onPageHide);
            if (this.serverMode) {
                axios.post(URL_API + 'miniapps/tablas_multiplicar/saldo', new FormData(), { timeout: 15000 }).then(({ data }) => {
                    if (data.puntos_actualizados === true && Number.isSafeInteger(data.puntos_actuales)) this.accountPoints = data.puntos_actuales;
                }).catch(() => {});
                try { this.requestKey = localStorage.getItem(this.storageKey()); } catch (error) {}
                if (this.requestKey) this.startServerRound();
            }
        },
        beforeUnmount() {
            document.removeEventListener('pointerdown', this.onHintOutside);
            window.removeEventListener('resize', this.onViewportChange);
            window.visualViewport?.removeEventListener('resize', this.onViewportChange);
            window.visualViewport?.removeEventListener('scroll', this.onViewportChange);
            this.stopTimer();
            this.$refs.audioMiniapp?.detener();
            document.removeEventListener('visibilitychange', this.onVisibilityChange);
            window.removeEventListener('pageshow', this.onVisibilityChange);
            window.removeEventListener('pagehide', this.onPageHide);
        }
    }).mount('#tablasMultiplicarApp');
})();
</script>
