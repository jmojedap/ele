// Run with: node --test tests/miniapps/multiplicar.test.cjs
const { test } = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const vm = require('node:vm');

const source = fs.readFileSync(path.join(__dirname, '../../application/views/miniapps/2026/multiplicar/multiplicar_vue_v.php'), 'utf8')
    .replace(/^<script>\s*/, '').replace(/\s*<\/script>\s*$/, '');
const storageKey = 'multiplica.paso-a-paso.v1';

// Reproducible examples keep the step, drag and audio checks readable.
function exampleRandom() {
    let call = 0;
    const fractions = [{ a: 23, b: 2 }, { a: 27, b: 3 }, { a: 48, b: 3 }].map((example, index) => {
        const pool = [];
        for (let a = 10; a <= 99; a++) for (let b = 2; b <= 9; b++) {
            const carry = a % 10 * b >= 10;
            if (index === 0 ? !carry && a * b < 100 : index === 1 ? carry && a * b < 100 : a * b >= 100) pool.push({ a, b });
        }
        return (pool.findIndex(ex => ex.a === example.a && ex.b === example.b) + 0.5) / pool.length;
    });
    return () => fractions[call++ % fractions.length];
}

function mount(store = new Map(), unavailable = false, overrides = {}) {
    let app;
    const storage = {
        getItem(key) { if (unavailable) throw new Error('Storage unavailable'); return store.get(key) || null; },
        setItem(key, value) { if (unavailable) throw new Error('Storage unavailable'); store.set(key, value); }
    };
    vm.runInNewContext(source, {
        localStorage: storage,
        document: { title: '' },
        MiniappAudio: {},
        Math: Object.assign(Object.create(Math), { random: exampleRandom() }),
        ...overrides,
        createApp(options) {
            return { mount() {
                app = options.data();
                app.$nextTick = callback => callback();
                app.$refs = {};
                app.$el = { querySelector() { return null; } };
                for (const [name, fn] of Object.entries(options.methods)) app[name] = fn.bind(app);
                for (const [name, getter] of Object.entries(options.computed)) Object.defineProperty(app, name, { get: getter.bind(app) });
                options.mounted.call(app);
                return app;
            } };
        }
    });
    return app;
}

function goToLevel(app, id) {
    while (app.levelId < id) { solve(app); app.nextExercise(); }
}

function solve(app) {
    let iterations = 0;
    while (!app.isExerciseComplete) {
        assert.ok(iterations++ < 10, 'The exercise must finish in a bounded number of steps');
        const step = app.currentStep;
        const before = app.stepIndex;
        if (step.type === 'answer') {
            // Incorrect input must preserve the operation and allow a retry.
            app.answer = String((step.expected + 1) % 100);
            app.checkAnswer();
            assert.equal(app.stepIndex, before);
            assert.equal(app.stepSolved, false);
            assert.equal(app.feedbackTone, 'retry');
            app.answer = String(step.expected);
            app.checkAnswer();
            assert.equal(app.stepSolved, false);
        } else {
            app.placeDigit('wrong-target');
            assert.equal(app.stepIndex, before);
            app.placeDigit(step.id);
        }
        assert.equal(app.stepIndex, before + 1);
    }
    const result = app.unitsResult + app.tensResult * 10 + (app.hundredsPlaced ? app.hundredsResult * 100 : 0);
    assert.equal(result, app.exercise.a * app.exercise.b);
    assert.equal(app.unitsPlaced, true);
    assert.equal(app.tensPlaced, true);
    assert.equal(app.carryPlaced, (app.exercise.a % 10) * app.exercise.b >= 10);
    assert.equal(app.hundredsPlaced, result >= 100);
}

test('all 720 supported operations complete correctly, including zeros and hundreds', () => {
    const app = mount();
    let checked = 0;
    for (let a = 10; a <= 99; a++) {
        for (let b = 2; b <= 9; b++) {
            app.exercises[0] = { a, b };
            app.exerciseIndex = 0;
            app.stepIndex = 0;
            app.resetStep();
            solve(app);
            checked++;
        }
    }
    assert.equal(checked, 720);
});

test('each cycle generates one random exercise of each type with the intended difficulty', () => {
    let seed = 123;
    const app = mount(new Map(), false, { Math: Object.assign(Object.create(Math), {
        random() { seed = (seed * 16807) % 2147483647; return seed / 2147483647; }
    }) });
    const cycles = new Set();
    for (let round = 0; round < 30; round++) {
        app.startRound();
        assert.equal(app.exercises.length, 3);
        cycles.add(JSON.stringify(app.exercises));
        app.exercises.forEach((ex, index) => {
                const levelId = index + 1;
                assert.ok(ex.a >= 10 && ex.a <= 99 && ex.b >= 2 && ex.b <= 9);
                const carries = (ex.a % 10) * ex.b >= 10;
                if (levelId === 1) { assert.equal(carries, false); assert.ok(ex.a * ex.b < 100); }
                if (levelId === 2) { assert.equal(carries, true); assert.ok(ex.a * ex.b < 100); }
                if (levelId === 3) assert.ok(ex.a * ex.b >= 100);
        });
    }
    assert.ok(cycles.size > 1, 'Restarting offers new operations');
});

test('a cycle earns 1, 2 and 4 points exactly once and restarts at zero', () => {
    const app = mount();
    assert.equal(app.points, 0);
    app.nextExercise();
    app.selectLevel(2);
    assert.equal(app.exerciseIndex, 0, 'A type cannot be skipped');
    for (let index = 0; index < 3; index++) {
        assert.equal(app.levelId, index + 1);
        solve(app);
        assert.equal(app.points, [1, 3, 7][index]);
        assert.equal(app.completedCount, index + 1);
        assert.equal(app.isSessionComplete, index === 2);
        app.placeDigit('placeTens');
        app.checkAnswer();
        assert.equal(app.points, [1, 3, 7][index], 'Repeated actions do not add points');
        if (index < 2) app.selectLevel(index + 2);
    }
    app.nextExercise();
    assert.equal(app.exerciseIndex, 0);
    assert.equal(app.completedCount, 0);
    assert.equal(app.stepIndex, 0);
    assert.equal(app.levelId, 1);
    assert.equal(app.points, 0);
    assert.equal(app.isSessionComplete, false);
});

test('every intermediate step can be restored and a finished cycle starts fresh on reload', () => {
    const store = new Map();
    let app = mount(store);
    goToLevel(app, 3);
    while (!app.isExerciseComplete) {
        if (app.currentStep.type === 'answer') {
            app.answer = String(app.currentStep.expected);
            app.checkAnswer();
        } else app.placeDigit(app.currentStep.id);
        if (app.isSessionComplete) break;
        const index = app.stepIndex;
        app = mount(store);
        assert.equal(app.levelId, 3);
        assert.equal(app.stepIndex, index);
    }
    assert.equal(app.exercise.a * app.exercise.b, 144);
    assert.equal(app.completedCount, 3);
    assert.equal(app.points, 7);
    app = mount(store);
    assert.equal(app.exerciseIndex, 0);
    assert.equal(app.points, 0);
    assert.equal(app.stepIndex, 0);
});

test('points survive reloading throughout the cycle and are awarded only on the final placement', () => {
    const store = new Map();
    let app = mount(store);
    for (let index = 0; index < 3; index++) {
        while (!app.isExerciseComplete) {
            assert.equal(app.points, [0, 1, 3][index]);
            if (app.currentStep.type === 'answer') {
                app.answer = String(app.currentStep.expected);
                app.checkAnswer();
            } else app.placeDigit(app.currentStep.id);
            if (app.isSessionComplete) break;
            const points = app.points;
            app = mount(store);
            assert.equal(app.points, points);
            assert.equal(app.levelId, index + 1);
        }
        assert.equal(app.points, [1, 3, 7][index]);
        if (index < 2) { app.nextExercise(); app = mount(store); }
    }
});

test('SweetAlert shows the earned total once and its confirmation starts a new cycle', async () => {
    const store = new Map();
    const alerts = [];
    let confirm;
    const Swal = { fire(options) { alerts.push(options); return new Promise(resolve => { confirm = resolve; }); } };
    const app = mount(store, false, { Swal });
    goToLevel(app, 3);
    assert.equal(alerts.length, 0, 'Only a complete cycle opens the result');
    solve(app);
    assert.equal(alerts.length, 1);
    assert.equal(alerts[0].type, 'success');
    assert.equal(alerts[0].title, '¡Ganaste 7 puntos!');
    assert.equal(alerts[0].confirmButtonText, 'Volver a jugar');
    assert.equal(app.successNotice, '', 'The final result clears partial-success notices');
    assert.equal(app.retryNotice, '');
    app.showCycleResult();
    app.placeDigit('placeHundreds');
    assert.equal(alerts.length, 1, 'Duplicate actions cannot open overlapping results');
    const completed = new Map(store);
    confirm({ value: true }); // SweetAlert2 8 confirmation result.
    await Promise.resolve();
    assert.equal(app.resultOpen, false);
    assert.equal(app.levelId, 1);
    assert.equal(app.stepIndex, 0);
    assert.equal(app.points, 0);
    assert.equal(mount(store).points, 0);
    const restored = mount(completed, false, { Swal });
    assert.equal(restored.points, 0);
    assert.equal(alerts.length, 1, 'Reloading must not show the reward for an already finished cycle');
});

test('opening an untouched cycle and replaying replace every type even with the same random draws', () => {
    const store = new Map();
    let app = mount(store);
    let previous = app.exercises.map(ex => `${ex.a}x${ex.b}`);
    for (let attempt = 0; attempt < 10; attempt++) {
        app = mount(store);
        assert.equal(app.points, 0);
        assert.equal(app.stepIndex, 0);
        app.exercises.forEach((ex, index) => assert.notEqual(`${ex.a}x${ex.b}`, previous[index]));
        previous = app.exercises.map(ex => `${ex.a}x${ex.b}`);
        app.startRound();
        app.exercises.forEach((ex, index) => assert.notEqual(`${ex.a}x${ex.b}`, previous[index]));
        previous = app.exercises.map(ex => `${ex.a}x${ex.b}`);
    }
    app.answer = String(app.currentStep.expected);
    app.checkAnswer();
    const resumed = mount(store);
    assert.equal(resumed.stepIndex, 1);
    assert.equal(JSON.stringify(resumed.exercises), JSON.stringify(app.exercises), 'An ongoing exercise is preserved');
});

test('invalid saves and unavailable browser storage do not block practice', () => {
    const original = new Map();
    mount(original);
    const good = JSON.parse(original.get(storageKey));
    const invalidSaves = [
        '{broken json', 'null', JSON.stringify({}),
        JSON.stringify({ ...good, levelId: 99 }),
        JSON.stringify({ ...good, version: 1 }),
        JSON.stringify({ ...good, levelId: 2 }),
        JSON.stringify({ ...good, exerciseIndex: 5 }),
        JSON.stringify({ ...good, stepIndex: 100 }),
        JSON.stringify({ ...good, stepIndex: -1 }),
        JSON.stringify({ ...good, stepIndex: 1, stepSolved: true }),
        JSON.stringify({ ...good, exercises: [{ a: 100, b: 2 }, ...good.exercises.slice(1)] }),
        JSON.stringify({ ...good, exercises: Array(3).fill({ a: 23, b: 2 }) })
    ];
    for (const saved of invalidSaves) {
        const app = mount(new Map([[storageKey, saved]]));
        assert.equal(app.levelId, 1);
        assert.equal(app.stepIndex, 0);
        solve(app);
    }
    const app = mount(new Map(), true);
    assert.equal(app.storageAvailable, false);
    solve(app);
    assert.equal(app.storageAvailable, false);
});

test('empty answers, input cleanup, zero, hints and repeated actions remain usable', () => {
    const app = mount();
    app.checkAnswer();
    assert.equal(app.stepSolved, false);
    app.onAnswerInput({ target: { value: 'a6x7!' } });
    assert.equal(app.answer, '67');
    app.clearAnswer();
    app.appendDigit(0);
    app.appendDigit(6);
    assert.equal(app.answer, '6');
    app.submitOrContinue();
    assert.equal(app.stepSolved, false);
    app.appendDigit(9);
    assert.equal(app.answer, '');
    assert.equal(app.currentStep.id, 'placeUnits');
    app.submitOrContinue();
    assert.equal(app.currentStep.id, 'placeUnits');
    app.placeDigit('placeUnits');
    assert.equal(app.currentStep.id, 'tensMultiply');
    assert.equal(app.hintDigit, 2);
    assert.equal(app.repeatedAddition, '2 + 2');
});

test('focus follows the active answer, placement and completion controls', () => {
    const app = mount();
    let focused = '';
    app.$refs = {
        answerInput: { focus() { focused = 'answer'; } },
        nextButton: { focus() { focused = 'next'; } },
        appRoot: { querySelector(selector) {
            assert.equal(selector, '.is-target');
            return { focus() { focused = 'placement'; } };
        } }
    };
    // Vue can use a text anchor for $el when the template renders a fragment.
    app.$el = { nodeType: 3 };
    app.focusCurrentStep();
    assert.equal(focused, 'answer');
    app.answer = '6';
    app.checkAnswer();
    app.submitOrContinue();
    assert.equal(focused, 'placement');
    app.placeDigit('placeUnits');
    assert.equal(focused, 'answer');
    app.answer = '4';
    app.checkAnswer();
    app.submitOrContinue();
    app.placeDigit('placeTens');
    assert.equal(focused, 'next');
});

test('dragging places each type of digit only over its current target', () => {
    const app = mount();
    goToLevel(app, 3);
    const source = {
        captured: null, focus() {},
        setPointerCapture(id) { this.captured = id; },
        hasPointerCapture(id) { return this.captured === id; },
        releasePointerCapture() { this.captured = null; }
    };
    app.$refs.appRoot = { querySelector() { return {
        focus() {}, getBoundingClientRect() { return { left: 50, right: 100, top: 100, bottom: 160 }; }
    }; } };
    const event = (x, y, pointerId = 1) => ({ pointerId, button: 0, isPrimary: true,
        clientX: x, clientY: y, currentTarget: source, preventDefault() {} });
    let placements = 0;
    while (!app.isExerciseComplete) {
        if (app.currentStep.type === 'answer') {
            app.answer = String(app.currentStep.expected);
            app.checkAnswer();
            app.submitOrContinue();
            continue;
        }
        const before = app.stepIndex;
        // A tap and a drop outside the board must not place a digit.
        app.startTokenDrag(event(300, 200));
        app.endTokenDrag(event(300, 200));
        assert.equal(app.stepIndex, before);
        app.startTokenDrag(event(300, 200));
        app.moveTokenDrag(event(200, 200));
        app.endTokenDrag(event(200, 200));
        assert.equal(app.stepIndex, before);
        assert.equal(app.drag, null);
        // A second pointer cannot move or finish this drag.
        app.startTokenDrag(event(300, 200));
        app.moveTokenDrag(event(75, 130, 2));
        app.endTokenDrag(event(75, 130, 2));
        assert.equal(app.drag.x, 300);
        app.moveTokenDrag(event(75, 130));
        assert.equal(app.drag.overTarget, true);
        app.endTokenDrag(event(75, 130));
        assert.equal(app.stepIndex, before + 1);
        assert.equal(app.drag, null);
        assert.equal(source.captured, null);
        placements++;
    }
    assert.equal(placements, 4); // units, carry, tens and hundreds
    assert.equal(app.exercise.a * app.exercise.b, 144);
});

test('cancelling a drag or restarting clears the gesture without placing a digit', () => {
    const app = mount();
    app.answer = '6';
    app.checkAnswer();
    app.submitOrContinue();
    const source = { focus() {}, setPointerCapture() {}, hasPointerCapture() { return true; }, releasePointerCapture() {} };
    const event = { pointerId: 1, button: 0, currentTarget: source, clientX: 200, clientY: 200, preventDefault() {} };
    app.startTokenDrag(event);
    app.cancelTokenDrag({ pointerId: 2 });
    assert.ok(app.drag);
    app.handleKeydown({ key: 'Escape' });
    assert.equal(app.drag, null);
    assert.equal(app.stepIndex, 1);
    app.startTokenDrag(event);
    app.startRound();
    assert.equal(app.drag, null);
    assert.equal(app.stepIndex, 0);
});

test('exploring and closing the visual guide preserves the answer, exercise and saved progress', () => {
    const store = new Map();
    const app = mount(store);
    app.answer = '6';
    app.checkAnswer();
    const before = { answer: app.answer, stepIndex: app.stepIndex, stepSolved: app.stepSolved,
        feedback: app.feedbackMessage, saved: store.get(storageKey) };
    let dialogOpen = false;
    let returnedFocus = false;
    app.$refs.groupsDialog = { showModal() { dialogOpen = true; }, close() { dialogOpen = false; } };
    app.$refs.groupsButton = { focus() { returnedFocus = true; } };
    app.$refs.groupsBody = { scrollTop: 100 };
    app.openGroups();
    assert.equal(dialogOpen, true);
    assert.equal(app.$refs.groupsBody.scrollTop, 0);
    app.closeGroups();
    assert.equal(dialogOpen, false);
    assert.equal(app.groupsOpen, false);
    assert.equal(returnedFocus, true);
    assert.equal(app.answer, before.answer);
    assert.equal(app.stepIndex, before.stepIndex);
    assert.equal(app.stepSolved, before.stepSolved);
    assert.equal(app.feedbackMessage, before.feedback);
    assert.equal(store.get(storageKey), before.saved);
    app.openGroups();
    app.onGroupsClosed(); // Native Escape/backdrop closing follows this path.
    assert.equal(app.groupsOpen, false);
});

test('a correct answer advances exactly once and old solved saves resume at the next step', () => {
    const store = new Map();
    const app = mount(store);
    app.answer = '5';
    app.checkAnswer();
    assert.equal(app.stepIndex, 0);
    assert.equal(app.successNotice, '');
    app.answer = '6';
    app.checkAnswer();
    assert.equal(app.stepIndex, 1);
    assert.equal(app.currentStep.id, 'placeUnits');
    assert.equal(app.answer, '');
    assert.equal(app.successNotice, '2 × 3 = 6. ¡Muy bien!');
    app.checkAnswer();
    assert.equal(app.stepIndex, 1);
    const saved = JSON.parse(store.get(storageKey));
    saved.stepIndex = 0;
    saved.stepSolved = true;
    store.set(storageKey, JSON.stringify(saved));
    const resumed = mount(store);
    assert.equal(resumed.currentStep.id, 'placeUnits');
    assert.equal(resumed.stepIndex, 1);
    assert.equal(resumed.stepSolved, false);
});

test('notices replace each other, expire and clear their timers when restarting', () => {
    let nextId = 0;
    const timers = new Map();
    const app = mount(new Map(), false, {
        setTimeout(callback, delay) { const id = ++nextId; timers.set(id, { callback, delay }); return id; },
        clearTimeout(id) { timers.delete(id); }
    });
    app.showSuccessNotice('Acierto');
    assert.equal(timers.size, 1);
    assert.equal([...timers.values()][0].delay, 2600);
    app.answer = '5';
    app.checkAnswer();
    assert.equal(app.successNotice, '');
    assert.match(app.retryNotice, /Intentémoslo/);
    assert.equal(timers.size, 1);
    const [id, timer] = [...timers.entries()][0];
    assert.equal(timer.delay, 4500);
    timers.delete(id);
    timer.callback();
    assert.equal(app.retryNotice, '');
    app.showRetryNotice('Reintento');
    app.appendDigit(1);
    assert.equal(app.retryNotice, '', 'Editing clears the retry notice');
    assert.equal(timers.size, 0);
    app.showSuccessNotice('Acierto');
    app.startRound();
    assert.equal(app.successNotice, '');
    assert.equal(app.retryNotice, '');
    assert.equal(timers.size, 0);
    solve(app);
    assert.equal(timers.size, 1);
    app.nextExercise();
    assert.equal(app.successNotice, '', 'A notice from the previous exercise must not linger');
    assert.equal(timers.size, 0);
});

test('42 shows both digits, enabling the units before the carry', () => {
    const app = mount();
    app.exercises[0] = { a: 26, b: 7 };
    app.answer = '42';
    app.checkAnswer();
    assert.equal(app.currentStep.id, 'placeUnits');
    assert.equal(app.placementDigits.map(digit => digit.value).join(''), '42');
    assert.equal(app.placementDigits[0].active, false);
    assert.equal(app.placementDigits[1].active, true);
    const before = app.stepIndex;
    app.placeDigit('carry');
    assert.equal(app.stepIndex, before);
    app.placeDigit('placeUnits');
    assert.equal(app.currentStep.id, 'carry');
    assert.equal(app.placementDigits.map(digit => digit.value).join(''), '42');
    assert.equal(app.placementDigits[0].active, true);
    assert.equal(app.placementDigits[1].active, false);
    assert.equal(app.placementDigits[1].placed, true);
    app.placeDigit('carry');
    assert.equal(app.currentStep.id, 'tensMultiply');
    assert.equal(app.carryPlaced, true);
});

test('hundreds and tens remain visible together and are placed in order, including zero tens', () => {
    const app = mount();
    for (let a = 10; a <= 99; a++) {
        for (let b = 2; b <= 9; b++) {
            app.exercises[0] = { a, b };
            app.stepIndex = app.steps.findIndex(step => step.id === 'placeTens');
            app.resetStep();
            if (a * b < 100) {
                assert.equal(app.placementDigits.length, 1);
                continue;
            }
            const expected = String(Math.floor(a * b / 10));
            assert.equal(app.placementDigits.map(digit => digit.value).join(''), expected);
            assert.equal(app.placementDigits[0].label, 'Centenas');
            assert.equal(app.placementDigits[0].active, false);
            assert.equal(app.placementDigits[1].active, true);
            const before = app.stepIndex;
            app.placeDigit('placeHundreds');
            assert.equal(app.stepIndex, before);
            app.placeDigit('placeTens');
            assert.equal(app.currentStep.id, 'placeHundreds');
            assert.equal(app.placementDigits.map(digit => digit.value).join(''), expected);
            assert.equal(app.placementDigits[0].active, true);
            assert.equal(app.placementDigits[1].placed, true);
            assert.equal(app.placementDigits[1].active, false);
            app.placeDigit('placeHundreds');
            assert.equal(app.isExerciseComplete, true);
        }
    }
});

test('hint totals match the current multiplication and preserve its place value', () => {
    const app = mount();
    for (let a = 10; a <= 99; a++) {
        for (let b = 2; b <= 9; b++) {
            app.exercises[0] = { a, b };
            for (const id of ['unitsMultiply', 'tensMultiply']) {
                app.stepIndex = app.steps.findIndex(step => step.id === id);
                const result = app.hintResult;
                assert.equal(app.currentStep.expression, `${b} × ${id === 'unitsMultiply' ? a % 10 : Math.floor(a / 10)}`);
                assert.equal(result.total, app.currentStep.expected);
                assert.equal(result.rows * 10 + result.remainder, result.total);
                assert.equal(result.isTens, id === 'tensMultiply');
                assert.ok(result.remainder >= 0 && result.remainder <= 9);
            }
        }
    }
});

test('audio follows evaluation and completion without blocking practice', () => {
    const app = mount();
    const events = [];
    app.$refs.audioMiniapp = {
        preparar() { events.push('prepare'); }, reproducir(event) { events.push(event); }, detener() { events.push('stop'); }
    };
    app.answer = '5';
    app.checkAnswer();
    assert.equal(events.at(-1), 'respuestaIncorrecta');
    assert.equal(app.stepIndex, 0);
    app.answer = '6';
    app.checkAnswer();
    assert.equal(events.at(-1), 'respuestaCorrecta');
    app.placeDigit('placeUnits');
    app.answer = '4';
    app.checkAnswer();
    app.placeDigit('placeTens');
    assert.equal(events.at(-1), 'finalCorrecto');
    assert.equal(events.filter(event => event === 'finalCorrecto').length, 1);
    app.nextExercise();
    assert.equal(events.at(-1), 'stop');
    app.$refs.audioMiniapp.reproducir = () => { throw new Error('Blocked audio'); };
    app.answer = String(app.currentStep.expected);
    assert.doesNotThrow(() => app.checkAnswer());
    assert.equal(app.currentStep.id, 'placeUnits');
});

test('shared miniapp sound respects mute, handles blocked playback and cleans up', async () => {
    const script = fs.readFileSync(path.join(__dirname, '../../application/views/miniapps/2026/sonidos_v.php'), 'utf8')
        .split('<script>')[1].split('</script>')[0]
        .replace(/<\?=[^\r\n]*\?>/, JSON.stringify({ respuestaCorrecta: 'answer_1.mp3', respuestaIncorrecta: 'fail_1.mp3', finalCorrecto: 'win_1.mp3' }));
    const store = new Map();
    const listeners = new Map();
    const options = vm.runInNewContext(script + '; MiniappAudio', {
        localStorage: { getItem(key) { return store.get(key); }, setItem(key, value) { store.set(key, value); } },
        window: { addEventListener(name, handler) { listeners.set(name, handler); }, removeEventListener(name) { listeners.delete(name); } }
    });
    const audio = options.data();
    audio.$refs = {};
    for (const name of Object.keys(audio.sonidos)) audio.$refs[name] = {
        paused: true, currentTime: 0, muted: false, playCount: 0,
        pause() { this.paused = true; }, play() { this.paused = false; this.playCount++; return Promise.resolve(); }
    };
    for (const [name, fn] of Object.entries(options.methods)) audio[name] = fn.bind(audio);
    options.mounted.call(audio);
    assert.ok(Object.values(audio.$refs).every(el => el.playCount === 0), 'No autoplay on load');
    audio.preparar();
    audio.reproducir('respuestaCorrecta');
    await Promise.resolve(); await Promise.resolve();
    assert.equal(audio.$refs.respuestaCorrecta.paused, false, 'Preparation must not interrupt the evaluated effect');
    audio.alternar();
    assert.equal(store.get('miniapps.sonido'), '0');
    assert.ok(Object.values(audio.$refs).every(el => el.paused));
    const count = audio.$refs.respuestaCorrecta.playCount;
    audio.reproducir('respuestaCorrecta');
    assert.equal(audio.$refs.respuestaCorrecta.playCount, count);
    audio.alternar();
    await Promise.resolve(); await Promise.resolve();
    audio.$refs.finalCorrecto.play = () => Promise.reject(new Error('Playback blocked'));
    assert.doesNotThrow(() => audio.reproducir('finalCorrecto'));
    await Promise.resolve();
    options.beforeUnmount.call(audio);
    assert.equal(listeners.has('pagehide'), false);
    assert.ok(Object.values(audio.$refs).every(el => el.paused));
});

test('typing numbers in the visual modal does not edit the exercise answer', () => {
    const app = mount();
    app.answer = '4';
    app.groupsOpen = true;
    app.handleKeydown({ key: '5', target: { tagName: 'BUTTON' }, preventDefault() {} });
    app.handleKeydown({ key: 'Backspace', target: { tagName: 'BUTTON' }, preventDefault() {} });
    assert.equal(app.answer, '4');
});

class PracticeForm {
    constructor() { this.values = new Map(); }
    append(key, value) { this.values.set(key, String(value)); }
    get(key) { return this.values.get(key); }
}
const settleNetwork = async () => { for (let i = 0; i < 8; i++) await Promise.resolve(); };

test('account and cycle totals stay consistent across partial reloads, completed reloads and play again', async () => {
    const store = new Map();
    const cycles = new Map();
    const credited = new Set();
    let nextId = 1800000100;
    const overrides = { APP_UID: 42, URL_API: '/api/', FormData: PracticeForm,
        axios: { async post(url, form) {
            if (url.endsWith('iniciar_multiplicar')) {
                let cycle = form.get('ciclo_id') ? cycles.get(Number(form.get('ciclo_id'))) :
                    [...cycles.values()].find(c => c.key === form.get('clave'));
                if (!cycle) {
                    cycle = { status: 1, ciclo_id: nextId++, key: form.get('clave'),
                        ejercicios: [{ a: 23, b: 2 }, { a: 27, b: 3 }, { a: 48, b: 3 }] };
                    cycles.set(cycle.ciclo_id, cycle);
                }
                return { data: { ...cycle, puntos_actuales: 20 + credited.size * 7, puntos_actualizados: true } };
            }
            const id = Number(form.get('ciclo_id'));
            assert.ok(cycles.has(id));
            assert.equal(form.get('respuestas'), '[46,81,144]');
            credited.add(id);
            return { data: { status: 1, ciclo_id: id, puntos_actuales: 20 + credited.size * 7, puntos_actualizados: true,
                recompensa: { status: 1, activo: 1, puntos_registrados: 7 } } };
        } }
    };
    let app = mount(store, false, overrides);
    assert.equal(app.accountPoints, null, 'A new page waits for its confirmed account balance');
    await settleNetwork();
    assert.equal(app.accountPoints, 20);
    assert.equal(app.points, 0);
    const firstId = app.cycleId;
    app.answer = '6';
    app.checkAnswer();
    app = mount(store, false, overrides);
    await settleNetwork();
    assert.equal(app.cycleId, firstId);
    assert.equal(app.currentStep.id, 'placeUnits');
    assert.equal(app.accountPoints, 20);
    assert.equal(app.points, 0, 'A partial multiplication awards no cycle points');
    for (const cyclePoints of [1, 3]) {
        solve(app);
        assert.equal(app.points, cyclePoints);
        assert.equal(app.accountPoints, 20, 'Partial cycle points do not enter the saved account balance');
        app = mount(store, false, overrides);
        await settleNetwork();
        assert.equal(app.cycleId, firstId);
        assert.equal(app.points, cyclePoints, 'Reloading preserves completed challenges within an ongoing cycle');
        assert.equal(app.accountPoints, 20);
        app.nextExercise();
    }
    solve(app);
    await settleNetwork();
    assert.equal(app.points, 7);
    assert.equal(app.accountPoints, 27);
    assert.equal(app.pointsSaved, true);
    // Un saldo manipulado en almacenamiento local nunca sustituye el saldo del servidor.
    const saved = JSON.parse(store.get(storageKey));
    saved.accountPoints = 999;
    store.set(storageKey, JSON.stringify(saved));
    app = mount(store, false, overrides);
    assert.equal(app.accountPoints, null);
    await settleNetwork();
    assert.notEqual(app.cycleId, firstId, 'Reloading a confirmed cycle starts a new one');
    assert.equal(app.points, 0);
    assert.equal(app.accountPoints, 27);
    assert.equal(credited.size, 1, 'Reloading does not repeat a reward');
    goToLevel(app, 3);
    solve(app);
    await settleNetwork();
    assert.equal(app.accountPoints, 34);
    assert.equal(app.points, 7);
    app.nextExercise(); // La misma acción que el botón «Volver a jugar» del panel final.
    await settleNetwork();
    assert.equal(app.points, 0);
    assert.equal(app.accountPoints, 34);
    const replayId = app.cycleId;
    app = mount(store, false, overrides);
    await settleNetwork();
    assert.notEqual(app.cycleId, replayId, 'Reloading an untouched cycle refreshes its exercises');
    assert.equal(app.points, 0);
    assert.equal(app.accountPoints, 34);
    assert.equal(credited.size, 2);
});

test('authenticated completion retries a lost reply with the same cycle, then a new cycle accumulates points', async () => {
    const store = new Map();
    const cycles = new Map();
    const credited = new Set();
    const completeCalls = [];
    let nextId = 1800000000;
    let loseReply = true;
    const overrides = { APP_UID: 42, URL_API: '/api/', FormData: PracticeForm,
        axios: { async post(url, form) {
            if (url.endsWith('iniciar_multiplicar')) {
                let cycle = form.get('ciclo_id') ? [...cycles.values()].find(c => c.ciclo_id === Number(form.get('ciclo_id'))) : cycles.get(form.get('clave'));
                if (!cycle) {
                    cycle = { status: 1, ciclo_id: nextId++, ejercicios: [{ a: 23, b: 2 }, { a: 27, b: 3 }, { a: 48, b: 3 }] };
                    cycles.set(form.get('clave'), cycle);
                }
                return { data: { ...cycle, puntos_actualizados: true, puntos_actuales: 20 + credited.size * 7 } };
            }
            const id = Number(form.get('ciclo_id'));
            completeCalls.push({ id, answers: form.get('respuestas') });
            assert.equal(form.get('respuestas'), '[46,81,144]');
            const duplicate = credited.has(id);
            credited.add(id);
            if (loseReply) { loseReply = false; throw new Error('Lost response after commit'); }
            return { data: { status: 1, ciclo_id: id, puntos_actuales: 20 + credited.size * 7, puntos_actualizados: true,
                recompensa: { status: 1, activo: 1, puntos_registrados: 7, puntos_agregados: duplicate ? 0 : 7 } } };
        } }
    };
    let app = mount(store, false, overrides);
    await settleNetwork();
    assert.equal(app.cycleReady, true);
    assert.equal(app.accountPoints, 20, 'Account balance includes points earned before this cycle');
    assert.equal(app.points, 0);
    goToLevel(app, 3);
    solve(app);
    await settleNetwork();
    assert.equal(app.pointsSaved, false);
    assert.equal(app.points, 7, 'A pending save preserves the completed cycle score');
    assert.equal(app.accountPoints, 20, 'A lost reply never adds speculative points to the account balance');
    assert.match(app.cycleSaveError, /registrar/);
    const id = app.cycleId;
    assert.equal(credited.size, 1);
    // Recargar tras perder la respuesta reanuda la recompensa pendiente, sin iniciar otro ciclo.
    app = mount(store, false, overrides);
    await settleNetwork();
    assert.equal(app.cycleId, id);
    assert.equal(app.pointsSaved, true);
    assert.equal(app.points, 7, 'A recovered save stays on the completed cycle until play again');
    assert.equal(app.accountPoints, 27, 'A retry replaces the confirmed balance rather than adding seven again');
    assert.equal(credited.size, 1);
    assert.equal(completeCalls.length, 2);
    assert.deepEqual(completeCalls[0], completeCalls[1]);
    app.nextExercise();
    await settleNetwork();
    assert.notEqual(app.cycleId, id);
    assert.equal(app.points, 0);
    assert.equal(app.accountPoints, 27, 'Starting a new cycle preserves the account balance');
    goToLevel(app, 3);
    solve(app);
    await settleNetwork();
    assert.equal(app.pointsSaved, true);
    assert.equal(app.rewardData.puntos_actuales, 34);
    assert.equal(app.accountPoints, 34);
    app.updateAccountPoints({ puntos_actualizados: false, puntos_actuales: 999 });
    app.updateAccountPoints({ puntos_actualizados: true, puntos_actuales: -1 });
    assert.equal(app.accountPoints, 34, 'Unavailable or invalid totals do not overwrite the last confirmed balance');
    assert.equal(credited.size, 2);
});

test('a lost start response retains the request key and official exercises until retry succeeds', async () => {
    const calls = [];
    let fail = true;
    const app = mount(new Map(), false, { APP_UID: 42, URL_API: '/api/', FormData: PracticeForm,
        axios: { async post(url, form) {
            calls.push(form.get('clave'));
            if (fail) { fail = false; throw new Error('Network'); }
            return { data: { status: 1, ciclo_id: 1800000000,
                ejercicios: [{ a: 24, b: 2 }, { a: 18, b: 4 }, { a: 99, b: 9 }] } };
        } }
    });
    await settleNetwork();
    assert.equal(app.cycleReady, false);
    assert.ok(app.cycleError);
    await app.startServerCycle(false);
    assert.equal(app.cycleReady, true);
    assert.equal(calls.length, 2);
    assert.equal(calls[0], calls[1]);
    assert.equal(app.exercise.a, 24);
});
