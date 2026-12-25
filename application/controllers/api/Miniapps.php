<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/** API de ciclos de práctica. La identidad proviene exclusivamente de la sesión. */
class Miniapps extends CI_Controller
{
    public function tablas_multiplicar($accion = 'estado')
    {
        if ($this->input->method(TRUE) !== 'POST') {
            $this->output->set_header('Allow: POST');
            return $this->respuesta(array('status' => 0, 'message' => 'Método no permitido.'), 405);
        }
        if (!$this->session->userdata('logged') || (int)$this->session->userdata('user_id') <= 0) {
            return $this->respuesta(array('status' => 0, 'message' => 'Inicia sesión para guardar tus puntos.'), 401);
        }
        $debug = $this->db->db_debug;
        try {
            if ($accion === 'saldo') return $this->respuesta(array_merge(array('status' => 1), $this->App_model->actualizar_puntos_sesion()));
            if (!in_array($accion, array('iniciar', 'responder', 'estado'), TRUE)) throw new InvalidArgumentException('Acción no válida.');
            $this->db->db_debug = FALSE;
            $this->load->model('Miniapp_model');
            $data = $this->Miniapp_model->procesar_tablas($accion, $this->input->post('ciclo_id'),
                $this->input->post('clave'), $this->input->post('numero'), $this->input->post('respuesta'));
            return $this->respuesta(array_merge($data, $this->App_model->actualizar_puntos_sesion()));
        } catch (InvalidArgumentException $e) {
            return $this->respuesta(array('status' => 0, 'message' => $e->getMessage()), 422);
        } catch (Throwable $e) {
            log_message('error', 'Tablas multiplicar: ' . $e->getMessage());
            return $this->respuesta(array('status' => 0, 'message' => 'No pudimos confirmar la partida. Reintenta para guardar tus puntos.'), 503);
        } finally { $this->db->db_debug = $debug; }
    }

    public function iniciar_multiplicar()
    {
        return $this->procesar(FALSE);
    }

    public function completar_multiplicar()
    {
        return $this->procesar(TRUE);
    }

    private function procesar($completar)
    {
        if ($this->input->method(TRUE) !== 'POST') {
            $this->output->set_header('Allow: POST');
            return $this->respuesta(array('status' => 0, 'message' => 'Método no permitido.'), 405);
        }
        if (!$this->session->userdata('logged') || (int)$this->session->userdata('user_id') <= 0) {
            return $this->respuesta(array('status' => 0, 'message' => 'Inicia sesión para guardar tus puntos.'), 401);
        }
        $debug = $this->db->db_debug;
        try {
            $this->db->db_debug = FALSE;
            $this->load->model('Miniapp_model');
            if ($completar) {
                $raw = $this->input->post('respuestas');
                if (!is_string($raw)) throw new InvalidArgumentException('Respuestas no válidas.');
                $respuestas = json_decode($raw, TRUE);
                if (json_last_error() !== JSON_ERROR_NONE || substr(ltrim($raw), 0, 1) !== '[') {
                    throw new InvalidArgumentException('Respuestas no válidas.');
                }
                $recompensa = $this->Miniapp_model->completar($this->input->post('ciclo_id'), $respuestas);
                $data = array('status' => 1, 'ciclo_id' => (int)$this->input->post('ciclo_id'), 'recompensa' => $recompensa);
                $data = array_merge($data, $this->App_model->actualizar_puntos_sesion());
            } else {
                $ciclo = $this->Miniapp_model->iniciar($this->input->post('clave'), $this->input->post('ciclo_id'));
                $data = array('status' => 1, 'ciclo_id' => $ciclo['id'], 'ejercicios' => $ciclo['ejercicios']);
                $data = array_merge($data, $this->App_model->actualizar_puntos_sesion());
            }
            return $this->respuesta($data);
        } catch (InvalidArgumentException $e) {
            return $this->respuesta(array('status' => 0, 'message' => $e->getMessage()), 422);
        } catch (Throwable $e) {
            log_message('error', 'Miniapps: ' . $e->getMessage());
            return $this->respuesta(array('status' => 0, 'message' => 'No pudimos guardar la partida. Vuelve a intentarlo.'), 503);
        } finally {
            $this->db->db_debug = $debug;
        }
    }

    private function respuesta($data, $status = 200)
    {
        return $this->output->set_status_header($status)->set_content_type('application/json')
            ->set_output(json_encode($data));
    }
}
