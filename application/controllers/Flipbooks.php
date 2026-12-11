<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Flipbooks extends CI_Controller{

// Variables generales
//-----------------------------------------------------------------------------
public $views_folder = 'flipbooks/';
public $url_controller = URL_APP . 'flipbooks/';
    
    function __construct()
    {
        parent::__construct();
        
        $this->load->model('Flipbook_model');
        date_default_timezone_set("America/Bogota");    //Para definir hora local
    }
    
    function index($flipbook_id)
    {
        $this->ver_flipbook($flipbook_id);
    }
    
// INICIO PARA ESTUDIANTES Y PROFESORES
//-----------------------------------------------------------------------------

    /**
     * Vista HTML
     * Inicio para usuarios estudiantes y profesores.
     * 2026-09-25
     */
    function inicio()
    {
        if ( $this->input->get('profiler') == 1 ) {
            $this->output->enable_profiler(TRUE);
        }
        $data['arr_flipbooks'] = $this->session->userdata('arr_flipbooks');
        $data['arr_cuestionarios'] = $this->session->userdata('arr_cuestionarios');
        $data['arr_grupos'] = $this->session->userdata('arr_grupos');
        $data['areas'] = $this->Item_model->arr_options('categoria_id = 1');
        $data['arrNivel'] = $this->Item_model->arr_options('categoria_id = 3');

        $this->load->model('Usuario_model');
        $data['gruposUsuario'] = $this->Usuario_model->grupos_usuario($this->session->userdata('user_id'));
        
        // Contenidos del grupo, Panel lector
        $this->load->model('Grupo_model');
        $arr_grupos = $data['arr_grupos'] ?? [];
        $str_grupos = count($arr_grupos) > 0 ? implode(',', array_map('intval', $arr_grupos)) : '0';
        $data['contenidos_panel_lector'] = $this->Grupo_model->contenidos_post($str_grupos, 128);

        $data['head_title'] = 'Plataforma En Línea';
        $data['view_a'] = 'flipbooks/inicio/inicio_v';

        if ( $this->session->userdata('srol') == 'institucional') {
            $data['view_a'] = 'flipbooks/inicio_profesor/inicio_profesor_v';
        }

        $this->load->view(TPL_ADMIN_NEW, $data);
    }
    
// LECTURA
//-----------------------------------------------------------------------------
    
    /**
     * Seleccionar función con la cual se abre el flipbook para vista lectura
     * 2024-02-23
     */
    function abrir($flipbook_id, $num_pagina = NULL, $tema_id = 0)
    {
        $row = $this->Db_model->row_id('flipbook', $flipbook_id);
        $destino = "flipbooks/leer/{$flipbook_id}/{$num_pagina}";

        //Clase dinámica
        if ( $row->tipo_flipbook_id == 3 ) { $destino = "flipbooks/leer_v5/{$flipbook_id}/{$num_pagina}";}
        if ( $row->tipo_flipbook_id == 4 ) { $destino = "flipbooks/leer_v5/{$flipbook_id}/{$num_pagina}";}
        if ( $row->tipo_flipbook_id == 5 ) { $destino = "flipbooks/leer_v5/{$flipbook_id}/{$num_pagina}";}
        if ( $row->tipo_flipbook_id == 6 ) { $destino = "flipbooks/leer_v7/{$flipbook_id}/"; }

        // Si tiene asociado un contenido de enfoque lector
        if ( $row->post_asociado_id > 0 ) {
            $destino = "enfoque_lector/panel/{$row->post_asociado_id}/{$flipbook_id}";
        }
        
        //Selección de navegador
        //Redirigir
        $this->load->model('Esp');
        $navegador = $this->Esp->navegador();
        $navegadores_ant = array('Internet Explorer', 'Safari');
        if ( in_array($navegador, $navegadores_ant) )
        {
            $destino = "flipbooks/leer_v3/{$flipbook_id}/{$num_pagina}";
        }

        redirect($destino);
    }

    /**
     * Registra el evento de abrir el flipbook y redirige a la lectura
     * 2024-09-04
     */
    function abrir_flipbook($flipbook_id, $num_pagina = NULL, $tema_id = NULL)
    {
        //Registrar evento de apertura de flipbook
            $this->load->model('Evento_model');
            $this->Evento_model->guardar_apertura_flipbook($flipbook_id);
            
        //Registrar ingreso a tema en la tabla evento
            if ( ! is_null($tema_id) ) {
                $this->Evento_model->guardar_lectura_tema($flipbook_id, $tema_id);
            }

        //Datos básicos
        $row = $this->Pcrn->registro_id('flipbook', $flipbook_id);
        $destino = "flipbooks/leer/{$flipbook_id}/{$num_pagina}"; //Por defecto

        //Según el tipo de flipbook
        if ( $row->tipo_flipbook_id == 3 ) { $destino = "flipbooks/leer_v5/{$flipbook_id}/{$num_pagina}";}
        if ( $row->tipo_flipbook_id == 4 ) { $destino = "flipbooks/leer_v5/{$flipbook_id}/{$num_pagina}";}
        if ( $row->tipo_flipbook_id == 5 ) { $destino = "flipbooks/leer_v5/{$flipbook_id}/{$num_pagina}";}
        if ( $row->tipo_flipbook_id == 6 ) { $destino = "flipbooks/leer_v7/{$flipbook_id}/"; }

        // Si tiene asociado un contenido de enfoque lector
        if ( $row->post_asociado_id > 0 ) {
            $destino = "enfoque_lector/panel/{$row->post_asociado_id}/{$flipbook_id}";
        }
            
        //Si el navegador es antiguo
            $this->load->model('Esp');
            $navegador = $this->Esp->navegador();
            $navegadores_ant = array('Internet Explorer', 'Safari');

            if ( in_array($navegador, $navegadores_ant) )
            {
                $destino = "flipbooks/leer_v3/{$flipbook_id}/{$num_pagina}";
            }

        //Redirigir
        redirect($destino);
    }
    
    /**
     * Mostrar el flipbook para leer, vista completa para estudiantes
     * 
     * @param int $flipbook_id
     * @param int $num_pagina
     */
    function leer_v3($flipbook_id, $num_pagina = NULL)
    {
        if ( $this->input->get('profiler') == 1 ) { $this->output->enable_profiler(TRUE); }
        
        //Datos básicos
            $data = $this->Flipbook_model->basico($flipbook_id);
            
        //Temas relacionados
            $relacionados = $this->Flipbook_model->arr_relacionados($flipbook_id);

        //Variables 
            $data['bookmark'] = $this->Flipbook_model->bookmark($flipbook_id);
            $data['num_pagina'] = $this->Pcrn->si_nulo($num_pagina, $data['bookmark']);
            $data['paginas'] = $this->Flipbook_model->paginas($flipbook_id);
            $data['archivos'] = $this->Flipbook_model->archivos($flipbook_id);
            $data['planes_aula'] = $this->Flipbook_model->planes_aula($flipbook_id);
            $data['quices'] = $this->Flipbook_model->quices($flipbook_id);
            $data['links'] = $this->Flipbook_model->links($flipbook_id);
            $data['anotaciones'] = $this->Flipbook_model->anotaciones_estudiante($flipbook_id);
            $data['relacionados'] = $relacionados;
            //$data['subquices'] = $this->Flipbook_model->subquices($relacionados);
            $data['elementos_fb'] = $this->Flipbook_model->elementos_fb($data['row']);
            $data['carpeta_uploads'] = URL_UPLOADS;
            $data['carpeta_iconos'] = URL_IMG . 'flipbook/';
        
        //Cargar vista
            $vista = 'app/no_permitido_v';
            $visible = $this->Flipbook_model->visible($flipbook_id);
            if ( $visible ) { $vista = 'flipbooks/leer_v3/leer_v'; }
            
            $this->load->view($vista, $data);       
    }
    
    /**
     * Mostrar el flipbook para leer, vista completa para estudiantes
     * 
     * @param type $flipbook_id
     */
    function subquices($flipbook_id)
    {   
        $this->output->enable_profiler(TRUE);
        //Datos básicos
            $data = $this->Flipbook_model->basico($flipbook_id);
            
            $data['quices'] = $this->Flipbook_model->quices_total($flipbook_id);
        
        //Cargar vista
            $data['view_a'] = 'flipbooks/subquices_v';
            
            $this->load->view(TPL_ADMIN_NEW, $data);       
    }
    
    function animacion($recurso_id)
    {
        $data['row'] = $this->Pcrn->registro_id('recurso', $recurso_id);
        $data['row_tema'] = $this->Pcrn->registro_id('tema', $data['row']->tema_id);
        $data['titulo_pagina'] = $data['row_tema']->nombre_tema;
        
        $this->load->view('flipbooks/leer_v3/ver_animacion_v', $data);
    }
    
    function ajax_pagina($flipbook_id, $num_pagina)
    {
        $data = $this->Flipbook_model->datos_pagina_full($flipbook_id, $num_pagina);
        $respuesta = json_encode($data);
        echo $respuesta;
    }
    
// LECTURA NORMAL
//-----------------------------------------------------------------------------
    
    /**
     * Mostrar el flipbook para leer, vista completa para estudiantes
     * 2018-10-23
     */
    function leer($flipbook_id, $num_pagina = NULL)
    {
        if ( $this->input->get('profiler') == 1 ) { $this->output->enable_profiler(TRUE); }
        
        //Datos básicos
            $data = $this->Flipbook_model->basico($flipbook_id);
            
        //Datos referencia
            $data['bookmark'] = $this->Flipbook_model->bookmark($flipbook_id);
            $data['num_pagina'] = $this->Pcrn->si_nulo($num_pagina, $data['bookmark']);
            $data['carpeta_uploads'] = URL_UPLOADS;
            $data['carpeta_iconos'] = URL_IMG . 'flipbook/';
            $data['colores'] = $this->App_model->arr_color_area();
            $data['elementos_fb'] = $this->Flipbook_model->elementos_fb($data['row']);
            
        //Cargar vista
        $this->load->view('flipbooks/leer_ut/leer_v', $data);
    }

/**
     * JSON
     * Devuelve las anotaciones del usuario en sesión relizadas en un flipbook
     * específico.
     * 
     * @param type $flipbook_id
     */
    function json_anotaciones($flipbook_id)
    {
        $data['anotaciones'] = $this->Flipbook_model->anotaciones_estudiante($flipbook_id)->result();
        
        $this->output->set_content_type('application/json')->set_output(json_encode($data));   
    }

/**
     * Mostrar el flipbook para leer, vista completa para estudiantes
     * 2019-04-21
     * 
     * @param type $flipbook_id
     * @param type $num_pagina
     */
    function leer_demo($flipbook_id, $num_pagina = NULL)
    {
        if ( $this->input->get('profiler') == 1 ) { $this->output->enable_profiler(TRUE); }
        
        //Datos básicos
            $data = $this->Flipbook_model->basico($flipbook_id);
            
        //Datos referencia
            $data['bookmark'] = $this->Flipbook_model->bookmark($flipbook_id);
            $data['num_pagina'] = $this->Pcrn->si_nulo($num_pagina, $data['bookmark']);
            $data['carpeta_uploads'] = URL_UPLOADS;
            $data['carpeta_iconos'] = URL_IMG . 'flipbook/';
            $data['colores'] = $this->App_model->arr_color_area();
            $data['elementos_fb'] = $this->Flipbook_model->elementos_fb($data['row']);
            
        //Cargar vista
        $this->load->view('flipbooks/demo/leer_v', $data);
    }

// VISTA LEER V5
//-----------------------------------------------------------------------------

    /**
     * Mostrar el flipbook para leer, vista completa para profesores y estudiantes
     * 2019-10-23
     */
    function leer_v5($flipbook_id, $num_pagina = NULL)
    {
        //$this->output->enable_profiler(TRUE);
        //Datos básicos
            $data = $this->Flipbook_model->basico($flipbook_id);
            
        //Datos referencia
            $data['bookmark'] = $this->Flipbook_model->bookmark($flipbook_id);
            $data['num_pagina'] = $this->Pcrn->si_nulo($num_pagina, $data['bookmark']);
            $data['carpeta_uploads'] = URL_UPLOADS;
            $data['carpeta_iconos'] = URL_IMG . 'flipbook/';
            $data['colores'] = $this->App_model->arr_color_area();
            $data['elementos_fb'] = $this->Flipbook_model->elementos_fb($data['row']);
            $data['es_profesor'] = ( in_array($this->session->userdata('role'),[0,1,2,3,4,5]) ) ? TRUE : FALSE ;

        //Seleccionar vista
            $main_view = 'flipbooks/leer_cd/leer_v';
            if ( $data['row']->tipo_flipbook_id == 3 ) { $main_view = 'flipbooks/leer_ut/leer_v';}
            if ( $data['row']->tipo_flipbook_id == 5 ) { $main_view = 'flipbooks/leer_lectura/leer_v';}
            if ( $data['row']->tipo_flipbook_id == 6 ) { $main_view = 'flipbooks/lectura/6_articulos/leer_v';}
            
        //Cargar vista
        $this->load->view($main_view, $data);
    }

    /**
     * Vista de lectura para contenidos con artículos HTML
     * 2023-11-25
     */
    function leer_v6($flipbook_id, $articulo_id = 0)
    {
        //Datos básicos
        $data = $this->Flipbook_model->basico($flipbook_id);
            
        //Datos referencia
            $data['carpeta_uploads'] = URL_UPLOADS;
            $data['carpeta_iconos'] = URL_IMG . 'flipbook/';
            $data['colores'] = $this->App_model->arr_color_area();
            $data['elementos_fb'] = $this->Flipbook_model->elementos_fb($data['row']);
            $data['es_profesor'] = ( in_array($this->session->userdata('role'),[0,1,2,3,4,5]) ) ? TRUE : FALSE ;
            $data['articulo_id'] = $articulo_id;

        //Seleccionar vista
            $main_view = 'flipbooks/lectura/6_articulos/leer_v';
            
        //Cargar vista
        $this->load->view($main_view, $data);
    }

    /**
     * Vista de lectura para contenidos con artículos HTML
     * 2024-08-17
     */
    function leer_v7($flipbook_id, $numeroUnidad = 1)
    {
        //Datos básicos
        $data = $this->Flipbook_model->basico($flipbook_id);
            
        //Datos referencia
            $data['carpeta_uploads'] = URL_UPLOADS;
            $data['carpeta_iconos'] = URL_IMG . 'flipbook/';
            $data['colores'] = $this->App_model->arr_color_area();
            $data['elementos_fb'] = $this->Flipbook_model->elementos_fb($data['row']);
            $data['es_profesor'] = ( in_array($this->session->userdata('role'),[0,1,2,3,4,5]) ) ? TRUE : FALSE ;
            $data['numeroUnidad'] = $numeroUnidad;

        //Seleccionar vista
            $main_view = 'flipbooks/lectura/7_articulos/leer_v';
            if ( $this->input->get('demo') == 1 ) { $main_view = 'flipbooks/lectura/6_articulos_demo/leer_v'; }
            
        //Cargar vista
        $this->load->view($main_view, $data);
    }

    function leer_api($flipbook_id)
    {
        //Datos básicos
            $data = $this->Flipbook_model->basico($flipbook_id);

            $data['view_a'] = 'flipbooks/leer_api_v';
            $this->load->view(TPL_ADMIN_NEW, $data);
    }

// Demo contenidos 2027
//-----------------------------------------------------------------------------

    function demo_contenidos_2027()
    {
        $data['flipbook_id'] = 3998;
        $data['numeroUnidad'] = 1;
        
        $data['head_title'] = 'Demo Contenidos 2027';
        $data['view_a'] = $this->views_folder . 'lectura/demo_contenidos_2027/demo_contenidos_2027_v';
        $this->App_model->view('templates/easypml/full', $data);
    }

    
// MARCADOR DE LECTURA
//-----------------------------------------------------------------------------
    
    /**
     * AJAX
     * 
     * Guardar en el campo usuario_flipbook.bookmark el número de página
     * en la que el usuario continuará su lectura.
     * 
     * El proceso se hace vía ajax.
     * 
     * @param int $flipbook_id 
     */
    function guardar_bookmark($flipbook_id, $num_pagina)
    {
        if ( $num_pagina >= 0 )
        {
            //Construir el registro que se va a guardar
            $registro = array(
                'flipbook_id' => $flipbook_id,
                'usuario_id' => $this->session->userdata('usuario_id'),
                'bookmark' => $num_pagina,
            );

            //Guardar bookmark
            $condicion = "flipbook_id = {$flipbook_id} AND usuario_id = {$this->session->userdata('usuario_id')}";
            $uf_id = $this->Pcrn->guardar('usuario_flipbook', $condicion, $registro);
        }

        //Respuesta
            $this->output
            ->set_content_type('application/json')
            ->set_output($uf_id . ': ' . $num_pagina);
    }

// ANOTACIONES
//-----------------------------------------------------------------------------
    
    /**
     * AJAX
     * Crea un registro de anotación en la tabla 'pagina_flipbook_detalle'
     * El tipo detalle 'Anotación' corresponde al tipo_detalle_id = 3
     * Ver id_interno en la tabla item, categoría 13.
     */
    function guardar_anotacion($flipbook_id)
    {
        $detalle_id = 0;    //Valor por defecto
        
        //Identificar registro de la página, a la que se hace referencia según el flipbook_id y el num_pagina definidos
            $datos_pagina = $this->Flipbook_model->pagina_num($flipbook_id, $this->input->post('num_pagina'));
        
        //Si es una página existente
            if ( $datos_pagina['id'] > 0 )
            {
                
                //Construir el registro que se va a insertar
                $arr_row = array(
                    'pagina_id' => $datos_pagina['id'],
                    'tema_id' => $datos_pagina['tema_id'],
                    'anotacion' => $this->input->post('anotacion'),
                    'tipo_detalle_id' => 3,
                    'publico' => 0,
                    'usuario_id' => $this->session->userdata('usuario_id'),
                    'editado' => date('Y-m-d H:i:s')
                );

                $detalle_id = $this->Flipbook_model->guardar_anotacion($arr_row);
                
                //Quitar caracteres no permitidos para JSON
                $this->Flipbook_model->limpiar_anotacion($detalle_id);
            }

        //Respuesta
            $this->output->set_content_type('application/json')->set_output($detalle_id);
    }

}
