<div class="archivos-descargables-panel">
    <div class="archivos-descargables-heading">
        <h3 class="titulo-subseccion panel-download-title">Recursos para ver y descargar</h3>
        <p>Elige un archivo para abrirlo o guardarlo en tu dispositivo.</p>
    </div>

    <p class="archivos-descargables-empty text-center" v-show="archivosDescargables.length == 0">
        Todavía no hay archivos disponibles para este contenido.
    </p>

    <div class="archivos-descargables-grid" v-show="archivosDescargables.length > 0">
        <article class="archivo-descargable-card" v-for="(archivo, keyArchivo) in archivosDescargables"
            :key="archivo.url + keyArchivo" v-bind:class="fileTypeClass(archivo)">
            <div class="archivo-descargable-header">
                <div class="archivo-descargable-icon" aria-hidden="true">
                    <i v-bind:class="fileTypeIcon(archivo)"></i>
                </div>
                <div class="archivo-descargable-details">
                    <h4 class="archivo-descargable-title">{{ archivo.title }}</h4>
                    <span class="archivo-descargable-type">{{ fileTypeLabel(archivo) }}</span>
                </div>
                <?php if ( $this->session->userdata('srol') == 'institucional' ) : ?>
                    <button class="btn archivo-descargable-schedule" type="button"
                        title="Programar archivo a grupo" aria-label="Programar archivo a grupo"
                        data-bs-toggle="modal" data-bs-target="#modal-asignar-archivo"
                        v-on:click="setCurrentArchivo(keyArchivo)">
                        <i class="fas fa-calendar-plus" aria-hidden="true"></i>
                    </button>
                <?php endif; ?>
            </div>

            <div class="archivo-descargable-actions">
                <button type="button" class="btn archivo-descargable-open" v-on:click="abrirArchivo(keyArchivo)"
                    title="Ver archivo">
                    <i class="fas fa-eye" aria-hidden="true"></i>
                    Ver
                </button>
                <a v-bind:href="archivo.url" class="btn archivo-descargable-download" target="_blank" rel="noopener"
                    title="Descargar archivo" download>
                    <i class="fas fa-download" aria-hidden="true"></i>
                    Descargar
                </a>
            </div>
        </article>
    </div>
</div>
