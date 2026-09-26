<?php
    $fields = [
        ['name' => 'texto_1', 'type' => 'text', 'title' => 'Código tema', 'placeholder' => 'Ej. Len1u4'],
        ['name' => 'texto_2', 'type' => 'text', 'title' => 'Nombre archivo', 'placeholder' => 'Ej. f207e-l5-015-29.jpg'],
    ];
?>

<?php $this->load->view('assets/summernote_editores') ?>

<div id="editPost" class="container">
    <form accept-charset="utf-8" method="POST" id="edit_form" @submit.prevent="handleSubmit">
        <input type="hidden" name="id" value="<?= $row->id ?>">
        <input type="hidden" name="texto_3" value="enunciados/">
        <fieldset v-bind:disabled="loading">
            <div class="row">
                <div class="col-md-8">
                    <div class="mb-3">
                        <label for="nombre_post">Título</label>
                        <input
                            name="nombre_post" type="text" class="form-control"
                            required
                            title="Título" placeholder="Título"
                            v-model="formValues.nombre_post"
                        >
                    </div>
    

                    <div class="mb-3">
                        <label for="contenido">Contenido</label>
                        <textarea name="contenido" class="summernote"><?= $contenido ?></textarea>
                    </div>

                    <?php foreach ( $fields as $field ) : ?>
                        <div class="mb-3 row">
                            <label for="<?= $field['name'] ?>" class="col-md-4 col-form-label text-right"><?= $field['title'] ?></label>
                            <div class="col-md-8">
                                <input
                                    name="<?= $field['name'] ?>" type="<?= $field['type'] ?>" class="form-control" value="<?= $row->field['name'] ?>"
                                >
                            </div>
                        </div>
                    <?php endforeach ?>
                    
                </div>
                <div class="col-md-4">
                    <div class="mb-3">
                        <button class="btn btn-success btn-block" type="submit">Guardar</button>
                    </div>
                </div>
            </div>
        <fieldset>
    </form>
</div>

<script>
// Variables
//-----------------------------------------------------------------------------
var row = <?= json_encode($row) ?>;
row.publicado = '<?= substr($row->publicado,0,10) ?>';

// VueApp
//-----------------------------------------------------------------------------
var editPost = new Vue({
    el: '#editPost',
    data: {
        formValues: row,
        loading: false,
        arrStatus: <?= json_encode($arrStatus) ?>,
    },
    methods: {
        handleSubmit: function(){
            this.loading = true
            var form_data = new FormData(document.getElementById('edit_form'))
            axios.post(URL_API + 'posts/save/', form_data)
            .then(response => {
                if ( response.data.saved_id > 0 ) {
                    toastr['success']('Guardado')
                }
                this.loading = false
            })
            .catch( function(error) {console.log(error)} )
        },
    }
})
</script>