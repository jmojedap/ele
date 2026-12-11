<script>
// Variables
//-----------------------------------------------------------------------------
var arrLecturas = <?= json_encode($lecturas->result()) ?>;
var arrArchivosDescargables = <?= json_encode($files->result()) ?>;
var misGrupos = <?= json_encode($this->App_model->misGrupos()); ?>

const files_ext_class = {
    '.mp4': 'file-video', '.avi': 'file-video', '.mov': 'file-video',
    '.jpg': 'file-image', '.jpeg': 'file-image', '.png': 'file-image', '.gif': 'file-image',
    '.pdf': 'file-pdf', '.zip': 'file-archive', '.json': 'file-code'
};

const files_type_icon = {
    '.mp4': 'fas fa-file-video', '.avi': 'fas fa-file-video', '.mov': 'fas fa-file-video',
    '.jpg': 'fas fa-file-image', '.jpeg': 'fas fa-file-image',
    '.png': 'fas fa-file-image', '.gif': 'fas fa-file-image',
    '.pdf': 'fas fa-file-pdf', '.zip': 'fas fa-file-archive', '.json': 'fas fa-file-code'
};

const files_type_label = {
    'file-video': 'Vídeo',
    'file-image': 'Imagen',
    'file-pdf': 'Documento',
    'file-archive': 'Archivo comprimido',
    'file-code': 'Archivo de datos'
};

// VueApp
//-----------------------------------------------------------------------------
var planLectorApp = createApp({
    data(){
        return{
            post: <?= json_encode($row) ?>,
            loading: false,
            fields: {},
            seccion: 'inicio',
            contenido: 'lecturas',
            lecturas: arrLecturas,
            lecturaDinamicaIdActiva: arrLecturas[0],
            herramientasVirtuales: [
                //INACTIVA 2024-05-27
                {id:1,texto:'Práctica lectora',numero:'1',imagen:'icono-practica-lectora-2.png', destino: 'practicas_lectoras'},
                {id:2,texto:'Archivos descargables',numero:'2',imagen:'icono-ejercicios-descargables.png', destino: 'archivos_descargables'},
            ],
            practicasLectoras: [
                {id:1,texto:'Práctica',numero:'1',imagen:'practica_lectora_1.png', seccion: 'practica-lectora-1'},
                {id:2,texto:'Práctica',numero:'2',imagen:'practica_lectora_2.png', seccion: 'practica-lectora-2'},
                {id:3,texto:'Práctica',numero:'3',imagen:'practica_lectora_3.png', seccion: 'practica-lectora-3'},
            ],
            archivosDescargables: arrArchivosDescargables,
            currentArchivo: {id:0, title:''},
            lecturasRitmo: arrLecturas,
            lecturaRitmoId: arrLecturas[0] ? arrLecturas[0].id : 0,
            misGrupos: misGrupos,
            fields: {grupo_id:0},
            showFrame: true
        }
    },
    methods: {
        archivoExtension: function(archivo){
            var ext = String(archivo.ext || '').toLowerCase();
            return ext && ext.charAt(0) !== '.' ? '.' + ext : ext;
        },
        fileTypeClass: function(archivo){
            return files_ext_class[this.archivoExtension(archivo)] || '';
        },
        fileTypeIcon: function(archivo){
            return files_type_icon[this.archivoExtension(archivo)] || 'fas fa-file-alt';
        },
        fileTypeLabel: function(archivo){
            return files_type_label[this.fileTypeClass(archivo)] || 'Archivo';
        },
        setContenido: function(nuevoContenido){
            console.log(nuevoContenido)
            this.contenido = nuevoContenido
        },
        setLecturaDinamica: function(lecturaDinamicaId){
            this.lecturaDinamicaIdActiva = lecturaDinamicaId
            this.seccion = 'lectura-dinamica'
            this.showFrame = true
        },
        setRitmoLector: function(lecturaId){
            this.lecturaRitmoId = lecturaId
            console.log(this.frameContent)
            this.seccion = 'ritmo-lector'
            showFrame: true
        },
        setVerLibro: function(){
            this.seccion = 'ver-libro'
            showFrame: true
        },
        setCurrentArchivo: function(index){
            this.currentArchivo = this.archivosDescargables[index]
        },
        abrirArchivo: function(index){
            this.setCurrentArchivo(index)
            this.seccion = 'ver-archivo'
        },
        volverAlPanel: function(){
            if ( this.seccion == 'ver-archivo' ) {
                this.currentArchivo = {id:0, title:''}
                this.contenido = 'archivos_descargables'
            }
            this.seccion = 'inicio'
        },
        handleSubmit: function(){
            this.loading = true
            var formValues = new FormData(document.getElementById('asignarArchivoForm'))
            formValues.append('condition_add', 'grupo_id = ' + this.fields.grupo_id)
            axios.post(URL_API + 'eventos/save/', formValues)
            .then(response => {
                if ( response.data.saved_id > 0 ) {
                    toastr['success']('Programado')
                    modalProgramarArchivo.hide()
                    console.log('savedId:',response.data.saved_id)
                } else {
                    toastr['warning']('No se pudo programar el archivo')
                }
                this.loading = false
            })
            .catch( function(error) {console.log(error)} )
        },
    },
    computed:{
        tipoVistaArchivo() {
            var ext = this.archivoExtension(this.currentArchivo)
            if ( ['.jpg', '.jpeg', '.png', '.gif'].includes(ext) ) return 'imagen'
            if ( ['.mp4', '.avi', '.mov'].includes(ext) ) return 'video'
            if ( ext == '.pdf' ) return 'pdf'
            if ( ext == '.json' ) return 'json'
            return 'descarga'
        },
        frameContent() {
            if ( this.seccion == 'ver-libro' ) {
                return URL_APP + this.getFlipbookSrc
            }
            if ( this.seccion == 'lectura-dinamica' ) {
                return URL_APP + 'temas/lectura_dinamica/' + this.lecturaDinamicaIdActiva + '?bsversion=5'
            }
            if ( this.seccion == 'ritmo-lector' ) {
                return URL_APP + 'enfoque_lector/ritmo_lector/' + this.lecturaRitmoId
            }
            if ( this.seccion == 'practica-lectora-1' ) {
                return URL_APP + 'quices/practica_lectora/201'
            }
            if ( this.seccion == 'practica-lectora-2' ) {
                return URL_APP + 'quices/practica_lectora/203'
            }
            if ( this.seccion == 'practica-lectora-3' ) {
                return URL_APP + 'quices/practica_lectora/202/?nivel=' + this.post['nivel']
            }       
        },
        getFlipbookSrc: function(){
            var flipbookSrc = 'flipbooks/leer_v5/' + this.flipbook.id + '/?embed=1'
            if ( this.flipbook.tipo_flipbook_id == '6' ) {
                flipbookSrc = 'flipbooks/leer_v6/' + this.flipbook.id + '/?embed=1'
            }
            return flipbookSrc
        },
    }
}).mount('#planLectorApp')

var modalProgramarArchivo = new bootstrap.Modal(document.getElementById('modal-asignar-archivo'));
</script>
