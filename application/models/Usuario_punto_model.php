<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Usuario_punto_model extends CI_Model
{
    /** Reserva reutilizable; el tipo y el máximo proceden del flujo validado en servidor. */
    public function reservar_partida_miniapp($usuario_id, $tipo, $maximo = NULL)
    {
        $this->validar_partida_miniapp($usuario_id, $tipo, 1, 0, $maximo);
        $id = time();
        for ($intento = 0; $intento < 120 && $id <= 4294967295; $intento++, $id++) {
            $ok = $this->db->query('INSERT INTO usuario_punto
                (usuario_id, tipo_recurso, recurso_id, puntos, puntos_posibles, intentos, activo)
                VALUES (?, ?, ?, 0, ?, 0, 1) ON DUPLICATE KEY UPDATE id = id',
                array($usuario_id, $tipo, $id, $maximo));
            if (!$ok) throw new RuntimeException('No fue posible iniciar la partida.');
            if ($this->db->affected_rows() == 1) return $id;
        }
        throw new RuntimeException('Espera un momento antes de iniciar otra partida.');
    }

    /** Actualiza una reserva una sola vez. Un reintento confirma el mismo importe, sin reactivar filas. */
    public function completar_partida_miniapp($usuario_id, $tipo, $id, $puntos, $maximo = NULL)
    {
        $this->validar_partida_miniapp($usuario_id, $tipo, $id, $puntos, $maximo);
        $ok = $this->db->query('UPDATE usuario_punto SET puntos = ?, intentos = 1
            WHERE usuario_id = ? AND tipo_recurso = ? AND recurso_id = ?
            AND puntos = 0 AND puntos_posibles <=> ? AND intentos = 0',
            array($puntos, $usuario_id, $tipo, $id, $maximo));
        if (!$ok) throw new RuntimeException('No fue posible registrar los puntos.');
        $nuevo = $this->db->affected_rows() == 1;
        $row = $this->registro_recurso($usuario_id, $tipo, $id);
        if (!$row || (int)$row->intentos !== 1 || (int)$row->puntos !== (int)$puntos
            || ($row->puntos_posibles === NULL ? $maximo !== NULL : $maximo === NULL || (int)$row->puntos_posibles !== (int)$maximo)) {
            throw new RuntimeException('No se pudo confirmar el puntaje de la partida.');
        }
        return array('status' => 1, 'created' => $nuevo, 'saved_id' => (int)$row->id,
            'activo' => (int)$row->activo, 'puntos_registrados' => (int)$row->puntos,
            'puntos_posibles' => $maximo, 'intentos' => (int)$row->intentos,
            'puntos_agregados' => $nuevo && (int)$row->activo === 1 ? (int)$row->puntos : 0);
    }

    private function validar_partida_miniapp($usuario, $tipo, $id, $puntos, $maximo)
    {
        if (!$this->entero_valido($usuario, 1) || !$this->entero_valido($id, 1)
            || !$this->entero_valido($puntos, 0) || !is_string($tipo)
            || !preg_match('/^miniapp_[a-z0-9_]{1,22}$/D', $tipo)
            || ($maximo !== NULL && (!$this->entero_valido($maximo, 0) || (int)$puntos > (int)$maximo))) {
            throw new InvalidArgumentException('Datos de partida no válidos.');
        }
    }

    // Compatibilidad con los consumidores anteriores de Multiplicar.
    public function reservar_ciclo_multiplicar($usuario_id)
    {
        return $this->reservar_partida_miniapp($usuario_id, 'miniapp_multiplicar', 7);
    }

    public function completar_ciclo_multiplicar($usuario_id, $ciclo_id)
    {
        return $this->completar_partida_miniapp($usuario_id, 'miniapp_multiplicar', $ciclo_id, 7, 7);
    }

    /**
     * Registra una recompensa ya validada por el flujo de la actividad.
     * Por defecto un duplicado conserva el registro original.
     * Actualización: 2026-12-08. Permite reemplazar el monto por el último validado,
     * incluso cero, conservando activo, notas y fecha de creación.
     * Cada inserción inicia intentos en 1; cada reemplazo incrementa el contador.
     * Un duplicado sin reemplazo no cuenta otro intento. No deduplica reenvíos.
     * Actualización: 2026-12-08. Recibe puntos_posibles; NULL indica máximo desconocido.
     * Valida el límite y guarda ambos valores del mismo intento, sin calcularlos.
     * Implementación: 2026-12-06.
     */
    public function registrar($usuario_id, $tipo_recurso, $recurso_id, $puntos = 1, $actualizar_existente = FALSE, $puntos_posibles = NULL)
    {
        if (!$this->entero_valido($usuario_id, 1)
            || !$this->entero_valido($recurso_id, 1)
            || !$this->entero_valido($puntos, 0)
            || !is_string($tipo_recurso)
            || ($puntos_posibles !== NULL && (!$this->entero_valido($puntos_posibles, 0) || (int)$puntos > (int)$puntos_posibles))) {
            return $this->error('Datos de puntaje no válidos');
        }

        $tipo_recurso = strtolower(trim($tipo_recurso));
        if (!preg_match('/^[a-z][a-z0-9_]{0,29}$/D', $tipo_recurso)) {
            return $this->error('Tipo de recurso no válido');
        }

        // El índice único resuelve también solicitudes simultáneas.
        // El reemplazo es atómico: guarda el último valor recibido, nunca una suma o máximo.
        // No reactiva registros desactivados administrativamente.
        $duplicado = $actualizar_existente
            ? 'puntos = VALUES(puntos), puntos_posibles = VALUES(puntos_posibles), intentos = intentos + 1, editado = CURRENT_TIMESTAMP, editado_usuario_id = VALUES(usuario_id)'
            : 'id = id';
        $sql = 'INSERT INTO usuario_punto (usuario_id, tipo_recurso, recurso_id, puntos, puntos_posibles, intentos, activo)
                VALUES (?, ?, ?, ?, ?, 1, 1) ON DUPLICATE KEY UPDATE ' . $duplicado;
        $query = $this->db->query($sql, array($usuario_id, $tipo_recurso, $recurso_id, $puntos, $puntos_posibles));
        if (!$query) return $this->error('No fue posible registrar el puntaje');

        $created = ($this->db->affected_rows() == 1);
        $row = $this->registro_recurso($usuario_id, $tipo_recurso, $recurso_id);
        if (!$row) return $this->error('No fue posible consultar el puntaje registrado');

        return array(
            'status' => 1,
            'created' => $created,
            'updated' => !$created && (bool) $actualizar_existente,
            'saved_id' => (int) $row->id,
            'activo' => (int) $row->activo,
            'puntos_registrados' => (int) $row->puntos,
            'intentos' => (int) $row->intentos,
            'puntos_posibles' => $row->puntos_posibles === NULL ? NULL : (int) $row->puntos_posibles,
            // En un reemplazo no se anuncian todos los puntos como una nueva ganancia.
            'puntos_agregados' => $created ? (int) $row->puntos : 0,
            'message' => $created ? 'Puntaje registrado' : ($actualizar_existente ? 'Puntaje actualizado al último resultado' : 'El recurso ya tiene un puntaje registrado')
        );
    }

    /**
     * Devuelve el registro del recurso, incluso si está inactivo, o NULL.
     * Implementación: 2026-12-06.
     */
    public function registro_recurso($usuario_id, $tipo_recurso, $recurso_id)
    {
        if (!$this->entero_valido($usuario_id, 1)
            || !$this->entero_valido($recurso_id, 1)
            || !is_string($tipo_recurso)) return NULL;

        $query = $this->db->get_where('usuario_punto', array(
            'usuario_id' => $usuario_id,
            'tipo_recurso' => strtolower(trim($tipo_recurso)),
            'recurso_id' => $recurso_id
        ), 1);
        return $query ? $query->row() : NULL;
    }

    /**
     * Calcula el total de puntos activos del usuario.
     * Implementación: 2026-12-06.
     * Actualización: 2026-12-07. El modo estricto distingue un fallo de un total cero.
     * @param int|string $usuario_id Usuario cuyo total activo se consulta.
     * @param bool $estricto TRUE para lanzar una excepción ante entradas o consultas inválidas.
     * @return int Total activo; en modo compatible devuelve cero también ante errores.
     * @throws InvalidArgumentException Usuario inválido en modo estricto.
     * @throws RuntimeException Consulta fallida en modo estricto (requiere db_debug desactivado).
     */
    public function total_puntos($usuario_id, $estricto = FALSE)
    {
        if (!$this->entero_valido($usuario_id, 1)) {
            if ($estricto) throw new InvalidArgumentException('Usuario no válido para consultar puntos');
            return 0;
        }
        $query = $this->db->query(
            'SELECT COALESCE(SUM(puntos * activo), 0) AS total FROM usuario_punto WHERE usuario_id = ?',
            array($usuario_id)
        );
        $row = $query ? $query->row() : NULL;
        if (!$row || !isset($row->total)) {
            if ($estricto) throw new RuntimeException('No fue posible consultar el total de puntos');
            return 0;
        }
        return (int) $row->total;
    }

    /**
     * Lista los registros activos e inactivos con paginación.
     * Implementación: 2026-12-06.
     */
    public function listado($usuario_id, $limit = 20, $offset = 0)
    {
        if (!$this->entero_valido($usuario_id, 1)
            || !$this->entero_valido($limit, 1)
            || !$this->entero_valido($offset, 0)) return array();

        $query = $this->db->where('usuario_id', $usuario_id)
            ->order_by('creado', 'DESC')->order_by('id', 'DESC')
            ->get('usuario_punto', (int) $limit, (int) $offset);
        return $query ? $query->result() : array();
    }

    /**
     * Activa o desactiva un puntaje y registra la explicación del cambio.
     * Implementación: 2026-12-06.
     */
    public function cambiar_activo($id, $activo, $nota = '')
    {
        if (!in_array($activo, array(0, 1, '0', '1'), TRUE)) {
            return $this->error('El estado activo debe ser 0 o 1');
        }
        return $this->modificar($id, array('activo' => (int) $activo), $nota,
            ((int) $activo === 1) ? 'Activación del puntaje' : 'Desactivación del puntaje');
    }

    /**
     * Corrige los puntos y agrega una nota conservando las anteriores.
     * Implementación: 2026-12-06.
     */
    public function editar($id, $puntos, $nota = '')
    {
        if (!$this->entero_valido($puntos, 0)) return $this->error('Los puntos deben ser un entero no negativo');
        return $this->modificar($id, array('puntos' => (int) $puntos), $nota,
            'Edición de puntos: ' . (int) $puntos);
    }

    /**
     * Modifica puntos o estado y agrega la nota con fecha y responsable.
     * Implementación: 2026-12-06.
     */
    private function modificar($id, $datos, $nota, $accion)
    {
        if (!$this->entero_valido($id, 1) || !is_string($nota)) {
            return $this->error('Datos de edición no válidos');
        }

        $actor = $this->session->userdata('user_id');
        if (!$this->entero_valido($actor, 1)) $actor = $this->session->userdata('usuario_id');
        if (!$this->entero_valido($actor, 1)) return $this->error('No se identificó al responsable de la edición');

        $fecha = date('Y-m-d H:i:s');
        $texto = '[' . $fecha . ' | usuario ' . (int) $actor . '] ' . $accion;
        $nota = trim(str_replace(array("\r", "\n"), ' ', $nota));
        if ($nota !== '') $texto .= '. ' . $nota;

        $datos['editado'] = $fecha;
        $datos['editado_usuario_id'] = (int) $actor;
        $this->db->set('notas', "CONCAT(COALESCE(notas, ''), IF(COALESCE(notas, '') = '', '', CHAR(10)), "
            . $this->db->escape($texto) . ')', FALSE);
        // Límite en el UPDATE: evita superar un máximo cambiado concurrentemente.
        if (isset($datos['puntos'])) {
            $this->db->where('(puntos_posibles IS NULL OR puntos_posibles >= ' . (int)$datos['puntos'] . ')', NULL, FALSE);
        }
        if (!$this->db->where('id', $id)->update('usuario_punto', $datos)) {
            return $this->error('No fue posible modificar el puntaje');
        }
        // Un UPDATE sin cambios también es válido; distinguirlo de un ID inexistente.
        $query = $this->db->get_where('usuario_punto', array('id' => $id), 1);
        if (!$query || !$query->row()) return $this->error('El puntaje no existe');
        $row = $query->row();
        if (isset($datos['puntos']) && $row->puntos_posibles !== NULL && $datos['puntos'] > (int)$row->puntos_posibles) {
            return $this->error('Los puntos no pueden superar el máximo del recurso');
        }

        return array('status' => 1, 'saved_id' => (int) $id, 'message' => 'Puntaje actualizado');
    }

    /**
     * Valida un entero dentro del rango permitido para los campos de la tabla.
     * Implementación: 2026-12-06.
     */
    private function entero_valido($valor, $minimo)
    {
        if (!is_int($valor) && !is_string($valor)) return FALSE;
        return filter_var($valor, FILTER_VALIDATE_INT, array('options' => array(
            'min_range' => $minimo, 'max_range' => 4294967295
        ))) !== FALSE;
    }

    /**
     * Construye una respuesta de error con formato uniforme.
     * Implementación: 2026-12-06.
     */
    private function error($message)
    {
        return array('status' => 0, 'message' => $message);
    }
}
