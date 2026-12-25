<script>
(function () {
    'use strict';

    // La clave conserva su nombre histórico; el contenido usa la versión 2 del ciclo.
    const STORAGE_KEY = 'multiplica.paso-a-paso.v1';
    const LEVELS = [
        { id: 1, title: 'Sin llevadas', points: 1 },
        { id: 2, title: 'Con llevadas', points: 2 },
        { id: 3, title: 'Hasta centenas', points: 4 }
    ];
    const SESSION_SIZE = LEVELS.length;

    /** Valida los operandos y clasifica el ejercicio por llevadas y cantidad de cifras. */
    function belongsToLevel(exercise, levelId) {
        if (!exercise || !Number.isInteger(exercise.a) || !Number.isInteger(exercise.b) ||
            exercise.a < 10 || exercise.a > 99 || exercise.b < 2 || exercise.b > 9) return false;
        const hasCarry = (exercise.a % 10) * exercise.b >= 10;
        const result = exercise.a * exercise.b;
        if (levelId === 1) return !hasCarry && result < 100;
        if (levelId === 2) return hasCarry && result < 100;
        return levelId === 3 && result >= 100;
    }

    /** Sortea cada tipo y excluye su ejercicio del ciclo anterior para evitar repeticiones consecutivas. */
    function createExercises(previousExercises = []) {
        return LEVELS.map((level, index) => {
            const pool = [];
            const previous = previousExercises[index];
            for (let a = 10; a <= 99; a++) {
                for (let b = 2; b <= 9; b++) {
                    const exercise = { a: a, b: b };
                    if (belongsToLevel(exercise, level.id) &&
                        !(previous && previous.a === a && previous.b === b)) pool.push(exercise);
                }
            }
            return pool[Math.floor(Math.random() * pool.length)];
        });
    }

    /**
     * Construye los pasos de cálculo y colocación, sin depender de la interfaz.
     * Las unidades se colocan antes de llevar; las decenas, antes de las centenas.
     * Las expresiones siempre muestran primero el multiplicador de una cifra.
     */
    function buildSteps(exercise) {
        const units = exercise.a % 10;
        const tens = Math.floor(exercise.a / 10);
        const unitsProduct = units * exercise.b;
        const carry = Math.floor(unitsProduct / 10);
        const tensProduct = tens * exercise.b;
        const tensTotal = tensProduct + carry;
        const unitsResult = unitsProduct % 10;
        const tensResult = tensTotal % 10;
        const hundreds = Math.floor(tensTotal / 10);
        const steps = [{
            id: 'unitsMultiply', type: 'answer', column: 'units', expected: unitsProduct,
            title: 'Primero, las unidades', expression: exercise.b + ' × ' + units,
            description: 'Calcula ' + exercise.b + ' veces ' + units + ' unidades. ¿Cuántas unidades tienes?',
            hint: 'Imagina ' + exercise.b + ' grupos de ' + units + ' unidades. Suma los grupos para encontrar el total.'
        }, {
            id: 'placeUnits', type: 'place', column: 'units', expected: unitsResult,
            title: 'Coloca las unidades', tokenLabel: unitsResult === 1 ? '1 unidad' : unitsResult + ' unidades',
            description: carry > 0
                ? unitsProduct + ' unidades son ' + carry + ' decena' + (carry === 1 ? '' : 's') + ' y ' + unitsResult + ' unidad' + (unitsResult === 1 ? '' : 'es') + '. Coloca el ' + unitsResult + ' abajo, en U.'
                : 'Coloca el ' + unitsResult + ' en la columna de unidades, debajo de la línea.',
            hint: 'La columna U está a la derecha. Allí va la última cifra de ' + unitsProduct + ', incluso cuando es 0.'
        }];

        if (carry > 0) steps.push({
            id: 'carry', type: 'place', column: 'tens', expected: carry,
            title: '¡Llevamos a las decenas!', tokenLabel: carry === 1 ? '1 decena que llevas' : carry + ' decenas que llevas',
            description: 'Cada 10 unidades forman 1 decena. Lleva ' + carry + ' a la casilla pequeña, encima de las decenas.',
            hint: unitsProduct + ' unidades = ' + carry + ' decena' + (carry === 1 ? '' : 's') + ' y ' + unitsResult + ' unidad' + (unitsResult === 1 ? '' : 'es') + '. Las decenas que llevas se suman después.'
        });

        steps.push({
            id: 'tensMultiply', type: 'answer', column: 'tens', expected: tensProduct,
            title: 'Ahora, las decenas', expression: exercise.b + ' × ' + tens,
            description: 'Calcula ' + exercise.b + ' veces ' + tens + ' decena' + (tens === 1 ? '' : 's') + '.' + (carry > 0 ? ' Después sumaremos lo que llevas.' : ''),
            hint: 'Tienes ' + exercise.b + ' grupos de ' + tens + ' decena' + (tens === 1 ? '' : 's') + '. Suma los grupos para saber cuántas decenas hay.'
        });

        if (carry > 0) steps.push({
            id: 'addCarry', type: 'answer', column: 'tens', expected: tensTotal,
            title: 'Suma lo que llevabas', expression: tensProduct + ' + ' + carry,
            description: 'Tienes ' + tensProduct + ' decenas y llevabas ' + carry + ' más. ¿Cuántas decenas hay en total?',
            hint: 'Empieza en ' + tensProduct + ' y cuenta ' + carry + ' más. Recuerda la cifra pequeña que colocaste arriba.'
        });

        steps.push({
            id: 'placeTens', type: 'place', column: 'tens', expected: tensResult,
            title: 'Coloca las decenas', tokenLabel: tensResult === 1 ? '1 decena' : tensResult + ' decenas',
            description: hundreds > 0
                ? tensTotal + ' decenas son ' + hundreds + ' centena' + (hundreds === 1 ? '' : 's') + ' y ' + tensResult + ' decena' + (tensResult === 1 ? '' : 's') + '. Coloca el ' + tensResult + ' en D.'
                : 'Coloca el ' + tensResult + ' en las decenas, a la izquierda de las unidades.',
            hint: hundreds > 0 ? 'Cada 10 decenas forman 1 centena. En D queda la última cifra de ' + tensTotal + ': ' + tensResult + '.' : 'La columna D está debajo de la cifra ' + tens + '. Allí va el ' + tensResult + '.'
        });

        if (hundreds > 0) steps.push({
            id: 'placeHundreds', type: 'place', column: 'hundreds', expected: hundreds,
            title: '¡Llegamos a las centenas!', tokenLabel: hundreds === 1 ? '1 centena' : hundreds + ' centenas',
            description: 'Agrupaste ' + tensTotal + ' decenas. Coloca el ' + hundreds + ' en C, a la izquierda de las decenas.',
            hint: '10 decenas equivalen a 100 unidades: 1 centena. Por eso ' + tensTotal + ' decenas son ' + hundreds + ' centena' + (hundreds === 1 ? '' : 's') + ' y ' + tensResult + ' decena' + (tensResult === 1 ? '' : 's') + '.'
        });
        return steps;
    }

    createApp({
        components: { 'miniapp-audio': MiniappAudio },
        data() {
            return {
                levels: LEVELS, sessionSize: SESSION_SIZE, levelId: 1,
                exercises: createExercises(), exerciseIndex: 0, stepIndex: 0,
                // stepSolved se conserva para interpretar guardados que esperaban «Continuar».
                answer: '', stepSolved: false, feedbackMessage: '', feedbackTone: '',
                hintOpen: false, helpOpen: false, storageAvailable: true, drag: null,
                groupsOpen: false, successNotice: '', retryNotice: '', resultOpen: false,
                serverMode: typeof APP_UID !== 'undefined' && Number(APP_UID) > 0,
                serverUserId: typeof APP_UID !== 'undefined' ? Number(APP_UID) : null,
                cycleReady: false, initializing: false, cycleError: '', cycleStartResume: false,
                cycleId: null, cycleRequestKey: null, cycleAnswers: [], pointsSaved: false,
                savingPoints: false, cycleSaveError: '', rewardData: null, accountPoints: null
            };
        },
        computed: {
            exercise() { return this.exercises[this.exerciseIndex]; },
            tens() { return Math.floor(this.exercise.a / 10); },
            units() { return this.exercise.a % 10; },
            carry() { return Math.floor(this.units * this.exercise.b / 10); },
            unitsResult() { return (this.units * this.exercise.b) % 10; },
            tensResult() { return Math.floor(this.exercise.a * this.exercise.b / 10) % 10; },
            hundredsResult() { return Math.floor(this.exercise.a * this.exercise.b / 100); },
            steps() { return buildSteps(this.exercise); },
            currentStep() { return this.steps[this.stepIndex] || { id: 'done', type: 'done' }; },
            activeColumn() { return this.currentStep.column || ''; },
            isMultiplicationStep() { return this.currentStep.id === 'unitsMultiply' || this.currentStep.id === 'tensMultiply'; },
            unitsPlaced() { return this.isPlaced('placeUnits'); },
            carryPlaced() { return this.isPlaced('carry'); },
            // Muestra juntas las dos cifras del resultado parcial; solo una puede colocarse.
            placementDigits() {
                if (this.currentStep.type !== 'place') return [];
                const split = this.carry > 0 && ['placeUnits', 'carry'].includes(this.currentStep.id);
                const splitHundreds = this.hundredsResult > 0 && ['placeTens', 'placeHundreds'].includes(this.currentStep.id);
                const digits = split ? [
                    { id: 'carry', value: this.carry, column: 'tens', isCarry: true, label: 'Llevas', placed: this.carryPlaced },
                    { id: 'placeUnits', value: this.unitsResult, column: 'units', isCarry: false, label: 'Unidades', placed: this.unitsPlaced }
                ] : splitHundreds ? [
                    { id: 'placeHundreds', value: this.hundredsResult, column: 'hundreds', isCarry: false, label: 'Centenas', placed: this.hundredsPlaced },
                    { id: 'placeTens', value: this.tensResult, column: 'tens', isCarry: false, label: 'Decenas', placed: this.tensPlaced }
                ] : [{ id: this.currentStep.id, value: this.currentStep.expected, column: this.currentStep.column,
                    isCarry: this.currentStep.id === 'carry', label: '', placed: false }];
                return digits.map(digit => ({ ...digit, active: digit.id === this.currentStep.id }));
            },
            tensPlaced() { return this.isPlaced('placeTens'); },
            hundredsPlaced() { return this.isPlaced('placeHundreds'); },
            isExerciseComplete() { return this.stepIndex >= this.steps.length; },
            isSessionComplete() { return this.isExerciseComplete && this.exerciseIndex === SESSION_SIZE - 1; },
            completedCount() { return this.exerciseIndex + (this.isExerciseComplete ? 1 : 0); },
            // Puntaje visual derivado del avance; el saldo de cuenta solo lo confirma el servidor.
            points() { return LEVELS.slice(0, this.completedCount).reduce((total, level) => total + level.points, 0); },
            maxPoints() { return LEVELS.reduce((total, level) => total + level.points, 0); },
            currentLevel() { return LEVELS[this.exerciseIndex]; },
            hintDigit() { return this.currentStep.id === 'unitsMultiply' ? this.units : this.tens; },
            repeatedAddition() { return Array(this.exercise.b).fill(this.hintDigit).join(' + '); },
            // El total sirve para dibujar decenas y unidades; la pista no imprime su valor.
            hintResult() {
                const total = this.hintDigit * this.exercise.b;
                return { total: total, rows: Math.floor(total / 10), remainder: total % 10,
                    isTens: this.currentStep.id === 'tensMultiply' };
            }
        },
        methods: {
            /** El total de cuenta procede del servidor; no suma puntos parciales ni valores locales. */
            updateAccountPoints(data) {
                if (data.puntos_actualizados === true && Number.isSafeInteger(data.puntos_actuales) && data.puntos_actuales >= 0) {
                    this.accountPoints = data.puntos_actuales;
                }
            },
            /** Recuperación explícita cuando una sesión ya no conserva la partida anterior. */
            restartUnavailableCycle() {
                this.stepIndex = 0;
                this.exerciseIndex = 0;
                this.levelId = 1;
                this.startRound();
            },
            /** Solicita los ejercicios oficiales; reintenta el inicio con la misma clave o ID. */
            async startServerCycle(resume = false) {
                if (this.initializing) return;
                this.initializing = true;
                this.cycleReady = false;
                this.cycleError = '';
                this.cycleStartResume = resume;
                if (!resume && !this.cycleRequestKey) {
                    this.cycleRequestKey = Date.now() + '_' + Math.random().toString(36).slice(2);
                }
                this.saveProgress();
                try {
                    const form = new FormData();
                    if (resume) form.append('ciclo_id', this.cycleId);
                    else form.append('clave', this.cycleRequestKey);
                    const { data } = await axios.post(URL_API + 'miniapps/iniciar_multiplicar', form, { timeout: 15000 });
                    if (!data || data.status !== 1 || !Number.isInteger(data.ciclo_id) || data.ciclo_id <= 0 ||
                        !Array.isArray(data.ejercicios) || data.ejercicios.length !== SESSION_SIZE ||
                        !data.ejercicios.every((exercise, index) => belongsToLevel(exercise, LEVELS[index].id)) ||
                        (resume && (data.ciclo_id !== this.cycleId || JSON.stringify(data.ejercicios) !== JSON.stringify(this.exercises)))) {
                        throw new Error('Respuesta de partida no válida.');
                    }
                    this.cycleId = data.ciclo_id;
                    this.exercises = data.ejercicios;
                    this.updateAccountPoints(data);
                    this.cycleReady = true;
                    this.saveProgress();
                    if (this.isSessionComplete && !this.pointsSaved) this.registerCyclePoints();
                    else this.focusCurrentStep();
                } catch (error) {
                    this.cycleError = error.response?.data?.message || 'No pudimos abrir la partida. Vuelve a intentarlo.';
                } finally { this.initializing = false; }
            },
            /** Envía siempre el mismo ciclo y resultados, incluso si se perdió la respuesta anterior. */
            async registerCyclePoints() {
                if (!this.serverMode || !this.cycleReady || !this.isSessionComplete || this.savingPoints || this.pointsSaved) return;
                this.savingPoints = true;
                this.cycleSaveError = '';
                this.saveProgress();
                try {
                    const form = new FormData();
                    form.append('ciclo_id', this.cycleId);
                    form.append('respuestas', JSON.stringify(this.cycleAnswers));
                    const { data } = await axios.post(URL_API + 'miniapps/completar_multiplicar', form, { timeout: 15000 });
                    if (!data || data.status !== 1 || data.ciclo_id !== this.cycleId || data.recompensa?.status !== 1 ||
                        !Number.isInteger(data.recompensa.puntos_registrados) || ![0, 1].includes(data.recompensa.activo)) {
                        throw new Error('Respuesta de puntos no válida.');
                    }
                    this.rewardData = data;
                    this.updateAccountPoints(data);
                    this.pointsSaved = true;
                    this.saveProgress();
                } catch (error) {
                    this.cycleSaveError = error.response?.data?.message || 'No pudimos registrar tus puntos. Puedes reintentarlo.';
                } finally { this.savingPoints = false; }
                this.showCycleResult();
            },
            /** Comunica eventos al componente compartido; un fallo de audio no frena el juego. */
            audio(accion, evento) {
                const componente = this.$refs.audioMiniapp;
                if (!componente || typeof componente[accion] !== 'function') return;
                try { componente[accion](evento); } catch (error) {}
            },
            isPlaced(id) { return this.steps.slice(0, this.stepIndex).some(step => step.id === id); },
            /** Limpia la interacción del paso anterior sin cambiar el ejercicio ni sus puntos. */
            resetStep() {
                this.cancelTokenDrag();
                if (this.groupsOpen) this.closeGroups();
                if (this.hintOpen) this.closeHint();
                this.answer = '';
                this.stepSolved = false;
                this.clearFeedback();
                this.hintOpen = false;
            },
            // El menú permite avanzar al siguiente tipo únicamente al terminar el actual.
            selectLevel(id) {
                if (id !== this.levelId + 1 || !this.isExerciseComplete || this.isSessionComplete) return;
                this.nextExercise();
            },
            /** Reinicia el ciclo completo con tres ejercicios nuevos y cero puntos. */
            startRound() {
                this.audio('detener');
                if (this.serverMode && this.isSessionComplete && !this.pointsSaved) return this.registerCyclePoints();
                this.cycleId = null;
                this.cycleRequestKey = null;
                this.cycleAnswers = [];
                this.pointsSaved = false;
                this.rewardData = null;
                this.cycleSaveError = '';
                this.exercises = createExercises(this.exercises);
                this.exerciseIndex = 0;
                this.levelId = LEVELS[0].id;
                this.stepIndex = 0;
                this.resetStep();
                this.clearNotices();
                this.saveProgress();
                if (this.serverMode) return this.startServerCycle(false);
                this.focusCurrentStep();
            },
            /** SweetAlert2 8 comparte el estilo de quices; la confirmación reinicia el juego. */
            showCycleResult() {
                if (!this.isSessionComplete || this.resultOpen || typeof Swal === 'undefined') return;
                this.clearNotices();
                this.resultOpen = true;
                const pending = this.serverMode && !this.pointsSaved;
                const activeReward = this.rewardData?.recompensa?.activo === 1;
                let title = '¡Ganaste ' + this.points + ' puntos!';
                let text = 'Completaste las 3 multiplicaciones. ¡Muy bien!';
                if (this.serverMode) {
                    title = pending || !activeReward ? '¡Completaste el ciclo!' : '¡Ganaste ' + this.rewardData.recompensa.puntos_registrados + ' puntos!';
                    text = pending ? this.cycleSaveError : activeReward ? 'Tus puntos están guardados.' : 'La recompensa de esta partida está desactivada.';
                    if (!pending && this.rewardData.puntos_actualizados) text += ' Ahora tienes ' + this.rewardData.puntos_actuales + ' puntos.';
                } else if (typeof APP_UID === 'undefined') {
                    text += ' Inicia sesión para guardar puntos en tu cuenta.';
                }
                Swal.fire({
                    type: pending ? 'info' : 'success',
                    title: title,
                    text: text,
                    confirmButtonText: pending ? 'Reintentar puntos' : 'Volver a jugar',
                    confirmButtonColor: '#7154cf',
                    customClass: { popup: 'quiz-result-modal multiply-result-modal' },
                    heightAuto: false,
                    allowOutsideClick: false,
                    allowEscapeKey: false
                }).then(result => {
                    this.resultOpen = false;
                    if (result.value) {
                        if (pending) this.registerCyclePoints();
                        else this.startRound();
                    }
                });
            },
            appendDigit(digit) {
                if (this.currentStep.type !== 'answer' || this.stepSolved || this.answer.length >= 2) return;
                this.answer = this.answer === '0' ? String(digit) : this.answer + digit;
                this.clearFeedback();
                this.focusAnswer();
            },
            onAnswerInput(event) {
                if (this.stepSolved) return;
                this.answer = event.target.value.replace(/[^0-9]/g, '').slice(0, 2);
                event.target.value = this.answer;
                this.clearFeedback();
            },
            clearFeedback() {
                this.feedbackMessage = '';
                this.feedbackTone = '';
                this.retryNotice = '';
                if (this._retryTimer) clearTimeout(this._retryTimer);
                this._retryTimer = null;
            },
            eraseDigit() {
                if (this.stepSolved) return;
                this.answer = this.answer.slice(0, -1);
                this.clearFeedback();
                this.focusAnswer();
            },
            clearAnswer() {
                if (this.stepSolved) return;
                this.answer = '';
                this.clearFeedback();
                this.focusAnswer();
            },
            /** Un error conserva el paso; un acierto avanza una sola vez y muestra un aviso. */
            checkAnswer() {
                if (this.currentStep.type !== 'answer' || this.stepSolved || this.answer === '') return;
                this.audio('preparar');
                if (Number(this.answer) !== this.currentStep.expected) {
                    this.audio('reproducir', 'respuestaIncorrecta');
                    this.feedbackTone = 'retry';
                    this.showRetryNotice('Intentémoslo otra vez. Puedes borrar tu respuesta o mirar una pista.');
                    this.focusAnswer();
                    return;
                }
                const message = this.currentStep.expression + ' = ' + this.currentStep.expected + '. ¡Muy bien!';
                this.advanceStep();
                this.audio('reproducir', 'respuestaCorrecta');
                this.showSuccessNotice(message);
            },
            submitOrContinue() {
                this.checkAnswer();
            },
            /** Cancela los temporizadores para evitar avisos superpuestos o de otro ciclo. */
            clearNotices() {
                this.successNotice = '';
                this.retryNotice = '';
                if (this._successTimer) clearTimeout(this._successTimer);
                if (this._retryTimer) clearTimeout(this._retryTimer);
                this._successTimer = null;
                this._retryTimer = null;
            },
            showSuccessNotice(message) {
                this.clearNotices();
                this.successNotice = message;
                if (typeof setTimeout === 'function') {
                    this._successTimer = setTimeout(() => { this.successNotice = ''; this._successTimer = null; }, 2600);
                }
            },
            showRetryNotice(message) {
                this.clearNotices();
                this.retryNotice = message;
                if (typeof setTimeout === 'function') {
                    this._retryTimer = setTimeout(() => { this.retryNotice = ''; this._retryTimer = null; }, 4500);
                }
            },
            /** Punto único de avance: limpia, guarda y coloca el foco tras actualizar Vue. */
            advanceStep() {
                if (this.isExerciseComplete) return;
                this.stepIndex++;
                this.resetStep();
                if (this.isExerciseComplete) this.cycleAnswers[this.exerciseIndex] = this.exercise.a * this.exercise.b;
                this.saveProgress();
                this.focusCurrentStep();
            },
            /** Acepta solo la ficha activa; la última colocación completa y puntúa el reto. */
            placeDigit(id) {
                if (this.currentStep.type !== 'place' || this.currentStep.id !== id) return;
                this.audio('preparar');
                this.advanceStep();
                this.audio('reproducir', this.isExerciseComplete ? 'finalCorrecto' : 'respuestaCorrecta');
                if (this.isSessionComplete) {
                    if (this.serverMode) this.registerCyclePoints();
                    else this.showCycleResult();
                }
            },
            /** Captura un único puntero para compartir el arrastre entre ratón y pantalla táctil. */
            startTokenDrag(event) {
                if (this.currentStep.type !== 'place' || this.helpOpen || this.groupsOpen || this.hintOpen || event.isPrimary === false || event.button !== 0 || this.drag) return;
                event.preventDefault();
                const source = event.currentTarget;
                source.focus({ preventScroll: true });
                source.setPointerCapture(event.pointerId);
                this._dragSource = source;
                this.drag = {
                    pointerId: event.pointerId, stepId: this.currentStep.id,
                    digit: this.currentStep.expected, column: this.currentStep.column,
                    startX: event.clientX, startY: event.clientY,
                    x: event.clientX, y: event.clientY, active: false, overTarget: false
                };
                this.clearFeedback();
            },
            moveTokenDrag(event) {
                if (!this.drag || event.pointerId !== this.drag.pointerId) return;
                this.drag.x = event.clientX;
                this.drag.y = event.clientY;
                // Un movimiento mínimo distingue arrastrar de tocar la ficha.
                if (!this.drag.active && Math.hypot(this.drag.x - this.drag.startX, this.drag.y - this.drag.startY) >= 6) {
                    this.drag.active = true;
                    this.scrollWhileDragging();
                }
                this.updateDropTarget();
            },
            /** Comprueba la casilla activa en coordenadas del viewport, con 8 px de tolerancia. */
            updateDropTarget() {
                if (!this.drag || !this.drag.active || this.drag.stepId !== this.currentStep.id) return false;
                const root = this.$refs.appRoot;
                const target = root ? root.querySelector('.is-target') : null;
                if (!target) { this.drag.overTarget = false; return false; }
                const bounds = target.getBoundingClientRect();
                // La tolerancia facilita soltar la ficha en la casilla pequeña de las llevadas.
                this.drag.overTarget = this.drag.x >= bounds.left - 8 && this.drag.x <= bounds.right + 8 &&
                    this.drag.y >= bounds.top - 8 && this.drag.y <= bounds.bottom + 8;
                return this.drag.overTarget;
            },
            /** Desplaza la página cerca de sus bordes mientras el estudiante arrastra una ficha. */
            scrollWhileDragging() {
                if (!this.drag || !this.drag.active || typeof requestAnimationFrame === 'undefined') return;
                const edge = 64;
                const y = this.drag.y;
                const speed = y < edge ? -Math.ceil(14 * Math.max(0, (edge - y) / edge))
                    : y > window.innerHeight - edge ? Math.ceil(14 * Math.max(0, (y - window.innerHeight + edge) / edge)) : 0;
                if (speed) window.scrollBy(0, speed);
                this.updateDropTarget();
                this._dragFrame = requestAnimationFrame(() => this.scrollWhileDragging());
            },
            /** Un destino inválido permite reintentar sin colocar cifras ni modificar el avance. */
            endTokenDrag(event) {
                if (!this.drag || event.pointerId !== this.drag.pointerId) return;
                this.drag.x = event.clientX;
                this.drag.y = event.clientY;
                const moved = this.drag.active;
                const validDrop = this.updateDropTarget();
                const stepId = this.drag.stepId;
                this.cancelTokenDrag();
                if (validDrop) this.placeDigit(stepId);
                else if (moved) this.feedbackMessage = '¡Casi! Lleva la ficha a la casilla que brilla. También puedes tocar la casilla.';
            },
            /** Libera la captura y el bucle de animación al soltar, cancelar o cambiar de paso. */
            cancelTokenDrag(event) {
                if (event && (!this.drag || event.pointerId !== this.drag.pointerId)) return;
                const pointerId = this.drag ? this.drag.pointerId : null;
                const source = this._dragSource;
                this.drag = null;
                this._dragSource = null;
                if (this._dragFrame && typeof cancelAnimationFrame !== 'undefined') cancelAnimationFrame(this._dragFrame);
                this._dragFrame = null;
                if (source && pointerId !== null && source.hasPointerCapture(pointerId)) source.releasePointerCapture(pointerId);
            },
            /** Mantiene los puntos obtenidos al avanzar; al final inicia un ciclo nuevo. */
            nextExercise() {
                if (!this.isExerciseComplete) return;
                this.audio('detener');
                this.clearNotices();
                if (this.isSessionComplete) {
                    if (this.serverMode && !this.pointsSaved) this.registerCyclePoints();
                    else this.startRound();
                    return;
                }
                this.exerciseIndex++;
                this.levelId = LEVELS[this.exerciseIndex].id;
                this.stepIndex = 0;
                this.resetStep();
                this.saveProgress();
                this.focusCurrentStep();
            },
            /** El teclado físico complementa al teclado numérico y respeta las ventanas abiertas. */
            handleKeydown(event) {
                if (event.key === 'Escape' && this.drag) { this.cancelTokenDrag(); return; }
                if ((this.serverMode && !this.cycleReady) || this.helpOpen || this.groupsOpen || this.hintOpen || event.ctrlKey || event.metaKey || event.altKey || this.currentStep.type !== 'answer' || this.stepSolved) return;
                if (event.target && event.target.tagName === 'INPUT') return;
                if (/^[0-9]$/.test(event.key)) { event.preventDefault(); this.appendDigit(Number(event.key)); }
                if (event.key === 'Backspace') { event.preventDefault(); this.eraseDigit(); }
            },
            focusAnswer() {
                this.$nextTick(() => {
                    if (this.$refs.answerInput) this.$refs.answerInput.focus({ preventScroll: true });
                });
            },
            /** Enfoca el control activo sin competir con SweetAlert; en móvil lo acerca a la vista. */
            focusCurrentStep() {
                this.$nextTick(() => {
                    if (this.resultOpen) return;
                    const root = this.$refs.appRoot;
                    const target = this.isExerciseComplete ? this.$refs.nextButton
                        : this.currentStep.type === 'place' ? (root ? root.querySelector('.is-target') : null) : this.$refs.answerInput;
                    if (!target) return;
                    target.focus({ preventScroll: true });
                    // Mantiene juntas las instrucciones y el control activo en pantallas pequeñas.
                    if (typeof window !== 'undefined' && window.matchMedia('(max-width: 767.98px)').matches) {
                        const card = target.closest(this.currentStep.type === 'place' ? '.operation-card' : '.coach-card');
                        if (card) card.scrollIntoView({ block: 'start', behavior: 'auto' });
                    }
                });
            },
            /** Guarda avance y datos del reintento antes de cualquier petición de recompensa. */
            saveProgress() {
                try {
                    localStorage.setItem(STORAGE_KEY, JSON.stringify({
                        version: 2, levelId: this.levelId, exercises: this.exercises,
                        exerciseIndex: this.exerciseIndex, stepIndex: this.stepIndex, stepSolved: this.stepSolved,
                        ownerId: this.serverUserId, cycleId: this.cycleId, cycleRequestKey: this.cycleRequestKey,
                        cycleAnswers: this.cycleAnswers, pointsSaved: this.pointsSaved
                    }));
                    this.storageAvailable = true;
                } catch (error) { this.storageAvailable = false; }
            },
            /**
             * Restaura únicamente ciclos válidos de versión 2, con un ejercicio de cada tipo.
             * Descarta el antiguo formato de cinco retos; el almacenamiento bloqueado no impide jugar.
             */
            restoreProgress() {
                try {
                    const saved = JSON.parse(localStorage.getItem(STORAGE_KEY));
                    if (this.serverMode && (!saved || saved.ownerId !== this.serverUserId)) return;
                    if (!saved || saved.version !== 2 || !LEVELS.some(level => level.id === saved.levelId) ||
                        !Array.isArray(saved.exercises) || saved.exercises.length !== SESSION_SIZE ||
                        !saved.exercises.every((exercise, index) => belongsToLevel(exercise, LEVELS[index].id)) ||
                        !Number.isInteger(saved.exerciseIndex) || saved.exerciseIndex < 0 || saved.exerciseIndex >= SESSION_SIZE ||
                        saved.levelId !== LEVELS[saved.exerciseIndex].id ||
                        !Number.isInteger(saved.stepIndex) || saved.stepIndex < 0 || typeof saved.stepSolved !== 'boolean') return;
                    const steps = buildSteps(saved.exercises[saved.exerciseIndex]);
                    if (saved.stepIndex > steps.length || (saved.stepSolved && (!steps[saved.stepIndex] || steps[saved.stepIndex].type !== 'answer'))) return;
                    this.levelId = saved.levelId;
                    this.exercises = saved.exercises.map(exercise => ({ a: exercise.a, b: exercise.b }));
                    this.exerciseIndex = saved.exerciseIndex;
                    // Una respuesta ya comprobada se reanuda en el paso siguiente.
                    this.stepIndex = saved.stepIndex + (saved.stepSolved ? 1 : 0);
                    this.stepSolved = false;
                    this.cycleId = Number.isInteger(saved.cycleId) && saved.cycleId > 0 ? saved.cycleId : null;
                    this.cycleRequestKey = typeof saved.cycleRequestKey === 'string' ? saved.cycleRequestKey : null;
                    this.cycleAnswers = Array.isArray(saved.cycleAnswers) ? saved.cycleAnswers : [];
                    this.pointsSaved = saved.pointsSaved === true;
                    return true;
                } catch (error) {
                    // Un guardado dañado o un navegador sin almacenamiento permite seguir jugando.
                    this.storageAvailable = false;
                }
            },
            /** Abre la pista del paso actual sin alterar la respuesta ni el avance. */
            openHint() {
                this.cancelTokenDrag();
                this.hintOpen = true;
                this.$refs.hintDialog.showModal();
                this.$nextTick(() => { if (this.$refs.hintBody) this.$refs.hintBody.scrollTop = 0; });
            },
            closeHint() {
                this.$refs.hintDialog.close();
                this.onHintClosed();
            },
            // También atiende el cierre nativo con Escape y devuelve el foco al botón de pista.
            onHintClosed() {
                if (!this.hintOpen) return;
                this.hintOpen = false;
                if (this.$refs.hintButton) this.$refs.hintButton.focus({ preventScroll: true });
            },
            /** Ayuda general sobre el proceso, los colores y el ciclo de puntos. */
            openHelp() {
                this.cancelTokenDrag();
                this.helpOpen = true;
                this.$refs.helpDialog.showModal();
            },
            closeHelp() {
                this.$refs.helpDialog.close();
                this.helpOpen = false;
                this.$refs.helpButton.focus({ preventScroll: true });
            },
            /** Representa b grupos de a puntos; cada fila completa contiene diez puntos. */
            openGroups() {
                this.cancelTokenDrag();
                this.groupsOpen = true;
                this.$refs.groupsDialog.showModal();
                this.$nextTick(() => { if (this.$refs.groupsBody) this.$refs.groupsBody.scrollTop = 0; });
            },
            closeGroups() {
                this.$refs.groupsDialog.close();
                this.onGroupsClosed();
            },
            onGroupsClosed() {
                if (!this.groupsOpen) return;
                this.groupsOpen = false;
                if (this.$refs.groupsButton) this.$refs.groupsButton.focus({ preventScroll: true });
            },
            /** Cierra al pulsar fuera del rectángulo del dialog, sin confundirlo con su contenido. */
            onDialogClick(event, kind = 'help') {
                const dialog = { groups: this.$refs.groupsDialog, hint: this.$refs.hintDialog, help: this.$refs.helpDialog }[kind];
                if (event.target !== dialog) return;
                const bounds = event.target.getBoundingClientRect();
                if (event.clientX < bounds.left || event.clientX > bounds.right || event.clientY < bounds.top || event.clientY > bounds.bottom) {
                    if (kind === 'groups') this.closeGroups(); else if (kind === 'hint') this.closeHint(); else this.closeHelp();
                }
            }
        },
        beforeUnmount() {
            this.cancelTokenDrag();
            this.clearNotices();
        },
        mounted() {
            document.title = 'Multiplica paso a paso | En Línea Editores';
            const restored = this.restoreProgress();
            if (this.serverMode) {
                if (restored && this.cycleId && ((this.isSessionComplete && !this.pointsSaved) ||
                    (!this.isSessionComplete && (this.exerciseIndex > 0 || this.stepIndex > 0)))) {
                    this.startServerCycle(true);
                } else {
                    // Conserva la clave si el primer inicio perdió su respuesta, pero no un ciclo ya emitido.
                    if (this.cycleId) this.cycleRequestKey = null;
                    this.cycleId = null;
                    this.exerciseIndex = 0;
                    this.levelId = 1;
                    this.stepIndex = 0;
                    this.cycleAnswers = [];
                    this.pointsSaved = false;
                    this.startServerCycle(false);
                }
                return;
            }
            // Solo reanuda partidas a medias. Un ciclo sin empezar o terminado se sortea de nuevo.
            if (restored && (this.isSessionComplete || (this.exerciseIndex === 0 && this.stepIndex === 0))) {
                this.startRound();
            } else {
                this.saveProgress();
            }
        }
    }).mount('#multiplicarApp');
})();
</script>
