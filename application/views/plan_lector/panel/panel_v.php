<link rel="stylesheet" href="<?= URL_RESOURCES ?>css/enfoque_lector.css"/>
<?php $this->load->view('plan_lector/plan_lector_style_v') ?>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css"/>
<?php $this->load->view('assets/bootstrap_datepicker'); ?>

<div id="planLectorApp">
    <div class="container my-3" v-show="seccion != 'inicio'">
        <div class="panel-section-bar">
            <button type="button" class="btn btn-primary btn-circle text-white panel-back-button"
                v-bind:aria-label="seccion == 'ver-archivo' ? 'Volver a archivos descargables' : 'Volver al inicio'"
                v-bind:title="seccion == 'ver-archivo' ? 'Volver a archivos descargables' : 'Volver al inicio'"
                v-on:click="volverAlPanel">
                <i class="fas fa-arrow-left" aria-hidden="true"></i>
            </button>

            <div class="panel-section-heading text-center w-100" v-show="seccion == 'ritmo-lector'">
                <h3 class="titulo-seccion">
                    <img src="<?= URL_IMG ?>enfoque_lector/icono-ritmo-lector.png" alt="Icono ritmo lector" class="w40p me-3">
                    Ritmo lector
                </h3>
            </div>

            <div class="panel-section-heading text-center w-100" v-show="seccion == 'practica-lectora-2'">
                <h3 class="titulo-seccion">
                    <img src="<?= URL_IMG ?>enfoque_lector/icono-practica-lectora.png" alt="Icono práctica lectora" class="w40p me-3">
                    Práctica lectora 2
                </h3>
            </div>

            <div class="panel-section-heading text-center w-100" v-show="seccion == 'practica-lectora-3'">
                <h3 class="titulo-seccion">
                    <img src="<?= URL_IMG ?>enfoque_lector/icono-practica-lectora.png" alt="Icono práctica lectora" class="w40p me-3">
                    Práctica lectora 3
                </h3>
            </div>

            <div class="panel-section-heading text-center w-100" v-show="seccion == 'ver-archivo'">
                <h3 class="titulo-seccion">Archivo descargable</h3>
            </div>

        </div>
    </div>

    <!-- SECCIÓN INICIO -->
    <div class="inicio" v-show="seccion == 'inicio'">
        <div class="panel-hero">
            <div class="container">
                <div class="welcome-container">
                    <h1 class="principal fw-bold">Bienvenido</h1>
                    <h2 class="subtitulo"><?= $row->titulo_contenido ?></h2>
                </div>
                <nav class="panel-navigation" aria-label="Secciones del plan lector">
                    <button type="button" class="btn-el-1 panel-nav-item panel-nav-ritmo" v-on:click="seccion = 'ritmo-lector'">
                        <span class="panel-nav-icon" aria-hidden="true">
                            <i class="fas fa-book-open"></i>
                        </span>
                        <span>Ritmo lector</span>
                    </button>
                    <button type="button" class="btn-el-1 panel-nav-item panel-nav-velocidad" v-on:click="setContenido('lecturas')"
                        v-bind:class="{'active': contenido == 'lecturas' }"
                        v-bind:aria-pressed="contenido == 'lecturas'" aria-controls="panel-lecturas"
                    >
                        <span class="panel-nav-icon" aria-hidden="true">
                            <i class="fas fa-stopwatch"></i>
                        </span>
                        <span>Velocidad lectora</span>
                    </button>
                    <button type="button" class="btn-el-1 panel-nav-item panel-nav-recursos" v-on:click="setContenido('archivos_descargables')"
                        v-bind:class="{'active': contenido == 'archivos_descargables' }"
                        v-bind:aria-pressed="contenido == 'archivos_descargables'" aria-controls="panel-recursos"
                    >
                        <span class="panel-nav-icon" aria-hidden="true">
                            <i class="fas fa-folder-open"></i>
                        </span>
                        <span>Recursos descargables</span>
                    </button>
                </nav>
            </div>
        </div>
        <div class="contenidos">
            <!-- CONTENIDO LECTURAS -->
            <div class="container" id="panel-lecturas" v-show="contenido == 'lecturas'">
                <h3 class="titulo-subseccion">Selecciona la lectura que quieres realizar</h3>
                <div class="lecturas">
                    <button type="button" v-for="(lectura,i) in lecturas" :key="lectura.id" v-on:click="setLecturaDinamica(lectura.id)" class="card-lectura">
                        <span class="badge bg-color-2 px-2">{{ i+1 }}</span>
                        <span>{{ lectura.nombre_post }}</span>
                    </button>
                </div>
            </div>

            <!-- INACTIVA DESDE 2024-05-27 -->
            <!-- CONTENIDO HERRAMIENTAS VIRTUALES -->
            <div class="container" v-show="contenido == 'herramientas_virtuales'">
                <h3 class="titulo-subseccion">Herramientas virtuales</h3>
                <div class="d-flex justify-content-center flex-wrap">
                    <div v-for="herramienta in herramientasVirtuales" v-on:click="setContenido(herramienta.destino)"
                        class="herramienta-virtual animate__animated animate__zoomIn mb-2">
                        <div class="d-flex justify-content-center">
                            <div class="d-flex align-items-center justify-content-center">
                                <img v-bind:src="`<?= URL_IMG . 'enfoque_lector/'?>` + herramienta.imagen" alt="Imagen herramienta virtual" class="icono">
                            </div>
                            <div class="text-center">
                                <div>
                                    <p class="lead">{{ herramienta.texto }}</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- CONTENIDO PRÁCTICAS LECTORAS -->
            <!-- <div class="container d-none" v-show="contenido == 'practicas_lectoras'">
                <h3 class="titulo-subseccion">Selecciona la práctica que deseas realizar</h3>
                <div class="d-flex justify-content-center flex-wrap">
                    <div v-for="herramienta in practicasLectoras" v-on:click="seccion = herramienta.seccion"
                        class="herramienta-virtual animate__animated animate__zoomIn mb-2">
                        <div class="d-flex justify-content-center">
                            <div class="d-flex align-items-center justify-content-center">
                                <img v-bind:src="`<?= URL_IMG . 'enfoque_lector/'?>` + herramienta.imagen" alt="Imagen herramienta virtual" class="icono">
                            </div>
                            <div class="text-center">
                                <div>{{ herramienta.texto }}</div>
                                <div class="numero">{{ herramienta.numero }}</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div> -->

            <!-- CONTENIDO ARCHIVOS DESCARGABLES -->
            <div class="container" id="panel-recursos" v-show="contenido == 'archivos_descargables'">
                <?php $this->load->view('plan_lector/panel/archivos_descargables_v') ?>
            </div>
        </div>
    </div>

    <div v-if="seccion != 'inicio' && seccion != 'ver-archivo'">
        <div class="container">
            <div v-show="seccion == 'ritmo-lector'">
                <div class="d-flex mb-2 justify-content-center">
                    <button class="a4 me-1" v-for="(lectura,i) in lecturas" :key="lectura.id" v-bind:title="lectura.nombre_post"
                        v-on:click="setRitmoLector(lectura.id)" v-bind:class="{'active': lectura.id == lecturaRitmoId }"
                    >
                        {{ i + 1 }}
                    </button>
                </div>
            </div>
            <iframe v-bind:src="frameContent" frameborder="0" class="frame-herramienta"></iframe>
        </div>
    </div>
    <?php $this->load->view('plan_lector/panel/ver_archivo_v') ?>
    <?php $this->load->view('plan_lector/panel/lectura_modal_v') ?>
    <?php $this->load->view('plan_lector/panel/asignar_archivo_modal_v') ?>
</div>

<?php $this->load->view('plan_lector/panel/panel_vue_v') ?>
