<style>
/* Estilos de inicio; preparados para mover a inicio_cards_v2.css. */
#inicio_app {
    max-width: 1280px;
    margin: 0 auto;
    padding: 12px 8px 24px;
    color: #25344a;
}

#inicio_app .inicio-heading {
    display: flex;
    align-items: flex-end;
    justify-content: space-between;
    gap: 12px;
    margin-bottom: 16px;
}

#inicio_app .inicio-heading__eyebrow {
    margin: 0 0 3px;
    color: #3979a4;
    font-size: 12px;
    font-weight: 700;
    letter-spacing: .1em;
    text-transform: uppercase;
}

#inicio_app .inicio-heading h1 {
    margin: 0;
    color: #192d43;
    font-size: clamp(25px, 2.6vw, 34px);
    font-weight: 700;
    line-height: 1.2;
}

#inicio_app .inicio-heading__description {
    margin: 4px 0 0;
    color: #617186;
    font-size: 15px;
}

#inicio_app .inicio-heading__count {
    flex: 0 0 auto;
    padding: 5px 10px;
    border: 1px solid #dbe5ee;
    border-radius: 999px;
    background: #fff;
    color: #36536e;
    font-size: 13px;
    font-weight: 700;
}

#inicio_app .inicio-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
    align-items: stretch;
    gap: 14px;
}

#inicio_app .inicio-card {
    --inicio-accent: #426a9b;
    --inicio-accent-light: #648cb8;
    display: flex;
    min-width: 0;
    min-height: 0;
    flex-direction: column;
    overflow: hidden;
    border: 1px solid #e2e9f0;
    border-radius: 16px;
    background: #fff;
    box-shadow: 0 5px 20px rgba(28, 56, 85, .07);
    transition: transform .2s ease, box-shadow .2s ease;
}

#inicio_app .inicio-card:hover {
    transform: translateY(-3px);
    box-shadow: 0 12px 28px rgba(28, 56, 85, .13);
}

#inicio_app .card_area_50 { --inicio-accent: #006db0; --inicio-accent-light: #2696d5; }
#inicio_app .card_area_51 { --inicio-accent: #783ca3; --inicio-accent-light: #a65bc9; }
#inicio_app .card_area_52 { --inicio-accent: #13858e; --inicio-accent-light: #32aeb6; }
#inicio_app .card_area_53 { --inicio-accent: #638621; --inicio-accent-light: #8cb73b; }
#inicio_app .card_area_464 { --inicio-accent: #bd5a0b; --inicio-accent-light: #e88832; }
#inicio_app .card_area_957 { --inicio-accent: #a93325; --inicio-accent-light: #d86455; }
#inicio_app .card_area_1004 { --inicio-accent: #836000; --inicio-accent-light: #ad850d; }

#inicio_app .inicio-card__header {
    height: auto;
    min-height: 82px;
    padding: 12px 16px;
    border: 0;
    background: linear-gradient(135deg, var(--inicio-accent), var(--inicio-accent-light));
    color: #fff;
}

#inicio_app .inicio-card__eyebrow {
    display: block;
    margin-bottom: 6px;
    color: rgba(255, 255, 255, .86);
    font-size: 11px;
    font-weight: 700;
    letter-spacing: .1em;
    text-transform: uppercase;
}

#inicio_app .inicio-card__title-row {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 12px;
}

#inicio_app .inicio-card__title {
    min-width: 0;
    margin: 0;
    color: #fff;
    font-size: 20px;
    font-weight: 700;
    line-height: 1.25;
    overflow-wrap: anywhere;
}

#inicio_app .inicio-card__level {
    flex: 0 0 auto;
    padding: 4px 8px;
    border: 1px solid rgba(255, 255, 255, .55);
    border-radius: 7px;
    background: rgba(255, 255, 255, .2);
    color: #fff;
    font-size: 12px;
    font-weight: 700;
    line-height: 1.2;
}

#inicio_app .inicio-card__body {
    flex: 0 0 auto;
    padding: 12px 16px;
}

#inicio_app .inicio-card__actions {
    display: flex;
    flex-wrap: wrap;
    gap: 7px;
}

#inicio_app .inicio-card__action {
    display: inline-flex;
    min-height: 36px;
    align-items: center;
    justify-content: center;
    gap: 7px;
    border-radius: 8px;
    font-size: 13px;
    font-weight: 700;
    text-decoration: none;
}

#inicio_app .inicio-card__action--primary {
    border-color: var(--inicio-accent);
    background: var(--inicio-accent);
    color: #fff;
}

#inicio_app .inicio-card__action--primary:hover,
#inicio_app .inicio-card__action--primary:focus {
    border-color: var(--inicio-accent);
    background: var(--inicio-accent);
    color: #fff;
    filter: brightness(.9);
}

#inicio_app .inicio-card__action--secondary {
    border-color: #dbe5ee;
    background: #f7fafc;
    color: #36536e;
}

#inicio_app .inicio-card__action--secondary:hover,
#inicio_app .inicio-card__action--secondary:focus {
    border-color: #b9ccdc;
    background: #edf4f9;
    color: #24445f;
}

#inicio_app .inicio-card__quizzes {
    flex: 1;
    padding: 12px 16px 14px;
    border-top: 1px solid #e8edf2;
}

#inicio_app .inicio-card__section-heading {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
    margin-bottom: 6px;
}

#inicio_app .inicio-card__section-heading h3 {
    margin: 0;
    color: #334962;
    font-size: 13px;
    font-weight: 700;
}

#inicio_app .inicio-card__quiz-count {
    min-width: 24px;
    padding: 2px 7px;
    border-radius: 999px;
    background: #eaf2f8;
    color: #315c79;
    font-size: 12px;
    font-weight: 700;
    text-align: center;
}

#inicio_app .inicio-card__quiz-list {
    margin: 0;
    padding: 0;
    list-style: none;
}

#inicio_app .inicio-card__quiz-item + .inicio-card__quiz-item {
    border-top: 1px solid #edf1f5;
}

#inicio_app .inicio-card__quiz-link {
    display: block;
    padding: 7px 0;
    color: #245d8b;
    font-size: 14px;
    font-weight: 600;
    line-height: 1.35;
    overflow-wrap: anywhere;
}

#inicio_app .inicio-card__quiz-link:hover,
#inicio_app .inicio-card__quiz-link:focus {
    color: #17466d;
    text-decoration: underline;
}

#inicio_app .inicio-card__quiz-date {
    display: block;
    margin-top: 2px;
    color: #6a798b;
    font-size: 12px;
    font-weight: 400;
}

#inicio_app .inicio-card__empty {
    margin: 0;
    color: #738296;
    font-size: 13px;
}

#inicio_app .inicio-empty {
    padding: 26px 16px;
    border: 1px dashed #ccd9e5;
    border-radius: 16px;
    background: #fff;
    color: #617186;
    text-align: center;
}

#inicio_app .inicio-empty i {
    display: block;
    margin-bottom: 8px;
    color: #8da7bd;
    font-size: 30px;
}

#inicio_app .inicio-panel {
    margin-top: 24px;
    padding-top: 18px;
    border-top: 1px solid #dfe7ef;
}

#inicio_app .inicio-panel__heading {
    display: flex;
    align-items: flex-end;
    justify-content: space-between;
    gap: 12px;
    margin-bottom: 12px;
}

#inicio_app .inicio-panel__heading h2 {
    margin: 0;
    color: #192d43;
    font-size: 24px;
    font-weight: 700;
}

#inicio_app .inicio-panel__heading p {
    margin: 3px 0 0;
    color: #617186;
    font-size: 14px;
}

#inicio_app .inicio-panel__grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(220px, 1fr));
    gap: 12px;
}

#inicio_app .inicio-panel__card {
    display: flex;
    min-width: 0;
    min-height: 120px;
    flex-direction: column;
    align-items: flex-start;
    padding: 12px;
    border: 1px solid #e2e9f0;
    border-top: 3px solid #7656a4;
    border-radius: 12px;
    background: #fff;
    box-shadow: 0 4px 14px rgba(28, 56, 85, .06);
    transition: transform .2s ease, box-shadow .2s ease;
}

#inicio_app .inicio-panel__card:hover {
    transform: translateY(-2px);
    box-shadow: 0 9px 20px rgba(28, 56, 85, .12);
}

#inicio_app .inicio-panel__icon {
    display: inline-flex;
    width: 28px;
    height: 28px;
    align-items: center;
    justify-content: center;
    margin-bottom: 7px;
    border-radius: 8px;
    background: #f0eaf7;
    color: #7656a4;
    font-size: 14px;
}

#inicio_app a.inicio-panel__icon {
    color: #7656a4;
    text-decoration: none;
}

#inicio_app a.inicio-panel__icon:hover,
#inicio_app a.inicio-panel__icon:focus {
    background: #e8def2;
    color: #4e3278;
}

#inicio_app .inicio-panel__title {
    margin: 0 0 9px;
    color: #25344a;
    font-size: 16px;
    font-weight: 700;
    line-height: 1.3;
    overflow-wrap: anywhere;
}

#inicio_app .inicio-panel__title a {
    color: inherit;
    text-decoration: none;
}

#inicio_app .inicio-panel__title a:hover,
#inicio_app .inicio-panel__title a:focus {
    color: #684697;
    text-decoration: underline;
}

#inicio_app .inicio-panel__link {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    margin-top: auto;
    color: #684697;
    font-size: 13px;
    font-weight: 700;
}

#inicio_app .inicio-panel__link:hover,
#inicio_app .inicio-panel__link:focus {
    color: #4e3278;
    text-decoration: underline;
}

#inicio_app .inicio-panel__empty {
    padding: 14px;
    border: 1px dashed #d9e1ea;
    border-radius: 12px;
    background: #fff;
    color: #738296;
    font-size: 14px;
}

#inicio_app.inicio-profesor .inicio-profesor__filters {
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 8px 12px;
    margin-bottom: 14px;
    padding: 10px 12px;
    border: 1px solid #e2e9f0;
    border-radius: 12px;
    background: #fff;
}

#inicio_app.inicio-profesor .inicio-profesor__filter-label {
    color: #334962;
    font-size: 13px;
    font-weight: 700;
}

#inicio_app.inicio-profesor .inicio-profesor__filter-options {
    display: flex;
    flex: 1;
    flex-wrap: wrap;
    gap: 6px;
}

#inicio_app.inicio-profesor .inicio-profesor__filter {
    min-width: 76px;
    min-height: 36px;
    padding: 6px 11px;
    border: 1px solid #d7e2ec;
    border-radius: 999px;
    background: #f7fafc;
    color: #36536e;
    font-size: 13px;
    font-weight: 600;
    cursor: pointer;
    transition: background-color .15s ease, border-color .15s ease, color .15s ease;
}

#inicio_app.inicio-profesor .inicio-profesor__filter:hover,
#inicio_app.inicio-profesor .inicio-profesor__filter:focus-visible {
    border-color: #3979a4;
    outline: none;
}

#inicio_app.inicio-profesor .inicio-profesor__filter.is-active {
    border-color: #2879ae;
    background: #2879ae;
    color: #fff;
}

#inicio_app.inicio-profesor .inicio-profesor__entry {
    padding: 9px 0;
}

#inicio_app.inicio-profesor .inicio-profesor__entry-title {
    margin: 0 0 7px;
    color: #334962;
    font-size: 14px;
    font-weight: 600;
    line-height: 1.35;
    overflow-wrap: anywhere;
}

#inicio_app.inicio-profesor .inicio-profesor__item-actions {
    display: flex;
    flex-wrap: wrap;
    gap: 6px;
}

#inicio_app.inicio-profesor .inicio-profesor__item-action {
    min-height: 32px;
    padding: 5px 9px;
    border-radius: 7px;
    font-size: 12px;
}

@media (min-width: 576px) and (max-width: 991px) {
    #inicio_app .inicio-grid,
    #inicio_app .inicio-panel__grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
}

@media (max-width: 575px) {
    #inicio_app { padding: 8px 0 20px; }
    #inicio_app .inicio-heading { align-items: flex-start; gap: 8px; margin-bottom: 12px; }
    #inicio_app .inicio-heading > div { min-width: 0; }
    #inicio_app .inicio-heading h1 { font-size: clamp(21px, 6vw, 26px); }
    #inicio_app .inicio-heading__description { font-size: 14px; }
    #inicio_app .inicio-heading__count { padding: 4px 8px; font-size: 12px; }
    #inicio_app .inicio-grid { grid-template-columns: minmax(0, 1fr); gap: 12px; }
    #inicio_app .inicio-card__header { min-height: 76px; padding: 10px 14px; }
    #inicio_app .inicio-card__body { padding: 10px 14px; }
    #inicio_app .inicio-card__quizzes { padding: 10px 14px 12px; }
    #inicio_app .inicio-card__actions { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); }
    #inicio_app .inicio-card__action { min-height: 42px; padding-right: 6px; padding-left: 6px; }
    #inicio_app .inicio-panel { margin-top: 20px; padding-top: 14px; }
    #inicio_app .inicio-panel__heading { margin-bottom: 10px; }
    #inicio_app .inicio-panel__heading h2 { font-size: 22px; }
    #inicio_app .inicio-panel__grid { grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 10px; }
    #inicio_app .inicio-panel__card { min-height: 124px; padding: 10px; }
    #inicio_app .inicio-panel__title { font-size: 14px; }
    #inicio_app .inicio-panel__link { gap: 4px; font-size: 12px; }
    #inicio_app.inicio-profesor .inicio-profesor__filters { align-items: flex-start; flex-direction: column; }
    #inicio_app.inicio-profesor .inicio-profesor__filter-options { width: 100%; }
    #inicio_app.inicio-profesor .inicio-profesor__filter { min-height: 40px; }
    #inicio_app.inicio-profesor .inicio-profesor__item-actions--content { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); }
    #inicio_app.inicio-profesor .inicio-profesor__item-action { min-height: 40px; padding-right: 5px; padding-left: 5px; }
    #inicio_app.inicio-profesor .inicio-profesor__item-actions--taller .inicio-profesor__item-action { width: 100%; }
}

@media (max-width: 380px) {
    #inicio_app .inicio-heading { flex-direction: column; }
    #inicio_app .inicio-panel__grid { grid-template-columns: minmax(0, 1fr); }
}

@media (prefers-reduced-motion: reduce) {
    #inicio_app .inicio-card,
    #inicio_app .inicio-panel__card { transition: none; }
    #inicio_app .inicio-card:hover,
    #inicio_app .inicio-panel__card:hover { transform: none; }
}
</style>
