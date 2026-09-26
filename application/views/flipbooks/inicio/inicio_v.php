<?php $this->load->view('assets/momentjs') ?>

<link rel="stylesheet" href="<?= URL_RESOURCES ?>css/monster/inicio_cards_v2.css">

<?php $this->load->view('flipbooks/inicio/inicio_style_v') ?>

<div id="inicio_app" class="container_narrow">
    <header class="inicio-heading">
        <div>
            <p class="inicio-heading__eyebrow">Mi espacio de aprendizaje</p>
            <h1>Mis libros y actividades</h1>
            <p class="inicio-heading__description">Abre tus contenidos, consulta tus notas y revisa tus cuestionarios.</p>
        </div>
        <span class="inicio-heading__count">{{ flipbooks.length }} {{ flipbooks.length === 1 ? 'libro' : 'libros' }}</span>
    </header>

    <div class="inicio-grid" v-if="flipbooks.length > 0">
        <article class="card card_area inicio-card" v-for="flipbook in flipbooks"
            v-bind:key="flipbook.id" v-bind:class="`card_area_` + flipbook.area_id">
            <div class="card-header card_area_header inicio-card__header">
                <span class="inicio-card__eyebrow">Área de estudio</span>
                <div class="inicio-card__title-row">
                    <h2 class="inicio-card__title">{{ flipbook.area_name }}</h2>
                    <span class="inicio-card__level" v-if="flipbook.nivel">{{ flipbook.nivel }}</span>
                </div>
            </div>

            <div class="card-body inicio-card__body">
                <div class="inicio-card__actions">
                    <a v-bind:href="`<?= base_url("flipbooks/abrir/") ?>` + flipbook.id"
                        class="btn inicio-card__action inicio-card__action--primary" target="_blank" rel="noopener noreferrer">
                        <i class="fa fa-book" aria-hidden="true"></i> Abrir libro
                    </a>
                    <a v-bind:href="`<?= base_url("usuarios/anotaciones/{$this->session->userdata('usuario_id')}/") ?>` + flipbook.id"
                        class="btn inicio-card__action inicio-card__action--secondary" target="_blank" rel="noopener noreferrer">
                        <i class="fa fa-pencil" aria-hidden="true"></i> Mis notas
                    </a>
                </div>
            </div>

            <div class="inicio-card__quizzes">
                <div class="inicio-card__section-heading">
                    <h3>Cuestionarios</h3>
                    <span class="inicio-card__quiz-count" v-if="flipbook.cuestionarios.length > 0">{{ flipbook.cuestionarios.length }}</span>
                </div>
                <ul class="inicio-card__quiz-list" v-if="flipbook.cuestionarios.length > 0">
                    <li class="inicio-card__quiz-item" v-for="cuestionario in flipbook.cuestionarios" v-bind:key="cuestionario.uc_id">
                        <a class="inicio-card__quiz-link"
                            v-bind:href="`<?= base_url("cuestionarios/preliminar/") ?>` + cuestionario.uc_id"
                            target="_blank" rel="noopener noreferrer">
                            {{ cuestionario.nombre_cuestionario }}
                            <span class="inicio-card__quiz-date">Termina {{ cuestionario.fecha_fin | ago }}</span>
                        </a>
                    </li>
                </ul>
                <p class="inicio-card__empty" v-else>Sin cuestionarios asignados.</p>
            </div>
        </article>
    </div>

    <div class="inicio-empty" v-else>
        <i class="fa fa-book" aria-hidden="true"></i>
        <p class="mb-0">Aún no tienes libros asignados.</p>
    </div>

    <section class="inicio-panel" aria-labelledby="inicio-panel-title">
        <div class="inicio-panel__heading">
            <div>
                <h2 id="inicio-panel-title">Panel Lector</h2>
                <p>Lecturas asignadas a tu grupo.</p>
            </div>
        </div>
        <div class="inicio-panel__grid" v-if="contenidos_panel_lector.length > 0">
            <article class="inicio-panel__card" v-for="post in contenidos_panel_lector" v-bind:key="post.post_id">
                <a class="inicio-panel__icon" v-bind:href="`<?= base_url('posts/abrir/') ?>` + post.post_id"
                    target="_blank" rel="noopener noreferrer" v-bind:aria-label="'Abrir ' + post.nombre_post">
                    <i class="fa fa-book" aria-hidden="true"></i>
                </a>
                <h3 class="inicio-panel__title">
                    <a v-bind:href="`<?= base_url('posts/abrir/') ?>` + post.post_id"
                        target="_blank" rel="noopener noreferrer">{{ post.nombre_post }}</a>
                </h3>
                <a class="inicio-panel__link" v-bind:href="`<?= base_url('posts/abrir/') ?>` + post.post_id"
                    target="_blank" rel="noopener noreferrer">
                    Abrir contenido <i class="fa fa-arrow-right" aria-hidden="true"></i>
                </a>
            </article>
        </div>
        <div class="inicio-panel__empty" v-else>Aún no hay contenidos del Panel Lector asignados a tu grupo.</div>
    </section>
</div>
<?php $this->load->view('flipbooks/inicio/inicio_vue_v') ?>
