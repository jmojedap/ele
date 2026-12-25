<?php
    // Vista del juego: estilos propios, plantilla Vue y lógica al final del documento.
    // La plantilla miniapps carga Vue 3, SweetAlert2 y el componente MiniappAudio.
    $this->load->view('miniapps/2026/multiplicar/multiplicar_style_v');
?>

<div id="multiplicarApp" v-cloak>
<main class="multiply-app" @keydown="handleKeydown" ref="appRoot">
    <header class="multiply-header">
        <a class="multiply-brand" href="#multiplicarApp" aria-label="Multiplica paso a paso, inicio">
            <span class="brand-symbol" aria-hidden="true">×</span>
            <h1>Multiplica<span class="brand-dot">.</span></h1>
        </a>
        <div class="header-actions">
            <span class="format-badge">2 cifras × 1 cifra</span>
            <miniapp-audio ref="audioMiniapp"></miniapp-audio>
            <button type="button" class="help-button" @click="openHelp" ref="helpButton" aria-label="Cómo jugar">
                <span aria-hidden="true">?</span> Ayuda
            </button>
        </div>
    </header>

    <nav class="level-picker" aria-label="Los tres retos del ciclo">
        <button v-for="level in levels" :key="level.id" type="button"
            class="level-button" :class="{ 'is-selected': levelId === level.id, 'is-complete': level.id <= completedCount }"
            :disabled="(serverMode && !cycleReady) || (level.id !== levelId && !(isExerciseComplete && level.id === levelId + 1))"
            :aria-pressed="levelId === level.id" @click="selectLevel(level.id)">
            <span class="level-number">{{ level.id }}</span>
            <span class="level-copy"><strong>{{ level.title }}</strong><small>{{ level.points }} {{ level.points === 1 ? 'punto' : 'puntos' }}</small></span>
            <span class="level-check" v-if="level.id <= completedCount" aria-label="Completado">✓</span>
        </button>
    </nav>

    <div class="round-progress">
        <strong>{{ isSessionComplete ? '¡Ciclo completo!' : 'Reto ' + (exerciseIndex + 1) + ' de ' + sessionSize }}</strong>
        <div class="point-summary">
            <span v-if="serverMode" class="score-counter account-score" role="status" aria-live="polite" aria-atomic="true"><span aria-hidden="true">★</span> Total: {{ accountPoints === null ? '…' : accountPoints }} puntos</span>
            <span class="score-counter cycle-score" role="status" aria-live="polite" aria-atomic="true">Ciclo: {{ points }} / {{ maxPoints }} puntos</span>
        </div>
    </div>

    <section v-if="serverMode && !cycleReady" class="cycle-loading" role="status" aria-live="polite">
        <p>{{ initializing ? 'Preparando tus tres retos…' : cycleError }}</p>
        <button v-if="!initializing" type="button" class="primary-button" @click="startServerCycle(cycleStartResume)">Reintentar</button>
        <button v-if="!initializing && cycleStartResume" type="button" class="hint-toggle" @click="restartUnavailableCycle">Empezar otra partida</button>
    </section>
    <div v-if="!serverMode || cycleReady" class="multiply-workspace">
        <section class="operation-card" aria-labelledby="operation-title">
            <div class="card-heading">
                <h2 id="operation-title">Tu multiplicación</h2>
                <span class="operation-badge">{{ exercise.a }} × {{ exercise.b }}</span>
            </div>

            <div class="operation-board" :class="{ 'is-finished': isExerciseComplete }" :aria-label="'Multiplicación en columnas: ' + exercise.a + ' por ' + exercise.b">
                <div class="board-row column-labels" aria-hidden="true">
                    <span></span>
                    <span :class="{ 'is-muted': levelId !== 3, 'is-column-active': activeColumn === 'hundreds' }">C<small>centenas</small></span>
                    <span :class="{ 'is-column-active': activeColumn === 'tens' }">D<small>decenas</small></span>
                    <span :class="{ 'is-column-active': activeColumn === 'units' }">U<small>unidades</small></span>
                </div>
                <div class="board-row carry-row">
                    <span></span><span></span>
                    <div class="carry-container">
                        <small v-if="carryPlaced || currentStep.id === 'carry'" class="carry-label">llevas</small>
                        <button v-if="carry > 0" type="button" class="carry-slot"
                            :class="{ 'is-target': currentStep.id === 'carry', 'is-filled': carryPlaced, 'is-drop-hover': drag && drag.overTarget && currentStep.id === 'carry' }"
                            :disabled="currentStep.id !== 'carry'" @click="placeDigit('carry')"
                            :aria-label="carryPlaced ? 'Llevas ' + carry + (carry === 1 ? ' decena' : ' decenas') : currentStep.id === 'carry' ? 'Colocar ' + carry + (carry === 1 ? ' decena que llevas' : ' decenas que llevas') : 'Casilla de las llevadas'">
                            {{ carryPlaced ? carry : currentStep.id === 'carry' ? '+' : '' }}
                        </button>
                    </div>
                    <span></span>
                </div>
                <div class="board-row operand-row" aria-hidden="true">
                    <span></span><span></span>
                    <span class="operand-digit" :class="{ 'factor-primary': currentStep.id === 'tensMultiply' }">{{ tens }}</span>
                    <span class="operand-digit" :class="{ 'factor-primary': currentStep.id === 'unitsMultiply' }">{{ units }}</span>
                </div>
                <div class="board-row multiplier-row" aria-hidden="true">
                    <span class="times-sign">×</span><span></span><span></span>
                    <span class="operand-digit" :class="{ 'factor-secondary': isMultiplicationStep }">{{ exercise.b }}</span>
                </div>
                <div class="board-rule" aria-hidden="true"></div>
                <div class="board-row result-row">
                    <span></span>
                    <button v-if="levelId === 3" type="button" class="result-slot"
                        :class="{ 'is-target': currentStep.id === 'placeHundreds', 'is-filled': hundredsPlaced, 'is-drop-hover': drag && drag.overTarget && currentStep.id === 'placeHundreds' }"
                        :disabled="currentStep.id !== 'placeHundreds'" @click="placeDigit('placeHundreds')"
                        :aria-label="hundredsPlaced ? hundredsResult + (hundredsResult === 1 ? ' centena' : ' centenas') + ' en el resultado' : 'Colocar la cifra de las centenas'">
                        {{ hundredsPlaced ? hundredsResult : '·' }}
                    </button>
                    <span v-else></span>
                    <button type="button" class="result-slot"
                        :class="{ 'is-target': currentStep.id === 'placeTens', 'is-filled': tensPlaced, 'is-drop-hover': drag && drag.overTarget && currentStep.id === 'placeTens' }"
                        :disabled="currentStep.id !== 'placeTens'" @click="placeDigit('placeTens')"
                        :aria-label="tensPlaced ? tensResult + (tensResult === 1 ? ' decena' : ' decenas') + ' en el resultado' : 'Colocar la cifra de las decenas'">
                        {{ tensPlaced ? tensResult : '·' }}
                    </button>
                    <button type="button" class="result-slot"
                        :class="{ 'is-target': currentStep.id === 'placeUnits', 'is-filled': unitsPlaced, 'is-drop-hover': drag && drag.overTarget && currentStep.id === 'placeUnits' }"
                        :disabled="currentStep.id !== 'placeUnits'" @click="placeDigit('placeUnits')"
                        :aria-label="unitsPlaced ? unitsResult + (unitsResult === 1 ? ' unidad' : ' unidades') + ' en el resultado' : 'Colocar la cifra de las unidades'">
                        {{ unitsPlaced ? unitsResult : '·' }}
                    </button>
                </div>
            </div>

            <div class="board-caption" :class="{ 'is-celebrating': isExerciseComplete }">
                <span aria-hidden="true">{{ isExerciseComplete ? '✦' : '↖' }}</span>
                {{ isExerciseComplete ? '¡Cada paso cuenta, y lo lograste!' : currentStep.type === 'place' ? 'Arrastra la ficha aquí o toca la casilla' : activeColumn === 'units' ? 'Empezamos por las unidades' : currentStep.id === 'addCarry' ? 'Recuerda las decenas que llevabas' : 'Seguimos con las decenas' }}
            </div>
            <div class="place-value-key"><span><i class="key-dot units-key"></i> Unidades</span><span><i class="key-dot tens-key"></i> Decenas</span><span v-if="levelId === 3"><i class="key-dot hundreds-key"></i> Centenas</span></div>
            <button type="button" class="groups-open-button" @click="openGroups" ref="groupsButton" aria-haspopup="dialog">
                <span class="groups-button-icon" aria-hidden="true">⠿</span> Ver con grupos
            </button>
        </section>

        <section class="coach-card" aria-label="Resuelve paso a paso">
            <template v-if="!isExerciseComplete">
                <div class="step-heading">
                    <span class="step-tag">PASO {{ stepIndex + 1 }} DE {{ steps.length }}</span>
                    <span class="step-track" aria-hidden="true"><i :style="{ width: (stepIndex / steps.length * 100) + '%' }"></i></span>
                </div>
                <div class="coach-heading">
                    <span class="coach-face" aria-hidden="true"><i></i><i></i><b></b></span>
                    <h2>{{ currentStep.title }}</h2>
                </div>
                <p class="step-description" id="step-description">{{ currentStep.description }}</p>

                <template v-if="currentStep.type === 'answer'">
                    <div class="answer-equation">
                        <span v-if="isMultiplicationStep" class="equation-product">
                            <span class="equation-factor factor-secondary">{{ exercise.b }}</span>
                            <span>×</span>
                            <span class="equation-factor factor-primary">{{ hintDigit }}</span>
                            <span class="equation-equals">=</span>
                        </span>
                        <span v-else-if="currentStep.id === 'addCarry'" class="equation-product">
                            <span>{{ tens * exercise.b }}</span>
                            <span>+</span>
                            <span class="equation-factor carry-number">{{ carry }}</span>
                            <span class="equation-equals">=</span>
                        </span>
                        <span v-else>{{ currentStep.expression }} <span class="equation-equals">=</span></span>
                        <label class="sr-only" for="multiply-answer">{{ currentStep.title }}. {{ currentStep.expression }}. Tu respuesta</label>
                        <input id="multiply-answer" ref="answerInput" type="text" inputmode="none" pattern="[0-9]*" maxlength="2" autocomplete="off"
                            :value="answer" @input="onAnswerInput" @keydown.enter.prevent="submitOrContinue"
                            :readonly="stepSolved" :class="{ 'is-correct': stepSolved, 'has-error': feedbackTone === 'retry' }"
                            :aria-invalid="feedbackTone === 'retry' ? 'true' : 'false'" aria-describedby="step-description answer-feedback retry-notice" placeholder="?">
                        <span v-if="stepSolved" class="answer-check" aria-hidden="true">✓</span>
                    </div>
                    <div class="number-pad" aria-label="Teclado numérico">
                        <button v-for="digit in [1,2,3,4,5,6,7,8,9]" :key="digit" type="button" :disabled="stepSolved" @mousedown.prevent @click="appendDigit(digit)">{{ digit }}</button>
                        <button type="button" class="pad-action" :disabled="stepSolved || !answer" @mousedown.prevent @click="clearAnswer" aria-label="Borrar toda la respuesta">Borrar</button>
                        <button type="button" :disabled="stepSolved" @mousedown.prevent @click="appendDigit(0)">0</button>
                        <button type="button" class="pad-action" :disabled="stepSolved || !answer" @mousedown.prevent @click="eraseDigit" aria-label="Borrar la última cifra">⌫</button>
                    </div>
                </template>

                <div v-else class="placement-guide" :class="{ 'has-carry': currentStep.id === 'carry', 'has-split': placementDigits.length > 1 }">
                  <div class="placement-digits">
                    <div v-for="digit in placementDigits" :key="digit.id" class="placement-digit" :class="[digit.column, { 'is-carry-digit': digit.isCarry }]">
                    <small v-if="digit.label">{{ digit.label }}</small>
                    <button type="button" class="number-token" :class="[digit.column, { 'is-dragging': digit.active && drag && drag.active, 'is-carry': digit.isCarry, 'is-placed': digit.placed }]"
                        :disabled="!digit.active"
                        :aria-label="digit.placed ? digit.value + ' ya colocado' : !digit.active ? digit.value + (currentStep.id === 'placeTens' ? ': primero coloca las decenas' : ': primero coloca las unidades') : 'Arrastrar ' + digit.value + ' a su casilla. También puedes colocarlo con Enter o espacio.'"
                        @pointerdown="digit.active && startTokenDrag($event)" @pointermove="moveTokenDrag" @pointerup="endTokenDrag"
                        @pointercancel="cancelTokenDrag" @lostpointercapture="cancelTokenDrag" @dragstart.prevent
                        @keydown.enter.prevent="placeDigit(digit.id)" @keydown.space.prevent="placeDigit(digit.id)">{{ digit.value }}</button>
                    </div>
                  </div>
                    <div><strong>{{ currentStep.tokenLabel }}</strong><span>Arrastra la ficha a su casilla o toca la casilla.</span></div>
                    <span class="placement-arrow" aria-hidden="true">↖</span>
                </div>

                <div v-if="currentStep.id === 'carry'" class="regroup-demo" aria-label="10 unidades forman 1 decena">
                    <span class="ten-dots" aria-hidden="true"><i v-for="dot in 10" :key="dot"></i></span>
                    <span aria-hidden="true">→</span><span class="ten-rod" aria-hidden="true"></span>
                    <span>10 unidades<br><strong>1 decena</strong></span>
                </div>

                <p id="answer-feedback" class="answer-feedback" :class="feedbackTone" role="status" aria-live="polite" aria-atomic="true">
                    <span v-if="feedbackTone === 'success'" aria-hidden="true">✓ </span>{{ feedbackMessage || 'Piensa con calma. ¡Puedes hacerlo!' }}
                </p>

                <button v-if="currentStep.type === 'answer'" type="button" class="primary-button" :disabled="!answer" @click="submitOrContinue">
                    Comprobar <span aria-hidden="true">✓</span>
                </button>

                <button type="button" class="hint-toggle" @click="openHint" ref="hintButton" aria-haspopup="dialog" aria-controls="multiply-hint">
                    <span aria-hidden="true">✧</span> Dame una pista
                </button>
            </template>

            <div v-else class="completion-panel" role="status" aria-live="polite">
                <div class="celebration-star" aria-hidden="true"><span>★</span><i>✦</i><b>✧</b></div>
                <p class="eyebrow">¡UN NUEVO LOGRO!</p>
                <h2>{{ isSessionComplete ? '¡Completaste el ciclo!' : '¡Lo hiciste muy bien!' }}</h2>
                <p>Multiplicaste paso a paso y llegaste al resultado.</p>
                <div class="completed-equation">{{ exercise.a }} × {{ exercise.b }} = <strong>{{ exercise.a * exercise.b }}</strong></div>
                <p class="earned-points">+{{ currentLevel.points }} {{ currentLevel.points === 1 ? 'punto' : 'puntos' }}</p>
                <p class="completion-note">{{ isSessionComplete ? (serverMode ? (savingPoints ? 'Guardando tus puntos…' : pointsSaved ? 'Registro de puntos confirmado.' : cycleSaveError) : '¡Ganaste ' + points + ' puntos en total!') : 'Ahora sigue: ' + levels[exerciseIndex + 1].title.toLowerCase() + '.' }}</p>
                <button type="button" class="primary-button" :disabled="savingPoints" @click="nextExercise" ref="nextButton">{{ savingPoints ? 'Guardando…' : isSessionComplete ? (serverMode && !pointsSaved ? 'Reintentar puntos' : 'Volver a jugar') : 'Siguiente reto' }} <span aria-hidden="true">→</span></button>
            </div>
        </section>
    </div>


    <dialog id="multiply-hint" ref="hintDialog" class="learning-dialog hint-dialog" :class="{ 'has-visual': isMultiplicationStep }" @close="onHintClosed" @click="onDialogClick($event, 'hint')" aria-labelledby="hint-title" aria-describedby="hint-text">
        <div class="learning-shell">
          <header class="learning-header">
            <h2 id="hint-title">Pista</h2>
            <button type="button" class="learning-close" @click="closeHint" aria-label="Cerrar pista">×</button>
          </header>
          <div class="learning-body hint-body" ref="hintBody">
            <p id="hint-text">{{ currentStep.hint }}</p>
            <div v-if="hintOpen && isMultiplicationStep" class="hint-visual-sum">
              <div class="hint-groups" :style="{ '--hint-columns': exercise.b === 4 ? 2 : Math.min(exercise.b, 3) }">
                <div v-for="group in exercise.b" :key="group" class="hint-group" :aria-label="'Grupo ' + group + ': ' + hintDigit + (currentStep.id === 'unitsMultiply' ? ' unidades' : ' decenas')">
                    <span class="group-items" :class="{ 'are-tens': currentStep.id === 'tensMultiply' }" aria-hidden="true"><i v-for="item in hintDigit" :key="item"></i><em v-if="hintDigit === 0">0</em></span>
                    <small>{{ hintDigit }} {{ currentStep.id === 'unitsMultiply' ? (hintDigit === 1 ? 'unidad' : 'unidades') : (hintDigit === 1 ? 'decena' : 'decenas') }}</small>
                </div>
              </div>
              <span class="hint-equals" aria-hidden="true">=</span>
              <section class="hint-result" :class="{ 'is-tens': hintResult.isTens }" aria-label="Cuenta los puntos para encontrar el total">
                <strong>¿Cuántos hay?</strong>
                <div class="hint-result-points" aria-hidden="true">
                    <div v-for="row in hintResult.rows" :key="row" class="dot-row"><i v-for="point in 10" :key="point" class="group-dot"></i></div>
                    <div v-if="hintResult.remainder > 0" class="dot-row"><i v-for="point in hintResult.remainder" :key="point" class="group-dot is-unit"></i></div>
                </div>
                <small v-if="hintResult.isTens">Cada punto representa una decena.</small>
              </section>
            </div>
            <p v-if="isMultiplicationStep" class="hint-addition">{{ repeatedAddition }} = ?</p>
          </div>
          <footer class="learning-footer">
            <button type="button" class="primary-button" @click="closeHint">Volver al ejercicio</button>
          </footer>
        </div>
    </dialog>
    <dialog ref="helpDialog" class="multiply-help" @close="helpOpen = false" @click="onDialogClick" aria-labelledby="help-title">
        <div class="help-content">
            <button type="button" class="close-help" @click="closeHelp" aria-label="Cerrar ayuda">×</button>
            <h2 id="help-title">¿Cómo practico?</h2>
            <p class="help-intro">Aprende a multiplicar, como en 23 × 2, un paso a la vez.</p>
            <ol class="help-steps">
                <li><strong>Mira los números de colores.</strong> Empieza por las unidades. Los mismos colores te muestran qué números multiplicar.</li>
                <li><strong>Escribe y pulsa «Comprobar».</strong> Usa los botones o tu teclado. Si aciertas, avanzas. Si te equivocas, puedes volver a intentarlo.</li>
                <li><strong>Coloca cada cifra.</strong> Arrastra la ficha a la casilla que brilla. También puedes tocar la casilla. Si ves dos fichas, coloca primero la que está lista.</li>
            </ol>
            <ul class="help-tools" aria-label="Ayudas para practicar">
                <li><strong>Dame una pista</strong><span>Te ayuda con el paso en el que estás. Puedes contar los puntos para encontrar la respuesta.</span></li>
                <li><strong>Ver con grupos</strong><span>Muestra toda la multiplicación con puntos: filas verdes de diez y unidades moradas.</span></li>
            </ul>
            <details class="worked-example">
                <summary>¿Qué significa «llevas»?</summary>
                <p class="carry-help-example">Por ejemplo, 6 × 7 = 42. Son <strong>4 decenas y 2 unidades</strong>.</p>
                <p class="carry-help-example">Coloca el <strong>2</strong> en las unidades y luego lleva el <strong class="carry-help-number">4 rosa</strong> arriba. Cuando trabajes con las decenas, suma ese <strong class="carry-help-number">4</strong>.</p>
            </details>
            <p class="help-footnote">Resuelve un reto de cada tipo: sin llevadas (1 punto), con llevadas (2 puntos) y hasta centenas (4 puntos). ¡Puedes ganar 7 puntos y volver a jugar!</p>
            <button type="button" class="primary-button" @click="closeHelp">¡A practicar! →</button>
        </div>
    </dialog>
    <dialog ref="groupsDialog" class="learning-dialog groups-dialog" :style="{ '--group-columns': exercise.b <= 4 ? exercise.b : Math.ceil(exercise.b / 2) }" @close="onGroupsClosed" @click="onDialogClick($event, 'groups')"
        aria-labelledby="groups-title">
        <div class="learning-shell groups-shell">
            <header class="learning-header groups-header">
                <div class="groups-heading">
                    <h2 id="groups-title">{{ exercise.b }} grupos de {{ exercise.a }}</h2>
                    <div class="groups-legend" aria-hidden="true"><span><i class="group-dot"></i> Decenas</span><span><i class="group-dot is-unit"></i> Unidades</span></div>
                </div>
                <button type="button" class="learning-close" @click="closeGroups" aria-label="Cerrar ayuda visual">×</button>
            </header>
            <div class="learning-body groups-body" ref="groupsBody">
                <div v-if="groupsOpen" class="direct-groups">
                    <section v-for="group in exercise.b" :key="group" class="dot-group" :aria-label="'Grupo ' + group + ': ' + exercise.a + ' puntos'">
                        <div v-for="row in tens" :key="'ten-' + row" class="dot-row" :aria-label="'Decena ' + row + ': 10 puntos'">
                            <i v-for="point in 10" :key="point" class="group-dot" aria-hidden="true"></i>
                        </div>
                        <div v-if="units > 0" class="dot-row" :aria-label="units + (units === 1 ? ' unidad' : ' unidades')">
                            <i v-for="point in units" :key="point" class="group-dot is-unit" aria-hidden="true"></i>
                        </div>
                    </section>
                </div>
            </div>
        </div>
    </dialog>
    <div v-if="drag && drag.active" class="number-token drag-ghost" :class="[drag.column, { 'is-carry': drag.stepId === 'carry' }]"
        :style="{ left: drag.x + 'px', top: drag.y + 'px' }" aria-hidden="true">{{ drag.digit }}</div>
    <div class="success-toast" :class="{ 'is-visible': successNotice }" role="status" aria-live="polite" aria-atomic="true"><span v-if="successNotice">✓ {{ successNotice }}</span></div>
    <div id="retry-notice" class="retry-toast" :class="{ 'is-visible': retryNotice }" role="status" aria-live="polite" aria-atomic="true"><span v-if="retryNotice">{{ retryNotice }}</span></div>
</main>
</div>
<noscript><p class="alert alert-info">Activa JavaScript en tu navegador para practicar las multiplicaciones paso a paso.</p></noscript>
<?php $this->load->view('miniapps/2026/multiplicar/multiplicar_vue_v') ?>
