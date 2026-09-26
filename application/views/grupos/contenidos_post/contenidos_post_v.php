<div id="contenidos_post_app">
    <div class="container-fluid">
        <div class="row">
            <div class="col-md-4">
                <form accept-charset="utf-8" method="POST" id="search_form" @submit.prevent="get_posts">
                    <fieldset v-bind:disabled="loading" class="border-0 p-0">
                        <input type="hidden" name="type" value="128">
                        <div class="input-group mb-2">
                            <input type="search" name="q" class="form-control" placeholder="Buscar posts por nombre o palabras clave" aria-label="Buscar posts">
                            <div class="input-group-append">
                                <button class="btn btn-secondary" type="submit">
                                    <span v-if="loading"><i class="fas fa-spinner fa-spin"></i></span>
                                    <span v-else><i class="fas fa-search"></i> Buscar</span>
                                </button>
                            </div>
                        </div>
                    </fieldset>
                </form>
                <p class="text-muted" v-if="searched && posts.length === 0">No se encontraron posts.</p>
                <div class="list-group mb-3" v-if="posts.length > 0">
                    <div class="list-group-item" v-for="post in posts" v-bind:key="post.id">
                        <div class="d-flex justify-content-between align-items-start">
                            <div class="mr-2">
                                <strong>{{ post.nombre_post }}</strong>
                                <div class="small text-muted">ID: {{ post.id }}</div>
                            </div>
                            <button type="button" class="btn btn-sm btn-primary"
                                v-bind:disabled="loading || is_assigned(post.id)"
                                v-on:click="assign_post(post)">
                                {{ is_assigned(post.id) ? 'Asignado' : 'Asignar' }}
                            </button>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-8">
                <div class="table-responsive">
                    <table class="table bg-white">
                        <thead>
                            <tr>
                                <th scope="col" width="100">ID</th>
                                <th scope="col">Contenido</th>
                                <th scope="col" width="150">Acci&oacute;n</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="post in list" v-bind:key="post.post_id">
                                <td>{{ post.post_id }}</td>
                                <td>{{ post.nombre_post }}</td>
                                <td>
                                    <a class="btn btn-sm btn-light" v-bind:href="post_url + post.post_id" target="_blank" rel="noopener noreferrer">Abrir</a>
                                    <button type="button" class="btn btn-sm btn-outline-danger"
                                        v-bind:disabled="loading"
                                        v-on:click="setCurrent(post)"
                                        data-toggle="modal" data-target="#delete_modal">
                                        <i class="fas fa-trash-alt"></i>
                                    </button>
                                </td>
                            </tr>
                            <tr v-if="list.length === 0">
                                <td colspan="3" class="text-center text-muted">No hay posts asignados a este grupo.</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    <?php $this->load->view('common/bs4/modal_single_delete_v') ?>
</div>

<script>
var contenidos_post_app = new Vue({
    el: '#contenidos_post_app',
    data: {
        loading: false,
        list: <?= json_encode($estudiantes->result(), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
        post_url: <?= json_encode(base_url('admin/posts/open/')) ?>,
        posts: [],
        group_id: <?= (int) $grupo_id ?>,
        searched: false,
        currentAssignment: null,
    },
    methods: {
        get_posts: function(){
            this.loading = true
            var formValues = new FormData(document.getElementById('search_form'))
            axios.post(URL_API + 'posts/get/', formValues)
            .then(response => {
                this.posts = response.data.list || []
                this.searched = true
                this.loading = false
            })
            .catch(error => {
                this.loading = false
                console.log(error)
                toastr['error']('No fue posible buscar los posts.')
            })
        },
        is_assigned: function(post_id){
            return this.list.some(post => post.post_id == post_id)
        },
        assign_post: function(post){
            if ( this.is_assigned(post.id) ) return

            this.loading = true
            var formValues = new FormData()
            formValues.append('grupo_id', this.group_id)
            formValues.append('dato_id', 4101)
            formValues.append('relacionado_1', post.id)

            axios.post(URL_API + 'grupos/insert_meta', formValues)
            .then(response => {
                if ( response.data > 0 ) {
                    this.list.push({ meta_id: response.data, post_id: post.id, nombre_post: post.nombre_post })
                    toastr['success']('Post asignado al grupo.')
                } else {
                    toastr['error']('No fue posible asignar el post.')
                }
                this.loading = false
            })
            .catch(error => {
                this.loading = false
                console.log(error)
                toastr['error']('No fue posible asignar el post.')
            })
        },
        setCurrent: function(post){
            this.currentAssignment = post
        },
        deleteElement: function(){
            if ( ! this.currentAssignment ) return

            this.loading = true
            axios.get(URL_API + 'grupos/delete_meta/' + this.group_id + '/' + this.currentAssignment.meta_id)
            .then(response => {
                if ( response.data.affected_rows > 0 ) {
                    this.list = this.list.filter(item => item.meta_id != this.currentAssignment.meta_id)
                    toastr['success']('Se quitó el post del grupo.')
                } else {
                    toastr['error']('No fue posible quitar el post del grupo.')
                }
                this.loading = false
            })
            .catch(error => {
                this.loading = false
                console.log(error)
                toastr['error']('No fue posible quitar el post del grupo.')
            })
        },
    }
})
</script>
