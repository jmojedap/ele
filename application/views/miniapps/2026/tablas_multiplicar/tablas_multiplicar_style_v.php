<style>
    body.quiz-v1b-page:has(.tables-app) { background: #f7f8fc; color: #29334b; }
    #tablasMultiplicarApp[v-cloak] { display: none; }
    .tables-app { --tables-ink: #29334b; --tables-purple: #7154cf; --tables-muted: #727b90; --tables-border: #e6e8f0; --tables-coral: #ff7279; max-width: 1000px; margin: 0 auto; padding: 0 8px 24px; color: var(--tables-ink); font: 16px/1.5 'Rubik', 'Segoe UI', sans-serif; }
    .tables-app *, .tables-app *::before, .tables-app *::after { box-sizing: border-box; }
    .tables-app button, .tables-app input { font: inherit; }
    .tables-app button { cursor: pointer; }
    .tables-app button:disabled { cursor: default; opacity: .55; }
    .tables-app button:focus-visible, .tables-app input:focus-visible { outline: 3px solid #a289ed; outline-offset: 4px; }
    .tables-header { min-height: 72px; display: flex; align-items: center; justify-content: space-between; gap: 14px; border-bottom: 1px solid var(--tables-border); }
    .tables-brand { display: flex; align-items: center; gap: 12px; }
    .tables-brand h1 { margin: 0; font-size: 22px; font-weight: 800; letter-spacing: -.6px; }
    .tables-brand h1 > span { color: var(--tables-purple); }
    .tables-symbol { display: grid; place-items: center; width: 36px; height: 36px; flex-shrink: 0; background: var(--tables-purple); color: #fff; border-radius: 12px; font-size: 33px; line-height: 1; transform: rotate(-6deg); box-shadow: 0 3px 0 #d9d0f3; }
    .tables-app .miniapp-audio-control { display: inline-flex; align-items: center; justify-content: center; gap: 7px; min-height: 44px; padding: 8px 10px; border: 1px solid var(--tables-border); border-radius: 10px; background: white; color: var(--tables-muted); font-size: 12px; }
    .tables-app .miniapp-audio-control.is-active { background: #f2eefb; color: #573aaf; }
    .tables-intro { padding: 26px 0 20px; }
    .tables-app .tables-eyebrow { margin: 0 0 9px; font-size: 11px; font-weight: 800; letter-spacing: 1.3px; color: #7154ad; }
    .tables-intro h2 { margin: 0 0 9px; font-size: clamp(23px, 3vw, 30px); font-weight: 800; line-height: 1.25; letter-spacing: -.7px; }
    .tables-intro > p:last-child { margin: 0; max-width: 720px; font-size: 14px; color: #626d83; }
    .tables-scoreboard { position: relative; display: flex; flex-wrap: wrap; align-items: center; gap: 20px 34px; padding: 15px 20px 19px; margin-bottom: 20px; overflow: hidden; border: 1px solid var(--tables-border); border-radius: 16px; background: #fff; }
    .tables-time { display: flex; align-items: center; gap: 10px; }
    .tables-stat-icon { display: grid; place-items: center; width: 39px; height: 39px; border-radius: 12px; background: #f0ebfb; color: var(--tables-purple); font-size: 28px; }
    .tables-stat-label { display: block; color: #636d81; font-size: 11px; }
    .tables-scoreboard strong { display: block; font: 800 26px/1.2 'Trebuchet MS', sans-serif; font-variant-numeric: tabular-nums; }
    .tables-scoreboard strong small { font: 500 12px 'Rubik', 'Segoe UI', sans-serif; }
    .tables-time.is-urgent { color: #b52d42; }
    .tables-time.is-urgent .tables-stat-icon { background: #ffedf0; color: #b52d42; }
    .tables-state { margin-left: auto; padding: 6px 11px; border-radius: 20px; background: #f4f5f8; color: #646c7e; font-size: 11px; font-weight: 600; }
    .tables-state.is-playing { background: #e8f6ed; color: #24734c; }
    .tables-time-track { position: absolute; left: 0; bottom: 0; width: 100%; height: 4px; background: #ede9f6; }
    .tables-time-track > span { display: block; height: 100%; background: var(--tables-purple); transition: width .1s linear; }
    .tables-workspace { display: grid; grid-template-columns: 1.2fr 1fr; align-items: start; gap: 22px; }
    .tables-plane-card, .tables-answer-card { min-width: 0; border: 1px solid var(--tables-border); border-radius: 20px; background: white; padding: 22px; box-shadow: 0 4px 20px #29334b03; }
    .tables-card-heading { display: flex; align-items: center; justify-content: space-between; gap: 8px; }
    .tables-card-heading h3 { margin: 0; color: #626c81; font-size: 13px; font-weight: 700; }
    .tables-grid-badge { padding: 4px 9px; border-radius: 7px; background: #f4f5f8; color: #727b90; font-size: 11px; white-space: nowrap; }
    .tables-plane { display: block; width: 100%; max-width: 450px; margin: 10px auto 0; overflow: visible; font-family: 'Trebuchet MS', 'Segoe UI', sans-serif; }
    .tables-plane-bg { fill: #fcfefe; }
    .tables-cell { fill: transparent; stroke: #dce4e9; stroke-width: .9; }
    .tables-cell.is-shaded { fill: #f8dada; stroke: #e8b9bc; }
    .tables-plane-border { fill: none; stroke: #303640; stroke-width: 2.5; }
    .tables-area-border { fill: none; stroke: var(--tables-coral); stroke-width: 3; }
    .tables-plane:focus-visible { outline: 3px solid #a289ed; outline-offset: 2px; border-radius: 8px; }
    .tables-plane { touch-action: manipulation; }
    .tables-hint-overlay { pointer-events: none; font-family: 'Trebuchet MS', sans-serif; }
    .tables-hint-guides { fill: none; stroke: #7154cf; stroke-width: 2; stroke-dasharray: 5 4; }
    .tables-hint-cell { fill: #7154cf18; stroke: #7154cf; stroke-width: 3; }
    .tables-hint-result-bg { fill: #fff; stroke: #7154cf; stroke-width: 2; }
    .tables-hint-result, .tables-hint-axis { fill: #573aaf; font-weight: 800; text-anchor: middle; dominant-baseline: central; }
    .tables-hint-axis { font-size: 19px; }
    .tables-hint-axis-bg { fill: #f2eefb; stroke: #7154cf; stroke-width: 1; }
    .tables-axis-label { fill: #303640; font-size: 16px; font-weight: 700; text-anchor: middle; dominant-baseline: middle; }
    .tables-factor-label { fill: #c74452; stroke: white; stroke-width: 6px; paint-order: stroke; font-size: 26px; font-weight: 900; text-anchor: middle; dominant-baseline: middle; }
    .tables-plane-caption { display: flex; align-items: center; justify-content: center; gap: 8px; margin: -1px 0 5px; font-size: 12px; color: #8c3c49; }
    .tables-plane-caption > span:first-child { width: 10px; height: 10px; border: 1px solid var(--tables-coral); background: #f8dada; border-radius: 3px; }
    .tables-plane-tip { margin: 0; text-align: center; font-size: 11px; color: #727b90; }
    .tables-answer-card { padding: 26px; }
    .tables-earned-bar { display: flex; align-items: center; gap: 12px; min-width: 0; margin: 0 0 12px; padding: 7px 10px; border: 1px solid #eed99e; border-radius: 10px; background: #fff8e6; }
    .tables-earned-total { flex: 0 0 auto; color: #805812; }
    .tables-earned-total > span { display: block; font-size: 10px; }
    .tables-earned-total strong { display: block; font-size: 14px; line-height: 1.3; font-variant-numeric: tabular-nums; }
    .tables-earned-stars { min-width: 0; flex: 1; display: flex; align-items: center; gap: 4px; overflow-x: auto; overflow-y: hidden; scrollbar-width: thin; scrollbar-color: #dbb45c transparent; }
    .tables-earned-star { flex: 0 0 23px; display: grid; place-items: center; height: 25px; border-radius: 6px; background: #ffe7a4; color: #93620a; font-size: 19px; animation: tables-point-arrive .18s ease-out; }
    .tables-earned-empty { font-size: 11px; color: #886d36; }
    @keyframes tables-point-arrive { from { opacity: .3; transform: scale(.65); } to { opacity: 1; transform: scale(1); } }
    .tables-answer-card h3 { margin: 0 0 14px; font-size: 21px; font-weight: 800; line-height: 1.3; letter-spacing: -.3px; }
    .tables-answer-card form label { display: block; margin-bottom: 7px; font-size: 12px; font-weight: 700; }
    .tables-answer-card input { display: block; width: 100%; height: 58px; border: 2px solid #c9b9ec; border-radius: 12px; background: white; color: var(--tables-ink); text-align: center; font: 700 28px 'Trebuchet MS', sans-serif; }
    .tables-answer-card input::placeholder { color: #9595a7; font: 400 15px 'Rubik', 'Segoe UI', sans-serif; }
    .tables-answer-card input:disabled { border-color: #e8e7ef; background: #f9f9fb; opacity: 1; }
    .tables-answer-card input[aria-invalid="true"] { border-color: #d25d68; }
    .tables-primary-button { display: flex; align-items: center; justify-content: center; gap: 14px; width: 100%; min-height: 49px; padding: 12px 16px; border: 0; border-radius: 12px; background: var(--tables-purple); color: white; font-size: 14px !important; font-weight: 700 !important; box-shadow: 0 3px 0 #5538a5; transition: background .15s; }
    .tables-primary-button:hover:not(:disabled) { background: #5f40bd; }
    .tables-primary-button > span { font-size: 20px; line-height: 1; }
    .tables-answer-card form .tables-primary-button { margin-top: 12px; }
    .tables-feedback { min-height: 40px; padding-top: 9px; font-size: 12px; line-height: 1.4; }
    .tables-feedback.is-success { color: #25724d; }
    .tables-feedback.is-retry { color: #b02e44; }
    .tables-rules { list-style: none; display: grid; gap: 11px; margin: -16px 0 23px; padding: 0; font-size: 12px; color: #626d83; }
    .tables-rules li { display: flex; align-items: flex-start; gap: 9px; }
    .tables-rules li > span { width: 19px; flex-shrink: 0; text-align: center; color: #8a74bd; font-size: 16px; line-height: 1.2; }
    .tables-keyboard-tip { margin: 3px 0 9px; font-size: 11px; color: #737d91; }
    .tables-number-pad { display: grid; grid-template-columns: repeat(3, 1fr); gap: 6px; }
    .tables-number-pad button { min-height: 40px; border: 1px solid #e5e3ed; border-radius: 9px; background: #faf9fd; color: #4a4260; font: 700 20px 'Trebuchet MS', sans-serif; }
    .tables-number-pad button:hover { background: #eee7fb; border-color: #c9b9ec; }
    .tables-number-pad .tables-pad-action { font-size: 16px; color: #7d6b9f; }
    .tables-result { text-align: center; padding: 15px 0 8px; }
    .tables-result-icon { display: grid; place-items: center; width: 76px; height: 76px; margin: 0 auto 20px; border-radius: 26px; background: #fff3d3; color: #b67e12; font-size: 47px; transform: rotate(-6deg); }
    .tables-result h3 { font-size: 25px; }
    .tables-result-points { margin: 14px 0; color: #6544bd; font: 800 70px/1.1 'Trebuchet MS', sans-serif; }
    .tables-result-points > span { display: block; margin-top: 5px; font: 600 15px 'Rubik', 'Segoe UI', sans-serif; }
    .tables-result > p:not(.tables-eyebrow) { margin: 14px 0; color: #626d83; font-size: 14px; }
    .tables-result .tables-result-note { padding-top: 15px; border-top: 1px solid #eeedf4; font-size: 12px !important; }
    .tables-bottom-note { margin: 22px 0 0; text-align: center; color: #7c8497; font-size: 11px; }
    .tables-sr-only { position: absolute; width: 1px; height: 1px; padding: 0; margin: -1px; overflow: hidden; clip: rect(0,0,0,0); white-space: nowrap; border: 0; }
    /* En escritorio se prioriza el área de juego; las instrucciones quedan debajo. */
    @media (min-width: 768px) {
        body.quiz-v1b-page:has(.tables-app) { padding-bottom: 10px; }
        body.quiz-v1b-page:has(.tables-app) > footer img { width: 40px; max-height: 40px; }
        .tables-app { display: grid; grid-template-areas: 'header' 'score' 'workspace' 'intro' 'note'; gap: 10px; padding-bottom: 0; }
        .tables-header { grid-area: header; min-height: 50px; }
        .tables-brand h1 { font-size: 20px; }
        .tables-symbol { width: 30px; height: 30px; font-size: 28px; }
        .tables-intro { grid-area: intro; padding: 0; text-align: center; }
        .tables-intro .tables-eyebrow, .tables-intro h2 { display: none; }
        .tables-intro > p:last-child { max-width: none; font-size: 12px; }
        .tables-scoreboard { grid-area: score; margin: 0; padding: 7px 14px 11px; gap: 12px 24px; border-radius: 12px; }
        .tables-scoreboard strong { font-size: 24px; }
        .tables-stat-icon { width: 32px; height: 32px; font-size: 24px; }
        .tables-account { font-size: 12px; }
        .tables-workspace { grid-area: workspace; gap: 16px; grid-template-columns: 1.15fr 1fr; }
        .tables-plane-card, .tables-answer-card { padding: 14px 18px; border-radius: 16px; }
        .tables-plane { max-width: clamp(240px, calc(100dvh - 295px), 400px); margin-top: 0; }
        .tables-plane-caption { margin-bottom: 2px; }
        .tables-answer-card > .tables-eyebrow { display: none; }
        .tables-answer-card h3 { font-size: 18px; }
        .tables-app.is-playing .tables-answer-card form { display: grid; grid-template-columns: minmax(0,1fr) minmax(0,1fr); gap: 7px 10px; align-items: center; }
        .tables-app.is-playing .tables-answer-card form label { grid-column: 1 / -1; margin-bottom: 0; }
        .tables-answer-card input { height: 48px; }
        .tables-app.is-playing form .tables-primary-button { margin-top: 0; min-height: 48px; padding: 9px; }
        .tables-feedback { min-height: 34px; padding-top: 6px; }
        .tables-keyboard-tip { display: none; }
        .tables-number-pad { grid-template-columns: repeat(6,minmax(0,1fr)); gap: 5px; }
        .tables-number-pad button { min-height: 44px; }
        .tables-rules { gap: 8px; margin-bottom: 16px; }
        .tables-bottom-note { grid-area: note; margin: 0; font-size: 10px; }
        .tables-result { padding: 0; }
        .tables-result-icon { width: 46px; height: 46px; font-size: 30px; margin-bottom: 10px; border-radius: 16px; }
        .tables-result-points { font-size: 55px; margin: 8px 0; }
        .tables-result > p:not(.tables-eyebrow) { margin: 10px 0; font-size: 13px; }
    }
    @media (max-width: 767.98px) {
        .tables-app { padding: 0 0 16px; }
        .tables-header { min-height: 66px; }
        .tables-brand h1 { font-size: 18px; }
        .tables-intro { padding-top: 21px; }
        .tables-scoreboard { gap: 14px 24px; padding: 12px 14px 16px; margin-bottom: 14px; }
        .tables-state { display: none; }
        .tables-workspace { grid-template-columns: 1fr; gap: 14px; }
        .tables-plane-card { padding: 16px; }
        .tables-plane { max-width: 305px; margin-top: 3px; }
        .tables-answer-card { padding: 20px; }
        .tables-feedback { min-height: 37px; }
        .tables-rules { margin-top: -8px; }
    }
    @media (max-width: 399.98px) {
        .tables-brand { gap: 8px; }
        .tables-brand h1 { font-size: 16px; }
        .tables-app .miniapp-audio-label { display: none; }
        .tables-app .miniapp-audio-control { width: 44px; }
        .tables-stat-icon { width: 30px; height: 34px; }
        .tables-scoreboard { gap: 14px; }
        .tables-stat-label { font-size: 10px; }
    }
    @media (prefers-reduced-motion: reduce) {
        .tables-app *, .tables-app *::before, .tables-app *::after { transition: none !important; animation: none !important; }
    }
    /* Una sola zona de trabajo compacta: plano, respuesta y teclado quedan próximos. */
    @media (max-width: 767.98px) {
        body.quiz-v1b-page:has(.tables-app) { padding-bottom: 16px; }
        body.quiz-v1b-page:has(.tables-app) > footer { display: none; }
        .tables-header { min-height: 50px; gap: 8px; }
        .tables-symbol { width: 30px; height: 30px; font-size: 28px; }
        .tables-app .miniapp-audio-label { display: none; }
        .tables-app .miniapp-audio-control { width: 44px; }
        .tables-intro { padding: 12px 0; }
        .tables-intro .tables-eyebrow { margin-bottom: 4px; font-size: 9px; }
        .tables-intro h2 { font-size: 20px; margin-bottom: 5px; }
        .tables-intro > p:last-child { font-size: 12px; }
        .tables-scoreboard { flex-wrap: nowrap; gap: 10px; padding: 8px 10px 12px; margin-bottom: 8px; border-radius: 12px; }
        .tables-scoreboard strong { font-size: 23px; }
        .tables-scoreboard strong small { font-size: 10px; }
        .tables-time { gap: 5px; }
        .tables-stat-icon { display: none; }
        .tables-account { margin-left: auto; max-width: 95px; font-size: 11px; text-align: right; overflow-wrap: anywhere; }
        .tables-stat-label { font-size: 10px; }
        .tables-workspace { gap: 8px; }
        .tables-plane-card, .tables-answer-card { padding: 10px 12px; border-radius: 14px; }
        .tables-card-heading h3 { font-size: 11px; }
        .tables-grid-badge { font-size: 10px; padding: 2px 6px; }
        .tables-plane { max-width: 220px; margin-top: 0; }
        .tables-plane-caption { font-size: 11px; margin-bottom: 0; }
        .tables-plane-tip { font-size: 10px; }
        .tables-answer-card > .tables-eyebrow { margin-bottom: 3px; font-size: 9px; }
        .tables-answer-card h3 { font-size: 17px; }
        .tables-rules { margin: 8px 0 12px; gap: 6px; font-size: 11px; }
        .tables-app.is-idle .tables-answer-card form,
        .tables-app.is-idle #tables-feedback { display: none; }
        .tables-app.is-playing .tables-intro,
        .tables-app.is-playing .tables-bottom-note,
        .tables-app.is-finished .tables-intro { display: none; }
        .tables-app.is-playing .tables-scoreboard { margin-top: 6px; }
        .tables-app.is-playing .tables-card-heading,
        .tables-app.is-playing .tables-plane-card > .tables-plane-tip,
        .tables-app.is-playing .tables-keyboard-tip { display: none; }
        .tables-app.is-playing { padding-bottom: 0; }
        .tables-app.is-playing .tables-plane { max-width: min(240px, 30svh); }
        .tables-app.is-playing .tables-plane-card, .tables-app.is-playing .tables-answer-card { padding: 8px 12px; }
        .tables-app.is-playing .tables-answer-card > .tables-eyebrow,
        .tables-app.is-playing #tables-answer-title,
        .tables-app.is-playing .tables-answer-card form label {
            position: absolute; width: 1px; height: 1px; padding: 0; margin: -1px;
            overflow: hidden; clip: rect(0,0,0,0); white-space: nowrap;
        }
        .tables-app.is-playing .tables-answer-card form { display: grid; grid-template-columns: minmax(0, 1fr) minmax(0, 1fr); gap: 8px; align-items: center; }
        .tables-answer-card input { height: 46px; font-size: 25px; min-width: 0; }
        .tables-answer-card input::placeholder { font-size: 12px; }
        .tables-app.is-playing form .tables-primary-button { margin-top: 0; min-height: 46px; padding: 8px; font-size: 12px !important; gap: 6px; }
        .tables-feedback { min-height: 32px; padding-top: 5px; font-size: 11px; }
        .tables-number-pad { grid-template-columns: repeat(6, minmax(0,1fr)); gap: 4px; }
        .tables-number-pad button { min-height: 44px; padding: 0; font-size: 21px; touch-action: manipulation; }
        .tables-bottom-note { margin-top: 12px; }
        .tables-app.is-finished .tables-plane-card { display: none; }
    }
    @media (max-width: 767.98px) and (max-height: 600px) {
        .tables-app.is-playing .tables-header { display: none; }
    }
    @media (max-width: 767.98px) and (max-height: 500px) and (min-width: 568px) {
        .tables-app.is-playing .tables-workspace { grid-template-columns: 1fr 1.15fr; }
        .tables-app.is-playing .tables-plane { max-width: min(240px, 63svh); }
    }
    /* visualViewport mide el espacio realmente libre sobre el teclado nativo (incluido iOS). */
    @media (max-width: 767.98px) {
        body:has(.tables-app.is-playing.has-native-input) { overflow: hidden; }
        .tables-app.is-playing.has-native-input {
            position: fixed; z-index: 100; top: var(--tables-visible-top, 0px); left: 0; width: 100%;
            height: var(--tables-visible-height, 100dvh); margin: 0; padding: 4px 8px;
            display: grid; grid-template-rows: 42px minmax(0, 1fr) auto; gap: 4px;
            background: #f7f8fc;
        }
        .tables-app.is-playing.has-native-input .tables-header,
        .tables-app.is-playing.has-native-input .tables-number-pad,
        .tables-app.is-playing.has-native-input .tables-plane-caption { display: none; }
        .tables-app.is-playing.has-native-input .tables-workspace { display: contents; }
        .tables-app.is-playing.has-native-input .tables-scoreboard { margin: 0; padding: 3px 8px 6px; }
        .tables-app.is-playing.has-native-input .tables-stat-label { font-size: 9px; }
        .tables-app.is-playing.has-native-input .tables-scoreboard strong { font-size: 19px; }
        .tables-app.is-playing.has-native-input .tables-plane-card { min-height: 0; display: flex; justify-content: center; padding: 0; }
        .tables-app.is-playing.has-native-input .tables-plane { width: auto; height: 100%; max-width: 100%; max-height: 100%; margin: 0; }
        .tables-app.is-playing.has-native-input .tables-answer-card { padding: 4px 8px; }
        .tables-app.is-playing.has-native-input .tables-feedback { min-height: 23px; font-size: 10px; padding-top: 3px; }
        .tables-app.is-playing.has-native-input .tables-feedback:empty { min-height: 0; padding: 0; }
    }
    @media (max-width: 767.98px) {
        .tables-earned-bar { padding: 4px 8px; gap: 8px; margin-bottom: 6px; }
        .tables-earned-total > span { font-size: 9px; }
        .tables-earned-total strong { font-size: 12px; }
        .tables-earned-star { height: 22px; flex-basis: 20px; font-size: 17px; }
        .tables-app.is-playing.has-native-input .tables-earned-bar { padding: 3px 6px; margin-bottom: 4px; }
    }
</style>
