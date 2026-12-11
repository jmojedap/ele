<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Quices extends CI_Controller{

// VARIABLES GENERALES
//-----------------------------------------------------------------------------

    public $views_folder = 'admin/quices/';
    public $url_controller = URL_ADMIN . 'quices/';

// CONSTRUCTOR
//-----------------------------------------------------------------------------

    function __construct() {
        parent::__construct();

        $this->load->model('Quiz_model');

        //Para definir hora local
        date_default_timezone_set("America/Bogota");
    }

    /**
     * Redireccionamiento automático
     * 2024-03-04
     */
    function index($quiz_id = NULL)
    {
        $destination = $this->url_controller . 'explorar';
        if ( ! is_null($quiz_id) ) {
            $destination = $this->url_controller . "construir/{$quiz_id}";
            $row = $this->Db_model->row_id('quiz', $quiz_id);
            if ( $row->tipo_quiz_id >= 200 ) {
                $destination = $this->url_controller . "editar/{$quiz_id}";
            }
        }

        redirect($destination);
    }

// EXPLORACIÓN
//-----------------------------------------------------------------------------

    /**
     * Vista listado de quices, filtros exploración
     * 2021-05-12
     */
    function explorar($num_page = 1)
    {
        //Identificar filtros de búsqueda
            $this->load->model('Search_model');
            $filters = $this->Search_model->filters();

        //Datos básicos de la exploración
            $data = $this->Quiz_model->explore_data($filters, $num_page);

        //Opciones de filtros de búsqueda
            $data['options_area'] = $this->Item_model->opciones_id('categoria_id = 1', 'Área');
            $data['options_tipo'] = $this->Item_model->opciones('categoria_id = 9', 'Tipo evidencia');
            $data['options_nivel'] = $this->Item_model->opciones('categoria_id = 3', 'Todos');

        //Arrays con valores para contenido en la tabla
            $data['arr_areas'] = $this->Item_model->arr_item('1', 'id_nombre_corto');
            $data['arr_nivel'] = $this->Item_model->arr_interno('categoria_id = 3');
            $data['arr_tipo'] = $this->Item_model->arr_interno('categoria_id = 9');

        //Cargar vista
            $this->App_model->view(TPL_ADMIN_NEW, $data);
    }

    /**
     * Exporta el resultado de la búsqueda a un archivo de Excel
     */
    function exportar()
    {
        //Cargando
            $this->load->model('Busqueda_model');
            $this->load->model('Pcrn_excel');

        //Datos de consulta, construyendo array de búsqueda
            $busqueda = $this->Busqueda_model->busqueda_array();
            $resultados_total = $this->Quiz_model->buscar($busqueda); //Para calcular el total de resultados

        //Preparar datos
            $datos['nombre_hoja'] = 'Quices';
            $datos['query'] = $resultados_total;

        //Preparar archivo
            $objWriter = $this->Pcrn_excel->archivo_query($datos);

        $data['objWriter'] = $objWriter;
        $data['nombre_archivo'] = date('Ymd_His'). '_quices'; //save our workbook as this file name

        $this->load->view('comunes/descargar_phpexcel_v', $data);
    }

    /**
     * Alias para los enlaces administrativos de exploración.
     */
    function explore($num_page = 1)
    {
        $this->explorar($num_page);
    }

// CREACIÓN, EDICIÓN Y CONSTRUCCIÓN
//-----------------------------------------------------------------------------

    /**
     * Vista Formulario para la creación de un nuevo quiz
     * 2024-02-29
     */
    function add()
    {
        //Parámetros
            $data['arrTipos'] = $this->Item_model->arr_options('categoria_id = 9');
            $data['arrAreas'] = $this->Item_model->arr_options('categoria_id = 1');
            $data['arrNiveles'] = $this->Item_model->arr_options('categoria_id = 3');

        //Variables generales
            $data['head_title'] = 'Evidencias de Aprendizaje';
            $data['head_subtitle'] = 'Nuevo';
            $data['nav_2'] = 'admin/quices/explore/menu_v';
            $data['view_a'] = 'admin/quices/add/add_v';

        $this->App_model->view(TPL_ADMIN_NEW, $data);
    }

    function reciente()
    {
        $this->db->order_by('id', 'DESC');
        $quices = $this->db->get('quiz');

        $quiz_id = $quices->row()->id;

        redirect($this->url_controller . "construir/{$quiz_id}");
    }

    function crear($tema_id, $tipo_quiz_id)
    {
        $quiz_id = $this->Quiz_model->crear($tema_id, $tipo_quiz_id);
        redirect($this->url_controller . "construir/{$quiz_id}");
    }

    function detalle($quiz_id)
    {
        $data = $this->Quiz_model->basico($quiz_id);

        $data['view_a'] = "admin/quices/detalle_v";
        $this->load->view(TPL_ADMIN_NEW, $data);
    }

    /**
     * Formulario de edición de los quices
     * 2023-11-23
     */
    function editar($quiz_id)
    {
        $data = $this->Quiz_model->basico($quiz_id);

        $data['options_tipo_quiz_id'] = $this->Item_model->options('categoria_id = 9', 'Todos los tipos');
        $data['arrAreas'] = $this->Item_model->arr_options('categoria_id = 1');
        $data['arrNiveles'] = $this->Item_model->arr_options('categoria_id = 3');

        $view_a = 'admin/quices/editar_v';
        if ( $data['row']->tipo_quiz_id >= 200  ) {
            $view_a = "admin/quices/editar/editar_{$data['row']->tipo_quiz_id}_v";
        }

        $data['view_a'] = $view_a;
        $this->App_model->view(TPL_ADMIN_NEW, $data);
    }

    function construir($quiz_id)
    {
        $data = $this->Quiz_model->basico($quiz_id);

        $data['elementos_quiz'] = $this->Quiz_model->elementos($quiz_id);
        $data['imagenes'] = $this->Quiz_model->imagenes($quiz_id);
        $data['imagen'] = $this->Quiz_model->imagen($quiz_id);
        $data['arr_elementos'] = $this->Quiz_model->arr_elementos($quiz_id);

        $data['ayuda_id'] = $this->Quiz_model->ayuda_id_tipo($data['row']->tipo_quiz_id);

        $tipo_quiz_id = $data['row']->tipo_quiz_id;

        $data['view_a'] = "admin/quices/construir/construir_{$tipo_quiz_id}_v";

        //Nuevos tipos
        if ( $tipo_quiz_id > 100 && $tipo_quiz_id < 199 )
        {
            $data['view_a'] = "admin/quices/construir_v2/{$tipo_quiz_id}/construir_v";
        } else if ( $tipo_quiz_id >= 200 )
        {
            $data['view_a'] = "admin/quices/construir_v3/{$tipo_quiz_id}/construir_v";
        }

        $data['head_subtitle'] = 'Construir';

        $this->load->view(TPL_ADMIN_NEW, $data);
    }

    function elementos($quiz_id)
    {
        //Cargando datos básicos
            $data = $this->Quiz_model->basico($quiz_id);
            $data['view_a'] = 'common/bs4/gc_fluid_v';

        //Head includes específicos para la página
            $output = $this->Quiz_model->crud_elemento($quiz_id);

        //Información
            $output = array_merge($data,(array)$output);
            $this->load->view(TPL_ADMIN_NEW, $output);

    }

    function crear_elemento()
    {
        $this->db->order_by('id', 'DESC');
        $data['elementos'] = $this->db->get('quiz_elemento', 100);

        $data['titulo_pagina'] = 'Creación de elementos';
        $data['vista_a'] = "admin/quices/crear_elemento_v";
        $this->load->view(PTL_ADMIN, $data);

    }

    /**
     * REDIRECT
     * 2017-05-09, para evitar error en links
     *
     * @param int $quiz_id
     */
    function ver($quiz_id)
    {
        redirect($this->url_controller . "construir/{$quiz_id}");
    }

    function eliminar($quiz_id, $tema_id = NULL)
    {
        $this->Quiz_model->eliminar($quiz_id);

        if ( is_null($tema_id) ) {
            redirect($this->url_controller . "explorar");
        } else {
            redirect("temas/quices/{$tema_id}");
        }
    }

// IMÁGENES
//-----------------------------------------------------------------------------

    /**
     * Vista, gestión de imágenes de un quiz
     * 2024-03-11
     */
    function images($quiz_id)
    {
        $data = $this->Quiz_model->basico($quiz_id);

        $data['images'] = $this->Quiz_model->images($quiz_id);

        $data['view_a'] = $this->views_folder . 'images/images_v';
        $data['back_link'] = $this->url_controller . 'explorar';
        $this->App_model->view(TPL_ADMIN_NEW, $data);
    }

    function cargar_imagen($quiz_id)
    {
        $data = $this->Quiz_model->cargar_imagen();

        //Cargue exitoso, se crea registro asociado
            if ( $data['status'] ) { $this->Quiz_model->guardar_imagen($data['upload_data']); }

        $this->session->set_flashdata('html', $data['html']);
        redirect($this->url_controller . "construir/{$quiz_id}");
    }

    function eliminar_archivo($quiz_id, $id_alfanumerico)
    {
        $row = $this->Pcrn->registro('quiz_elemento', "id_alfanumerico = '{$id_alfanumerico}'");
        $ruta = RUTA_UPLOADS . 'quices/' . $row->archivo;
        unlink($ruta);

        $this->Quiz_model->eliminar_elemento($id_alfanumerico);

        redirect($this->url_controller . "construir/{$quiz_id}");
    }

    function cargar_imagen_elemento($quiz_id)
    {
        $data = $this->Quiz_model->cargar_imagen();

        if ( $data['status'] )
        {
            $elemento_id = $this->input->post('elemento_id');
            $this->Quiz_model->asignar_archivo($elemento_id, $data['upload_data']);
        }

        $this->session->set_flashdata('html', $data['html']);
        redirect($this->url_controller . "construir/{$quiz_id}");

    }

    function cargar_img_elemento_nuevo($quiz_id)
    {
        $results = $this->Quiz_model->cargar_imagen();

        if ( $results['status'] ) {

            //Preparar registro
                $registro['id_alfanumerico'] = $this->input->post('id_alfanumerico');
                $registro['quiz_id'] = $this->input->post('quiz_id');
                $registro['tipo_id'] = $this->input->post('tipo_id');
                $registro['orden'] = $this->input->post('orden');
                $registro['clave'] = $this->input->post('clave');
                $registro['x'] = 10;
                $registro['y'] = 10;
                $registro['alto'] = $results['upload_data']['image_height'];
                $registro['ancho'] = $results['upload_data']['image_width'];

            //Guardar elemento
                $elemento_id = $this->Quiz_model->guardar_elemento($registro);

            //Asignar la imagen cargada al elemento
                $this->Quiz_model->asignar_archivo($elemento_id, $results['upload_data']);
        }

        $this->session->set_flashdata('html', $results['html']);
        redirect($this->url_controller . "construir/{$quiz_id}");
        //$this->output->enable_profiler(TRUE);

    }

    function form_imagen_elemento($id_alfanumerico)
    {
        $row_elemento = $this->Pcrn->registro('quiz_elemento', "id_alfanumerico = '{$id_alfanumerico}'");
        $data['elemento_id'] = $row_elemento->id;
        $vista = $this->load->view('admin/quices/construir/form_imagen_elemento_v', $data);

        echo $vista;
    }

// TEMAS
//-----------------------------------------------------------------------------

    /**
     * Listado de temas relacionados con un quiz
     * 2023-08-18
     * @param int $quiz_id
     */
    function temas($quiz_id)
    {
        $data = $this->Quiz_model->basico($quiz_id);

        $data['temas'] = $this->Quiz_model->temas($quiz_id);
        $data['view_a'] = "admin/quices/temas_v";

        $this->load->view(TPL_ADMIN_NEW, $data);
    }

    /**
     * REDIRECT
     *
     * @param int $quiz_id
     */
    function quitar_tema($quiz_id, $tema_id)
    {
        $this->load->model('Tema_model');
        $cant_eliminados = $this->Tema_model->quitar_quiz($tema_id, $quiz_id);

        $resultado['ejecutado'] = 1;
        $resultado['mensaje'] = "Se eliminaron {$cant_eliminados} registros";
        $resultado['clase'] = 'alert-success';
        $resultado['icono'] = 'fa-check';

        $this->session->set_flashdata('resultado', $resultado);

        redirect($this->url_controller . "temas/{$quiz_id}");
    }

// PROCESOS MASIVOS
//-----------------------------------------------------------------------------

    /**
     * Cargar asignación de quices en la tabla recurso
     */
    function actualizar_recurso()
    {
        $recursos = array();
        $quices = $this->db->get('quiz');

        foreach( $quices->result() as $row_quiz ){
            $recursos[] = $this->Quiz_model->guardar_recurso($row_quiz->id, $row_quiz->tema_id);
        }

        $cant_recursos = count($recursos);

        $data['mensaje'] = "Se actualizaron {$cant_recursos} quices en la tabla recurso";
        $data['volver'] = $this->url_controller . 'explorar';
        $data['titulo_pagina'] = 'Quices > Recursos';

        $data['vista_a'] = 'app/mensaje_v';
        $this->load->view(PTL_ADMIN, $data);

    }
}
