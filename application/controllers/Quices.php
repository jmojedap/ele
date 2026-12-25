<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Quices extends CI_Controller{

// CONSTRUCTOR
//-----------------------------------------------------------------------------

    function __construct() {
        parent::__construct();

        $this->load->model('Quiz_model');

        //Para definir hora local
        date_default_timezone_set("America/Bogota");
    }

    /**
     * Redirigir la entrada del módulo a su administración.
     */
    function index($quiz_id = NULL)
    {
        $destination = URL_ADMIN . 'quices/index';
        if ( ! is_null($quiz_id) ) { $destination .= '/' . $quiz_id; }

        redirect($destination);
    }

// RESOLUCIÓN Y PRÁCTICA
//-----------------------------------------------------------------------------

    /**
     * Inicia el proceso de respuesta de un quiz, por parte de un usuario,
     * Crea los registros para guardar la información del proceso de respuesta
     *
     * @param int $quiz_id
     */
    function iniciar($quiz_id = NULL)
    {
        if ( ! is_null($quiz_id) )
        {
            //Crear registro en la tabla usuario_asignación
                $ua_id = $this->Quiz_model->iniciar($quiz_id);   //Al abrir, establecer por defecto: incorrecto

            //Registrar inicio de respuesta en la tabla evento
                $this->load->model('Evento_model');
                $this->Evento_model->guardar_inicia_quiz($quiz_id, $ua_id);

            redirect("quices/resolver/{$quiz_id}");
        }
        else
        {
            $data['titulo_pagina'] = 'Prueba no encontrada';
            $data['vista_a'] = 'app/mensaje_v';
            $data['mensaje'] = '<i class="fa fa-info-circle"></i> La evidencia no fue encontrada o no está asignada correctamente. Consulte a su asesor.';
            $this->load->view(PTL_ADMIN, $data);
        }

    }

    /**
     * Vista para ejecutar y responder el quiz
     * 2023-11-20
     */
    function resolver($quiz_id)
    {
        //Registrar en evento
        $data = $this->Quiz_model->basico($quiz_id);

        //Cargar datos
        $data['elementos'] = $this->Quiz_model->elementos($quiz_id);
        $data['imagen'] = $this->Quiz_model->imagen($quiz_id);
        $data['row_tipo_quiz'] = $this->Quiz_model->row_tipo_quiz($data['row']->tipo_quiz_id);
        $data['row_tema'] = $this->Pcrn->registro_id('tema', $data['row']->tema_id);

        $tipo_quiz_id = $data['row']->tipo_quiz_id;
        $formato = $data['row']->formato;

        $data['view_a'] = "quices/resolver/resolver_{$tipo_quiz_id}_v";

        $view_ptl = 'quices/resolver/resolver_v';
        if ( $tipo_quiz_id >= 100 && $tipo_quiz_id < 200 )
        {
            $data['view_a'] = "quices/resolver_v2/resolver_{$tipo_quiz_id}_f{$formato}_v";
            $view_ptl = 'templates/monster/quiz_v';
        } else if ( $tipo_quiz_id >= 200 ) {
            $data['view_a'] = "quices/resolver_v3/{$tipo_quiz_id}/resolver_v";
            $view_ptl = 'templates/evidencias3/main';
        } else if ( in_array($tipo_quiz_id, [1]) ) {
            $data['view_a'] = "quices/resolver_v1b/resolver_{$tipo_quiz_id}_v";
            $view_ptl = 'templates/evidencias1b/main';
        }

        $this->load->view($view_ptl, $data);
    }

    /**
     * Vista para resolver quices de práctica lectora
     * 2023-12-06
     */
    function practica_lectora($tipo = 202)
    {
        $data['head_title'] = 'Práctica lectora';
        $data['view_a'] = "quices/resolver_v3/{$tipo}/resolver_v";
        $this->load->view('templates/evidencias3/main', $data);
    }

    function demo()
    {
        $data['head_title'] = 'Evidencias M2';
        $data['view_a'] = 'quices/demo/demo_v';

        $this->load->view('quices/demo/template_v', $data);
    }

    /**
     * Muestra una miniapp educativa, con su propio Vue 3 y componentes.
     * 2026-12-12
     */
    function miniapps($app_key = 'multiplicar')
    {
        $miniapps = [
            'multiplicar' => ['folder' => '2026', 'view' => 'multiplicar'],
            'tablas_multiplicar' => ['folder' => '2026', 'view' => 'tablas_multiplicar'],
        ];

        $folder = ( isset($miniapps[$app_key]['folder']) ) ? $miniapps[$app_key]['folder'] : '2026';
        $view = ( isset($miniapps[$app_key]['view']) ) ? $miniapps[$app_key]['view'] : 'multiplicar';

        $data['head_title'] = 'Mini App';
        $data['view_a'] = "miniapps/{$folder}/{$view}/{$view}_v";

        $this->load->view('templates/miniapps/main', $data);
    }
}
