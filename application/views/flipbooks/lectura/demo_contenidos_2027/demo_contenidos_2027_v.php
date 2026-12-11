<?php $this->load->view('flipbooks/lectura/demo_contenidos_2027/style_v'); ?>

<div id="demoContenidos2027App" class="eva-demo" v-cloak>
    <svg class="eva-symbols" xmlns="http://www.w3.org/2000/svg" aria-hidden="true"><defs>
        <symbol id="eva-book" viewBox="0 0 24 24"><path d="M12 5v16m0-16C8 2 4 3 2 4v15c4-2 7-1 10 2 3-3 6-4 10-2V4c-2-1-6-2-10 1Z"/></symbol>
        <symbol id="eva-leaf" viewBox="0 0 24 24"><path d="M20 3C6 2 2 8 5 15c5 8 17 2 15-12ZM3 22 16 9m-7 7v-5m0 5h5"/></symbol>
        <symbol id="eva-pencil" viewBox="0 0 24 24"><path d="m15 4 5 5M3 21l6-1L21 8a3.5 3.5 0 0 0-5-5L4 15l-1 6Z"/></symbol>
        <symbol id="eva-quiz" viewBox="0 0 24 24"><path d="M9 4H4v18h16V4h-5M9 2h6v5H9V2Zm-2 10 1 1 2-2m3 1h4m-10 5 1 1 2-2m3 1h4"/></symbol>
        <symbol id="eva-game" viewBox="0 0 24 24"><path d="M7 7h10c4 0 7 14 2 13l-4-4H9l-4 4C0 21 3 7 7 7Zm0 3v5m-2-2h5m6-2h1m1 3h1M12 7V3"/></symbol>
        <symbol id="eva-spark" viewBox="0 0 24 24"><path d="m12 3 2.5 6.5L21 12l-6.5 2.5L12 21l-2.5-6.5L3 12l6.5-2.5L12 3Zm7-2v4m-2-2h4"/></symbol>
        <symbol id="eva-cube" viewBox="0 0 24 24"><path d="m12 2 10 5v10l-10 5-10-5V7l10-5Zm0 10L2 7m10 5L22 7m-10 5v10M7 4.5l10 5"/></symbol>
        <symbol id="eva-arrow" viewBox="0 0 24 24"><path d="M4 12h15m-6-6 6 6-6 6"/></symbol>
        <symbol id="eva-play" viewBox="0 0 24 24"><path d="m8 4 12 8-12 8V4Z"/></symbol>
    </defs></svg>

    <header class="eva-topbar">
        <?php $this->load->view('flipbooks/lectura/demo_contenidos_2027/menu_contenido_v'); ?>
    </header>

    <div class="eva-workspace">
        <aside class="eva-sidebar" aria-label="Ruta de aprendizaje">
            <div class="eva-course-label">TU EXPLORACIÓN</div>
            <div class="eva-course-title">{{ flipbook.nombre_flipbook || 'Contenido educativo' }}</div>
            <div class="eva-unit-label">{{ currentUnidad.titulo || 'Selecciona una unidad' }}</div>
            <nav class="eva-nav" aria-label="Espacios del tema">
                <button v-for="item in sections" :key="item.id" :class="['eva-nav-item', {active: section === item.id}]" :aria-current="section === item.id ? 'page' : null" @click="openSection(item.id)">
                    <span class="eva-nav-icon"><svg><use :href="'#eva-' + item.icon"/></svg></span>
                    <span>{{ item.label }}<small>{{ item.caption }}</small></span><span class="eva-nav-number">{{ item.number }}</span>
                </button>
            </nav>
            <div class="eva-route-progress"><span class="eva-overline">PASO A PASO</span><div class="eva-progress-title">Tu aprendizaje florece <svg><use href="#eva-leaf"/></svg></div><div class="eva-progress-track" role="progressbar" :aria-valuenow="progress" aria-valuemin="0" aria-valuemax="100" aria-label="Progreso de actividades"><span :style="{width: progress + '%'}"></span></div><small>{{ completed.length }} de 3 actividades completadas</small></div>
            <div class="eva-sidebar-note">Un tema. Muchas formas<br>de descubrirlo.</div>
        </aside>

        <main class="eva-main" id="eva-main">
            <div class="eva-breadcrumb"><span>{{ flipbook.nombre_flipbook || 'Contenido educativo' }}</span><span>/</span><span>{{ currentUnidad.titulo || 'Unidades' }}</span><span v-if="currentArticulo.articulo_id">/</span><strong>{{ currentArticulo.titulo }}</strong></div>
            <div class="eva-page-heading"><div><div class="eva-overline">EL MUNDO ESTÁ LLENO DE PREGUNTAS</div><h1>{{ isBookReading ? (currentArticulo.titulo || currentUnidad.titulo || 'Explora el contenido') : 'La fotosíntesis' }}</h1><p>{{ isBookReading ? currentUnidad.subtitulo : 'Una pequeña hoja. Una gran transformación.' }}</p></div><span class="eva-topic-badge"><svg><use href="#eva-book"/></svg> {{ isBookReading ? 'Lectura' : 'Ejemplo del formato' }}</span></div>

            <p v-if="!isBookReading" class="eva-example-note">Ejemplo de fotosíntesis · Este recurso de muestra permite explorar el nuevo formato. Para leer el libro seleccionado, vuelve a la pestaña Lectura.</p>

            <section v-if="section === 'contenido'" aria-label="Contenido del tema">
                <div class="eva-content-tabs" role="tablist" aria-label="Formas de explorar"><button v-for="tab in contentTabs" :key="tab.id" :id="'eva-tab-' + tab.id" :aria-controls="'eva-panel-' + tab.id" :class="{active: contentTab === tab.id}" role="tab" :aria-selected="contentTab === tab.id" @click="selectTab(tab.id)" @keydown="tabKeydown($event, tab.id)">{{ tab.label }}</button></div>
                <div :id="'eva-panel-' + contentTab" role="tabpanel" :aria-labelledby="'eva-tab-' + contentTab" class="eva-tab-panel">
                    <?php $this->load->view('flipbooks/lectura/demo_contenidos_2027/contenido_v'); ?>
                </div>
            </section>

            <?php $this->load->view('flipbooks/lectura/demo_contenidos_2027/actividades_v'); ?>

            <div class="eva-bottom-note"><span>EN LÍNEA EDITORES</span> Cada descubrimiento es una nueva forma de crecer. <svg><use href="#eva-leaf"/></svg></div>
        </main>

    </div>
</div>

<?php $this->load->view('flipbooks/lectura/demo_contenidos_2027/vue_v'); ?>
