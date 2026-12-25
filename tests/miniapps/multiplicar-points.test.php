<?php
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
// Ejecutar: D:\xampp\php\php.exe tests/miniapps/multiplicar-points.test.php
// Solo escribe en una tabla TEMPORARY que oculta usuario_punto en esta conexión.
define('BASEPATH', dirname(__DIR__, 2) . '/system/');
define('APPPATH', dirname(__DIR__, 2) . '/application/');
function log_message($level, $message) {}
function is_php($version) { return version_compare(PHP_VERSION, $version, '>='); }
function show_error($message) { throw new RuntimeException($message); }
#[AllowDynamicProperties] class CI_Model { function __construct() {} }
#[AllowDynamicProperties] class CI_Controller {}
require BASEPATH . 'database/DB.php';
require APPPATH . 'config/database.php';
require APPPATH . 'models/Usuario_punto_model.php';
require APPPATH . 'models/Miniapp_model.php';
require APPPATH . 'models/App_model.php';
require APPPATH . 'controllers/api/Miniapps.php';
mysqli_report(MYSQLI_REPORT_OFF);
$config = $db[$active_group];
$config['hostname'] = '127.0.0.1';
$config['db_debug'] = FALSE;
$memory = in_array('--memory', $argv, TRUE);
$permanentRollback = in_array('--permanent-rollback', $argv, TRUE);
if ($memory && $permanentRollback) throw new RuntimeException('La prueba de tabla original requiere MySQL real.');
$connection = $memory ? new MemoryPointsConnection() : DB($config);
if (!$memory && !$connection->conn_id) throw new RuntimeException('MySQL local no está disponible para la prueba de integración.');
$checks = 0;
function check($value, $label) { global $checks; $checks++; if (!$value) throw new RuntimeException($label); }
class PracticeSession {
    public $values = array('logged' => TRUE, 'user_id' => 42);
    function userdata($key) { return $this->values[$key] ?? NULL; }
    function set_userdata($key, $value) { $this->values[$key] = $value; }
}
class PracticeInput {
    public $values = array(), $method = 'POST';
    function post($key) { return $this->values[$key] ?? NULL; }
    function method($upper) { return $this->method; }
}
class PracticeOutput {
    public $status, $data;
    function set_status_header($status) { $this->status = $status; return $this; }
    function set_header($header) { return $this; }
    function set_content_type($type) { return $this; }
    function set_output($json) { $this->data = json_decode($json, TRUE); return $this; }
}
class PracticeLoad { function model($model) {} }
/** Doble para probar los contratos sin MySQL; ejecutar sin --memory comprueba el SQL real. */
class MemoryPointsRows {
    private $rows;
    function __construct($rows) { $this->rows = $rows; }
    function row() { return $this->rows ? (object)$this->rows[0] : NULL; }
    function result_array() { return $this->rows; }
}
class MemoryPointsConnection {
    public $db_debug = FALSE, $rows = array(), $affected = 0, $filters = array();
    function query($sql, $args = array()) {
        $this->affected = 0;
        if (strpos($sql, 'SHOW INDEX') === 0) return new MemoryPointsRows(array_map(function($column, $index) {
            return array('Non_unique' => 0, 'Key_name' => 'uq_usuario_recurso', 'Seq_in_index' => $index + 1, 'Column_name' => $column);
        }, array('usuario_id', 'tipo_recurso', 'recurso_id'), array(0, 1, 2)));
        if (strpos($sql, 'CREATE TEMPORARY') === 0 || strpos($sql, 'DROP TEMPORARY') === 0) return TRUE;
        if (strpos($sql, 'INSERT INTO usuario_punto') === 0) {
            check(strpos($sql, 'ON DUPLICATE KEY UPDATE id = id') !== FALSE, 'Reserva conserva el duplicado');
            $key = implode(':', array_slice($args, 0, 3));
            if (!isset($this->rows[$key])) {
                $this->rows[$key] = array('id' => count($this->rows) + 1, 'usuario_id' => $args[0],
                    'tipo_recurso' => $args[1], 'recurso_id' => $args[2], 'puntos' => 0, 'puntos_posibles' => $args[3], 'intentos' => 0, 'activo' => 1);
                $this->affected = 1;
            }
            return TRUE;
        }
        if (strpos($sql, 'UPDATE usuario_punto') === 0) {
            check(strpos($sql, 'AND puntos = 0 AND puntos_posibles <=> ? AND intentos = 0') !== FALSE, 'Recompensa condicionada a reserva sin completar');
            $key = implode(':', array_slice($args, 1, 3));
            if (isset($this->rows[$key]) && $this->rows[$key]['puntos'] === 0 && $this->rows[$key]['intentos'] === 0 && $this->rows[$key]['puntos_posibles'] === $args[4]) {
                $this->rows[$key]['puntos'] = $args[0];
                $this->rows[$key]['intentos'] = 1;
                $this->affected = 1;
            }
            return TRUE;
        }
        if (strpos($sql, 'SELECT COALESCE(SUM') === 0) {
            $total = 0;
            foreach ($this->rows as $row) if ($row['usuario_id'] === $args[0]) $total += $row['puntos'] * $row['activo'];
            return new MemoryPointsRows(array(array('total' => $total)));
        }
        throw new RuntimeException('Consulta no cubierta por el doble de prueba.');
    }
    function affected_rows() { return $this->affected; }
    function get_where($table, $filters, $limit) {
        return new MemoryPointsRows(array_values(array_filter($this->rows, function($row) use ($filters) {
            foreach ($filters as $key => $value) if ($row[$key] != $value) return FALSE;
            return TRUE;
        })));
    }
    function where($key, $value) { $this->filters[$key] = $value; return $this; }
    function update($table, $values) {
        foreach ($this->rows as &$row) {
            $match = TRUE;
            foreach ($this->filters as $key => $value) if ($row[$key] != $value) $match = FALSE;
            if ($match) $row = array_merge($row, $values);
        }
        $this->filters = array();
        return TRUE;
    }
    function close() {}
}
function fixture($connection, $session = NULL) {
    $api = new Miniapps();
    $api->db = $connection;
    $api->session = $session ?: new PracticeSession();
    $api->input = new PracticeInput();
    $api->output = new PracticeOutput();
    $api->load = new PracticeLoad();
    foreach (array('Miniapp_model', 'Usuario_punto_model', 'App_model') as $name) $api->$name = new $name();
    foreach (array('Miniapp_model', 'Usuario_punto_model', 'App_model') as $name) {
        foreach (array('db', 'session', 'load', 'Usuario_punto_model') as $property) $api->$name->$property = $api->$property;
    }
    return $api;
}
function beginCycle($api, $key) {
    $api->input->values = array('clave' => $key);
    $api->iniciar_multiplicar();
    check($api->output->status === 200, 'Inicio exitoso');
    return $api->output->data;
}
function finishCycle($api, $cycle) {
    $answers = array_map(function($exercise) { return $exercise['a'] * $exercise['b']; }, $cycle['ejercicios']);
    $api->input->values = array('ciclo_id' => $cycle['ciclo_id'], 'respuestas' => json_encode($answers),
        'usuario_id' => 999, 'puntos' => 999);
    $api->completar_multiplicar();
    return $api->output->data;
}

// --temporary-only permite comprobar el SQL aunque la tabla permanente esté averiada.
// En ese modo también verifica el índice, pero sobre la tabla temporal una vez creada.
$temporaryOnly = in_array('--temporary-only', $argv, TRUE);
function verifyPointsIndex($connection) {
    $indexQuery = $connection->query('SHOW INDEX FROM usuario_punto');
    if (!$indexQuery) {
        $error = $connection->error();
        throw new RuntimeException('No se pudo verificar el índice de usuario_punto: ' . ($error['message'] ?? 'error SQL'));
    }
    $unique = array();
    foreach ($indexQuery->result_array() as $index) if ((int)$index['Non_unique'] === 0) {
        $unique[$index['Key_name']][(int)$index['Seq_in_index']] = $index['Column_name'];
    }
    check(in_array(array(1 => 'usuario_id', 2 => 'tipo_recurso', 3 => 'recurso_id'), $unique, TRUE), 'Índice único disponible');
}
if (!$temporaryOnly) verifyPointsIndex($connection);
if ($permanentRollback) {
    $baseline = (int)$connection->query('SELECT COUNT(*) AS cantidad FROM usuario_punto')->row()->cantidad;
    if ($baseline !== 0) throw new RuntimeException('Esta prueba sobre la tabla original exige una tabla de pruebas vacía.');
    if (!$connection->trans_begin()) throw new RuntimeException('No se pudo iniciar la transacción aislada.');
} else {
$temporary = $connection->query('CREATE TEMPORARY TABLE usuario_punto (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, usuario_id INT UNSIGNED NOT NULL,
    tipo_recurso VARCHAR(30) NOT NULL, recurso_id INT UNSIGNED NOT NULL,
    puntos INT UNSIGNED NOT NULL, puntos_posibles INT UNSIGNED NULL,
    intentos INT UNSIGNED NOT NULL DEFAULT 0, activo TINYINT UNSIGNED NOT NULL DEFAULT 1,
    notas TEXT NULL, creado DATETIME DEFAULT CURRENT_TIMESTAMP,
    editado DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    editado_usuario_id INT UNSIGNED NULL,
    UNIQUE KEY uq_usuario_recurso (usuario_id, tipo_recurso, recurso_id)
) ENGINE=InnoDB');
if (!$temporary) {
    $error = $connection->error();
    throw new RuntimeException('No se pudo crear la tabla temporal de prueba: ' . ($error['message'] ?? 'error SQL'));
}
check($temporary, 'Tabla temporal aislada');
}
try {
    if ($temporaryOnly) verifyPointsIndex($connection);
    $api = fixture($connection);
    $api->session->values['logged'] = FALSE;
    $api->iniciar_multiplicar();
    check($api->output->status === 401, 'Inicio exige sesión');
    $api->completar_multiplicar();
    check($api->output->status === 401, 'Recompensa exige sesión');
    $api->session->values['logged'] = TRUE;
    $api->input->method = 'GET';
    $api->iniciar_multiplicar();
    check($api->output->status === 405, 'Solo POST');
    $api->input->method = 'POST';
    $first = beginCycle($api, 'inicio_prueba_001');
    check($first['puntos_actualizados'] === TRUE && $first['puntos_actuales'] === 0, 'Inicio incluye el saldo confirmado de la cuenta');
    $same = beginCycle($api, 'inicio_prueba_001');
    check($first === $same, 'Reintento de inicio conserva ID y ejercicios');
    check($first['ciclo_id'] >= time() - 2 && $first['ciclo_id'] <= time() + 120, 'ID Unix de servidor');
    check($api->Usuario_punto_model->total_puntos(42) === 0, 'Iniciar no concede puntos');
    foreach ($first['ejercicios'] as $index => $ex) {
        $carry = $ex['a'] % 10 * $ex['b'] >= 10;
        check($index === 0 ? !$carry && $ex['a'] * $ex['b'] < 100 : ($index === 1 ? $carry && $ex['a'] * $ex['b'] < 100 : $ex['a'] * $ex['b'] >= 100), 'Un ejercicio oficial de cada tipo');
    }
    $api->input->values = array('ciclo_id' => $first['ciclo_id'], 'respuestas' => '[0,0,0]');
    $api->completar_multiplicar();
    check($api->output->status === 422 && $api->Usuario_punto_model->total_puntos(42) === 0, 'Resultados incorrectos no puntúan');
    $other = fixture($connection);
    $other->session->values['user_id'] = 99;
    finishCycle($other, $first);
    check($other->output->status === 422, 'Otro usuario no puede canjear el ID');
    $reward = finishCycle($api, $first);
    check($reward['recompensa']['puntos_agregados'] === 7 && $reward['puntos_actuales'] === 7, 'Primer ciclo suma siete puntos reales');
    echo 'Primer ciclo: +7; total: ', $reward['puntos_actuales'], PHP_EOL;
    $again = finishCycle($api, $first);
    check($again['recompensa']['puntos_agregados'] === 0 && $again['puntos_actuales'] === 7, 'Reenvío no duplica puntos');
    check($again['recompensa']['intentos'] === 1, 'Reenvío no incrementa intentos');
    echo 'Reintento del primer ciclo: +0; total: ', $again['puntos_actuales'], PHP_EOL;
    $second = beginCycle($api, 'inicio_prueba_002');
    check($second['puntos_actualizados'] === TRUE && $second['puntos_actuales'] === 7, 'El nuevo ciclo conserva el saldo acumulado anterior');
    check($second['ciclo_id'] !== $first['ciclo_id'], 'IDs distintos aunque el reloj coincida');
    foreach ($second['ejercicios'] as $index => $ex) check($ex !== $first['ejercicios'][$index], 'No repite ejercicio del ciclo anterior');
    $reward2 = finishCycle($api, $second);
    check($reward2['puntos_actuales'] === 14 && $reward2['recompensa']['puntos_agregados'] === 7, 'Dos ciclos acumulan catorce');
    echo 'Segundo ciclo: +7; total: ', $reward2['puntos_actuales'], PHP_EOL;
    finishCycle($api, $first);
    check($api->output->data['puntos_actuales'] === 14, 'Reenvío antiguo tampoco duplica');
    $secondRetry = finishCycle($api, $second);
    check($secondRetry['recompensa']['puntos_agregados'] === 0 && $secondRetry['puntos_actuales'] === 14, 'Reenvío del segundo ciclo tampoco duplica');
    echo 'Reintentos de ambos ciclos: +0; total: ', $secondRetry['puntos_actuales'], PHP_EOL;
    $api->input->values = array('ciclo_id' => $first['ciclo_id']);
    $api->iniciar_multiplicar();
    $resumed = $api->output->data;
    check($api->output->status === 200 && $resumed['ciclo_id'] === $first['ciclo_id'], 'Reanudar conserva el ID solicitado');
    check($resumed['ejercicios'] === $first['ejercicios'], 'Reanudar conserva los ejercicios oficiales');
    check($resumed['puntos_actualizados'] === TRUE && $resumed['puntos_actuales'] === 14, 'Reanudar consulta el saldo actual, no el saldo histórico del ciclo');
    // Una sesión distinta del MISMO usuario recibe otra reserva, incluso antes de completar ninguna.
    $third = beginCycle($api, 'inicio_prueba_003');
    $parallel = fixture($connection);
    $fourth = beginCycle($parallel, 'inicio_prueba_004');
    check($fourth['ciclo_id'] !== $third['ciclo_id'], 'Reservas aisladas entre sesiones del mismo usuario');
    $connection->where('usuario_id', 42)->where('tipo_recurso', 'miniapp_multiplicar')->where('recurso_id', $third['ciclo_id'])->update('usuario_punto', array('activo' => 0));
    $disabled = finishCycle($api, $third);
    check($disabled['recompensa']['activo'] === 0 && $disabled['puntos_actuales'] === 14, 'No reactiva ni suma recompensas desactivadas');
    check($api->Usuario_punto_model->total_puntos(999) === 0, 'Usuario y puntos falsificados en POST se ignoran');
    // Formatos anteriores a la refactorización: no se migran IDs, nombres ni plazos.
    $legacyCycle = beginCycle($api, 'legacy_multiplicar');
    unset($api->session->values[Miniapp_model::SESION][$legacyCycle['ciclo_id']]['guardada']);
    $legacyReward = finishCycle($api, $legacyCycle);
    check($legacyReward['puntos_actuales'] === 21, 'Ciclo antiguo sin indicador conserva su recompensa');
    finishCycle($api, $legacyCycle);
    check($api->output->data['puntos_actuales'] === 21, 'Ciclo antiguo completado solo una vez');

    $legacyId = $api->Usuario_punto_model->reservar_partida_miniapp(42, Miniapp_model::TABLAS_TIPO);
    $deadline = microtime(TRUE) + 15;
    $legacy = array('id' => $legacyId, 'usuario' => 42, 'clave' => 'legacy_tablas', 'fin' => $deadline,
        'puntos' => 2, 'numero' => 3, 'ejercicio' => array('a' => 8, 'b' => 4), 'guardada' => FALSE);
    $api->session->values[Miniapp_model::TABLAS_SESION] = array($legacyId => $legacy);
    $api->input->values = array('clave' => 'legacy_tablas');
    $api->tablas_multiplicar('iniciar');
    $resumed = $api->output->data;
    check($api->output->status === 200 && $resumed['ciclo_id'] === $legacyId && $resumed['puntos'] === 2, 'Ruta Tablas recupera la partida anterior');
    check($resumed['ejercicio'] === $legacy['ejercicio'] && $resumed['numero'] === 3, 'Conserva pregunta y avance');
    check($api->session->values[Miniapp_model::TABLAS_SESION][$legacyId]['fin'] === $deadline, 'No reinicia el plazo al reanudar');
    $api->session->values[Miniapp_model::TABLAS_SESION][$legacyId]['fin'] = microtime(TRUE) - 1;
    $api->input->values = array('ciclo_id' => $legacyId, 'puntos' => 999, 'usuario_id' => 999);
    for ($i = 0; $i < 3; $i++) {
        $api->tablas_multiplicar('estado');
        check($api->output->status === 200 && $api->output->data['guardada'] && $api->output->data['puntos_actuales'] === 23, 'Tablas suma dos puntos una sola vez');
    }

    // El SQL se confirmó antes de perder su respuesta; la sesión sigue indicando pendiente.
    $lostId = $api->Usuario_punto_model->reservar_partida_miniapp(42, Miniapp_model::TABLAS_TIPO);
    $api->Usuario_punto_model->completar_partida_miniapp(42, Miniapp_model::TABLAS_TIPO, $lostId, 3);
    $legacy['id'] = $lostId; $legacy['clave'] = 'legacy_lost_response';
    $legacy['puntos'] = 3; $legacy['fin'] = microtime(TRUE) - 1;
    $api->session->values[Miniapp_model::TABLAS_SESION][$lostId] = $legacy;
    $api->input->values = array('ciclo_id' => $lostId);
    $api->tablas_multiplicar('estado');
    check($api->output->status === 200 && $api->output->data['guardada'] && $api->output->data['puntos_actuales'] === 26, 'Confirmación perdida reconoce SQL anterior sin duplicarlo');
    $row = $api->Usuario_punto_model->registro_recurso(42, Miniapp_model::TABLAS_TIPO, $lostId);
    check((int)$row->intentos === 1 && (int)$row->puntos === 3, 'Reintentos conservan intentos y monto');

    $api->input->method = 'GET'; $api->tablas_multiplicar('estado');
    check($api->output->status === 405, 'Tablas conserva exigencia POST');
    $api->input->method = 'POST'; $api->session->values['logged'] = FALSE;
    $api->tablas_multiplicar('estado'); check($api->output->status === 401, 'Tablas conserva autenticación');
    $api->session->values['logged'] = TRUE;
    echo 'OK: ', $checks, $memory ? ' comprobaciones de contratos API con almacenamiento simulado.' :
        ($permanentRollback ? ' comprobaciones de API y SQL real sobre la tabla original.' : ' comprobaciones de API y SQL real, sin modificar puntos permanentes.'), PHP_EOL;
} finally {
    if ($permanentRollback) {
        if (!$connection->trans_rollback()) throw new RuntimeException('No se confirmó la reversión de los datos de prueba.');
        $remaining = (int)$connection->query('SELECT COUNT(*) AS cantidad FROM usuario_punto')->row()->cantidad;
        check($remaining === $baseline, 'La tabla original vuelve a quedar vacía tras revertir la prueba');
        echo 'Datos de prueba revertidos. Registros en usuario_punto: ', $remaining, PHP_EOL;
        $api->input->values = array('ciclo_id' => $first['ciclo_id']);
        $api->iniciar_multiplicar();
        check($api->output->status === 422, 'Una sesión antigua no reanuda reservas eliminadas al restaurar la tabla');
        echo 'Sesiones con reservas eliminadas: recuperación detectada correctamente.', PHP_EOL;
    } else {
        $connection->query('DROP TEMPORARY TABLE usuario_punto');
    }
    $connection->close();
}
