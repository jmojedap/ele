<style>
    /* Base visual, tipografía y avisos temporales de la miniapp. */
    body.quiz-v1b-page:has(.multiply-app) { background: #f7f8fc; color: #29334b; }
    .multiply-app { --ink: #29334b; --muted: #737d91; --purple: #7154cf; --purple-dark: #573aaf; --mint: #e7f5ee; --green: #23785d; --border: #e7e9f1; max-width: 1080px; margin: 0 auto; padding: 0 8px 24px; font-family: inherit; color: var(--ink); font-size: 16px; line-height: 1.5; }
    #multiplicarApp[v-cloak] { display: none; }
    .success-toast { position: fixed; top: 12px; right: 12px; z-index: 1100; max-width: min(360px, calc(100vw - 24px)); pointer-events: none; }
    .success-toast.is-visible { padding: 14px 18px; border: 1px solid #bbddc9; border-left: 4px solid #347d5d; border-radius: 12px; background: #f0faf4; color: #245e43; box-shadow: 0 5px 24px #29334b20; font-size: 14px; font-weight: 700; animation: digit-arrive .2s ease-out; }
    .retry-toast { position: fixed; right: 16px; bottom: 16px; z-index: 1100; width: min(360px, calc(100vw - 32px)); pointer-events: none; }
    .retry-toast.is-visible { padding: 14px 18px; border: 1px solid #f4bdc3; border-left: 4px solid #c52b3b; border-radius: 12px; background: #fff1f2; color: #a51e2e; box-shadow: 0 5px 24px #29334b20; font-size: 14px; font-weight: 700; line-height: 1.5; animation: digit-arrive .2s ease-out; }
    /* Valor posicional, factores activos y llevadas tienen paletas independientes. */
    .multiply-app { --place-units: #8660ce; --place-tens: #347d5d; --place-hundreds: #bb8a2e; --factor-first: #1765ad; --factor-first-bg: #e8f2ff; --factor-second: #b64d13; --factor-second-bg: #fff0e5; }
    .multiply-app { --carry-color: #ad2855; --carry-bg: #ffeaf1; --carry-border: #e6a0b9; }
    .multiply-app *, .multiply-app *::before, .multiply-app *::after { box-sizing: border-box; }
    .multiply-app button, .multiply-app input { font: inherit; }
    /* Los dígitos de cálculo usan Trebuchet; los textos explicativos heredan Rubik. */
    .multiply-app .operand-digit,
    .multiply-app .times-sign,
    .multiply-app .carry-slot,
    .multiply-app .result-slot,
    .multiply-app .answer-equation,
    .multiply-app .number-token,
    .multiply-app .number-pad button:not(.pad-action),
    .multiply-app .operation-badge,
    .multiply-app .completed-equation,
    .multiply-app .hint-addition { font-family: 'Trebuchet MS', 'Segoe UI', sans-serif; }
    .multiply-app button { cursor: pointer; transition: background .16s, border-color .16s, transform .16s, box-shadow .16s; }
    .multiply-app button:disabled { cursor: default; }
    .multiply-app button:focus-visible, .multiply-app a:focus-visible, .multiply-app summary:focus-visible { outline: 3px solid #a289ed; outline-offset: 4px; }
    .multiply-app .sr-only { position: absolute; width: 1px; height: 1px; padding: 0; margin: -1px; overflow: hidden; clip: rect(0,0,0,0); white-space: nowrap; border: 0; }
    /* Encabezado compacto y avance del ciclo de tres retos. */
    .multiply-header { min-height: 60px; display: flex; align-items: center; justify-content: space-between; gap: 16px; border-bottom: 1px solid var(--border); }
    .multiply-brand { display: inline-flex; align-items: center; gap: 10px; color: var(--ink); text-decoration: none; font-size: 23px; font-weight: 800; letter-spacing: -.9px; }
    .multiply-brand h1 { margin: 0; font: inherit; color: inherit; }
    .multiply-brand:hover { color: var(--ink); }
    .brand-symbol { width: 32px; height: 32px; display: grid; place-items: center; border-radius: 12px; background: var(--purple); color: white; font-size: 31px; line-height: 1; transform: rotate(-6deg); box-shadow: 0 3px 0 #d9d0f3; }
    .brand-dot { color: var(--purple); }
    .header-actions { display: flex; align-items: center; gap: 20px; }
    .miniapp-audio-control { display: inline-flex; align-items: center; justify-content: center; gap: 6px; min-height: 44px; padding: 6px 9px; border: 1px solid #e7e3ef; border-radius: 10px; background: #f8f8fb; color: #7c8497; font-size: 12px !important; }
    .miniapp-audio-control.is-active { color: var(--purple-dark); background: #f2eefb; }
    @media (max-width: 575.98px) { .miniapp-audio-label { display: none; }.miniapp-audio-control { width: 44px; padding: 6px; } }
    .format-badge { border: 1px solid var(--border); padding: 6px 12px; border-radius: 30px; color: #687188; font-size: 12px; font-weight: 700; background: #fff; }
    .help-button { border: 0; padding: 8px 0; background: transparent; color: #5c647b; font-size: 13px !important; font-weight: 700 !important; display: flex; gap: 7px; align-items: center; }
    .help-button > span { border: 1.5px solid #9198aa; border-radius: 50%; height: 19px; width: 19px; display: grid; place-items: center; font-size: 12px; }
    .help-button:hover { color: var(--purple); }
    .multiply-app .eyebrow { color: var(--green); font-size: 10px; font-weight: 800; letter-spacing: 1.65px; margin: 0 0 9px; }
    .eyebrow > span { margin-right: 4px; }
    .level-picker { display: grid; grid-template-columns: repeat(3, minmax(0,1fr)); gap: 10px; margin-top: 12px; }
    .level-button { position: relative; display: flex; align-items: center; gap: 9px; min-height: 46px; text-align: left; border: 1.5px solid var(--border); background: white; padding: 8px 12px; border-radius: 12px; color: #586078; }
    .level-button:hover { border-color: #b8a6e7; }
    .level-button.is-selected { border-color: var(--purple); background: #f2eefc; box-shadow: 0 0 0 1px var(--purple); color: var(--purple-dark); }
    .level-button.is-complete { border-color: #bbddc9; background: #f0faf4; color: #245e43; box-shadow: none; }
    .level-button:disabled:not(.is-complete) { color: #737d91; background: #f9fafc; }
    .level-number { height: 27px; width: 27px; flex-shrink: 0; display: grid; place-items: center; border-radius: 11px; background: #f2f3f7; color: #82899d; font-size: 16px; font-weight: 800; }
    .is-selected .level-number { color: white; background: var(--purple); }
    .level-copy { display: flex; flex-direction: column; gap: 2px; }
    .level-copy strong { font-size: 14px; }
    .level-copy small { font-size: 11px; font-weight: 700; }
    .level-check { margin-left: auto; font-size: 15px; }
    .round-progress { display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 8px 12px; margin: 12px 2px 10px; font-size: 12px; }
    .point-summary { display: flex; flex-wrap: wrap; gap: 6px; }
    .score-counter { display: inline-flex; align-items: center; gap: 6px; padding: 4px 10px; border-radius: 9px; background: #fff1d3; color: #855908; font-weight: 700; }
    .score-counter > span { font-size: 18px; line-height: 1; }
    .account-score { background: #edf0f6; color: var(--ink); }
    .account-score > span { color: #ae760a; }
    .multiply-workspace { display: grid; grid-template-columns: 1fr 1.06fr; align-items: start; gap: 22px; }
    .cycle-loading { max-width: 520px; margin: 25px auto; padding: 24px; border: 1px solid var(--border); border-radius: 20px; background: white; text-align: center; }
    .operation-card, .coach-card { border: 1px solid var(--border); border-radius: 24px; background: white; box-shadow: 0 5px 18px #29334b03; }
    .operation-card { padding: 24px; background: radial-gradient(circle at 6% 95%, #f4f9f6, transparent 38%), #fff; }
    .card-heading { display: flex; align-items: center; justify-content: space-between; gap: 12px; }
    .card-heading h2 { font-size: 13px; font-weight: 700; margin: 0; color: #667086; }
    .operation-badge { background: #f3f4f8; border-radius: 8px; padding: 4px 9px; font-size: 12px; font-weight: 700; color: #798196; }
    /* Operación en columnas: cada botón de destino comparte la clase is-target. */
    .operation-board { width: 100%; max-width: 336px; margin: 24px auto 0; font-variant-numeric: tabular-nums; }
    .board-row { display: grid; grid-template-columns: 30px repeat(3,minmax(0,1fr)); align-items: center; justify-items: center; gap: 6px; }
    .column-labels > span { width: 100%; text-align: center; font-size: 15px; font-weight: 800; color: #858ca0; }
    .column-labels small { display: block; font-size: 10px; font-weight: 400; margin-top: 1px; }
    .column-labels > .is-muted { opacity: .35; }
    .column-labels > .is-column-active { text-decoration: underline; text-underline-offset: 4px; }
    .column-labels > :nth-child(2).is-column-active { color: var(--place-hundreds); }
    .column-labels > :nth-child(3).is-column-active { color: var(--place-tens); }
    .column-labels > :nth-child(4).is-column-active { color: var(--place-units); }
    .carry-row { height: 55px; }
    .carry-container { position: relative; display: grid; place-items: center; width: 100%; }
    .carry-slot { position: relative; width: 40px; height: 40px; border: 1.5px dashed #dde0e9; border-radius: 9px; background: transparent; color: #768093; font-size: 24px !important; font-weight: 700 !important; }
    .carry-slot::after { content: ''; position: absolute; inset: -4px; }
    .carry-slot:disabled:not(.is-filled) { opacity: .35; }
    .multiply-app .carry-slot.is-filled, .multiply-app .carry-slot.is-target { color: var(--carry-color); background: var(--carry-bg); border-color: var(--carry-border); }
    .carry-slot.is-filled { border-style: solid; }
    .carry-label { position: absolute; top: 12px; left: -28px; color: var(--carry-color); font-size: 10px; }
    .operand-digit { display: grid; place-items: center; width: 65px; height: 69px; border-radius: 16px; font-size: 52px; font-weight: 700; line-height: 1; color: #303950; transition: background .2s, color .2s; }
    .multiply-app .factor-primary { background: var(--factor-first-bg); color: var(--factor-first); }
    .multiply-app .factor-secondary { background: var(--factor-second-bg); color: var(--factor-second); }
    .multiplier-row { margin-top: 5px; }
    .times-sign { color: #96a0b3; font-size: 36px; }
    .board-rule { height: 3px; border-radius: 2px; background: #cbd0df; margin: 11px 0 14px 27px; }
    .result-slot { width: 65px; height: 70px; display: grid; place-items: center; border: 2px dashed #dce0eb; border-radius: 15px; background: #fafbfe; color: #b5bdcc; font-size: 42px !important; font-weight: 700 !important; line-height: 1; }
    .result-slot.is-filled { background: #edf7f1; color: #32785c; border: 2px solid #d5eadf; animation: digit-arrive .3s ease-out; }
    .multiply-app .is-target { background: #f1eafb; border: 2px dashed var(--purple); color: var(--purple); animation: target-glow 1.6s ease-in-out infinite; cursor: pointer; }
    .multiply-app .is-target:hover { background: #e7ddf9; transform: translateY(-2px); }
    .board-caption { display: flex; align-items: center; justify-content: center; gap: 7px; margin: 23px auto 0; padding: 11px 10px; border-radius: 10px; background: #f6f5fa; font-size: 11px; color: #72768a; }
    .board-caption > span { color: var(--purple); font-size: 17px; }
    .board-caption.is-celebrating { color: var(--green); background: var(--mint); }
    .place-value-key { display: flex; justify-content: center; gap: 19px; margin-top: 18px; color: #8790a2; font-size: 10px; }
    .place-value-key > span { display: flex; align-items: center; gap: 5px; }
    .key-dot { height: 6px; width: 6px; border-radius: 50%; }
    .units-key { background: var(--place-units); }.tens-key { background: var(--place-tens); }.hundreds-key { background: var(--place-hundreds); }
    /* Cálculo parcial, teclado y fichas de colocación. */
    .coach-card { padding: 24px 26px; min-height: 500px; }
    .step-heading { display: flex; align-items: center; justify-content: space-between; gap: 16px; margin-bottom: 19px; }
    .step-tag { color: var(--purple); font-size: 10px; letter-spacing: 1px; font-weight: 800; }
    .step-track { width: 88px; height: 5px; border-radius: 10px; background: #eeebf5; overflow: hidden; }
    .step-track i { display: block; height: 100%; background: #aa91e4; border-radius: inherit; transition: width .3s; }
    .coach-heading { display: flex; align-items: center; gap: 11px; }
    .coach-heading h2 { color: var(--ink); font-size: 21px; font-weight: 800; letter-spacing: -.6px; margin: 0; line-height: 1.3; }
    .coach-face { position: relative; width: 35px; height: 35px; flex-shrink: 0; border-radius: 12px; background: #e6f3eb; display: flex; gap: 9px; align-items: center; justify-content: center; transform: rotate(-5deg); }
    .coach-face i { width: 4px; height: 5px; background: #388565; border-radius: 50%; margin-top: -6px; }
    .coach-face b { position: absolute; height: 5px; width: 9px; border-bottom: 2px solid #388565; border-radius: 0 0 8px 8px; top: 21px; }
    .step-description { color: #626d82; font-size: 16px; margin: 12px 0 15px; min-height: 48px; }
    .answer-equation { position: relative; display: flex; align-items: center; justify-content: center; gap: 16px; margin: 0 0 15px; font-size: 31px; font-weight: 800; letter-spacing: 1px; }
    .equation-equals { color: #a0a5b6; margin-left: 5px; }
    .equation-product { display: inline-flex; align-items: center; gap: 6px; }
    .equation-factor { display: inline-grid; place-items: center; min-width: 38px; height: 46px; border-radius: 10px; }
    .multiply-app .carry-number { color: var(--carry-color); background: var(--carry-bg); box-shadow: inset 0 0 0 1px var(--carry-border); }
    .answer-equation input { width: 83px; height: 60px; border: 2px solid #b6a1e8; border-radius: 13px; color: var(--purple); background: #faf8ff; text-align: center; font-size: 31px; font-weight: 800; letter-spacing: 1px; outline: 0; caret-color: var(--purple); }
    .answer-equation input::placeholder { color: #b5a5d6; }
    .answer-equation input:focus { border-color: var(--purple); box-shadow: 0 0 0 3px #eee8fa; }
    .answer-equation input.has-error { border-color: #c78c4f; background: #fff9ef; }
    .answer-equation input.is-correct { border-color: #64a68b; background: #f0faf3; color: var(--green); }
    .answer-check { position: absolute; right: 16px; color: var(--green); font-size: 22px; }
    .number-pad { display: grid; grid-template-columns: repeat(3,minmax(0,1fr)); gap: 7px; max-width: 310px; margin: 0 auto; }
    .number-pad button { min-height: 44px; border: 1px solid #e4e6ef; border-bottom: 3px solid #e4e6ef; background: #f9fafd; border-radius: 10px; color: #4d5670; font-size: 21px; font-weight: 700; }
    .number-pad button:hover:enabled { background: #f0eafb; border-color: #c5b4e9; color: var(--purple); }
    .number-pad button:active:enabled { transform: translateY(2px); border-bottom-width: 1px; }
    .number-pad button:disabled { opacity: .4; }
    .number-pad .pad-action { background: #fff; font-size: 11px; font-weight: 400; color: #7e879c; }
    .number-pad .pad-action:last-child { font-size: 21px; }
    .answer-feedback { min-height: 39px; display: flex; align-items: center; gap: 4px; margin: 12px 0 9px; font-size: 13px; color: #70798e; line-height: 1.5; }
    .answer-feedback.success { color: var(--green); font-weight: 700; }
    .primary-button { width: 100%; min-height: 46px; display: flex; align-items: center; justify-content: center; gap: 14px; border: 0; border-bottom: 3px solid var(--purple-dark); border-radius: 11px; background: var(--purple); color: white; font-size: 16px !important; font-weight: 700 !important; }
    .primary-button:hover:enabled { background: #6446c1; transform: translateY(-1px); }
    .primary-button:active:enabled { transform: translateY(1px); }
    .primary-button:disabled { background: #e1d9f3; border-color: #d5cbe9; color: #796f92; }
    .hint-toggle { width: 100%; display: flex; align-items: center; justify-content: center; gap: 7px; border: 0; background: transparent; color: #6b6582; font-size: 12px !important; padding: 15px 0 0; }
    .hint-toggle > span:first-child { font-size: 20px; color: #b58c3f; line-height: 1; }
    .hint-toggle > span:last-child { margin-left: 4px; color: #9891aa; }
    .hint-toggle:hover { color: var(--purple); }
    .hint-groups { display: grid; grid-template-columns: repeat(var(--hint-columns, 3),78px); align-items: center; justify-content: center; gap: 8px; max-width: 256px; margin: 0 auto; }
    .hint-group { display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 8px; width: 78px; min-height: 78px; padding: 10px 7px; border: 1px solid #e6e3ef; border-radius: 12px; background: white; }
    .group-items { display: flex; flex-wrap: wrap; gap: 4px; align-items: center; justify-content: center; width: 40px; min-height: 38px; margin: auto; }
    .group-items i { display: block; width: 10px; height: 10px; border-radius: 50%; background: var(--place-units); }
    .ten-dots i { display: block; width: 8px; height: 8px; border-radius: 50%; background: var(--place-units); }
    .group-items.are-tens { width: 62px; gap: 3px; }.group-items.are-tens i { width: 4px; height: 29px; border-radius: 2px; background: repeating-linear-gradient(to bottom, #347d5d 0, #347d5d 4px, #cde6d8 4px, #cde6d8 5px); }
    .group-items em { font-style: normal; color: var(--place-units); font-size: 20px; }
    .hint-group small { display: block; text-align: center; font-size: 11px; color: #788095; line-height: 1.2; }
    .placement-guide { position: relative; display: flex; align-items: center; gap: 17px; padding: 23px 18px; margin: 25px 0; border: 1px solid #e4d9f6; border-radius: 16px; background: #f8f5fe; }
    .multiply-app .number-token { height: 64px; width: 62px; display: grid; place-items: center; border: 0; padding: 0; border-radius: 15px; background: var(--purple); color: white; font-size: 39px; font-weight: 800; flex-shrink: 0; box-shadow: 0 4px 0 #d8c9f0; touch-action: none; user-select: none; -webkit-user-select: none; cursor: grab !important; }
    .number-token.is-dragging { opacity: .3; cursor: grabbing !important; }
    .multiply-app .drag-ghost { position: fixed; z-index: 1000; transform: translate(-50%, -50%) rotate(-5deg); pointer-events: none; cursor: grabbing !important; box-shadow: 0 8px 24px #29334b40; }
    .multiply-app .is-drop-hover { animation: none; background: #e7f5ee; border: 2px solid #23785d; color: #23785d; box-shadow: 0 0 0 6px #d6eee1; }
    .number-token.tens { background: #3d926f; box-shadow: 0 4px 0 #c3e3d2; }.number-token.hundreds { background: #bb8a2e; box-shadow: 0 4px 0 #efddba; }
    .multiply-app .number-token.is-carry { background: var(--carry-color); box-shadow: 0 4px 0 var(--carry-border); }
    .placement-guide.has-carry strong { color: var(--carry-color); }
    .placement-digits { display: flex; align-items: center; gap: 8px; flex-shrink: 0; }
    .placement-digit { display: flex; flex-direction: column; align-items: center; gap: 6px; }
    .placement-digit > small { font-size: 10px; color: var(--place-units); }
    .placement-digit.tens > small { color: var(--place-tens); }
    .placement-digit.hundreds > small { color: var(--place-hundreds); }
    .placement-digit.is-carry-digit > small { color: var(--carry-color); }
    .multiply-app .number-token:disabled { cursor: default !important; opacity: .65; }
    .multiply-app .number-token.is-placed { opacity: .35; box-shadow: none; }
    @media (max-width: 767.98px) { .placement-guide.has-split { flex-direction: column; align-items: center; gap: 14px; text-align: center; } }
    .placement-guide strong { display: block; font-size: 17px; color: #5e4b83; }
    .placement-guide div > span { display: block; font-size: 14px; color: #756487; margin-top: 4px; max-width: 190px; }
    .placement-arrow { position: absolute; bottom: -23px; left: 25px; font-size: 33px; color: var(--purple); }
    .regroup-demo { display: flex; align-items: center; justify-content: center; gap: 17px; border-radius: 12px; background: #f2f9f5; padding: 20px 12px; margin: 34px 0 25px; color: #64917c; }
    .ten-dots { width: 51px; display: grid; grid-template-columns: repeat(5,1fr); gap: 4px; }
    .ten-rod { height: 46px; width: 10px; border-radius: 3px; background: repeating-linear-gradient(to bottom, #63a787 0, #63a787 4px, #d1eadb 4px, #d1eadb 4.6px); animation: digit-arrive .5s ease-out; }
    .regroup-demo > span:last-child { font-size: 12px; line-height: 1.7; }
    .completion-panel { text-align: center; padding: 14px 0 9px; }
    .celebration-star { position: relative; width: 118px; height: 114px; display: grid; place-items: center; margin: 0 auto 17px; border-radius: 35px; background: #fff5db; transform: rotate(-6deg); }
    .celebration-star > span { color: #d6a039; font-size: 73px; line-height: 1; animation: star-arrive .55s ease-out; }
    .celebration-star i, .celebration-star b { position: absolute; color: #9473d3; font-style: normal; font-size: 26px; }.celebration-star i { right: -23px; top: 8px; }.celebration-star b { left: -20px; bottom: 5px; }
    .completion-panel h2 { font-size: 25px; color: var(--ink); font-weight: 800; letter-spacing: -.7px; margin: 8px 0 10px; }
    .completion-panel > p:not(.eyebrow) { color: #7a8296; font-size: 13px; }
    .completed-equation { display: block; margin: 21px auto 18px; border-radius: 13px; background: #f3f8f5; padding: 14px 6px; font-size: 24px; color: #4e5d58; font-weight: 700; letter-spacing: .5px; }.completed-equation strong { color: var(--green); }
    .completion-panel > p.earned-points { display: inline-block; padding: 5px 16px; border-radius: 20px; background: #fff1d3; color: #855908; font-size: 21px; font-weight: 800; margin-bottom: 16px; }
    .completion-panel .completion-note { margin: 0 8px 20px; }
    .multiply-help { padding: 0; border: 1px solid var(--border); border-radius: 22px; background: white; color: var(--ink); width: min(530px, calc(100% - 30px)); max-height: 86dvh; overflow-y: auto; }
    .multiply-help::backdrop { background: #29334b66; backdrop-filter: blur(3px); }
    .help-content { position: relative; padding: 30px; }
    .close-help { position: absolute; right: 12px; top: 8px; background: transparent; border: 0; font-size: 27px !important; color: #798196; min-width: 40px; min-height: 40px; }
    .help-content h2 { font-size: 26px; font-weight: 800; margin: 12px 0 20px; color: var(--ink); }
    .help-intro { color: #626d82; font-size: 16px; line-height: 1.6; margin: 0 0 20px; }
    .help-steps { padding-left: 21px; font-size: 15px; line-height: 1.6; color: #626d82; }.help-steps li { padding: 0 0 14px 7px; }.help-steps strong { display: block; color: var(--ink); }
    .help-tools { list-style: none; padding: 0; margin: 0 0 18px; font-size: 14px; line-height: 1.6; color: #626d82; }
    .help-tools li { border-left: 3px solid #d8c9ef; padding: 0 0 0 12px; margin-bottom: 13px; }.help-tools strong, .help-tools span { display: block; }.help-tools strong { color: var(--purple-dark); }
    .worked-example { background: #f5f2fc; border-radius: 12px; padding: 13px; color: #645084; font-size: 14px; line-height: 1.6; }
    .carry-help-example { margin: 12px 0 0; }.carry-help-number { color: var(--carry-color); }
    .worked-example summary { cursor: pointer; font-weight: 700; }
    .help-footnote { font-size: 13px; color: #747e90; margin: 17px 0; line-height: 1.6; }
    @keyframes target-glow { 0%,100% { box-shadow: 0 0 0 3px #eee6fb; } 50% { box-shadow: 0 0 0 7px #f5f1fc; } }
    @keyframes digit-arrive { from { transform: translateY(-5px); opacity: .3; } to { transform: translateY(0); opacity: 1; } }
    @keyframes star-arrive { from { transform: scale(.5) rotate(-30deg); opacity: .3; } to { transform: scale(1) rotate(0); opacity: 1; } }
    @media (max-width: 991.98px) {
        .multiply-app { padding-left: 0; padding-right: 0; }.multiply-header { min-height: 58px; }
        .level-button { padding: 8px 10px; gap: 8px; }.level-copy strong { font-size: 12px; }.level-check { display: none; }
        .multiply-workspace { gap: 15px; grid-template-columns: .95fr 1.05fr; }.operation-card { padding: 20px 15px; }.coach-card { padding: 21px 19px; }.coach-heading h2 { font-size: 18px; }
        .board-row { grid-template-columns: 23px repeat(3,minmax(0,1fr)); gap: 3px; }.operand-digit { width: 55px; font-size: 47px; }.result-slot { width: 55px; }.carry-label { left: -25px; }
        .place-value-key { gap: 13px; }.board-caption { font-size: 10px; }.answer-check { right: 0; }
    }
    @media (max-width: 767.98px) {
        .multiply-app { max-width: 520px; padding-bottom: 6px; }.multiply-header { min-height: 54px; }.multiply-brand { font-size: 21px; }.brand-symbol { width: 32px; height: 32px; font-size: 28px; border-radius: 10px; }
        .header-actions { gap: 10px; }.format-badge { display: none; }.help-button { font-size: 12px !important; }
        .multiply-app .eyebrow { font-size: 8px; letter-spacing: 1.15px; }
        .level-picker { gap: 7px; margin-top: 10px; }.level-button { min-height: 46px; flex-direction: row; justify-content: center; gap: 6px; padding: 7px 5px; text-align: left; border-radius: 10px; }.level-number { width: 22px; height: 22px; font-size: 11px; border-radius: 7px; }.level-copy strong { font-size: 11px; line-height: 1.25; }
        .round-progress { margin: 10px 1px 9px; font-size: 11px; }.level-copy small { font-size: 10px; }
        .multiply-workspace { grid-template-columns: 1fr; gap: 13px; }.operation-card { padding: 17px 20px; border-radius: 20px; }.card-heading h2 { font-size: 12px; }.operation-badge { font-size: 11px; }
        .operation-board { max-width: 260px; margin-top: 12px; }.board-row { grid-template-columns: 23px repeat(3,minmax(0,1fr)); gap: 5px; }.column-labels > span { font-size: 12px; }.column-labels small { font-size: 9px; }
        .carry-row { height: 43px; }.carry-slot { width: 35px; height: 35px; font-size: 21px !important; border-radius: 9px; }.carry-label { top: 10px; left: -25px; font-size: 9px; }
        .operand-digit { width: 51px; height: 49px; font-size: 39px; border-radius: 12px; }.times-sign { font-size: 29px; }.multiplier-row { margin-top: 2px; }.board-rule { margin-top: 7px; margin-bottom: 11px; height: 2px; }.result-slot { width: 51px; height: 53px; font-size: 35px !important; border-radius: 11px; }
        .board-caption { margin-top: 15px; padding: 8px; font-size: 10px; }.place-value-key { display: none; }
        .coach-card { padding: 20px; border-radius: 20px; min-height: 0; }.step-heading { margin-bottom: 15px; }.coach-heading h2 { font-size: 21px; }.step-description { min-height: 0; font-size: 16px; }.number-pad { max-width: none; }.number-pad button { min-height: 46px; font-size: 21px; }.answer-equation { margin-bottom: 17px; }.answer-check { right: 25px; }
        .primary-button { min-height: 49px; }.hint-toggle { padding-bottom: 2px; }.answer-feedback { font-size: 13px; min-height: 39px; }.placement-guide { margin: 24px 0; padding: 20px 17px; }.placement-arrow { transform: rotate(45deg); }.completion-panel { padding: 5px 0; }
        .help-content { padding: 27px 21px; }
    }
    @media (max-width: 359.98px) { .coach-card { padding: 18px 15px; }.coach-heading h2 { font-size: 19px; }.answer-check { right: 8px; }.level-copy strong { font-size: 10px; } }
    .groups-open-button { display: flex; align-items: center; justify-content: center; gap: 9px; width: 100%; min-height: 45px; margin-top: 18px; border: 1px solid #d9ceee; border-radius: 11px; background: #f7f3ff; color: var(--purple-dark); font-size: 14px !important; font-weight: 700 !important; }
    .groups-open-button:hover { background: #eee6fc; border-color: #a88cde; }
    .groups-button-icon { font-size: 24px; line-height: 1; }
    /* Modales visuales: controles fijos y una sola zona de contenido desplazable. */
    .learning-dialog { --dialog-space: 20px; max-width: none; max-height: calc(100dvh - 40px); margin: auto; padding: 0; border: 1px solid #e4dfed; border-radius: 20px; background: white; color: var(--ink); box-shadow: 0 18px 64px #26304826; overflow: hidden; }
    .learning-dialog::backdrop { background: #29334b66; backdrop-filter: blur(3px); }
    .learning-shell { display: flex; flex-direction: column; max-height: calc(100dvh - 42px); }
    .learning-header { display: flex; align-items: center; justify-content: space-between; gap: 16px; flex-shrink: 0; padding: 14px var(--dialog-space); border-bottom: 1px solid #eeebf4; }
    .learning-header h2 { margin: 0; color: var(--ink); font-size: 23px; font-weight: 800; letter-spacing: -.5px; line-height: 1.25; }
    .learning-close { display: grid; place-items: center; width: 44px; height: 44px; flex-shrink: 0; padding: 0; border: 1px solid #e8e5ef; border-radius: 12px; background: #f8f7fb; color: #747c90; font-size: 27px !important; line-height: 1; }
    .learning-close:hover { color: var(--purple-dark); background: #f0eafa; border-color: #d6c7ec; }
    .learning-body { min-height: 0; padding: 18px var(--dialog-space); overflow-y: auto; overscroll-behavior: contain; }
    .learning-footer { display: flex; justify-content: flex-end; flex-shrink: 0; padding: 12px var(--dialog-space); border-top: 1px solid #eeebf4; background: #fff; }
    .learning-footer .primary-button { width: auto; min-width: 190px; padding: 9px 18px; font-size: 14px !important; }

    .groups-dialog { width: min(calc(var(--group-columns, 5) * 164px + 42px), calc(100% - 32px)); }
    .groups-header { align-items: flex-start; }
    .groups-heading { min-width: 0; align-self: center; }
    .groups-legend { display: flex; align-items: center; flex-wrap: wrap; gap: 6px 16px; margin-top: 8px; font-size: 11px; color: #778195; }
    .groups-legend > span { display: inline-flex; align-items: center; gap: 6px; }
    .groups-legend .group-dot { width: 8px; height: 8px; }
    .direct-groups { display: flex; flex-wrap: wrap; align-items: flex-start; justify-content: center; gap: 10px; }
    .dot-group { display: flex; flex-direction: column; align-items: center; flex: 0 0 154px; gap: 5px; min-width: 0; padding: 10px 8px; border: 1px solid #e2e7ef; border-radius: 11px; background: #fafbfe; }
    .dot-row { display: grid; grid-template-columns: repeat(10,10px); gap: 4px; }
    .group-dot { display: block; width: 10px; height: 10px; border-radius: 50%; background: var(--place-tens); flex-shrink: 0; }
    .group-dot.is-unit { background: var(--place-units); }

    .hint-dialog { width: min(460px, calc(100% - 32px)); }
    .hint-dialog.has-visual { width: min(600px, calc(100% - 32px)); }
    .hint-dialog #hint-text { margin: 0 0 18px; color: #626d82; font-size: 15px; line-height: 1.6; }
    .hint-dialog:not(.has-visual) #hint-text { margin-bottom: 0; }
    .hint-visual-sum { display: grid; grid-template-columns: minmax(0,1fr) 24px 164px; align-items: center; gap: 14px; padding: 16px 12px; border: 1px solid #ebe7f3; border-radius: 15px; background: #fbfaff; }
    .hint-equals { align-self: center; color: #9298a9; text-align: center; font-size: 28px; font-weight: 700; line-height: 1; }
    .hint-result { align-self: center; min-width: 0; padding: 14px 10px; border: 1px solid #e0e7e3; border-radius: 12px; background: white; text-align: center; }
    .hint-result > strong { display: block; font-size: 14px; color: var(--ink); margin-bottom: 12px; }
    .hint-result-points { display: flex; flex-direction: column; align-items: center; gap: 5px; min-height: 10px; }
    .hint-result > small { display: block; font-size: 11px; color: #788294; margin-top: 12px; line-height: 1.4; }
    .hint-result.is-tens .group-dot { background: var(--place-hundreds); }
    .hint-result.is-tens .group-dot.is-unit { background: var(--place-tens); }
    .hint-dialog .hint-addition { margin: 14px 0 0; padding: 10px 12px; border: 1px solid #f2e8cf; border-radius: 11px; background: #fffaf0; color: #806837; text-align: center; font-size: 16px; line-height: 1.6; font-weight: 700; }

    @media (max-width: 575.98px) {
        .learning-dialog { --dialog-space: 14px; max-height: calc(100dvh - 24px); width: calc(100% - 20px); border-radius: 17px; }
        .learning-shell { max-height: calc(100dvh - 26px); }
        .learning-header { padding-top: 10px; padding-bottom: 10px; gap: 10px; }
        .learning-header h2 { font-size: 21px; }.learning-close { border-radius: 10px; }
        .learning-body { padding-top: 14px; padding-bottom: 14px; }
        .learning-footer { padding-top: 10px; padding-bottom: 10px; }.learning-footer .primary-button { width: 100%; min-width: 0; }
        .groups-legend { font-size: 10px; gap: 5px 12px; margin-top: 6px; }
        .groups-body { padding: 10px; }.direct-groups { gap: 8px; }
        .dot-group { flex-basis: 120px; padding: 8px 5px; gap: 3px; }
        .dot-row { grid-template-columns: repeat(10,8px); gap: 3px; }.group-dot { width: 8px; height: 8px; }
        .hint-dialog.has-visual { width: calc(100% - 20px); }
        .hint-dialog #hint-text { font-size: 15px; margin-bottom: 14px; }
        .hint-visual-sum { grid-template-columns: 1fr; gap: 12px; padding: 14px 8px; }
        .hint-groups { max-width: 226px; grid-template-columns: repeat(var(--hint-columns, 3),70px); }.hint-group { width: 70px; min-height: 72px; padding: 8px; }
        .group-items.are-tens { width: 54px; gap: 2px; }
        .hint-result { justify-self: center; min-width: 150px; max-width: 190px; padding: 12px; }
        .hint-dialog .hint-addition { font-size: 15px; padding: 9px 10px; margin-top: 12px; }
    }
    @media (prefers-reduced-motion: reduce) { .multiply-app *, .multiply-app *::before, .multiply-app *::after { animation: none !important; transition: none !important; scroll-behavior: auto !important; } }
</style>
