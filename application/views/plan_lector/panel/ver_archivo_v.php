<section class="ver-archivo container" v-if="seccion == 'ver-archivo' && currentArchivo.url">
    <div class="ver-archivo-card">
        <div class="ver-archivo-heading">
            <div>
                <span class="ver-archivo-type">{{ fileTypeLabel(currentArchivo) }}</span>
                <h2 class="ver-archivo-title">{{ currentArchivo.title }}</h2>
            </div>
            <a v-bind:href="currentArchivo.url" class="btn ver-archivo-download"
                target="_blank" rel="noopener" download>
                <i class="fas fa-download" aria-hidden="true"></i>
                Descargar
            </a>
        </div>

        <div class="ver-archivo-content">
            <img v-if="tipoVistaArchivo == 'imagen'" v-bind:src="currentArchivo.url"
                v-bind:alt="currentArchivo.title || 'Imagen'" class="ver-archivo-image">

            <div v-else-if="tipoVistaArchivo == 'video'">
                <video class="ver-archivo-video" v-bind:src="currentArchivo.url" controls playsinline preload="metadata">
                    Tu navegador no puede reproducir este video.
                </video>
                <p class="ver-archivo-note">Si el video no se reproduce, puedes descargarlo.</p>
            </div>

            <div v-else-if="tipoVistaArchivo == 'pdf' || tipoVistaArchivo == 'json'">
                <iframe class="ver-archivo-frame" v-bind:src="currentArchivo.url"
                    v-bind:title="'Vista previa de ' + currentArchivo.title"></iframe>
                <p class="ver-archivo-note">Si el archivo no aparece, puedes descargarlo.</p>
            </div>

            <div v-else class="ver-archivo-unavailable">
                <i v-bind:class="fileTypeIcon(currentArchivo)" aria-hidden="true"></i>
                <p>Este tipo de archivo no tiene vista previa. Puedes descargarlo para abrirlo en tu dispositivo.</p>
            </div>
        </div>
    </div>
</section>
