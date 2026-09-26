<?php $this->load->view('assets/momentjs') ?>

<?php
    $niveles = [];
    $arr_areas = array();
    $areas_activas = array(50,51,52,53,464,957,1004);
    foreach ($areas as $area)
    {
        if ( in_array($area['id'], $areas_activas) )
        {
            $contenidos = array();
            $talleres = array();
            foreach ($arr_flipbooks as $flipbook)
            {
                if ( $flipbook['area_id'] == $area['id'] )
                {
                    if ( $flipbook['tipo_flipbook_id'] == 1 ) {
                        $talleres[] = $flipbook;
                    } else {
                        $contenidos[] = $flipbook;
                    }
                }
            }
            $area['contenidos'] = $contenidos;
            $area['talleres'] = $talleres;
            $arr_areas[] = $area;
        }
    }

    foreach ($arr_flipbooks as $flipbook)
    {
        if ( ! in_array($flipbook['nivel'], $niveles) ) {
            $niveles[] = $flipbook['nivel'];
        }
    }
?>

<link rel="stylesheet" href="<?= URL_RESOURCES ?>css/monster/inicio_cards_v2.css">
<?php $this->load->view('flipbooks/inicio/inicio_style_v') ?>

<div id="inicio_app" class="container_narrow inicio-profesor">
    <header class="inicio-heading">
        <div>
            <p class="inicio-heading__eyebrow">Mi espacio de aprendizaje</p>
            <h1>Mis libros y actividades</h1>
            <p class="inicio-heading__description">Filtra por grado para consultar los contenidos y talleres de tus grupos.</p>
        </div>
        <span class="inicio-heading__count">{{ visibleItemCount }} {{ visibleItemCount === 1 ? 'recurso' : 'recursos' }}</span>
    </header>

    <section class="inicio-profesor__filters" aria-label="Filtrar contenidos por nivel">
        <span class="inicio-profesor__filter-label">Nivel o grado</span>
        <div class="inicio-profesor__filter-options" role="group" aria-label="Niveles disponibles">
            <button type="button" class="inicio-profesor__filter"
                v-for="nivel in niveles" v-bind:key="nivel"
                v-bind:class="{'is-active': nivel == currNivel}"
                v-bind:aria-pressed="nivel == currNivel"
                v-on:click="setNivel(nivel)">
                {{ nivelName(nivel) }}
            </button>
        </div>
    </section>

    <div class="inicio-grid" v-if="visibleItemCount > 0">
        <article class="card card_area inicio-card" v-for="area in areas"
            v-if="hasVisibleItems(area)" v-bind:key="area.id" v-bind:class="`card_area_` + area.id">
            <div class="card-header card_area_header inicio-card__header">
                <span class="inicio-card__eyebrow">Área de estudio</span>
                <div class="inicio-card__title-row">
                    <h2 class="inicio-card__title">{{ area.name }}</h2>
                    <span class="inicio-card__level">{{ nivelName(currNivel) }}</span>
                </div>
            </div>

            <section class="inicio-card__quizzes" v-if="filteredItems(area.contenidos).length > 0">
                <div class="inicio-card__section-heading">
                    <h3>Contenidos</h3>
                    <span class="inicio-card__quiz-count">{{ filteredItems(area.contenidos).length }}</span>
                </div>
                <ul class="inicio-card__quiz-list">
                    <li class="inicio-card__quiz-item" v-for="contenido in filteredItems(area.contenidos)" v-bind:key="contenido.flipbook_id">
                        <div class="inicio-profesor__entry">
                            <h4 class="inicio-profesor__entry-title">{{ contenido.nombre_flipbook }}</h4>
                            <div class="inicio-profesor__item-actions inicio-profesor__item-actions--content">
                                <a class="btn inicio-card__action inicio-card__action--primary inicio-profesor__item-action"
                                    v-bind:href="`<?= base_url('flipbooks/abrir/') ?>` + contenido.flipbook_id"
                                    target="_blank" rel="noopener noreferrer">
                                    <i class="fa fa-book" aria-hidden="true"></i> Abrir
                                </a>
                                <a class="btn inicio-card__action inicio-card__action--secondary inicio-profesor__item-action"
                                    v-bind:href="`<?= base_url() . 'usuarios/anotaciones/' . $this->session->userdata('usuario_id') . '/' ?>` + contenido.flipbook_id"
                                    target="_blank" rel="noopener noreferrer">
                                    <i class="fa fa-pencil" aria-hidden="true"></i> Anotaciones
                                </a>
                            </div>
                        </div>
                    </li>
                </ul>
            </section>

            <section class="inicio-card__quizzes" v-if="filteredItems(area.talleres).length > 0">
                <div class="inicio-card__section-heading">
                    <h3>Actividades resueltas</h3>
                    <span class="inicio-card__quiz-count">{{ filteredItems(area.talleres).length }}</span>
                </div>
                <ul class="inicio-card__quiz-list">
                    <li class="inicio-card__quiz-item" v-for="taller in filteredItems(area.talleres)" v-bind:key="taller.flipbook_id">
                        <div class="inicio-profesor__entry">
                            <h4 class="inicio-profesor__entry-title">{{ taller.nombre_flipbook }}</h4>
                            <div class="inicio-profesor__item-actions inicio-profesor__item-actions--taller">
                                <a class="btn inicio-card__action inicio-card__action--primary inicio-profesor__item-action"
                                    v-bind:href="`<?= base_url('flipbooks/abrir/') ?>` + taller.flipbook_id"
                                    target="_blank" rel="noopener noreferrer">
                                    <i class="fa fa-book" aria-hidden="true"></i> Abrir actividad resuelta
                                </a>
                            </div>
                        </div>
                    </li>
                </ul>
            </section>
        </article>
    </div>

    <div class="inicio-empty" v-else>
        <i class="fa fa-book" aria-hidden="true"></i>
        <p class="mb-0">No hay contenidos ni actividades para este nivel.</p>
    </div>

    <section class="inicio-panel" aria-labelledby="inicio-panel-title">
        <div class="inicio-panel__heading">
            <div>
                <h2 id="inicio-panel-title">Panel Lector</h2>
                <p>Contenidos asignados a tus grupos.</p>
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
        <div class="inicio-panel__empty" v-else>No hay contenidos del Panel Lector asignados a tus grupos.</div>
    </section>
</div>

<script>
var areas = <?= json_encode($arr_areas, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;

var inicio_app = new Vue({
    el: '#inicio_app',
    created: function(){
        this.startNivel()
    },
    data: {
        areas: areas,
        arr_grupos: <?= json_encode($arr_grupos) ?>,
        contenidos_panel_lector: <?= json_encode($contenidos_panel_lector->result(), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
        currNivel: null,
        niveles: <?= json_encode($niveles, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
        arrNivel: <?= json_encode($arrNivel, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
    },
    computed: {
        visibleItemCount: function(){
            return this.areas.reduce((total, area) => {
                return total + this.filteredItems(area.contenidos).length + this.filteredItems(area.talleres).length
            }, 0)
        }
    },
    methods: {
        startNivel: function(){
            if ( this.niveles.length > 0 ) {
                this.currNivel = this.niveles[0]
            }
        },
        setNivel: function(value){
            this.currNivel = value
        },
        nivelName: function(value = '', field = 'abbreviation'){
            var nivel = this.arrNivel.find(row => row.cod == value)
            return nivel == undefined ? value : nivel[field]
        },
        filteredItems: function(items){
            return items.filter(item => item.nivel == this.currNivel)
        },
        hasVisibleItems: function(area){
            return this.filteredItems(area.contenidos).length > 0 || this.filteredItems(area.talleres).length > 0
        },
    }
});
</script>
