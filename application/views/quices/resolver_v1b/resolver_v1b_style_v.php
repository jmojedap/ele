<style>
/* Base compartida de los quices v1b. Usar .quiz-v1b en el contenedor de cada tipo. */
.quiz-v1b-page {
    padding: 0;
    background: #f3f6f9;
    color: #20354b;
}

.quiz-v1b {
    --quiz-primary: #108DF3;
    --quiz-primary-rgb: 16, 141, 243;
    --quiz-primary-ink: #051b2c;
    --quiz-secondary: #55E25F;
    --quiz-ink: #20354b;
    --quiz-muted: #526578;
    --quiz-border: #d9e2eb;
    --quiz-surface: #fff;
    --bs-primary: var(--quiz-primary);
    --bs-primary-rgb: var(--quiz-primary-rgb);
    max-width: 900px;
    padding-block: 1.5rem;
    color: var(--quiz-ink);
    font-size: 1.0625rem;
    line-height: 1.5;
}

.quiz-v1b [v-cloak] { display: none; }
.quiz-v1b .card {
    min-width: 0;
    border: 1px solid var(--quiz-border);
    border-radius: 1rem;
    background: var(--quiz-surface);
    box-shadow: 0 3px 12px rgba(32, 53, 75, .035);
}
.quiz-v1b .card-body { padding: 1.125rem 1.25rem; }
.quiz-v1b .quiz-header {
    position: sticky;
    top: .5rem;
    z-index: 1020;
    box-shadow: 0 4px 16px rgba(32, 53, 75, .1);
}
.quiz-v1b .quiz-eyebrow {
    display: flex;
    align-items: center;
    gap: .45rem;
    color: var(--quiz-muted);
    font-size: .8125rem;
    font-weight: 700;
}
.quiz-v1b .quiz-eyebrow::before {
    content: '';
    width: .5rem;
    height: .5rem;
    border-radius: 50%;
    background: var(--quiz-secondary);
}
.quiz-v1b .quiz-title {
    font-size: clamp(1.375rem, 1.1rem + 1vw, 1.75rem);
    font-weight: 700;
    line-height: 1.25;
}
.quiz-v1b .quiz-instructions { color: var(--quiz-muted); }
.quiz-v1b .quiz-count {
    padding: .45rem .65rem;
    background: #edf6ff;
    color: #096ebb;
    font-size: .8125rem;
    font-weight: 400;
    white-space: normal;
}
.quiz-v1b .quiz-progress { height: .375rem; background: #eaf0f5; }
.quiz-v1b .quiz-progress .progress-bar {
    border-radius: inherit;
    background: var(--quiz-secondary);
    transition: width .2s ease;
}
.quiz-v1b .quiz-figure { padding: .75rem; background: #fff; border-radius: 1rem; }
.quiz-v1b .quiz-imagen { max-height: 320px; object-fit: contain; }
.quiz-v1b .quiz-question-label { color: #096ebb; font-size: .875rem; font-weight: 700; }
.quiz-v1b .quiz-answered { background: #eafbed; color: #23582c; font-size: .75rem; font-weight: 400; }
.quiz-v1b .quiz-question-text { margin-bottom: .875rem; font-weight: 500; }
.quiz-v1b .quiz-texto { min-width: 0; overflow-wrap: anywhere; }
.quiz-v1b .quiz-texto img { max-width: 100%; height: auto; }
.quiz-v1b .quiz-texto > :last-child { margin-bottom: 0; }
.quiz-v1b .badge.bg-primary { color: var(--quiz-primary-ink); }

.quiz-v1b .quiz-opcion {
    min-height: 48px;
    padding: .55rem .875rem;
    font-size: 15px;
    border-color: var(--quiz-border) !important;
    background: #f8fafc;
    cursor: pointer;
    transition: border-color .15s, background-color .15s;
}
.quiz-v1b .quiz-opcion:hover { border-color: var(--quiz-primary) !important; background: #f0f7ff; }
.quiz-v1b .quiz-opcion.is-selected { border-color: var(--quiz-primary) !important; background: #eaf5ff; }
.quiz-v1b .quiz-opcion:focus-within { outline: 3px solid #096ebb; outline-offset: 2px; }
.quiz-v1b .form-check-input { width: 1.2rem; height: 1.2rem; border-color: #7c8fa3; }
.quiz-v1b .form-check-input:checked { background-color: var(--quiz-primary); border-color: var(--quiz-primary); }
.quiz-v1b fieldset:disabled .quiz-opcion { cursor: wait; }
.quiz-v1b .alert { padding: .875rem 1rem; border-radius: .75rem; font-size: 1rem; }
.quiz-v1b .alert-success { background: #eafbed; border-color: #b7edbe; color: #23582c; }

.quiz-v1b .quiz-actions { padding-top: .25rem; }
.quiz-v1b .btn { min-height: 48px; padding: .65rem 1.125rem; border-radius: .75rem; font-size: 1rem; font-weight: 700; }
.quiz-v1b .btn-primary {
    --bs-btn-color: #fff;
    --bs-btn-bg: #0876cf;
    --bs-btn-border-color: #0876cf;
    --bs-btn-hover-color: #fff;
    --bs-btn-hover-bg: #0665b3;
    --bs-btn-hover-border-color: #0665b3;
    --bs-btn-active-color: #fff;
    --bs-btn-active-bg: #075899;
    --bs-btn-active-border-color: #075899;
    --bs-btn-disabled-color: #fff;
    --bs-btn-disabled-bg: #0876cf;
    --bs-btn-disabled-border-color: #0876cf;
    color: var(--bs-btn-color);
    background-color: var(--bs-btn-bg);
    border-color: var(--bs-btn-border-color);
}
.quiz-v1b .btn-primary:hover { background-color: var(--bs-btn-hover-bg); border-color: var(--bs-btn-hover-border-color); }
.quiz-v1b .btn-primary:active { background-color: var(--bs-btn-active-bg); border-color: var(--bs-btn-active-border-color); }
.quiz-v1b .quiz-reset { color: var(--quiz-muted); background: #e9eef3; border-color: #e9eef3; font-weight: 400; }
.quiz-v1b .quiz-reset:hover { color: var(--quiz-ink); background: #dce5ed; border-color: #dce5ed; }
.quiz-v1b .btn:focus-visible { outline: 3px solid #096ebb; outline-offset: 3px; box-shadow: none; }

/* Selector compacto compartido; toda la etiqueta permite cambiar el sonido. */
.quiz-v1b .quiz-audio-control {
    min-height: 32px;
    padding: .25rem .125rem;
    font-size: .8125rem;
    font-weight: 400;
    color: var(--quiz-muted);
    cursor: pointer;
    white-space: nowrap;
}
.quiz-v1b .quiz-audio-control .form-check-input { width: 1rem; height: 1rem; cursor: pointer; }

/* SweetAlert2 se monta fuera del contenedor Vue. */
.quiz-v1b-page .quiz-result-modal { border-radius: 1rem; color: #20354b; }
.quiz-v1b-page .quiz-result-modal .swal2-title { font-size: 1.5rem; line-height: 1.3; }
.quiz-v1b-page .quiz-result-modal .swal2-content { font-size: 1.0625rem; line-height: 1.5; }
.quiz-v1b-page .quiz-result-modal .swal2-confirm {
    min-height: 48px;
    padding: .65rem 1.25rem;
    border-radius: .75rem;
    color: #fff;
    font-weight: 700;
}
.quiz-v1b-page .quiz-result-modal .swal2-confirm:focus { outline: 3px solid #096ebb; outline-offset: 3px; box-shadow: none; }
.quiz-v1b-page .quiz-result-modal .swal2-success-ring { border-color: rgba(85, 226, 95, .35); }
.quiz-v1b-page .quiz-result-modal .swal2-success-line-tip,
.quiz-v1b-page .quiz-result-modal .swal2-success-line-long { background-color: #55E25F; }

@media (max-width: 575.98px) {
    .quiz-v1b { padding-block: 1rem; }
    .quiz-v1b .card-body { padding: 1rem; }
    .quiz-v1b .quiz-actions .btn-primary { flex: 1; padding-inline: .75rem; }
    .quiz-v1b .quiz-reset { padding-inline: .875rem; }
}
@media (prefers-reduced-motion: reduce) {
    .quiz-v1b .quiz-opcion, .quiz-v1b .quiz-progress .progress-bar { transition: none; }
}
</style>
