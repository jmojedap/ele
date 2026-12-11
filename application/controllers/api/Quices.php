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

// EXPLORACIÓN Y GUARDADO
//-----------------------------------------------------------------------------

    /**
     * JSON
     * Listado de quices
     */
    function get($num_page, $per_page = 10)
    {
        //Identificar filtros de búsqueda
        $this->load->model('Search_model');
        $filters = $this->Search_model->filters();

        $data = $this->Quiz_model->get($filters, $num_page, $per_page);

        //Salida JSON
        $this->output->set_content_type('application/json')->set_output(json_encode($data));
    }

    /**
     * AJAX
     * Eliminar un grupo de registros seleccionados
     * 2024-02-29
     */
    function delete_selected()
    {
        $selected = explode(',', $this->input->post('selected'));
        $data['qty_deleted'] = 0;

        foreach ( $selected as $row_id ) $data['qty_deleted'] += $this->Quiz_model->delete($row_id);

        $this->output->set_content_type('application/json')->set_output(json_encode($data));
    }

    /**
     * Crear o actualizar un registro en tabla quices
     * 2024-02-29
     */
    function save()
    {
        $aRow = $this->Quiz_model->aRow();
        $data['saved_id'] = $this->Db_model->save_id('quiz', $aRow);

        //Salida JSON
        $this->output->set_content_type('application/json')->set_output(json_encode($data));
    }

// RESULTADOS
//-----------------------------------------------------------------------------

    /**
     * Comprobación intermedia de una pregunta: solo lectura, sin intentos ni puntos.
     * POST respuesta: JSON {elemento_id, valor}. Devuelve únicamente correcta e ID.
     * Implementación: 2026-12-08.
     */
    function comprobar_respuesta($quiz_id = NULL)
    {
        if ($this->input->method(TRUE) !== 'POST') {
            $this->output->set_header('Allow: POST');
            return $this->respuesta_validacion(array('status' => 0, 'code' => 'metodo_no_permitido'), 405);
        }
        if (!$this->session->userdata('logged') || (int) $this->session->userdata('user_id') <= 0) {
            return $this->respuesta_validacion(array('status' => 0, 'code' => 'sesion_requerida'), 401);
        }
        $quiz_id = filter_var($quiz_id, FILTER_VALIDATE_INT, array('options' => array('min_range' => 1)));
        if ($quiz_id === FALSE) return $this->respuesta_validacion(array('status' => 0, 'code' => 'quiz_id_invalido'), 400);
        $quiz = $this->Db_model->row_id('quiz', $quiz_id);
        if (!$quiz) return $this->respuesta_validacion(array('status' => 0, 'code' => 'quiz_no_encontrado'), 404);
        if ((int) $quiz->tipo_quiz_id !== 1) return $this->respuesta_validacion(array('status' => 0, 'code' => 'tipo_no_soportado'), 422);
        $raw = $this->input->post('respuesta');
        if (!is_string($raw)) return $this->respuesta_validacion(array('status' => 0, 'code' => 'respuesta_json_invalido'), 400);
        $respuesta = json_decode($raw, TRUE);
        if (json_last_error() !== JSON_ERROR_NONE || !is_array($respuesta) || substr(ltrim($raw), 0, 1) !== '{') {
            return $this->respuesta_validacion(array('status' => 0, 'code' => 'respuesta_json_invalido'), 400);
        }
        try {
            $data = $this->Quiz_model->comprobar_tipo_1($quiz_id, $respuesta);
        } catch (InvalidArgumentException $e) {
            return $this->respuesta_validacion(array('status' => 0, 'code' => 'respuesta_invalida', 'message' => $e->getMessage()), 422);
        } catch (UnexpectedValueException $e) {
            return $this->respuesta_validacion(array('status' => 0, 'code' => 'quiz_mal_configurado', 'message' => $e->getMessage()), 409);
        }
        $data['status'] = 1;
        return $this->respuesta_validacion($data);
    }

    /**
     * POST: respuestas contiene una lista JSON de {elemento_id, valor}.
     * El tipo, la clave, el usuario y el resultado se resuelven en el servidor.
     * Guarda el resultado y el evento; después intenta conceder la recompensa.
     * Un fallo de puntos se informa separado del resultado académico guardado.
     * Implementación: 2026-12-07.
     * @param int|string|null $quiz_id ID del quiz de tipo 1 recibido por URL.
     * @return CI_Output JSON con status, resultado, total, correctas, incorrectas,
     * puntos_calculados, puntos_posibles, saved_id, recompensa, puntos_actuales y puntos_actualizados;
     * los errores incluyen code y el estado HTTP correspondiente.
     */
    function validar_resultado($quiz_id = NULL)
    {
        if ($this->input->method(TRUE) !== 'POST') {
            $this->output->set_header('Allow: POST');
            return $this->respuesta_validacion(array('status' => 0, 'code' => 'metodo_no_permitido'), 405);
        }

        $usuario_id = (int) $this->session->userdata('user_id');
        if (!$this->session->userdata('logged') || $usuario_id <= 0) {
            return $this->respuesta_validacion(array('status' => 0, 'code' => 'sesion_requerida'), 401);
        }
        $quiz_id = filter_var($quiz_id, FILTER_VALIDATE_INT, array('options' => array('min_range' => 1)));
        if ($quiz_id === FALSE) {
            return $this->respuesta_validacion(array('status' => 0, 'code' => 'quiz_id_invalido'), 400);
        }

        $quiz = $this->Db_model->row_id('quiz', $quiz_id);
        if (!$quiz) {
            return $this->respuesta_validacion(array('status' => 0, 'code' => 'quiz_no_encontrado'), 404);
        }
        if ((int) $quiz->tipo_quiz_id !== 1) {
            return $this->respuesta_validacion(array('status' => 0, 'code' => 'tipo_no_soportado'), 422);
        }

        $raw = $this->input->post('respuestas');
        if (!is_string($raw)) {
            return $this->respuesta_validacion(array('status' => 0, 'code' => 'respuestas_json_invalido'), 400);
        }
        $respuestas = json_decode($raw, TRUE);
        if (json_last_error() !== JSON_ERROR_NONE || !is_array($respuestas) || substr(ltrim($raw), 0, 1) !== '[') {
            return $this->respuesta_validacion(array('status' => 0, 'code' => 'respuestas_json_invalido'), 400);
        }

        try {
            $data = $this->Quiz_model->validar_tipo_1($quiz_id, $respuestas);
        } catch (InvalidArgumentException $e) {
            return $this->respuesta_validacion(array('status' => 0, 'code' => 'respuestas_invalidas', 'message' => $e->getMessage()), 422);
        } catch (UnexpectedValueException $e) {
            return $this->respuesta_validacion(array('status' => 0, 'code' => 'quiz_mal_configurado', 'message' => $e->getMessage()), 409);
        }

        $this->load->model('Evento_model');
        try {
            if ($this->db->trans_begin() === FALSE) throw new RuntimeException('No se inició la transacción');
            $saved_id = $this->Quiz_model->guardar_resultado_validado($quiz_id, $usuario_id, $data['resultado']);
            if ($saved_id <= 0) throw new RuntimeException('No se guardó el resultado');

            // También permite resolver desde la vista previa, sin pasar por iniciar().
            $evento = $this->Db_model->row('evento', "tipo_id = 13 AND referente_id = {$saved_id} AND usuario_id = {$usuario_id}");
            if (!$evento) $this->Evento_model->guardar_inicia_quiz($quiz_id, $saved_id);
            $evento_id = $this->Evento_model->guardar_fin_quiz($saved_id);
            if ($evento_id <= 0 || $this->db->trans_status() === FALSE) {
                throw new RuntimeException('No se registró el intento');
            }
            if ($this->db->trans_commit() === FALSE) throw new RuntimeException('No se confirmó el guardado');
        } catch (Exception $e) {
            $this->db->trans_rollback();
            log_message('error', 'Quices/validar_resultado: ' . $e->getMessage());
            return $this->respuesta_validacion(array('status' => 0, 'code' => 'error_guardado', 'message' => 'No se pudo guardar el resultado. Vuelve a intentarlo.'), 500);
        }

        $data['status'] = 1;
        $data['saved_id'] = (int) $saved_id;
        // La recompensa es independiente del guardado académico ya confirmado.
        $data['recompensa'] = $this->recompensar_quiz($usuario_id, $quiz_id, $data['puntos_calculados'], $data['puntos_posibles']);
        $data = array_merge($data, $this->App_model->actualizar_puntos_sesion());
        return $this->respuesta_validacion($data);
    }

    /**
     * Concede los puntos calculados por Quiz_model después del guardado académico.
     * Reemplaza el puntaje previo, incluso por cero o un valor menor; permite aciertos parciales.
     * Cuenta una validación final en recompensa.intentos mediante el mismo guardado (2026-12-08).
     * Las comprobaciones por pregunta no cuentan; un reenvío final puede contar otra vez.
     * No lee puntos desde POST. Conserva el estado inactivo y restaura db_debug.
     * Implementación: 2026-12-07.
     * @param int $usuario_id Usuario identificado por la sesión.
     * @param int $quiz_id ID del recurso quiz, no de su asignación ni evento.
     * Actualización: 2026-12-08. Recompensa por número de aciertos finales.
     * @param int $puntos_posibles Máximo de este intento calculado por el modelo (2026-12-08).
     * @param int $puntos Cantidad calculada por validar_tipo_1(), independiente de resultado 0/1.
     * @return array Estado de recompensa, creación y puntos agregados; status 0 permite reintentar.
     */
    private function recompensar_quiz($usuario_id, $quiz_id, $puntos, $puntos_posibles)
    {
        // Un error de puntos no debe interrumpir la respuesta del resultado guardado.
        $db_debug = $this->db->db_debug;
        try {
            if (!is_int($puntos) || $puntos < 0) throw new UnexpectedValueException('Configuración de puntos no válida');

            $this->db->db_debug = FALSE;
            $this->load->model('Usuario_punto_model');
            $recompensa = $this->Usuario_punto_model->registrar($usuario_id, 'quiz', $quiz_id, $puntos, TRUE, $puntos_posibles);
            if (($recompensa['status'] ?? 0) !== 1) throw new RuntimeException('No se registró la recompensa');
            return $recompensa;
        } catch (Throwable $e) {
            log_message('error', 'Quices/recompensar_quiz: ' . $e->getMessage());
            return array('status' => 0, 'created' => FALSE, 'puntos_agregados' => 0,
                'message' => 'No se pudieron registrar los puntos. Puedes volver a intentarlo.');
        } finally {
            $this->db->db_debug = $db_debug;
        }
    }

    /**
     * Emite la respuesta JSON y su código HTTP para el flujo de validación.
     * Implementación: 2026-12-07.
     * @param array $data Evaluación, recompensa o error controlado.
     * @param int $status Código HTTP; 200 para una evaluación guardada.
     * @return CI_Output
     */
    private function respuesta_validacion($data, $status = 200)
    {
        return $this->output->set_status_header($status)
            ->set_content_type('application/json')->set_output(json_encode($data));
    }

    /**
     * AJAX
     * edita o crea registro en la tabla usuario_asignacion
     *
     * El tipo detalle 'Quiz' corresponde al tipo_asignacion_id = 3,
     * tabla: item.categoria_id = 16
     */
    function guardar_resultado()
    {
        $usuarioAsignacionId = $this->Quiz_model->guardar_resultado();

        $this->load->model('Evento_model');
        $this->Evento_model->guardar_fin_quiz($usuarioAsignacionId);
        $data['saved_id'] = $usuarioAsignacionId;

        //Salida JSON
        $this->output->set_content_type('application/json')->set_output(json_encode($data));
    }

    /**
     * AJAX JSON
     * Devuelve un listado aleatorio de quices para cargar dinámicamente en una
     * vista y resolverlos.
     * 2023-11-28
     */
    function get_random_quices()
    {
        $this->load->model('Search_model');
        $filters = $this->Search_model->filters();
        $quices = $this->Quiz_model->get_random_quices($filters);
        $data['quices'] = $quices;
        $this->output->set_content_type('application/json')->set_output(json_encode($data));
    }

// ELEMENTOS
//-----------------------------------------------------------------------------

    function guardar_elemento()
    {
        $aRow = $this->input->post();
        if ( $aRow['id'] == 0 ) unset($aRow['id']);

        $data['saved_id'] = $this->Db_model->save_id('quiz_elemento', $aRow);

        $this->output->set_content_type('application/json')->set_output(json_encode($data));
    }

    /**
     * Eliminar registro de la tabla quiz_elemento
     * 2023-10-16
     */
    function delete_element($quiz_id, $elemento_id)
    {
        $data = $this->Quiz_model->delete_element($quiz_id, $elemento_id);
        $this->output->set_content_type('application/json')->set_output(json_encode($data));
    }

    /**
     * Listado de elementos incluidos en un quiz
     * 2023-10-16
     */
    function get_elementos($quiz_id)
    {
        $elementos = $this->Quiz_model->elementos($quiz_id);
        $data['list'] = $elementos->result();

        $this->output->set_content_type('application/json')->set_output(json_encode($data));
    }

    /**
     * Guardar registro en la tabla quiz_element
     */
    function save_element()
    {
        $arr_row = $this->input->post();
        $data['arr_row'] = $arr_row;

        $data['saved_id'] = $this->Quiz_model->save_element($arr_row);
        $this->output->set_content_type('application/json')->set_output(json_encode($data));
    }

    /**
     * Listado de elementos que componen un quiz
     * 2021-05-14
     */
    function get_elements($quiz_id)
    {
        $elementos = $this->Quiz_model->elementos($quiz_id);
        $imagenes = $this->Quiz_model->imagenes($quiz_id);

        $data['elementos'] = $elementos->result();
        $data['imagenes'] = $imagenes->result();

        //Salida JSON
        $this->output->set_content_type('application/json')->set_output(json_encode($data));
    }

    /**
     * AJAX
     * Elimina un registro de la tabla 'quiz_elemento'
     *
     */
    function eliminar_elemento($id_alfanumerico)
    {
        $qty_deleted = $this->Quiz_model->eliminar_elemento($id_alfanumerico);

        $this->output->set_content_type('application/json')->set_output(json_encode($qty_deleted));
    }

    /**
     * AJAX
     * Crea un registro de anotación en la tabla 'quiz_elemento', con posición
     */
    function guardar_elemento_pos()
    {
        //Valor por defecto
        $qe_id = 0;

        //Si es una página existente
        if ( $this->input->post('quiz_id') > 0 )
        {
            //Construir el registro que se va a insertar
            $registro = array(
                'id_alfanumerico' => $this->input->post('id_alfanumerico'),
                'quiz_id' => $this->input->post('quiz_id'),
                'tipo_id' => $this->input->post('tipo_id'),
                'x' => $this->input->post('x'),
                'y' => $this->input->post('y'),
                'alto' => $this->input->post('alto'),
                'ancho' => $this->input->post('ancho')
            );

            $qe_id = $this->Quiz_model->guardar_elemento($registro);
        }

        //Respuesta
        //Salida JSON
        $this->output->set_content_type('application/json')->set_output(json_encode($qe_id));
    }

// IMÁGENES
//-----------------------------------------------------------------------------

    /**
     * AJAX JSON
     * Imágenes de un quiz
     * 2024-03-11
     */
    function get_images($quiz_id)
    {
        $images = $this->Quiz_model->images($quiz_id);
        $data['images'] = $images->result();

        //Salida JSON
        $this->output->set_content_type('application/json')->set_output(json_encode($data));
    }

    /**
     * Establecer imagen principal de un quiz
     * 2024-03-11
     */
    function set_main_image($quiz_id, $file_id)
    {
        $data = $this->Quiz_model->set_main_image($quiz_id, $file_id);
        //Salida JSON
        $this->output->set_content_type('application/json')->set_output(json_encode($data));
    }

    function upload_image($quiz_id)
    {
        $data = $this->Quiz_model->cargar_imagen();

        //Cargue exitoso, se crea registro asociado
        if ( $data['status'] )
        {
            $this->Quiz_model->guardar_imagen($data['upload_data']);
            $data['imagen'] = $this->Quiz_model->imagen($quiz_id);
        }

        //Salida JSON
        $this->output->set_content_type('application/json')->set_output(json_encode($data));
    }

// COMPATIBILIDAD CON LAS RESPUESTAS DEL CONTROLADOR ORIGINAL
//-----------------------------------------------------------------------------

    // Mantener los contratos existentes de la API y de las vistas antiguas.

    /**
     * AJAX
     * edita o crea registro en la tabla usuario_asignacion
     *
     * El tipo detalle 'Quiz' corresponde al tipo_asignacion_id = 3,
     * tabla: item.categoria_id = 16
     */
    function guardar_resultado_legacy()
    {

        $ua_id = $this->Quiz_model->guardar_resultado();

        $this->load->model('Evento_model');
        $this->Evento_model->guardar_fin_quiz($ua_id);

        //Salida JSON
        $this->output->set_content_type('application/json')->set_output(json_encode($ua_id));
    }

    /**
     * AJAX
     * Crea un registro en la tabla 'quiz_elemento'
     *
     */
    function guardar_elemento_legacy()
    {
        //Valor por defecto
        $qe_id = 0;

        //Si es una página existente
        if ( $this->input->post('quiz_id') > 0 ){
            //Construir el registro que se va a insertar
            $registro = array(
                'id_alfanumerico' => $this->input->post('id_alfanumerico'),
                'quiz_id' => $this->input->post('quiz_id'),
                'tipo_id' => $this->input->post('tipo_id'),
                'orden' => $this->input->post('orden'),
                'texto' => $this->input->post('texto'),
                'detalle' => $this->input->post('detalle'),
                'clave' => $this->input->post('clave'),
                'x' => $this->input->post('x'),
                'y' => $this->input->post('y'),
                'alto' => $this->input->post('alto'),
                'ancho' => $this->input->post('ancho')
            );

            $qe_id = $this->Quiz_model->guardar_elemento($registro);
        }

        //Respuesta
        $this->output->set_content_type('application/json')->set_output(json_encode($qe_id));
    }

    /**
     * Eliminar elemento, tabla quiz_elemento
     * 2021-05-14
     */
    function delete_element_legacy($quiz_id, $elemento_id)
    {
        $data['qty_deleted'] = $this->Quiz_model->delete_element($quiz_id, $elemento_id);
        $this->output->set_content_type('application/json')->set_output(json_encode($data));
    }
}
