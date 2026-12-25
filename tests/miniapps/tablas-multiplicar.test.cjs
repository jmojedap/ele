// Run: node --test tests/miniapps/tablas-multiplicar.test.cjs
const { test } = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const vm = require('node:vm');

const source = fs.readFileSync(path.join(__dirname,
    '../../application/views/miniapps/2026/tablas_multiplicar/tablas_multiplicar_vue_v.php'), 'utf8')
    .replace(/^<script>\s*/, '').replace(/\s*<\/script>\s*$/, '');

function fixture(random, overrides = {}) {
    let options, now = 1000, nextTimer = 0, selected = 0;
    const timers = new Map(), events = new Map(), audio = [], ticks = [];
    const listen = (name, fn) => events.set(name, fn);
    const unlisten = (name, fn) => { if (events.get(name) === fn) events.delete(name); };
    vm.runInNewContext(source, {
        Date: { now: () => now },
        Math: random ? Object.assign(Object.create(Math), { random }) : Math,
        MiniappAudio: {},
        window: {
            setInterval(fn, delay) { assert.equal(delay, 100); timers.set(++nextTimer, fn); return nextTimer; },
            clearInterval(id) { timers.delete(id); },
            addEventListener: listen, removeEventListener: unlisten
        },
        document: { title: '', addEventListener: listen, removeEventListener: unlisten },
        createApp(config) { options = config; return { mount() {} }; },
        ...overrides
    });
    const app = options.data();
    app.$nextTick = fn => ticks.push(fn);
    app.$refs = {
        answerInput: { focus() {}, select() { selected++; } }, resultTitle: { focus() {} },
        audioMiniapp: { preparar() { audio.push('prepare'); }, detener() { audio.push('stop'); }, reproducir(effect) { audio.push(effect); } }
    };
    for (const [name, fn] of Object.entries(options.methods)) app[name] = fn.bind(app);
    for (const [name, getter] of Object.entries(options.computed)) Object.defineProperty(app, name, { get: getter.bind(app) });
    const flush = () => { while (ticks.length) ticks.shift()(); };
    options.mounted.call(app);
    return {
        app, options, timers, events, audio, flush,
        selected: () => selected,
        elapse(ms, runTimer = true) { now += ms; if (runTimer) for (const fn of timers.values()) fn(); flush(); }
    };
}

test('ready screen waits for an explicit start and renders a complete 10 by 10 grid', () => {
    const f = fixture();
    assert.equal(f.app.status, 'idle');
    assert.equal(f.app.secondsLeft, 60);
    assert.equal(f.timers.size, 0);
    assert.equal(f.audio.length, 0, 'No sounds on load');
    assert.equal(f.app.cells.length, 100);
    assert.equal(new Set(f.app.cells.map(c => c.column + ',' + c.row)).size, 100);
    f.app.answer = '24';
    f.app.checkAnswer();
    assert.equal(f.app.points, 0);
    f.elapse(60000);
    assert.equal(f.app.secondsLeft, 60);
    f.app.startRound(); f.flush();
    assert.equal(f.app.status, 'playing');
    assert.equal(f.timers.size, 1);
});

function attachHintPlane(f, scale = 1) {
    const matrix = { a: 1 / scale, b: 0, inverse: () => ({}) };
    const plane = {
        getScreenCTM: () => matrix,
        createSVGPoint() { return { x: 0, y: 0, matrixTransform() { return { x: this.x * scale, y: this.y * scale }; } }; },
        contains: target => target === plane
    };
    f.app.$refs.hintPlane = plane;
    return plane;
}

test('hint maps every cell from a scaled SVG without changing answers, points, clock or question', () => {
    const f = fixture(); f.app.startRound(); f.flush();
    attachHintPlane(f, 2.5);
    const original = JSON.stringify({ answer: f.app.answer, points: f.app.points, deadline: f.app.deadline,
        remaining: f.app.millisecondsLeft, exercise: f.app.exercise });
    for (let column = 1; column <= 10; column++) for (let row = 1; row <= 10; row++) {
        f.app.onPlanePointer({ pointerType: 'mouse', clientX: (54 + (column - .5) * 36) / 2.5, clientY: (388 - (row - .5) * 36) / 2.5 });
        assert.equal(f.app.hintCell.column, column);
        assert.equal(f.app.hintCell.row, row);
        assert.equal(f.app.hintCell.column * f.app.hintCell.row, column * row);
        assert.equal(f.app.hintGeometry.size, 67.5, 'Hint magnifies with the SVG scale');
    }
    assert.equal(JSON.stringify({ answer: f.app.answer, points: f.app.points, deadline: f.app.deadline,
        remaining: f.app.millisecondsLeft, exercise: f.app.exercise }), original);
    f.app.onPlanePointer({ pointerType: 'mouse', clientX: 0, clientY: 0 });
    assert.equal(f.app.hintCell, null, 'Axes and margins have no selectable cell');
});

test('touch hint persists after lifting the finger, closes outside, and does not intercept scrolling', () => {
    const f = fixture(); const plane = attachHintPlane(f);
    const event = { pointerType: 'touch', clientX: 324, clientY: 262 };
    f.app.onPlanePointer(event, true);
    assert.equal(f.app.hintCell.column * f.app.hintCell.row, 32);
    f.app.onPlaneLeave(event); assert.ok(f.app.hintCell);
    f.app.onPlanePointer({ ...event, clientX: 72 }, false);
    assert.equal(f.app.hintCell.column, 8, 'Touch moves are left to browser scrolling');
    f.events.get('pointerdown')({ target: plane }); assert.ok(f.app.hintCell);
    f.events.get('pointerdown')({ target: {} }); assert.equal(f.app.hintCell, null);
    f.app.onPlanePointer({ ...event, pointerType: 'mouse' });
    f.app.onPlaneLeave({ pointerType: 'mouse' }); assert.equal(f.app.hintCell, null);
});

test('hint supports keyboard limits and is cleared by correct answers, restarting and expiration', () => {
    const f = fixture(); attachHintPlane(f);
    const press = key => f.app.onPlaneKeydown({ key, preventDefault() {} });
    press('End'); assert.equal(f.app.hintCell.column * f.app.hintCell.row, 100);
    press('ArrowUp'); assert.equal(f.app.hintCell.row, 10);
    press('Home'); press('ArrowDown'); press('ArrowLeft');
    assert.equal(f.app.hintCell.column * f.app.hintCell.row, 1);
    press('ArrowRight'); press('ArrowUp');
    assert.equal(f.app.hintCell.column * f.app.hintCell.row, 4);
    press('Escape'); assert.equal(f.app.hintCell, null);
    press('Enter'); assert.ok(f.app.hintCell);
    f.app.startRound(); f.flush(); assert.equal(f.app.hintCell, null);
    f.app.setHint(8, 4); f.app.answer = String(f.app.exercise.a * f.app.exercise.b);
    f.app.checkAnswer(); f.flush(); assert.equal(f.app.hintCell, null);
    f.app.setHint(8, 4); f.elapse(60000);
    assert.equal(f.app.hintCell, null);
    f.app.setHint(8, 4); assert.equal(f.app.hintCell, null, 'Finished rounds cannot open hints');
});

test('focused input follows visual viewport resizing and panning, then removes its listeners', () => {
    const listeners = new Map(), windowListeners = new Map();
    const viewport = {
        height: 640, offsetTop: 0,
        addEventListener(name, fn) { listeners.set(name, fn); },
        removeEventListener(name, fn) { if (listeners.get(name) === fn) listeners.delete(name); }
    };
    const f = fixture(undefined, { window: {
        innerHeight: 640, visualViewport: viewport,
        addEventListener(name, fn) { windowListeners.set(name, fn); },
        removeEventListener(name, fn) { if (windowListeners.get(name) === fn) windowListeners.delete(name); }
    } });
    f.app.onNativeInputFocus();
    assert.equal(f.app.nativeInputFocused, true);
    assert.equal(f.app.visibleHeight, 640);
    // iOS can shrink just visualViewport while innerHeight stays unchanged.
    viewport.height = 300; viewport.offsetTop = 85;
    listeners.get('resize')();
    assert.equal(f.app.visibleHeight, 300);
    assert.equal(f.app.visibleTop, 85);
    viewport.offsetTop = 110; listeners.get('scroll')();
    assert.equal(f.app.visibleTop, 110);
    viewport.height = 640; viewport.offsetTop = 0; listeners.get('resize')();
    assert.equal(f.app.visibleHeight, 640);
    assert.equal(f.app.visibleTop, 0);
    f.options.beforeUnmount.call(f.app);
    assert.equal(listeners.size, 0);
    assert.equal(windowListeners.size, 0);
});

test('authenticated rounds use server questions, save once, and retry the same round after a network error', async () => {
    const calls = [], storage = new Map();
    let failSave = true;
    const f = fixture(undefined, {
        APP_UID: 42, URL_API: '/api/', FormData,
        localStorage: { getItem: key => storage.get(key), setItem: (key, value) => storage.set(key, value), removeItem: key => storage.delete(key) },
        axios: { async post(url, form) {
            calls.push({ url, payload: Object.fromEntries(form) });
            if (url.endsWith('/saldo')) return { data: { puntos_actualizados: true, puntos_actuales: 20 } };
            if (url.endsWith('/estado') && failSave) throw new Error('offline');
            const answered = !url.endsWith('/iniciar');
            return { data: { status: 1, ciclo_id: 123, ejercicio: { a: 10, b: 10 }, numero: answered ? 2 : 1,
                puntos: answered ? 1 : 0, restante: url.endsWith('/estado') ? 0 : 60000,
                guardada: url.endsWith('/estado'), correcta: true, puntos_actualizados: true,
                puntos_actuales: url.endsWith('/estado') ? 21 : 20 } };
        } }
    });
    await f.app.startServerRound(); f.flush();
    assert.equal(f.app.accountPoints, 20);
    assert.equal(f.app.exercise.a, 10);
    f.app.answer = '100';
    await f.app.submitServerAnswer(); f.flush();
    assert.equal(f.app.points, 1);
    assert.equal(f.app.accountPoints, 20, 'Account balance only changes after confirmation');
    f.elapse(60001); await new Promise(setImmediate);
    assert.equal(f.app.pointsSaved, false);
    assert.ok(f.app.saveError);
    assert.equal(storage.size, 1, 'Recovery key survives failed saving');
    failSave = false;
    await f.app.saveRound();
    assert.equal(f.app.pointsSaved, true);
    assert.equal(f.app.accountPoints, 21);
    assert.equal(storage.size, 0);
    const saves = calls.filter(c => c.url.endsWith('/estado'));
    assert.equal(saves.length, 2);
    assert.ok(saves.every(c => c.payload.ciclo_id === '123'));
    await f.app.saveRound();
    assert.equal(calls.filter(c => c.url.endsWith('/estado')).length, 2);
});

test('all 100 factor pairs have the correct shaded area and award exactly one point', () => {
    const f = fixture();
    f.app.startRound(); f.flush();
    for (let a = 1; a <= 10; a++) for (let b = 1; b <= 10; b++) {
        f.app.exercise = { a, b };
        assert.equal(f.app.cells.filter(c => c.column < a && c.row < b).length, a * b);
        const before = f.app.points;
        f.app.answer = String(a * b);
        f.app.checkAnswer();
        assert.equal(f.app.points, before + 1);
        assert.equal(f.app.answer, '');
        assert.ok(f.app.exercise.a !== a || f.app.exercise.b !== b, 'No immediate repeat');
        // A second submission before Vue renders cannot award a second point.
        f.app.answer = String(f.app.exercise.a * f.app.exercise.b);
        f.app.checkAnswer();
        assert.equal(f.app.points, before + 1);
        f.flush();
    }
    assert.equal(f.app.points, 100);
});

test('random generation reaches every pair and remains bounded even with constant randomness', () => {
    let fraction = 0;
    const f = fixture(() => fraction);
    const seen = new Set();
    for (let index = 0; index < 99; index++) {
        fraction = (index + .5) / 99;
        f.app.status = 'idle'; f.app.exercise = { a: 10, b: 10 };
        f.app.startRound(); f.flush();
        seen.add(f.app.exercise.a + ',' + f.app.exercise.b);
        assert.ok(f.app.exercise.a >= 1 && f.app.exercise.a <= 10);
        assert.ok(f.app.exercise.b >= 1 && f.app.exercise.b <= 10);
    }
    fraction = 98.5 / 99;
    f.app.status = 'finished'; f.app.exercise = { a: 1, b: 1 };
    f.app.startRound(); f.flush();
    seen.add(f.app.exercise.a + ',' + f.app.exercise.b);
    assert.equal(seen.size, 100);
    assert.equal(f.timers.size, 1, 'Only the current round keeps a timer');
});

test('incorrect answers preserve the question, award no points and allow a retry', () => {
    const f = fixture();
    f.app.startRound(); f.flush();
    const exercise = f.app.exercise;
    f.app.answer = String(exercise.a * exercise.b + 1);
    f.app.checkAnswer(); f.flush();
    assert.equal(f.app.points, 0);
    assert.equal(f.app.exercise, exercise);
    assert.equal(f.app.feedbackTone, 'retry');
    assert.equal(f.selected(), 1);
    assert.ok(f.audio.includes('respuestaIncorrecta'));
    f.app.onAnswerInput({ target: { value: String(exercise.a * exercise.b) } });
    assert.equal(f.app.feedbackTone, '');
    f.app.checkAnswer(); f.flush();
    assert.equal(f.app.points, 1);
});

test('invalid or empty input never scores; text entry and the keypad support 100 and zero', () => {
    const f = fixture();
    f.app.startRound(); f.flush(); f.app.exercise = { a: 10, b: 10 };
    for (const answer of ['', ' ', '1e2', '100x', '10.0', '-100', '1000']) {
        f.app.answer = answer; f.app.checkAnswer();
        assert.equal(f.app.points, 0, answer);
    }
    const event = { target: { value: 'ab1!0 0x9' } };
    f.app.onAnswerInput(event);
    assert.equal(event.target.value, '100');
    f.app.clearAnswer();
    for (const digit of [1, 0, 0, 9]) f.app.appendDigit(digit);
    assert.equal(f.app.answer, '100');
    f.app.eraseDigit(); assert.equal(f.app.answer, '10');
    f.app.appendDigit(0);
    f.app.submitWithKeyboard({ repeat: true }); assert.equal(f.app.points, 0);
    f.app.submitWithKeyboard({ isComposing: true }); assert.equal(f.app.points, 0);
    f.app.submitWithKeyboard({ repeat: false, isComposing: false }); f.flush();
    assert.equal(f.app.points, 1);
});

test('deadline accepts answers at 30 seconds and just before 60, rejecting at exactly 60 seconds', () => {
    for (const [elapsed, accepted] of [[30000, true], [45000, true], [59999, true], [60000, false], [75000, false]]) {
        const f = fixture(); f.app.startRound(); f.flush();
        f.app.answer = String(f.app.exercise.a * f.app.exercise.b);
        f.elapse(elapsed, false); // Simulate browser throttling: no timer callback before submit.
        f.app.checkAnswer(); f.flush();
        assert.equal(f.app.points, accepted ? 1 : 0);
        assert.equal(f.app.status, accepted ? 'playing' : 'finished');
        if (!accepted) assert.equal(f.timers.size, 0);
    }
});

test('automatic finish preserves the score, blocks input, and restart resets all round state', () => {
    const f = fixture(); f.app.startRound(); f.flush();
    f.app.answer = String(f.app.exercise.a * f.app.exercise.b);
    f.app.checkAnswer(); f.flush();
    f.elapse(50100); assert.equal(f.app.secondsLeft, 10);
    f.elapse(5000); assert.equal(f.app.secondsLeft, 5);
    f.elapse(4900);
    assert.equal(f.app.status, 'finished');
    assert.equal(f.app.secondsLeft, 0);
    assert.equal(f.app.timeProgress, 0);
    assert.equal(f.app.points, 1);
    assert.equal(f.timers.size, 0);
    assert.equal(f.audio.filter(e => e === 'finalCorrecto').length, 1);
    f.app.finishRound();
    f.app.appendDigit(1); assert.equal(f.app.answer, '');
    f.app.answer = String(f.app.exercise.a * f.app.exercise.b); f.app.checkAnswer();
    assert.equal(f.app.points, 1);
    const previous = f.app.exercise;
    f.app.startRound(); f.flush();
    assert.equal(f.app.status, 'playing');
    assert.equal(f.app.points, 0);
    assert.equal(f.app.secondsLeft, 60);
    assert.equal(f.app.answer, '');
    assert.equal(f.app.feedbackMessage, '');
    assert.ok(f.app.exercise.a !== previous.a || f.app.exercise.b !== previous.b);
    f.elapse(1000);
    f.app.startRound();
    assert.equal(f.app.secondsLeft, 59, 'Starting during a round cannot extend it');
    assert.equal(f.timers.size, 1);
});

test('backgrounding does not pause time; navigation and unmount clean up timers and listeners', () => {
    const f = fixture(); f.app.startRound(); f.flush();
    f.elapse(61000, false);
    f.events.get('visibilitychange')(); f.flush();
    assert.equal(f.app.status, 'finished');
    assert.equal(f.app.points, 0);
    assert.match(f.app.resultTitle, /practicando/);
    f.app.startRound(); f.flush();
    f.events.get('pagehide')(); f.flush();
    assert.equal(f.app.status, 'finished');
    assert.equal(f.timers.size, 0);
    f.events.get('pageshow')();
    assert.equal(f.app.status, 'finished', 'Returning from browser history cannot resume an abandoned round');
    f.app.startRound();
    f.options.beforeUnmount.call(f.app);
    assert.equal(f.timers.size, 0);
    assert.equal(f.events.size, 0);
});
