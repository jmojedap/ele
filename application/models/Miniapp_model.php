<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/** Gestión compartida de partidas y reglas de cada actividad; persistencia en Usuario_punto_model. */
class Miniapp_model extends CI_Model
{
    const TIPO = 'miniapp_multiplicar';
    const SESION = 'miniapp_multiplicar_ciclos';
    const TABLAS_SESION = 'tablas_multiplicar_partidas';
    const TABLAS_TIPO = 'miniapp_tablas_multiplicar';

    /** Reanuda un ciclo propio o crea uno; la clave de inicio deduplica respuestas de red perdidas. */
    public function iniciar($clave, $reanudar = NULL)
    {
        $usuario = (int) $this->session->userdata('user_id');
        $ciclos = $this->partidas('multiplicar');
        if ($reanudar !== NULL) return $this->ciclo($reanudar);
        $this->validar_clave($clave);
        $existente = $this->buscar_clave('multiplicar', $clave);
        if ($existente !== NULL) return $this->ciclo($existente);
        $anterior = $ciclos ? end($ciclos)['ejercicios'] : array();
        $ejercicios = array();
        for ($tipo = 1; $tipo <= 3; $tipo++) {
            $opciones = array();
            for ($a = 10; $a <= 99; $a++) for ($b = 2; $b <= 9; $b++) {
                $llevada = ($a % 10) * $b >= 10;
                $valido = $tipo === 1 ? !$llevada && $a * $b < 100
                    : ($tipo === 2 ? $llevada && $a * $b < 100 : $a * $b >= 100);
                if ($valido && (!isset($anterior[$tipo - 1]) || $anterior[$tipo - 1] !== array('a' => $a, 'b' => $b))) {
                    $opciones[] = array('a' => $a, 'b' => $b);
                }
            }
            $ejercicios[] = $opciones[random_int(0, count($opciones) - 1)];
        }
        $this->load->model('Usuario_punto_model');
        $id = $this->reservar('multiplicar');
        $ciclo = array('id' => $id, 'usuario_id' => $usuario, 'clave' => $clave, 'ejercicios' => $ejercicios);
        $this->guardar_partida('multiplicar', $ciclo);
        return $ciclo;
    }

    /** El ID recibido no autoriza por sí solo: debe existir en la sesión del usuario actual. */
    public function ciclo($id)
    {
        return $this->partida('multiplicar', $id);
    }

    /** Valida los tres resultados con los operandos de sesión; jamás acepta puntos del navegador. */
    public function completar($id, $respuestas)
    {
        $ciclo = $this->ciclo($id);
        if (!is_array($respuestas) || array_keys($respuestas) !== array(0, 1, 2)) {
            throw new InvalidArgumentException('Completa los tres retos antes de registrar los puntos.');
        }
        foreach ($ciclo['ejercicios'] as $index => $ejercicio) {
            if (!is_int($respuestas[$index]) || $respuestas[$index] !== $ejercicio['a'] * $ejercicio['b']) {
                throw new InvalidArgumentException('Revisa los resultados de la partida.');
            }
        }
        $this->load->model('Usuario_punto_model');
        $recompensa = $this->Usuario_punto_model->completar_partida_miniapp($ciclo['usuario_id'], self::TIPO, $ciclo['id'], 7, 7);
        $ciclo['guardada'] = TRUE;
        $this->guardar_partida('multiplicar', $ciclo);
        return $recompensa;
    }

    /** Registro cerrado: las rutas públicas nunca seleccionan clases ni claves de sesión arbitrarias. */
    private function configuracion($app)
    {
        $apps = array(
            'multiplicar' => array('sesion' => self::SESION, 'tipo' => self::TIPO, 'propietario' => 'usuario_id', 'maximo' => 7),
            'tablas_multiplicar' => array('sesion' => self::TABLAS_SESION, 'tipo' => self::TABLAS_TIPO, 'propietario' => 'usuario', 'maximo' => NULL)
        );
        if (!isset($apps[$app])) throw new InvalidArgumentException('Miniapp no válida.');
        return $apps[$app];
    }

    private function partidas($app)
    {
        $config = $this->configuracion($app);
        $partidas = $this->session->userdata($config['sesion']);
        return is_array($partidas) ? $partidas : array();
    }

    private function validar_clave($clave)
    {
        if (!is_string($clave) || !preg_match('/^[a-zA-Z0-9_-]{8,80}$/D', $clave)) {
            throw new InvalidArgumentException('Inicio de partida no válido.');
        }
    }

    private function buscar_clave($app, $clave)
    {
        $config = $this->configuracion($app);
        foreach ($this->partidas($app) as $p) {
            if ($p[$config['propietario']] === (int)$this->session->userdata('user_id') && $p['clave'] === $clave) return $p['id'];
        }
        return NULL;
    }

    private function partida($app, $id)
    {
        $config = $this->configuracion($app);
        $id = filter_var($id, FILTER_VALIDATE_INT, array('options' => array('min_range' => 1, 'max_range' => 4294967295)));
        $partidas = $this->partidas($app);
        $usuario = (int)$this->session->userdata('user_id');
        if ($id === FALSE || !isset($partidas[$id]) || $partidas[$id][$config['propietario']] !== $usuario) {
            throw new InvalidArgumentException('La partida ya no está disponible. Inicia una nueva.');
        }
        $this->load->model('Usuario_punto_model');
        if (!$this->Usuario_punto_model->registro_recurso($usuario, $config['tipo'], $id)) {
            throw new InvalidArgumentException('La partida ya no está disponible. Inicia una nueva.');
        }
        return $partidas[$id];
    }

    private function reservar($app)
    {
        $config = $this->configuracion($app);
        $this->load->model('Usuario_punto_model');
        return $this->Usuario_punto_model->reservar_partida_miniapp((int)$this->session->userdata('user_id'), $config['tipo'], $config['maximo']);
    }

    private function guardar_partida($app, $partida)
    {
        $config = $this->configuracion($app);
        $partidas = $this->partidas($app);
        // Una pendiente antigua recién confirmada debe contar entre las últimas confirmadas,
        // aunque se haya iniciado antes de otras 30 partidas. Mantenerla permite reintentar el cierre.
        if (!empty($partida['guardada'])) unset($partidas[$partida['id']]);
        $partidas[$partida['id']] = $partida;
        // Las partidas antiguas sin indicador se consideran pendientes: no se pierden durante la migración.
        $confirmadas = array_filter($partidas, function ($p) { return !empty($p['guardada']); });
        foreach (array_slice(array_keys($confirmadas), 0, max(0, count($confirmadas) - 30)) as $old) unset($partidas[$old]);
        $this->session->set_userdata($config['sesion'], $partidas);
    }

    public function procesar_tablas($accion, $id, $clave, $numero, $respuesta)
    {
        if (!in_array($accion, array('iniciar', 'responder', 'estado'), TRUE)) throw new InvalidArgumentException('Acción no válida.');
        $usuario = (int)$this->session->userdata('user_id');
        $partidas = $this->partidas('tablas_multiplicar');
        $this->load->model('Usuario_punto_model');
        if ($accion === 'iniciar') {
            $this->validar_clave($clave);
            $id = $this->buscar_clave('tablas_multiplicar', $clave);
            if ($id === NULL) {
                $id = $this->reservar('tablas_multiplicar');
                $partidas[$id] = array('id' => $id, 'usuario' => $usuario, 'clave' => $clave,
                    'fin' => microtime(TRUE) + 60, 'puntos' => 0, 'numero' => 1,
                    'ejercicio' => $this->sortear_tablas(), 'guardada' => FALSE);
            }
        }
        if ($accion === 'iniciar' && isset($partidas[$id])) $this->guardar_partida('tablas_multiplicar', $partidas[$id]);
        $p = $this->partida('tablas_multiplicar', $id);
        $id = $p['id'];
        $correcta = NULL;
        if ($accion === 'responder' && !$p['guardada'] && microtime(TRUE) < $p['fin']) {
            $numero = filter_var($numero, FILTER_VALIDATE_INT);
            if (!is_string($respuesta) || !preg_match('/^[0-9]{1,3}$/D', $respuesta)) throw new InvalidArgumentException('Respuesta no válida.');
            if ($numero === $p['numero']) {
                $correcta = (int)$respuesta === $p['ejercicio']['a'] * $p['ejercicio']['b'];
                if ($correcta) {
                    $p['puntos']++;
                    $p['numero']++;
                    $p['ejercicio'] = $this->sortear_tablas($p['ejercicio']);
                }
            }
        }
        // Guardar el avance antes del SQL permite reintentar después de un fallo de base de datos.
        $this->guardar_partida('tablas_multiplicar', $p);
        $restante = max(0, (int)ceil(($p['fin'] - microtime(TRUE)) * 1000));
        if ($restante === 0 && !$p['guardada']) {
            $this->Usuario_punto_model->completar_partida_miniapp($usuario, self::TABLAS_TIPO, $id, $p['puntos']);
            $p['guardada'] = TRUE;
            $this->guardar_partida('tablas_multiplicar', $p);
        }
        return array('status' => 1, 'ciclo_id' => $id, 'ejercicio' => $p['ejercicio'], 'numero' => $p['numero'],
            'puntos' => $p['puntos'], 'restante' => $restante, 'guardada' => $p['guardada'], 'correcta' => $correcta);
    }

    private function sortear_tablas($anterior = NULL)
    {
        $opciones = array();
        for ($a = 1; $a <= 10; $a++) for ($b = 1; $b <= 10; $b++) {
            if (!$anterior || $anterior['a'] !== $a || $anterior['b'] !== $b) $opciones[] = array('a' => $a, 'b' => $b);
        }
        return $opciones[random_int(0, count($opciones) - 1)];
    }
}
