<section class="eva-book-menu" aria-label="Unidades y artículos del libro" :aria-busy="bookLoading">
    <div class="eva-book-menu-heading"><h2>{{ flipbook.nombre_flipbook || 'Cargando contenido…' }}</h2><div class="eva-book-menu-actions"><span v-if="!bookLoading && !bookError">{{ unidades.length }} unidades · {{ bookData.articulos.length }} artículos</span><button class="eva-reset" @click="resetProgress">Reiniciar demo</button></div></div>
    <p v-if="bookLoading" class="eva-load-message" role="status">Cargando las unidades y los artículos…</p>
    <div v-else-if="bookError" class="eva-feedback" role="alert"><p>{{ bookError }}</p><button class="eva-secondary" @click="getFlipbookData">Volver a intentar</button></div>
    <template v-else>
        <div class="eva-book-selectors">
        <div class="eva-unit-group">
            <div class="eva-selector-label">Unidades</div>
            <nav class="eva-unit-menu" aria-label="Unidades del libro">
            <button v-for="unidad in unidades" :key="unidad.numero" :class="{active: String(unidad.numero) === String(currentUnidad.numero)}" :aria-current="String(unidad.numero) === String(currentUnidad.numero) ? 'true' : null" :title="unidad.subtitulo || unidad.titulo" @click="setUnidad(unidad)"><span>{{ unidad.numero }}</span><strong>{{ unidad.titulo }}</strong></button>
            </nav>
        </div>
        <div class="eva-article-selector" v-if="unidades.length">
            <div class="eva-article-selector-heading">
                <div class="eva-article-buttons-label" id="eva-article-buttons-label">Artículos de {{ currentUnidad.titulo }}</div>
                <div class="eva-article-selector-actions">
                    <div class="eva-article-controls"><button class="eva-secondary" :disabled="articleIndex <= 0" @click="moveArticulo(-1)" aria-label="Artículo anterior">←</button><span>{{ articleIndex < 0 ? 0 : articleIndex + 1 }} / {{ articulosUnidad.length }}</span><button class="eva-secondary" :disabled="articleIndex < 0 || articleIndex >= articulosUnidad.length - 1" @click="moveArticulo(1)" aria-label="Artículo siguiente">→</button></div>
                    <button class="eva-text-button" :aria-expanded="articleMenuOpen" aria-controls="eva-article-index" @click="articleMenuOpen = !articleMenuOpen">{{ articleMenuOpen ? 'Ocultar índice' : 'Ver índice' }}</button>
                </div>
            </div>
                <nav class="eva-article-buttons" aria-labelledby="eva-article-buttons-label">
                    <button v-for="(articulo, index) in articulosUnidad" :key="articulo.articulo_id" type="button" :class="{active: String(articulo.articulo_id) === String(articuloId)}" :aria-current="String(articulo.articulo_id) === String(articuloId) ? 'true' : null" :aria-label="'Artículo ' + (index + 1) + ': ' + articulo.titulo.trim()" :title="articulo.titulo.trim()" @click="setArticulo(articulo.articulo_id)">{{ index + 1 }}</button>
                </nav>
                <p v-if="!articulosUnidad.length" class="eva-load-message">Esta unidad no tiene artículos.</p>
        </div>
        </div>
        <nav id="eva-article-index" class="eva-article-index" aria-label="Artículos de la unidad" v-if="articleMenuOpen && articulosUnidad.length"><button v-for="(articulo, index) in articulosUnidad" :key="articulo.articulo_id" :class="{active: String(articulo.articulo_id) === String(articuloId)}" :aria-current="String(articulo.articulo_id) === String(articuloId) ? 'true' : null" @click="setArticulo(articulo.articulo_id)"><span>{{ index + 1 }}</span>{{ articulo.titulo }}</button></nav>
        <p v-if="!unidades.length" class="eva-load-message">Este libro todavía no tiene unidades ni artículos disponibles.</p>
    </template>
</section>
