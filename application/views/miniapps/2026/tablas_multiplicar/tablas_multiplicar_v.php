<?php $this->load->view('miniapps/2026/tablas_multiplicar/tablas_multiplicar_style_v') ?>

<div id="tablasMultiplicarApp" v-cloak>
<main class="tables-app" :class="['is-' + status, { 'has-native-input': nativeInputFocused }]"
    :style="{ '--tables-visible-height': visibleHeight + 'px', '--tables-visible-top': visibleTop + 'px' }">
    <header class="tables-header">
        <div class="tables-brand">
            <span class="tables-symbol" aria-hidden="true">×</span>
            <h1>Tablas de multiplicar<span>.</span></h1>
        </div>
        <miniapp-audio ref="audioMiniapp"></miniapp-audio>
    </header>

    <div class="tables-intro">
        <p class="tables-eyebrow">RETO CONTRARRELOJ · DEL 1 AL 10</p>
        <h2>¿Cuántas puedes resolver en 60 segundos?</h2>
        <p>Observa el rectángulo, multiplica sus lados y escribe el resultado. ¡Cada acierto suma un punto!</p>
    </div>

    <section class="tables-scoreboard" aria-label="Estado de la partida">
        <div class="tables-time" :class="{ 'is-urgent': status === 'playing' && secondsLeft <= 10 }">
            <span class="tables-stat-icon" aria-hidden="true">◷</span>
            <div><span class="tables-stat-label">Tiempo restante</span><strong role="timer" aria-live="off">{{ secondsLeft }} <small>s</small></strong></div>
        </div>
        <span class="tables-state" :class="'is-' + status">{{ status === 'playing' ? '¡Vamos, tú puedes!' : status === 'finished' ? 'Partida terminada' : 'Todo listo para empezar' }}</span>
        <span v-if="serverMode" class="tables-account">Total: {{ accountPoints === null ? '…' : accountPoints }} puntos</span>
        <div class="tables-time-track" aria-hidden="true"><span :style="{ width: timeProgress + '%' }"></span></div>
    </section>

    <div class="tables-workspace">
        <section class="tables-plane-card" aria-labelledby="tables-plane-title">
            <div class="tables-card-heading">
                <h3 id="tables-plane-title">La multiplicación en el plano</h3>
                <span class="tables-grid-badge">10 × 10</span>
            </div>
            <svg class="tables-plane" ref="hintPlane" viewBox="0 0 450 450" role="group" tabindex="0"
                aria-labelledby="tables-plane-description" aria-describedby="tables-hint-instructions"
                @pointermove="onPlanePointer($event)" @pointerdown="onPlanePointer($event, true)"
                @pointerleave="onPlaneLeave" @pointercancel="clearHint" @keydown="onPlaneKeydown"
                @blur="hintSource === 'keyboard' && clearHint()">
                <title id="tables-plane-description">{{ exercise.a }} columnas por {{ exercise.b }} filas. Cuenta los cuadrados del rectángulo para encontrar el resultado.</title>
                <rect x="54" y="28" width="360" height="360" rx="2" class="tables-plane-bg"></rect>
                <g aria-hidden="true">
                    <rect v-for="cell in cells" :key="cell.id"
                        :x="54 + cell.column * 36" :y="388 - (cell.row + 1) * 36" width="36" height="36"
                        class="tables-cell" :class="{ 'is-shaded': cell.column < exercise.a && cell.row < exercise.b }"></rect>
                    <rect x="54" y="28" width="360" height="360" rx="2" class="tables-plane-border"></rect>
                    <rect x="54" :y="388 - exercise.b * 36" :width="exercise.a * 36" :height="exercise.b * 36" rx="3" class="tables-area-border"></rect>
                    <text x="38" y="409" class="tables-axis-label">0</text>
                    <text x="414" y="414" class="tables-axis-label">10</text>
                    <text x="32" y="28" class="tables-axis-label">10</text>
                    <text :x="54 + exercise.a * 36" y="414" class="tables-factor-label">{{ exercise.a }}</text>
                    <text x="32" :y="388 - exercise.b * 36" class="tables-factor-label">{{ exercise.b }}</text>
                </g>
                <g v-if="hintCell && status !== 'finished'" class="tables-hint-overlay" aria-hidden="true">
                    <path :d="'M54 ' + hintGeometry.cy + 'H' + hintGeometry.cx + 'V388'" class="tables-hint-guides"></path>
                    <rect :x="hintGeometry.x" :y="hintGeometry.y" width="36" height="36" class="tables-hint-cell"></rect>
                    <rect :x="hintGeometry.cx - hintGeometry.size / 2" :y="hintGeometry.cy - hintGeometry.size / 2"
                        :width="hintGeometry.size" :height="hintGeometry.size" rx="5" class="tables-hint-result-bg"></rect>
                    <text :x="hintGeometry.cx" :y="hintGeometry.cy" :style="{ fontSize: hintGeometry.size * .48 + 'px' }" class="tables-hint-result">{{ hintCell.column * hintCell.row }}</text>
                    <rect :x="hintGeometry.cx - 14" y="395" width="28" height="28" rx="6" class="tables-hint-axis-bg"></rect>
                    <text :x="hintGeometry.cx" y="409" class="tables-hint-axis">{{ hintCell.column }}</text>
                    <rect x="18" :y="hintGeometry.cy - 14" width="28" height="28" rx="6" class="tables-hint-axis-bg"></rect>
                    <text x="32" :y="hintGeometry.cy" class="tables-hint-axis">{{ hintCell.row }}</text>
                </g>
            </svg>
            <span id="tables-hint-instructions" class="tables-sr-only">Pista: pasa el cursor o toca una casilla para ver columna por fila. Con teclado, usa las flechas, Inicio o Fin. Escape cierra la pista.</span>
            <span class="tables-sr-only" role="status" aria-live="polite" aria-atomic="true">{{ hintCell ? 'Pista: ' + hintCell.column + ' por ' + hintCell.row + ' es ' + hintCell.column * hintCell.row : '' }}</span>
            <p class="tables-plane-caption"><span aria-hidden="true"></span>Observa las medidas del rectángulo en los ejes.</p>
            <p class="tables-plane-tip">Cada cuadradito es una unidad. Pasa el cursor o toca una casilla para ver una pista.</p>
        </section>

        <section class="tables-answer-card" aria-labelledby="tables-answer-title">
            <template v-if="status !== 'finished'">
                <p class="tables-eyebrow">{{ status === 'playing' ? 'MULTIPLICACIÓN ' + (points + 1) : 'ASÍ SE JUEGA' }}</p>
                <h3 id="tables-answer-title">{{ status === 'playing' ? '¿Cuál es el resultado?' : 'Prepara tu mente…' }}</h3>
                <div v-if="status === 'playing'" class="tables-earned-bar" role="status" aria-live="polite" aria-atomic="true">
                    <div class="tables-earned-total"><span>Esta partida</span><strong>{{ points }} {{ points === 1 ? 'punto' : 'puntos' }}</strong></div>
                    <div class="tables-earned-stars" ref="earnedStars" aria-hidden="true">
                        <span v-if="points === 0" class="tables-earned-empty">¡Gana tu primera estrella!</span>
                        <span v-for="point in points" :key="point" class="tables-earned-star" :title="'Punto ' + point">★</span>
                    </div>
                </div>
                <form @submit.prevent="checkAnswer" novalidate>
                    <label for="tables-answer">Tu respuesta</label>
                    <input id="tables-answer" ref="answerInput" type="text" inputmode="numeric" pattern="[0-9]*" maxlength="3"
                        autocomplete="off" enterkeyhint="send" placeholder="Escribe aquí" :value="answer"
                        :disabled="status !== 'playing'" :aria-invalid="feedbackTone === 'retry'" aria-describedby="tables-feedback"
                        @focus="onNativeInputFocus" @blur="nativeInputFocused = false"
                        @input="onAnswerInput" @keydown.enter.prevent="submitWithKeyboard">
                    <button v-if="status === 'playing'" class="tables-primary-button" type="submit" :disabled="!answer || answerLocked" @pointerdown.prevent>Comprobar <span aria-hidden="true">↵</span></button>
                </form>
                <div id="tables-feedback" class="tables-feedback" :class="'is-' + feedbackTone" role="status" aria-live="polite" aria-atomic="true">{{ feedbackMessage }}</div>
                <template v-if="status === 'idle'">
                    <ul class="tables-rules">
                        <li><span aria-hidden="true">◷</span> Tienes 60 segundos desde que comienzas.</li>
                        <li><span aria-hidden="true">★</span> Cada acierto vale 1 punto. Los errores no restan.</li>
                        <li><span aria-hidden="true">↵</span> Pulsa Enter o Comprobar para responder.</li>
                    </ul>
                    <button ref="startButton" class="tables-primary-button" type="button" :disabled="initializing" @click="startRound">{{ initializing ? 'Preparando…' : 'Comenzar' }} <span aria-hidden="true">→</span></button>
                </template>
                <template v-else>
                    <p class="tables-keyboard-tip">También puedes usar estos botones:</p>
                    <div class="tables-number-pad" aria-label="Teclado numérico">
                        <button v-for="digit in [1, 2, 3, 4, 5, 6, 7, 8, 9]" :key="digit" type="button" @click="appendDigit(digit)">{{ digit }}</button>
                        <button class="tables-pad-action" type="button" @click="clearAnswer" aria-label="Borrar respuesta">C</button>
                        <button type="button" @click="appendDigit(0)">0</button>
                        <button class="tables-pad-action" type="button" @click="eraseDigit" aria-label="Borrar última cifra">⌫</button>
                    </div>
                </template>
            </template>

            <template v-else>
                <div class="tables-result" role="status" aria-live="polite">
                    <span class="tables-result-icon" aria-hidden="true">★</span>
                    <p class="tables-eyebrow">¡TIEMPO TERMINADO!</p>
                    <h3 id="tables-answer-title" ref="resultTitle" tabindex="-1">{{ resultTitle }}</h3>
                    <div class="tables-result-points">{{ points }}<span>{{ points === 1 ? 'punto' : 'puntos' }}</span></div>
                    <p>{{ resultMessage }}</p>
                    <p class="tables-result-note">{{ points }} {{ points === 1 ? 'multiplicación resuelta' : 'multiplicaciones resueltas' }} en 60 segundos.</p>
                </div>
                <p v-if="serverMode" role="status">{{ savingPoints ? 'Guardando tus puntos…' : pointsSaved ? 'Puntos guardados. Total: ' + accountPoints + ' puntos.' : 'Registro de puntos pendiente.' }}</p>
                <button v-if="serverMode && !pointsSaved" class="tables-primary-button" type="button" :disabled="savingPoints || answerPending" @click="saveRound">Reintentar puntos</button>
                <button v-else class="tables-primary-button" type="button" @click="startRound">Volver a jugar <span aria-hidden="true">↻</span></button>
            </template>
            <p v-if="saveError" class="tables-feedback is-retry" role="alert">{{ saveError }}</p>
            <p v-if="!serverMode" class="tables-plane-tip">Inicia sesión para sumar los puntos a tu cuenta.</p>
        </section>
    </div>
    <p class="tables-bottom-note">Un poco de práctica cada día hace una gran diferencia.</p>
    <span class="tables-sr-only" role="status" aria-live="polite">{{ timeAnnouncement }}</span>
</main>
</div>
<noscript><p class="alert alert-info">Activa JavaScript para practicar las tablas de multiplicar.</p></noscript>
<?php $this->load->view('miniapps/2026/tablas_multiplicar/tablas_multiplicar_vue_v') ?>
