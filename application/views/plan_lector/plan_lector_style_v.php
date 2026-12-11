<style>
    body {
        padding-top: 52px;
        background: #f5f9ff;
    }

    #planLectorApp {
        --pl-ink: #29465f;
        --pl-muted: #526b80;
        --pl-blue: #236ea3;
        --pl-border: #d8e6f0;
        --pl-background: url('<?= URL_IMG . 'enfoque_lector/fondo-1.jpeg' ?>');
        color: var(--pl-ink);
    }

    #planLectorApp .inicio {
        display: grid;
        background-image: none;
        background-color: #f5f9ff;
        height: auto;
        min-height: calc(100vh - 53px);
        grid-template-rows: auto 1fr;
    }

    /* La imagen queda en la cabecera y no cambia de escala al abrir recursos. */
    #planLectorApp .panel-hero {
        display: flex;
        align-items: center;
        min-height: clamp(21rem, 25vw, 29rem);
        padding: 2rem 0;
        background-color: #f8fbff;
        background-image: linear-gradient(90deg, rgba(248, 251, 255, 0.98) 0%, rgba(248, 251, 255, 0.9) 38%, rgba(248, 251, 255, 0) 72%), var(--pl-background);
        background-size: cover;
        background-position: center top;
        background-repeat: no-repeat;
    }

    #planLectorApp h1.principal {
        margin: 0 0 0.6rem;
        color: #7554a3;
        font-size: clamp(1.125rem, 1.7vw, 1.5rem);
        line-height: 1.3;
    }

    #planLectorApp h2.subtitulo {
        margin: 0;
        color: var(--pl-ink);
        font-size: clamp(1.75rem, 3.4vw, 3rem);
        font-weight: 700;
        line-height: 1.15;
        letter-spacing: -0.025em;
        overflow-wrap: anywhere;
    }

    #planLectorApp .titulo-seccion {
        color: var(--pl-blue);
        font-size: clamp(1.25rem, 2.5vw, 1.75rem);
        font-weight: 700;
    }

    #planLectorApp .btn-el-1 {
        min-width: 7em;
        padding: 0.3em 0.5em;
        color: #157cc1;
        border-radius: 0.4em;
        cursor: pointer;
        font-size: 1.2em;
    }

    #planLectorApp .btn-el-1 i {
        color: #2db2f8;
        font-size: 1.2em;
    }

    #planLectorApp .btn-el-1:hover {
        background-color: rgba(200, 235, 253, 0.5);
    }

    #planLectorApp .welcome-container {
        max-width: min(62%, 44rem);
        padding: 0 0 1.75rem;
    }

    #planLectorApp .contenidos {
        min-height: 0;
        padding: clamp(1rem, 3vw, 2rem);
        width: 100%;
        color: var(--pl-ink);
        background: linear-gradient(180deg, #edf6fc 0%, #f5f9ff 100%);
        border-top: 1px solid var(--pl-border);
    }

    #planLectorApp .lecturas {
        gap: 1rem;
    }

    #planLectorApp .card-lectura {
        display: flex;
        align-items: center;
        gap: 0.75rem;
        min-width: 0;
        min-height: 4.5rem;
        padding: 1rem;
        color: var(--pl-ink);
        background: #fff;
        border: 1px solid var(--pl-border);
        border-radius: 0.8rem;
        box-shadow: 0 3px 10px rgba(41, 70, 95, 0.04);
        font: inherit;
        line-height: 1.45;
        text-align: left;
        overflow-wrap: anywhere;
        transition: border-color 0.2s ease, box-shadow 0.2s ease, transform 0.2s ease;
    }

    #planLectorApp .card-lectura:hover {
        color: var(--pl-blue);
        background: #fff;
        border-color: #9ec5df;
        box-shadow: 0 5px 14px rgba(41, 70, 95, 0.1);
        transform: translateY(-2px);
    }

    #planLectorApp .card-lectura .badge {
        flex-shrink: 0;
        padding: 0.5rem;
        color: #426e22;
        background-color: #eaf5df;
        border-radius: 0.5rem;
    }

    #planLectorApp .contenidos .portada {
        width: 150px;
        border-radius: 0.6em;
        box-shadow: 0 4px 6px rgba(0, 0, 0, 0.5);
        cursor: pointer;
        transition: width 0.3s ease;
    }

    #planLectorApp .contenidos .portada:hover {
        width: 160px;
        box-shadow: 0 12px 16px rgba(0, 0, 0, 0.4);
    }

    #planLectorApp .herramienta-virtual {
        width: 300px;
        margin-right: 1em;
        padding: 0.5em 1em;
        border: 1px solid #fff;
        border-radius: 0.5em;
        cursor: pointer;
        transition: width 0.3s ease;
    }

    #planLectorApp .herramienta-virtual:hover {
        width: 305px;
        box-shadow: 0 0 16px rgba(255, 255, 255, 0.4);
    }

    #planLectorApp .herramienta-virtual .numero {
        font-size: 4em;
    }

    #planLectorApp .herramienta-virtual .icono {
        width: 70px;
    }

    #planLectorApp .frame-herramienta {
        width: 100%;
        height: calc(100vh - 130px);
        border: 1px solid #b4dffc;
        border-radius: 0.5em;
    }

    #planLectorApp .btn-primary {
        background-color: var(--pl-blue);
        border-color: var(--pl-blue);
    }

    #planLectorApp .btn-primary:hover {
        background-color: #1b5c8b;
        border-color: #1b5c8b;
    }

    #planLectorApp .bg-primary {
        background-color: #2db2f8;
    }

    #planLectorApp .btn-circle {
        width: 36px;
        height: 36px;
        font-size: 0.9em;
    }

    #planLectorApp .panel-navigation {
        display: flex;
        flex-wrap: wrap;
        gap: 0.75rem;
        align-items: stretch;
        max-width: min(62%, 44rem);
    }

    #planLectorApp .panel-nav-item {
        --nav-accent: #7554a3;
        --nav-surface: #f2ecfb;
        display: flex;
        flex: 1 1 10rem;
        align-items: center;
        gap: 0.65rem;
        min-width: 0;
        min-height: 4.25rem;
        padding: 0.75rem;
        color: var(--pl-ink);
        border: 1px solid var(--pl-border);
        border-radius: 0.85rem;
        background: #fff;
        box-shadow: 0 3px 10px rgba(41, 70, 95, 0.04);
        font: inherit;
        font-weight: 700;
        font-size: 0.95rem;
        line-height: 1.35;
        text-align: left;
        transition: border-color 0.2s ease, background-color 0.2s ease, box-shadow 0.2s ease, transform 0.2s ease;
    }

    #planLectorApp .panel-nav-velocidad {
        --nav-accent: #236ea3;
        --nav-surface: #eaf4fc;
    }

    #planLectorApp .panel-nav-recursos {
        --nav-accent: #23796c;
        --nav-surface: #e9f6f2;
    }

    #planLectorApp .panel-nav-icon {
        display: inline-flex;
        flex: 0 0 2.25rem;
        align-items: center;
        justify-content: center;
        width: 2.25rem;
        height: 2.25rem;
        color: var(--nav-accent);
        background-color: var(--nav-surface);
        border-radius: 0.65rem;
        font-size: 1.1rem;
    }

    #planLectorApp .panel-nav-icon i {
        color: inherit;
        font-size: inherit;
    }

    #planLectorApp .panel-nav-item:hover {
        background-color: var(--nav-surface);
        border-color: var(--nav-accent);
        box-shadow: 0 5px 14px rgba(41, 70, 95, 0.1);
        transform: translateY(-2px);
    }

    #planLectorApp .panel-nav-item.active {
        color: var(--nav-accent);
        background-color: var(--nav-surface);
        border-color: var(--nav-accent);
        box-shadow: inset 0 -3px 0 var(--nav-accent);
    }

    #planLectorApp .panel-nav-item:focus-visible,
    #planLectorApp .panel-back-button:focus-visible,
    #planLectorApp .card-lectura:focus-visible,
    #planLectorApp .archivo-descargable-card a:focus-visible,
    #planLectorApp .archivo-descargable-card button:focus-visible {
        outline: 3px solid var(--pl-blue);
        outline-offset: 3px;
    }

    #planLectorApp .panel-section-bar {
        position: relative;
        display: flex;
        align-items: center;
        min-height: 2.75rem;
    }

    #planLectorApp .panel-back-button {
        position: absolute;
        left: 0;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 2.75rem;
        height: 2.75rem;
        border-radius: 0.8rem;
    }

    #planLectorApp .panel-section-heading {
        padding: 0 3.5rem;
    }

    #planLectorApp .panel-section-heading h3 {
        margin-bottom: 0;
    }

    #planLectorApp .titulo-subseccion {
        margin-bottom: 1.5rem;
        color: var(--pl-ink);
        font-size: clamp(1.2rem, 2vw, 1.5rem);
        font-weight: 700;
        line-height: 1.35;
    }

    #planLectorApp .archivos-descargables-panel {
        max-width: 1100px;
        margin: 0 auto;
    }

    #planLectorApp .archivos-descargables-heading {
        margin-bottom: 1.25rem;
        color: var(--pl-muted);
        text-align: center;
    }

    #planLectorApp .archivos-descargables-heading p {
        margin: 0;
        font-size: 1rem;
    }

    #planLectorApp .panel-download-title {
        margin-bottom: 0.35rem;
        color: var(--pl-ink);
    }

    #planLectorApp .archivos-descargables-empty {
        max-width: 34rem;
        margin: 1.5rem auto;
        padding: 1.25rem;
        color: #344054;
        background-color: #fff;
        border-radius: 0.85rem;
        box-shadow: 0 4px 14px rgba(21, 54, 82, 0.12);
    }

    #planLectorApp .archivos-descargables-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(230px, 1fr));
        gap: 0.75rem;
    }

    #planLectorApp .archivo-descargable-card {
        display: flex;
        flex-direction: column;
        min-width: 0;
        min-height: 150px;
        padding: 0.75rem;
        color: #243447;
        background-color: #fff;
        border: 1px solid #e2e8f0;
        border-radius: 1rem;
        box-shadow: 0 4px 14px rgba(21, 54, 82, 0.12);
        transition: transform 0.2s ease, box-shadow 0.2s ease;
    }

    #planLectorApp .archivo-descargable-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 8px 22px rgba(21, 54, 82, 0.2);
    }

    #planLectorApp .archivo-descargable-header {
        display: flex;
        align-items: center;
        gap: 0.55rem;
        margin-bottom: 0.65rem;
    }

    #planLectorApp .archivo-descargable-icon {
        display: flex;
        flex: 0 0 2.4rem;
        align-items: center;
        justify-content: center;
        width: 2.4rem;
        height: 2.4rem;
        color: var(--file-accent, #157cc1);
        background-color: var(--file-surface, #e7f5fe);
        border-radius: 0.65rem;
        font-size: 1.15rem;
    }

    #planLectorApp .archivo-descargable-details {
        flex: 1;
        min-width: 0;
    }

    #planLectorApp .archivo-descargable-type {
        color: var(--file-accent, #155c90);
        font-size: 0.75rem;
        font-weight: 600;
    }

    #planLectorApp .archivo-descargable-card.file-video {
        --file-accent: #6f42c1;
        --file-surface: #f1eafe;
    }

    #planLectorApp .archivo-descargable-card.file-image {
        --file-accent: #198754;
        --file-surface: #e8f5ee;
    }

    #planLectorApp .archivo-descargable-card.file-pdf {
        --file-accent: #c0392b;
        --file-surface: #fcece9;
    }

    #planLectorApp .archivo-descargable-card.file-archive {
        --file-accent: #9a6700;
        --file-surface: #fff3d6;
    }

    #planLectorApp .archivo-descargable-card.file-code {
        --file-accent: #0b7285;
        --file-surface: #e6f5f7;
    }

    #planLectorApp .archivo-descargable-title {
        margin: 0 0 0.15rem;
        overflow-wrap: anywhere;
        font-size: 0.9rem;
        font-weight: 700;
        line-height: 1.25;
    }

    #planLectorApp .archivo-descargable-actions {
        display: flex;
        flex-wrap: wrap;
        gap: 0.4rem;
        margin-top: auto;
    }

    #planLectorApp .archivo-descargable-actions .btn {
        display: inline-flex;
        flex: 1 1 auto;
        align-items: center;
        justify-content: center;
        gap: 0.35rem;
        min-height: 2.5rem;
        padding: 0.35rem 0.55rem;
        border-radius: 0.6rem;
        font-size: 0.875rem;
        font-weight: 600;
    }

    #planLectorApp .archivo-descargable-open {
        color: #fff;
        background-color: #1769aa;
        border-color: #1769aa;
    }

    #planLectorApp .archivo-descargable-open:hover {
        color: #fff;
        background-color: #105586;
        border-color: #105586;
    }

    #planLectorApp .archivo-descargable-download {
        color: #155c90;
        background-color: #eef7fd;
        border-color: #b9d8ec;
    }

    #planLectorApp .archivo-descargable-download:hover {
        color: #104b75;
        background-color: #deeffa;
        border-color: #8ec4e4;
    }

    #planLectorApp .archivo-descargable-schedule {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 2.25rem;
        height: 2.25rem;
        margin-left: auto;
        padding: 0;
        color: #155c90;
        background-color: #eef7fd;
        border: 1px solid #b9d8ec;
        border-radius: 0.6rem;
        font-size: 0.9rem;
    }

    #planLectorApp .archivo-descargable-schedule:hover {
        color: #104b75;
        background-color: #deeffa;
    }

    #planLectorApp .ver-archivo {
        max-width: 1100px;
        margin-bottom: 2rem;
    }

    #planLectorApp .ver-archivo-card {
        padding: clamp(1rem, 3vw, 1.75rem);
        background: #fff;
        border: 1px solid #e2e8f0;
        border-radius: 1rem;
        box-shadow: 0 4px 14px rgba(21, 54, 82, 0.12);
    }

    #planLectorApp .ver-archivo-heading {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 0.75rem;
        margin-bottom: 1rem;
    }

    #planLectorApp .ver-archivo-type {
        color: #155c90;
        font-size: 0.8rem;
        font-weight: 700;
        letter-spacing: 0.05em;
    }

    #planLectorApp .ver-archivo-title {
        margin: 0;
        color: #243447;
        overflow-wrap: anywhere;
        font-size: clamp(1.2rem, 3vw, 1.65rem);
    }

    #planLectorApp .ver-archivo-download {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 0.5rem;
        min-height: 2.75rem;
        color: #fff;
        background-color: #1769aa;
        border-color: #1769aa;
        border-radius: 0.6rem;
        font-weight: 600;
    }

    #planLectorApp .ver-archivo-download:hover {
        color: #fff;
        background-color: #105586;
        border-color: #105586;
    }

    #planLectorApp .ver-archivo-download:focus-visible {
        outline: 3px solid #157cc1;
        outline-offset: 2px;
    }

    #planLectorApp .ver-archivo-content {
        padding: 0.75rem;
        background-color: #f5f8fc;
        border-radius: 0.75rem;
        text-align: center;
    }

    #planLectorApp .ver-archivo-image,
    #planLectorApp .ver-archivo-video {
        display: block;
        max-width: 100%;
        max-height: 70vh;
        margin: 0 auto;
        border-radius: 0.5rem;
    }

    #planLectorApp .ver-archivo-video {
        width: 100%;
        background-color: #111;
    }

    #planLectorApp .ver-archivo-frame {
        display: block;
        width: 100%;
        height: 70vh;
        min-height: 360px;
        background-color: #fff;
        border: 1px solid #d8e1ea;
        border-radius: 0.5rem;
    }

    #planLectorApp .ver-archivo-note {
        margin: 0.75rem 0 0;
        color: #526174;
        font-size: 0.9rem;
    }

    #planLectorApp .ver-archivo-unavailable {
        padding: 2rem 1rem;
        color: #526174;
    }

    #planLectorApp .ver-archivo-unavailable i {
        display: block;
        margin-bottom: 1rem;
        color: #1769aa;
        font-size: 2.5rem;
    }

    #planLectorApp .ver-archivo-unavailable p {
        max-width: 32rem;
        margin: 0 auto;
    }

    <?php if ( isset($row->archivo_fondo) && strlen($row->archivo_fondo) > 0 ) : ?>
    #planLectorApp {
        --pl-background: url('<?= URL_CONTENT . 'fondos_enfoque_lector/' . $row->archivo_fondo ?>');
    }
    <?php endif; ?>

    @media (max-width: 991px) {
        #planLectorApp .panel-hero {
            min-height: 0;
            background-image: linear-gradient(120deg, #f8fbff, #eef4fd 65%, #f3eefb);
        }

        #planLectorApp .welcome-container,
        #planLectorApp .panel-navigation {
            max-width: none;
        }
    }

    @media (max-width: 575px) {
        #planLectorApp .panel-hero {
            padding: 1.5rem 0;
        }

        #planLectorApp .welcome-container {
            padding-bottom: 1.25rem;
            text-align: center;
        }

        #planLectorApp h1.principal {
            display: block;
            font-size: 1.125rem;
        }

        #planLectorApp h2.subtitulo {
            font-size: 1.75rem;
            text-align: center;
        }

        #planLectorApp .panel-nav-item {
            flex-basis: 100%;
            width: 100%;
            min-width: 0;
            min-height: 3.5rem;
        }

        #planLectorApp .archivos-descargables-panel {
            padding: 0 0.25rem;
        }

        #planLectorApp .archivos-descargables-grid {
            grid-template-columns: 1fr;
        }

        #planLectorApp .titulo-subseccion {
            margin-bottom: 0.75rem;
        }

    }

    @media (prefers-reduced-motion: reduce) {
        #planLectorApp .animate__animated {
            animation: none;
        }

        #planLectorApp .panel-nav-item,
        #planLectorApp .card-lectura,
        #planLectorApp .archivo-descargable-card {
            transition: none;
            transform: none;
        }
    }
</style>
