<style>
/* All component styles stay inside the demo; the platform template is shared. */
.eva-demo{--eva-ink:#243e36;--eva-muted:#6b7973;--eva-green:#315e48;--eva-line:#e4e8df;--eva-paper:#fbfcf8;--eva-orange:#bd623b;background:var(--eva-paper);color:var(--eva-ink);font-family:Arial,"Helvetica Neue",sans-serif;font-size:14px;line-height:1.55;min-height:100vh;text-align:left}
.eva-demo[v-cloak]{display:none}
.eva-demo *{box-sizing:border-box}
.eva-demo button,.eva-demo input{font:inherit}
.eva-demo button{cursor:pointer}
.eva-demo button:disabled{cursor:default;opacity:.55}
.eva-demo button:focus-visible,.eva-demo a:focus-visible,.eva-demo input:focus-visible,.eva-demo summary:focus-visible{outline:3px solid #b66a36;outline-offset:4px}
.eva-demo h1,.eva-demo h2,.eva-demo h3,.eva-demo p{margin:0;color:inherit}
.eva-demo svg{width:21px;height:21px;fill:none;stroke:currentColor;stroke-width:1.6;stroke-linecap:round;stroke-linejoin:round;flex-shrink:0}
.eva-demo .eva-symbols{position:absolute;width:0;height:0;overflow:hidden}
.eva-demo .eva-plant-art{width:100%;height:auto;stroke:none;stroke-width:0;display:block}
.eva-topbar{padding:12px 30px 16px;border-bottom:1px solid var(--eva-line);background:white}
.eva-brand{display:flex;gap:11px;align-items:center;text-decoration:none;color:var(--eva-ink);font-size:24px;letter-spacing:-1px;font-weight:700;line-height:1.1}
.eva-brand:hover{color:var(--eva-green)}
.eva-brand-mark{background:var(--eva-green);color:#f5f8ee;border-radius:12px 12px 12px 3px;width:39px;height:43px;display:grid;place-items:center}
.eva-brand-mark svg{width:25px;height:25px}
.eva-brand-caption{display:block;font-size:8px;letter-spacing:1.3px;font-weight:500;margin-top:6px}
.eva-prototype{color:var(--eva-muted);font-size:12px;display:flex;align-items:center;gap:15px}
.eva-prototype span{font-size:10px;color:var(--eva-green);border:1px solid #dbe5d4;background:#f4f7ec;padding:5px 9px;border-radius:5px;letter-spacing:1px;font-weight:700}
.eva-reset{border:0;background:none;color:var(--eva-muted);font-size:12px!important;padding:8px}
.eva-reset:hover{color:var(--eva-orange)}
.eva-workspace{max-width:1680px;margin:auto;display:grid;grid-template-columns:224px minmax(0,1fr);min-height:calc(100vh - 83px)}
.eva-sidebar{padding:35px 18px;border-right:1px solid var(--eva-line);background:#f6f8f2}
.eva-course-label,.eva-overline{font-size:9px;font-weight:700;letter-spacing:1.4px;color:var(--eva-muted);display:block;line-height:1.6}
.eva-course-label{margin:0 12px 9px}
.eva-course-title{font-weight:700;font-size:16px;margin:0 12px 4px}
.eva-unit-label{font-size:11px;color:var(--eva-muted);margin:0 12px 29px}
.eva-nav{display:flex;flex-direction:column;gap:6px}
.eva-nav-item{display:flex;align-items:center;gap:11px;width:100%;padding:13px 11px;border:1px solid transparent;border-radius:8px;background:transparent;text-align:left;color:#5c6f65;transition:background .15s}
.eva-nav-item:hover{background:#eaf0e3}
.eva-nav-item.active{background:#e5eddd;color:#294e3b;border-color:#dce5d4}
.eva-nav-icon{display:grid;place-items:center;width:26px}
.eva-nav-item>span:nth-child(2){font-weight:600;font-size:12px;flex:1;line-height:1.3}
.eva-nav-item small{display:block;font-size:10px;font-weight:400;color:#6c7c70;margin-top:5px}
.eva-nav-number{font-size:9px;color:#7d8c7b;font-weight:400}
.eva-route-progress{border-top:1px solid #dfe5d8;margin:35px 12px 0;padding-top:25px}
.eva-progress-title{font-size:11px;font-weight:700;margin:10px 0;display:flex;align-items:center;justify-content:space-between;gap:6px}
.eva-progress-title svg{width:15px;height:15px;color:#7c9b65}
.eva-progress-track{height:5px;border-radius:10px;background:#e1e7d9;overflow:hidden}
.eva-progress-track>span{display:block;background:#688954;height:100%;transition:width .4s}
.eva-route-progress>small{font-size:10px;display:block;margin-top:9px;color:var(--eva-muted)}
.eva-sidebar-note{font:italic 17px/1.6 Georgia,serif;color:#738369;margin:45px 12px 20px}
.eva-main{padding:28px 34px 20px;min-width:0}
.eva-breadcrumb{display:flex;align-items:center;flex-wrap:wrap;gap:10px;color:#7c867f;font-size:10px;margin-bottom:29px}
.eva-breadcrumb span{color:#b1b9af}
.eva-breadcrumb strong{font-weight:500;color:#41614d}
.eva-page-heading{display:flex;align-items:flex-end;justify-content:space-between;gap:16px;margin-bottom:29px}
.eva-page-heading .eva-overline{font-size:8px;letter-spacing:1.6px;color:#748469;margin-bottom:9px}
.eva-page-heading h1{font-size:clamp(28px,2.8vw,43px);line-height:1.12;letter-spacing:-1.6px;font-weight:600}
.eva-page-heading p{font-size:11px;color:var(--eva-muted);margin-top:12px}
.eva-topic-badge{display:flex;align-items:center;gap:5px;white-space:nowrap;font-size:9px;color:#4d7254;background:#eff3e8;border:1px solid #dfe7d7;border-radius:20px;padding:7px 10px;margin-bottom:5px}
.eva-topic-badge svg{width:13px;height:13px}
.eva-content-tabs{display:flex;gap:23px;border-bottom:1px solid var(--eva-line);margin-bottom:23px;overflow-x:auto}
.eva-content-tabs button{background:none;border:0;border-bottom:2px solid transparent;border-radius:0;padding:10px 0 12px;white-space:nowrap;color:var(--eva-muted);font-size:11px}
.eva-content-tabs button.active{color:var(--eva-green);border-bottom-color:var(--eva-green);font-weight:700}
.eva-hero{position:relative;min-height:320px;display:grid;grid-template-columns:1.05fr 1fr;background:#edf1e4;border:1px solid #e2e8d7;border-radius:12px;overflow:hidden}
.eva-hero-copy{padding:32px 0 36px 28px;z-index:1}
.eva-pill{font-size:8px;letter-spacing:1.1px;font-weight:700;color:#5c7352;display:inline-block;background:#e3eacb;padding:6px 9px;border-radius:4px;margin-bottom:17px}
.eva-hero h2{font:normal clamp(24px,2.2vw,34px)/1.15 Georgia,serif;letter-spacing:-.7px;margin-bottom:14px}
.eva-hero p{font-size:11px;line-height:1.8;color:#65715c;max-width:240px;margin-bottom:23px}
.eva-primary,.eva-secondary{display:inline-flex;align-items:center;justify-content:center;gap:9px;border-radius:6px;font-size:11px!important;font-weight:600!important;padding:11px 14px;min-height:40px;text-decoration:none;line-height:1.4;transition:background .15s}
.eva-primary{background:var(--eva-green);color:white;border:1px solid var(--eva-green)}
.eva-primary:hover:not(:disabled){background:#234a36}
.eva-secondary{background:transparent;color:var(--eva-green);border:1px solid #d8e1d1}
.eva-secondary:hover:not(:disabled){background:#eaf0e3}
.eva-primary svg,.eva-secondary svg{width:16px;height:16px}
.eva-primary>span{font-size:9px;color:#d1dfc8;padding-left:10px;border-left:1px solid #799380}
.eva-hero-art{position:relative;align-self:center;min-width:0}
.eva-hero-art .eva-plant-art{width:120%;margin-left:-10%;position:relative}
.eva-art-tag{position:absolute;border:1px solid #e2e8da;background:#fffffff0;padding:7px 10px;border-radius:6px;font-size:9px;color:#576a54;box-shadow:0 4px 16px #4e654608;white-space:nowrap}
.eva-art-tag-top{right:11%;top:13%}
.eva-art-tag-bottom{bottom:15%;left:-2%}
.eva-hero-number{position:absolute;right:17px;bottom:13px;font-size:8px;letter-spacing:1.5px;color:#829277}
.eva-learning-intro{padding:22px 0;border-bottom:1px solid var(--eva-line);margin-bottom:23px}
.eva-goals{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:15px;margin-top:13px}
.eva-goals>span{display:flex;align-items:flex-start;gap:8px;font-size:10px;line-height:1.6;color:#64705f}
.eva-goals b{font-size:9px;letter-spacing:1px;color:#a0804b;font-weight:500;padding-top:1px}
.eva-section-heading{display:flex;align-items:center;justify-content:space-between;gap:12px;margin-bottom:16px}
.eva-section-heading h2{font-size:16px;letter-spacing:-.3px;font-weight:600}
.eva-section-heading>span{font-size:9px;color:var(--eva-muted)}
.eva-discovery-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:12px}
.eva-discovery-card{position:relative;display:flex;flex-direction:column;align-items:flex-start;gap:7px;padding:19px 16px 30px;background:#fff;border:1px solid #e4e8df;text-align:left;border-radius:9px;color:var(--eva-ink);transition:transform .18s,box-shadow .18s}
.eva-discovery-card:hover{transform:translateY(-3px);box-shadow:0 7px 20px #203d3010}
.eva-card-symbol{font-size:23px;width:40px;height:40px;display:grid;place-items:center;border-radius:9px;margin-bottom:4px;background:#eaf0e1}
.eva-discovery-card.peach .eva-card-symbol{background:#f6eadf;color:#ad7048}
.eva-discovery-card.blue .eva-card-symbol{background:#e6eef0;color:#5b8290}
.eva-discovery-card .eva-overline{font-size:8px;letter-spacing:1px}
.eva-discovery-card strong{font-size:12px;font-weight:600}
.eva-discovery-card>span:last-of-type{font-size:10px;color:#758171;line-height:1.6}
.eva-demo .eva-card-arrow{position:absolute;bottom:12px;right:13px;width:15px;height:15px;color:#74836c}
.eva-next-step{border-top:1px solid var(--eva-line);padding-top:20px;margin-top:24px;display:flex;justify-content:space-between;align-items:center;gap:12px}
.eva-next-step strong{font-size:11px;display:block}
.eva-next-step small{display:block;font-size:10px;margin-top:3px;color:var(--eva-muted)}
.eva-next-step .eva-secondary{font-size:10px!important;flex-shrink:0}
.eva-bottom-note{margin-top:35px;padding:18px 0 0;border-top:1px solid var(--eva-line);display:flex;gap:10px;align-items:center;font-size:9px;color:#829078}
.eva-bottom-note>span{font-size:7px;letter-spacing:1px;color:#6c7b66;white-space:nowrap}
.eva-bottom-note svg{width:13px;height:13px;margin-left:auto}

































.eva-panel{background:white;border:1px solid var(--eva-line);border-radius:12px;padding:28px}
.eva-panel h2{font:normal 29px/1.2 Georgia,serif;margin-bottom:14px;letter-spacing:-.5px}
.eva-panel>p{font-size:13px;color:var(--eva-muted);line-height:1.8;margin-bottom:24px}
.eva-choice-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:12px;margin:25px 0}
.eva-choice{padding:20px 8px;border:1px solid var(--eva-line);background:#fafbf7;color:var(--eva-ink);border-radius:8px;display:flex;flex-direction:column;align-items:center;gap:8px}
.eva-choice.selected{background:#e9f0df;border-color:#7c9c65;box-shadow:inset 0 0 0 1px #7c9c65}
.eva-choice>span{font-size:28px}
.eva-choice strong{font-size:12px}
.eva-choice small{font-size:10px;color:var(--eva-muted)}
.eva-feedback{background:#fcf2e4;color:#80561d;padding:15px;border:1px solid #eadbbd;border-radius:7px;font-size:12px;line-height:1.8;margin:20px 0}
.eva-feedback.success{background:#eef5e8;border-color:#d7e4ca;color:#385d2c}
.eva-question{border:0;border-bottom:1px solid var(--eva-line);padding:20px 0;margin:0 0 15px;min-width:0}
.eva-question legend{font-size:13px;font-weight:600;float:none;width:auto;margin-bottom:14px;line-height:1.7}
.eva-question legend>span{color:#a0804b;font-size:10px;margin-right:10px}
.eva-radio-option{border:1px solid var(--eva-line);border-radius:6px;display:flex;align-items:center;gap:10px;padding:10px 13px;margin-bottom:8px;cursor:pointer;font-size:12px}
.eva-radio-option input{accent-color:var(--eva-green);flex-shrink:0}
.eva-radio-option.correct{background:#ecf5e5;border-color:#9cb785}
.eva-radio-option.incorrect{background:#fff1e9;border-color:#d7a38b}
.eva-answer-explanation{color:#5a7150!important;font-size:11px;padding:8px 0}
.eva-text-button{background:none;border:0;color:var(--eva-green);font-size:11px!important;padding:10px}
.eva-game-score{display:flex;align-items:center;gap:20px;padding:20px;background:#f1f5e9;border-radius:8px;margin:25px 0}
.eva-game-score>svg{width:38px;height:38px;color:#759356}
.eva-game-score>span{font-size:30px;font-weight:600;line-height:1.2}
.eva-game-score small{display:block;font-size:8px;letter-spacing:1px;margin-top:7px;color:var(--eva-muted)}
.eva-game-score>span:last-child{margin-left:auto;font-size:14px;color:var(--eva-muted)}
.eva-game-question{padding:20px 0}
.eva-game-question h3{font:normal 25px/1.4 Georgia,serif;margin:16px 0 24px}
.eva-game-buttons{display:flex;gap:12px}
.eva-game-buttons>button{min-width:100px}
.eva-game-question>div>p{font-size:13px;margin:20px 0}
.eva-chat-log{max-height:340px;overflow:auto;display:flex;flex-direction:column;gap:14px;margin:24px 0;scroll-behavior:smooth}
.eva-chat-message{padding:15px;border-radius:10px;background:#f0f4e9;max-width:90%;font-size:12px;line-height:1.8}
.eva-chat-message strong{font-size:10px;display:block;margin-bottom:5px;color:#5b7750}
.eva-chat-message.user{align-self:flex-end;background:#f2efe7}
.eva-chat-suggestions{display:flex;flex-wrap:wrap;gap:8px;margin:20px 0}
.eva-chat-suggestions button,.eva-image-hotspots button{padding:8px 12px;border:1px solid #dbe3d4;background:#fff;color:#517047;border-radius:16px;font-size:10px}
.eva-chat-form{display:flex;gap:8px}
.eva-chat-form input{width:100%;min-width:0;border:1px solid #dbe3d4;border-radius:6px;padding:12px;font-size:12px}
.eva-sr-only{position:absolute;width:1px;height:1px;padding:0;margin:-1px;overflow:hidden;clip:rect(0,0,0,0);white-space:nowrap;border:0}
.eva-demo .eva-demo-note{font-size:10px;color:#7b8475;line-height:1.8;margin-top:18px;margin-bottom:0}
.eva-spatial-stage{position:relative;overflow:hidden;background-color:#f1f5ea;background-image:linear-gradient(#dce4d440 1px,transparent 1px),linear-gradient(90deg,#dce4d440 1px,transparent 1px);background-size:24px 24px;border:1px solid var(--eva-line);border-radius:10px;margin:20px 0;display:grid;place-items:center;min-height:320px}
.eva-spatial-stage>div{max-width:460px;width:100%;transition:transform .15s}
.eva-spatial-label{position:absolute;bottom:12px;left:15px;font-size:8px;letter-spacing:1.3px;color:#68805b}
.eva-spatial-controls{display:flex;align-items:center;gap:20px;flex-wrap:wrap}
.eva-spatial-controls label{font-size:11px;display:flex;align-items:center;gap:10px}
.eva-spatial-controls input{accent-color:var(--eva-green);max-width:125px}
.eva-animation-stage{background:#edf3e4;border:1px solid #dfe8d5;border-radius:12px;padding:20px;text-align:center}
.eva-animation-stage .eva-plant-art{max-width:430px;margin:auto}
.eva-scene-label{font-family:Georgia,serif;font-size:24px}
.eva-scene-caption{max-width:400px;margin:auto!important;font-size:13px;min-height:62px;color:#52694c!important}
.eva-player-controls{display:flex;gap:10px;align-items:center;flex-wrap:wrap;padding:15px 0}
.eva-player-controls>span{font-size:10px;color:var(--eva-muted);margin-left:auto}
.eva-scene-dot{border:1px solid #d9e2d0;background:#fff;border-radius:50%;width:30px;height:30px;color:#64775a;font-size:11px!important}
.eva-scene-dot.active{background:#dfe9d4;border-color:#a9bd98}
.eva-animation-stage.playing .eva-plant-particles{animation:eva-particles 2s ease-in-out infinite alternate}
@keyframes eva-particles{from{opacity:.4;transform:translateY(5px)}to{opacity:1;transform:translateY(-5px)}}
.eva-mindmap{background:#f3f6ed;padding:34px 18px;border:1px solid var(--eva-line);border-radius:12px;display:flex;flex-direction:column;align-items:center}
.eva-map-root{display:flex;align-items:center;flex-direction:column;background:var(--eva-green);color:white;border-radius:9px;padding:20px 30px;position:relative;margin-bottom:46px}
.eva-map-root:after{content:"";height:26px;position:absolute;bottom:-26px;border-left:1px solid #afc39c}
.eva-map-root svg{width:26px;height:26px;margin-bottom:7px}
.eva-map-root strong{font-family:Georgia,serif;font-size:22px;font-weight:400}
.eva-map-root small{font-size:10px;color:#d5e2cb}
.eva-map-branches{position:relative;display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:12px;width:100%}
.eva-map-branches:before{content:"";position:absolute;top:-20px;left:12%;right:12%;border-top:1px solid #afc39c}
.eva-map-branches button{position:relative;border:1px solid #dce5d1;border-radius:8px;padding:18px 4px;background:white;display:flex;flex-direction:column;align-items:center;color:var(--eva-ink);gap:6px}
.eva-map-branches button:before{content:"";height:20px;position:absolute;top:-21px;border-left:1px solid #afc39c}
.eva-map-branches button.active,.eva-image-hotspots button.active{background:#e3edda;border-color:#86a66c}
.eva-map-branches button>span{font-size:20px}
.eva-map-branches strong{font-size:11px}
.eva-map-branches small{font-size:9px;color:var(--eva-muted)}
.eva-info-box{border-left:3px solid #a7bc8b;background:#f1f5eb;padding:18px 20px;margin:20px 0;font-size:12px;line-height:1.8}
.eva-info-box strong{font-size:13px;display:block;margin-bottom:5px}
.eva-image-explorer{border:1px solid var(--eva-line);border-radius:12px;background:#f5f7ef;padding:12px 20px 24px}
.eva-image-explorer .eva-plant-art{max-width:440px;margin:auto}
.eva-image-hotspots{display:flex;justify-content:center;gap:9px;flex-wrap:wrap}
.eva-reading{background:#fff;border:1px solid var(--eva-line);border-radius:10px;padding:32px}
.eva-reading h2{font:normal 34px/1.15 Georgia,serif;letter-spacing:-.5px;margin-bottom:20px}
.eva-reading>p{font-size:14px;line-height:1.9;color:#64715b}
.eva-equation{display:flex;flex-wrap:wrap;gap:10px;align-items:center;justify-content:center;background:#eef3e5;padding:22px 12px;border-radius:8px;font-size:12px;margin:24px 0}
.eva-equation b{color:#9aab8a;font-weight:400}
.eva-reading details{border-top:1px solid var(--eva-line);padding:17px 0}
.eva-reading summary{font-weight:600;font-size:13px;cursor:pointer}
.eva-reading details p{font-size:12px;color:#687762;line-height:1.9;padding-top:12px}
.eva-reading>.eva-primary{margin-top:15px}
.eva-book-menu{max-width:1620px;margin:0 auto}
.eva-book-menu-heading{display:flex;align-items:center;justify-content:space-between;gap:18px;margin-bottom:7px}
.eva-book-menu-heading h2{font-size:13px;font-weight:600;line-height:1.4}
.eva-book-menu-actions{display:flex;align-items:center;gap:18px}
.eva-book-menu-actions>span{font-size:9px;color:var(--eva-muted);white-space:nowrap}
.eva-book-menu-actions .eva-reset{font-size:10px!important;padding:4px 0;white-space:nowrap}
.eva-book-selectors{display:grid;grid-template-columns:320px minmax(0,1fr);gap:26px;align-items:start}
.eva-unit-group{min-width:0}
.eva-selector-label,.eva-article-buttons-label{font-size:10px;color:var(--eva-muted);min-height:28px;display:flex;align-items:center;margin:0 0 5px}
.eva-unit-menu{display:flex;gap:6px;overflow-x:auto;padding:0 0 4px}
.eva-unit-menu button{display:flex;align-items:center;justify-content:center;flex:1;min-width:72px;min-height:34px;border:1px solid var(--eva-line);border-radius:7px;background:#fafbf7;color:var(--eva-green);padding:7px 9px;text-align:center}
.eva-unit-menu button>span{display:none}
.eva-unit-menu button strong{font-size:11px;font-weight:600;white-space:nowrap}
.eva-unit-menu button.active{background:var(--eva-green);border-color:var(--eva-green);color:#fff}
.eva-unit-menu button.active>span{background:#ffffff20}
.eva-unit-description{font-size:11px;color:var(--eva-muted)!important;margin-top:8px!important}
.eva-article-selector{min-width:0}
.eva-article-selector-heading{display:flex;align-items:center;justify-content:space-between;gap:12px;min-height:28px;margin-bottom:5px}
.eva-article-selector-heading .eva-article-buttons-label{min-height:0;margin:0}
.eva-article-selector-actions{display:flex;align-items:center;gap:15px}
.eva-article-selector-actions>.eva-text-button{font-size:10px!important;padding:3px 0;white-space:nowrap}
.eva-article-buttons{display:flex;flex-wrap:wrap;gap:5px}
.eva-article-buttons button{display:grid;place-items:center;min-width:32px;height:34px;padding:0 7px;border:1px solid #dbe3d4;border-radius:7px;background:#f8faf4;color:var(--eva-green);font-size:11px;font-weight:600;transition:background .15s,border-color .15s,box-shadow .15s}
.eva-article-buttons button:hover{background:#e8efdf;border-color:#91ab7d}
.eva-article-buttons button.active{background:var(--eva-green);border-color:var(--eva-green);color:#fff;box-shadow:0 2px 5px #315e4826}
.eva-article-buttons button.active:hover{background:#234a36}
.eva-article-controls{display:flex;gap:8px;align-items:center;flex-shrink:0}
.eva-article-controls>span{font-size:10px;min-width:38px;text-align:center;color:var(--eva-muted)}
.eva-article-controls>button{padding:2px 7px;min-height:24px}
.eva-article-index{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:6px;margin-top:15px;border-top:1px solid var(--eva-line);padding-top:13px;max-height:300px;overflow-y:auto}
.eva-article-index button{display:flex;align-items:flex-start;gap:9px;background:#fff;color:#586e55;text-align:left;border:1px solid transparent;border-radius:5px;padding:9px 10px;font-size:11px;line-height:1.6}
.eva-article-index button>span{font-size:9px;color:#8b9b80;min-width:17px;padding-top:2px}
.eva-article-index button:hover,.eva-article-index button.active{background:#edf3e5;border-color:#dfe8d5}
.eva-load-message{padding:27px 0;font-size:13px;color:var(--eva-muted)}
.eva-feedback p{margin-bottom:12px}
.eva-demo .eva-example-note{padding:11px 15px;border-left:3px solid #c5a775;background:#f8f3e8;margin-bottom:22px;color:#7e6a46;font-size:11px;line-height:1.7}
.eva-page-heading>div{min-width:0}
.eva-page-heading h1{overflow-wrap:break-word}
.eva-breadcrumb>span:first-child{color:#647461}
.eva-demo .eva-book-article{background:#fff;border:1px solid var(--eva-line);border-radius:10px;padding:32px 38px;color:#33463a;font-size:18px;line-height:1.85;overflow-wrap:break-word;overflow-x:auto}
.eva-demo .eva-book-article>h1.articulo-titulo:first-child{display:none}
.eva-book-article p{margin:0 0 1em}
.eva-book-article h2,.eva-book-article h3,.eva-book-article h4{color:var(--eva-green);font-weight:600;line-height:1.4;margin:1.2em 0 .65em}
.eva-book-article h2{font-size:25px}.eva-book-article h3{font-size:21px}.eva-book-article h4{font-size:19px}
.eva-book-article .subtitulo{font-size:22px;color:#5d7752;font-weight:600}
.eva-book-article .subtitulo:empty{display:none}
.eva-book-article .epigrafe{background:#f3f6ec;border-left:3px solid #abc18e;padding:15px 20px;font-size:16px}
.eva-demo .eva-book-article img,.eva-demo .eva-book-article video{max-width:100%!important;height:auto}
.eva-book-article iframe{max-width:100%}
.eva-book-article table{max-width:100%}
.eva-book-article td,.eva-book-article th{padding:8px}
.eva-book-article a{color:var(--eva-green);text-decoration:underline}
.eva-article-notes{margin-top:20px;border:1px solid var(--eva-line);background:#f5f8ef;border-radius:8px;padding:15px 20px}
.eva-article-notes summary{font-size:12px;font-weight:600;cursor:pointer}
.eva-article-notes>div{border-top:1px solid var(--eva-line);margin-top:12px;padding-top:12px;font-size:13px;white-space:pre-wrap}
.eva-article-notes small{color:var(--eva-muted);font-size:11px}
@media(max-width:1000px){.eva-book-selectors{grid-template-columns:1fr;gap:8px}.eva-unit-group{display:flex;align-items:center;gap:16px}.eva-unit-group>.eva-selector-label{margin:0}.eva-unit-menu{padding:0;flex:1;max-width:400px}}
@media(max-width:720px){.eva-book-menu-heading{align-items:flex-start;gap:8px}.eva-book-menu-heading h2{font-size:12px}.eva-book-menu-actions{gap:10px}.eva-book-menu-actions>span{display:none}.eva-demo .eva-book-article{padding:24px;font-size:17px}}
@media(max-width:450px){.eva-article-index{grid-template-columns:1fr}.eva-book-selectors{gap:12px}.eva-article-selector-actions{gap:8px}.eva-article-controls{gap:4px}.eva-demo .eva-book-article{padding:20px 16px;font-size:16px}.eva-book-article .subtitulo{font-size:20px}}
@media(min-width:1550px){.eva-main{padding:34px 45px}.eva-hero{min-height:360px}.eva-hero-copy{padding:42px 0 40px 35px}.eva-hero h2{font-size:38px}.eva-hero p{font-size:13px;max-width:290px}.eva-hero-art .eva-plant-art{max-height:350px}}
@media(max-width:1199px){.eva-workspace{grid-template-columns:190px minmax(0,1fr)}.eva-sidebar{padding-left:10px;padding-right:10px}.eva-main{padding:26px 23px}.eva-hero{grid-template-columns:1fr 1fr;min-height:290px}.eva-hero-copy{padding:24px 0 26px 22px}.eva-hero h2{font-size:26px}.eva-hero p{font-size:10px}.eva-hero .eva-primary{font-size:10px!important;padding:10px}.eva-hero .eva-primary>span{display:none}.eva-pill{font-size:7px;letter-spacing:.8px}.eva-art-tag{font-size:8px;padding:6px}.eva-art-tag-top{right:5%}.eva-content-tabs{gap:18px}.eva-topic-badge{display:none}.eva-goals{gap:10px}.eva-goals>span{font-size:9px}.eva-discovery-card{padding:16px 12px 30px}.eva-discovery-card strong{font-size:11px}.eva-section-heading>span{font-size:8px}.eva-next-step{align-items:flex-start;flex-direction:column}.eva-main .eva-bottom-note{flex-wrap:wrap}.eva-panel{padding:22px}}
@media(max-width:1000px){.eva-workspace{grid-template-columns:180px minmax(0,1fr)}.eva-main{padding:26px}.eva-hero h2{font-size:31px}.eva-hero p{font-size:11px}.eva-hero .eva-primary>span{display:inline}.eva-topic-badge{display:flex}}
@media(max-width:720px){.eva-topbar{padding:15px 20px;min-height:75px}.eva-brand{font-size:22px}.eva-brand-caption{font-size:7px}.eva-prototype{font-size:0;gap:0}.eva-prototype span{font-size:9px}.eva-reset{font-size:10px!important;padding:3px}.eva-workspace{display:flex;flex-direction:column}.eva-sidebar{padding:16px 20px 0;border-right:0;border-bottom:1px solid var(--eva-line)}.eva-course-label,.eva-unit-label,.eva-route-progress,.eva-sidebar-note{display:none}.eva-course-title{font-size:12px;margin:0 0 12px}.eva-nav{flex-direction:row;gap:8px;overflow:auto;padding-bottom:12px}.eva-nav-item{flex-shrink:0;width:auto;padding:10px;gap:7px;border:1px solid #e1e7d9;background:#fff}.eva-nav-item>span:nth-child(2){white-space:nowrap;font-size:10px}.eva-nav-icon{width:19px}.eva-nav-icon svg{width:17px;height:17px}.eva-nav-item small,.eva-nav-number{display:none}.eva-main{padding:22px 20px}.eva-breadcrumb{margin-bottom:23px;font-size:9px;gap:8px}.eva-page-heading{margin-bottom:18px}.eva-page-heading h1{font-size:34px;letter-spacing:-1.2px}.eva-page-heading .eva-overline{font-size:7px}.eva-page-heading p{font-size:10px}.eva-content-tabs{gap:21px;margin-bottom:18px}.eva-content-tabs button{font-size:11px}.eva-hero{min-height:300px}.eva-hero-copy{padding:25px 0 35px 22px}.eva-hero h2{font-size:28px}.eva-hero p{font-size:10px}.eva-art-tag-bottom{left:-13%;bottom:9%}.eva-art-tag-top{right:0;top:8%}.eva-topic-badge{display:none}.eva-section-heading h2{font-size:15px}.eva-discovery-card strong{font-size:12px}.eva-panel{padding:22px}.eva-panel h2{font-size:26px}.eva-map-branches{gap:7px}.eva-map-branches strong{font-size:10px}.eva-map-branches small{font-size:8px}}
@media(max-width:450px){.eva-topbar{gap:8px;padding:14px 16px}.eva-brand-mark{width:31px;height:35px;border-radius:9px}.eva-brand{font-size:20px;gap:8px}.eva-brand-caption{font-size:6px;letter-spacing:.7px}.eva-prototype span{font-size:8px;padding:5px 7px}.eva-main{padding:20px 16px}.eva-sidebar{padding:15px 16px 0}.eva-hero{grid-template-columns:1fr;min-height:0}.eva-hero-copy{padding:24px 24px 0}.eva-hero h2{font-size:30px}.eva-hero p{font-size:11px;max-width:260px;margin-bottom:18px}.eva-hero-art{max-width:280px;width:100%;margin:-8px auto 10px}.eva-hero-art .eva-plant-art{width:100%;margin:0}.eva-art-tag-top{top:17%;right:0}.eva-art-tag-bottom{left:0;bottom:11%}.eva-hero-number{font-size:7px;bottom:10px}.eva-goals{grid-template-columns:1fr;gap:9px}.eva-goals>span{font-size:11px}.eva-discovery-grid{grid-template-columns:1fr}.eva-discovery-card{display:grid;grid-template-columns:43px 1fr;padding:17px 30px 17px 16px;gap:3px 12px}.eva-card-symbol{grid-row:1/4;margin:0;align-self:center}.eva-discovery-card>span:last-of-type{font-size:10px}.eva-discovery-card .eva-card-arrow{bottom:calc(50% - 8px)}.eva-section-heading>span{font-size:8px;max-width:100px;text-align:right}.eva-next-step{gap:14px}.eva-choice-grid{grid-template-columns:repeat(2,minmax(0,1fr))}.eva-panel{padding:20px 16px}.eva-panel h2{font-size:25px}.eva-panel>p{font-size:12px}.eva-map-branches{grid-template-columns:repeat(2,minmax(0,1fr));gap:15px}.eva-map-branches:before,.eva-map-branches button:before{display:none}.eva-mindmap{padding:25px 15px}.eva-map-root{margin-bottom:25px}.eva-map-root:after{height:25px;bottom:-25px}.eva-map-branches strong{font-size:11px}.eva-map-branches small{font-size:9px}.eva-chat-form{flex-wrap:wrap}.eva-chat-form .eva-primary{width:100%}.eva-reading{padding:23px 18px}.eva-reading h2{font-size:30px}.eva-reading>p{font-size:13px}.eva-player-controls{gap:8px}.eva-player-controls>.eva-primary{font-size:10px!important;padding:10px}.eva-player-controls>span{width:100%;margin-left:0}.eva-scene-label{font-size:21px}.eva-scene-caption{font-size:12px;min-height:95px}.eva-spatial-stage{min-height:260px}.eva-spatial-controls{gap:15px}.eva-game-score{padding:15px;gap:13px}}
@media(prefers-reduced-motion:reduce){.eva-demo *{animation:none!important;transition:none!important;scroll-behavior:auto!important}}
</style>
