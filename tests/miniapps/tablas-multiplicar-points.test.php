<?php
// php tests/miniapps/tablas-multiplicar-points.test.php
define('BASEPATH', __DIR__);
class CI_Model {}
require __DIR__ . '/../../application/models/Miniapp_model.php';
require __DIR__ . '/../../application/models/Usuario_punto_model.php';
function check($value, $message) { if (!$value) throw new RuntimeException($message); }
class SessionFixture {
    public $data = array('user_id' => 42);
    function userdata($key) { return isset($this->data[$key]) ? $this->data[$key] : NULL; }
    function set_userdata($key, $value) { $this->data[$key] = $value; }
}
class DbFixture {
    public $rows = array(), $affected = 0;
    public $failBeforeWrite = FALSE, $loseAfterWrite = FALSE;
    function query($sql, $args) {
        $this->affected = 0;
        if (strpos($sql, 'INSERT') === 0) {
            list($uid, $type, $id, $max) = $args;
            if (!isset($this->rows[$id])) {
                $this->rows[$id] = (object)array('id' => count($this->rows) + 1, 'tipo_recurso' => $type, 'recurso_id' => $id, 'puntos_posibles' => $max, 'usuario_id' => $uid, 'puntos' => 0, 'intentos' => 0, 'activo' => 1);
                $this->affected = 1;
            }
        } else {
            if ($this->failBeforeWrite) { $this->failBeforeWrite = FALSE; return FALSE; }
            list($points, $uid, $type, $id, $max) = $args;
            if (isset($this->rows[$id]) && !$this->rows[$id]->intentos && $this->rows[$id]->usuario_id === $uid && $this->rows[$id]->tipo_recurso === $type && $this->rows[$id]->puntos_posibles === $max) {
                $this->rows[$id]->puntos = $points; $this->rows[$id]->intentos = 1; $this->affected = 1;
                if ($this->loseAfterWrite) { $this->loseAfterWrite = FALSE; throw new RuntimeException('Connection lost after commit'); }
            }
        }
        return TRUE;
    }
    function affected_rows() { return $this->affected; }
    function get_where($table, $filters, $limit) {
        $matches = array_filter($this->rows, function ($row) use ($filters) {
            foreach ($filters as $key => $value) if ($row->$key != $value) return FALSE;
            return TRUE;
        });
        $row = $matches ? reset($matches) : NULL;
        return new class($row) {
            private $value;
            function __construct($row) { $this->value = $row; }
            function row() { return $this->value; }
        };
    }
}
$m = new Miniapp_model();
$m->session = new SessionFixture(); $m->db = new DbFixture();
$m->Usuario_punto_model = new Usuario_punto_model();
$m->Usuario_punto_model->db = $m->db;
$m->load = new class { function model($name) {} };
function callGame($action, $id = NULL, $key = 'fixture_key', $number = NULL, $answer = NULL) {
    global $m; return $m->procesar_tablas($action, $id, $key, $number, $answer);
}
$p = callGame('iniciar'); $id = $p['ciclo_id'];
check($p['restante'] > 59000 && $p['restante'] <= 60000, 'New server rounds last 60 seconds');
check(callGame('iniciar')['ciclo_id'] === $id, 'Start must deduplicate');
$answer = (string)($p['ejercicio']['a'] * $p['ejercicio']['b']);
check(callGame('responder', $id, NULL, 1, '0')['puntos'] === 0, 'Wrong answer');
check(callGame('responder', $id, NULL, 1, $answer)['puntos'] === 1, 'Correct answer');
check(callGame('responder', $id, NULL, 1, $answer)['puntos'] === 1, 'Duplicate answer');
$m->session->data['user_id'] = 99;
try { callGame('estado', $id); throw new RuntimeException('Foreign round accepted'); } catch (InvalidArgumentException $expected) {}
$m->session->data['user_id'] = 42;
$m->session->data[Miniapp_model::TABLAS_SESION][$id]['fin'] = microtime(TRUE) - 1;
$p = callGame('estado', $id);
check($p['guardada'] && $m->db->rows[$id]->puntos === 1, 'Reward saved');
callGame('estado', $id); callGame('responder', $id, NULL, 2, '100');
check($m->db->rows[$id]->puntos === 1 && $m->db->rows[$id]->intentos === 1, 'Reward immutable');
$p = callGame('iniciar', NULL, 'second_fixture'); $second = $p['ciclo_id'];
$m->session->data[Miniapp_model::TABLAS_SESION][$second]['fin'] = microtime(TRUE) - 1;
callGame('responder', $second, NULL, 1, (string)($p['ejercicio']['a'] * $p['ejercicio']['b']));
check($m->db->rows[$second]->puntos === 0 && $m->db->rows[$second]->intentos === 1, 'Late answer rejected, zero round saved');
check(array_sum(array_map(function ($r) { return $r->puntos; }, $m->db->rows)) === 1, 'Rounds accumulate independently');
$expectedTotal = 1;
foreach (array(2, 3, 0, 4, 1) as $round => $points) {
    $key = 'sequence_fixture_' . $round;
    $p = callGame('iniciar', NULL, $key); $roundId = $p['ciclo_id'];
    check(callGame('iniciar', NULL, $key)['ciclo_id'] === $roundId, 'Reload keeps round ID');
    for ($n = 1; $n <= $points; $n++) {
        $answer = (string)($p['ejercicio']['a'] * $p['ejercicio']['b']);
        $p = callGame('responder', $roundId, NULL, $n, $answer);
        check($p['puntos'] === $n, 'Question scored once');
        check(callGame('responder', $roundId, NULL, $n, $answer)['puntos'] === $n, 'Lost answer response can be retried');
        check(callGame('iniciar', NULL, $key)['puntos'] === $n, 'Reload preserves points');
    }
    $m->session->data[Miniapp_model::TABLAS_SESION][$roundId]['fin'] = microtime(TRUE) - 1;
    if ($round === 0) $m->db->failBeforeWrite = TRUE;
    if ($round === 1) $m->db->loseAfterWrite = TRUE;
    if ($round <= 1) {
        try { callGame('estado', $roundId); throw new LogicException('Failure injection did not occur'); }
        catch (RuntimeException $expected) { check(!($expected instanceof LogicException), 'Expected write failure'); }
        check(!$m->session->data[Miniapp_model::TABLAS_SESION][$roundId]['guardada'], 'Failed response keeps recovery pending');
    }
    $p = callGame('estado', $roundId);
    check($p['guardada'], 'Retry confirms reward');
    $expectedTotal += $points;
    for ($retry = 0; $retry < 5; $retry++) {
        callGame('estado', $roundId);
        callGame('iniciar', NULL, $key);
        check($m->db->rows[$roundId]->intentos === 1, 'Reload/retry never adds an attempt');
        check(array_sum(array_map(function ($r) { return $r->puntos; }, $m->db->rows)) === $expectedTotal, 'Accumulated total remains exact');
    }
    echo 'Partida de ' . $points . ' puntos; total ' . $expectedTotal . "; cinco recargas/reintentos sin duplicados.\n";
}
echo "OK: reserva, deduplicación, validación, identidad, cierre, reintentos y acumulación (base simulada).\n";

// Una reserva antigua pendiente sobrevive al límite de partidas confirmadas.
$pending = callGame('iniciar', NULL, 'legacy_pending_kept'); $pendingId = $pending['ciclo_id'];
$deadline = $m->session->data[Miniapp_model::TABLAS_SESION][$pendingId]['fin'];
for ($i = 0; $i < 32; $i++) {
    $p = callGame('iniciar', NULL, 'pruning_fixture_' . $i);
    $m->session->data[Miniapp_model::TABLAS_SESION][$p['ciclo_id']]['fin'] = microtime(TRUE) - 1;
    callGame('estado', $p['ciclo_id']);
}
check(isset($m->session->data[Miniapp_model::TABLAS_SESION][$pendingId]), 'Pending round survives pruning');
check($m->session->data[Miniapp_model::TABLAS_SESION][$pendingId]['fin'] === $deadline, 'Pruning preserves pending deadline');
// Una petición nueva recupera la misma sesión usando exclusivamente Miniapp_model.
$previous = $m;
$m = new Miniapp_model();
$m->session = $previous->session; $m->db = $previous->db;
$m->Usuario_punto_model = $previous->Usuario_punto_model; $m->load = $previous->load;
$resumed = callGame('iniciar', NULL, 'legacy_pending_kept');
check($resumed['ciclo_id'] === $pendingId && $resumed['ejercicio'] === $pending['ejercicio'], 'Shared model recovers pending ID and question');
check($m->session->data[Miniapp_model::TABLAS_SESION][$pendingId]['fin'] === $deadline, 'Recovery preserves original deadline');
$m->session->data[Miniapp_model::TABLAS_SESION][$pendingId]['fin'] = microtime(TRUE) - 1;
$balance = array_sum(array_map(function ($r) { return $r->puntos; }, $m->db->rows));
for ($retry = 0; $retry < 3; $retry++) check(callGame('estado', $pendingId)['guardada'], 'Recovered round can be confirmed repeatedly');
check($m->db->rows[$pendingId]->intentos === 1, 'Recovered round saved exactly once');
check(array_sum(array_map(function ($r) { return $r->puntos; }, $m->db->rows)) === $balance, 'Recovery and retries do not duplicate balance');
echo "OK: Miniapp_model recupera pendientes y confirma recompensas sin duplicados.\n";
