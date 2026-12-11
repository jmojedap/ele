<?php
define('BASEPATH', dirname(__DIR__) . '/system/');
define('APPPATH', dirname(__DIR__) . '/application/');
function log_message($level, $message) { }
function show_error($message) { throw new RuntimeException($message); }
class CI_Model { public $db; public $session; }
class PuntoTestSession {
    public $actor = 1001;
    function userdata($key) { return $key === 'user_id' ? $this->actor : NULL; }
}
function punto_check($ok, $label) {
    if (!$ok) throw new RuntimeException($label);
    echo 'OK: ', $label, PHP_EOL;
}
require BASEPATH . 'database/DB.php';
require APPPATH . 'models/Usuario_punto_model.php';
require APPPATH . 'config/database.php';
mysqli_report(MYSQLI_REPORT_OFF);
$config = $db[$active_group];
$config['hostname'] = '127.0.0.1';
$config['db_debug'] = FALSE;
$model = new Usuario_punto_model();
$model->db = DB($config);
$model->session = new PuntoTestSession();
// La tabla temporal oculta la permanente solo en esta conexión y desaparece al cerrar.
$schema = file_get_contents(dirname(__DIR__) . '/resources/migrations/2026/20261206_usuario_punto.sql');
punto_check($model->db->query(str_replace('CREATE TABLE usuario_punto', 'CREATE TEMPORARY TABLE usuario_punto', $schema)), 'tabla temporal aislada');
try {
    $migration = file_get_contents(dirname(__DIR__) . '/resources/migrations/2026/20261208_usuario_punto_intentos.sql');
    // Simular un registro previo para comprobar que la migración lo deja en cero.
    $model->db->query("INSERT INTO usuario_punto (usuario_id,tipo_recurso,recurso_id,puntos) VALUES (154,'quiz',7827,2)");
    punto_check($model->db->query($migration), 'migracion de intentos en tabla temporal');
    punto_check($model->db->query(file_get_contents(dirname(__DIR__) . '/resources/migrations/2026/20261208_usuario_punto_posibles.sql')), 'migracion de puntos posibles');
    punto_check($model->registro_recurso(154, 'quiz', 7827)->puntos_posibles === NULL, 'maximo historico desconocido');
    punto_check((int)$model->registro_recurso(154, 'quiz', 7827)->intentos === 0, 'registro historico comienza en cero');
    $legacy = $model->registrar(154, 'quiz', 7827, 3, TRUE);
    punto_check($legacy['intentos'] === 1 && $legacy['puntos_registrados'] === 3, 'primer intento contado del registro historico');
    punto_check($model->total_puntos(150) === 0, 'total inicial cero');
    $first = $model->registrar(150, 'quiz', 245, 10);
    punto_check($first['intentos'] === 1, 'primer registro cuenta un intento');
    punto_check($first['created'] && $first['puntos_agregados'] === 10, 'registro inicial');
    $id = $first['saved_id'];
    $model->db->where('id', $id)->update('usuario_punto', array('editado' => '2000-01-01 00:00:00'));
    $before = $model->registro_recurso(150, 'quiz', 245);
    $again = $model->registrar(150, ' QUIZ ', 245, 99);
    punto_check($again['intentos'] === 1, 'duplicado sin reemplazo no incrementa intentos');
    $after = $model->registro_recurso(150, 'quiz', 245);
    punto_check(!$again['created'] && $again['saved_id'] === $id && $again['puntos_agregados'] === 0 && $before == $after, 'duplicado conserva todos los campos');
    punto_check($model->cambiar_activo($id, 0, 'Cancelado por revisión')['status'] === 1, 'desactivar');
    punto_check($model->total_puntos(150) === 0, 'inactivo no suma');
    $inactive = $model->registro_recurso(150, 'quiz', 245);
    $again = $model->registrar(150, 'quiz', 245, 10);
    punto_check(!$again['created'] && $again['activo'] === 0 && $inactive == $model->registro_recurso(150, 'quiz', 245), 'duplicado no reactiva ni cambia notas');
    punto_check($model->editar($id, 15, "Corrección con 'comillas'")['status'] === 1, 'editar puntos');
    punto_check($model->total_puntos(150) === 0, 'editar no reactiva');
    $model->cambiar_activo($id, 1, 'Revisado');
    $row = $model->registro_recurso(150, 'quiz', 245);
    punto_check($model->total_puntos(150) === 15 && (int)$row->editado_usuario_id === 1001, 'reactivación y auditoría');
    punto_check(strpos($row->notas, 'Cancelado por revisión') !== FALSE && strpos($row->notas, "Corrección con 'comillas'") !== FALSE && substr_count($row->notas, "\n") === 2, 'notas conservadas y escapadas');
    $model->registrar(150, 'quiz', 246, 20);
    $model->registrar(151, 'quiz', 245, 10);
    $model->registrar(150, 'cuestionario', 245, 10);
    punto_check($model->total_puntos(150) === 45 && $model->total_puntos(151) === 10, 'aislamiento por usuario y tipo de recurso');
    $page = $model->listado(150, 1, 1);
    punto_check(count($page) === 1 && (int)$page[0]->recurso_id === 246 && count($model->listado(150)) === 3, 'orden y paginación');
    punto_check($model->editar($id, -1)['status'] === 0 && $model->registrar(150, 'quiz', 250, -1)['status'] === 0, 'rechazo de puntos negativos');
    punto_check($model->cambiar_activo($id, 2)['status'] === 0 && $model->registrar(0, 'quiz', 245)['status'] === 0 && $model->editar($id, '1.5')['status'] === 0, 'validación de entradas');
    punto_check($model->editar(999999, 10)['status'] === 0 && $model->registro_recurso(150, 'quiz', 999) === NULL, 'registros inexistentes');
    $model->session->actor = NULL;
    punto_check($model->editar($id, 100)['status'] === 0 && $model->cambiar_activo($id, 0)['status'] === 0, 'edición requiere responsable');
    $model->session->actor = 1001;
    $default = $model->registrar(152, 'quiz', 7827);
    punto_check($default['puntos_registrados'] === 1, 'valor predeterminado un punto');
    $first = $model->registrar(153, 'quiz', 7827, 2, TRUE);
    $attempts = 1;
    $original = $model->registro_recurso(153, 'quiz', 7827);
    foreach (array(3, 1, 0, 0, 2) as $points) {
        $reply = $model->registrar(153, 'quiz', 7827, $points, TRUE);
        punto_check($reply['intentos'] === ++$attempts, 'cada resultado suma un intento, incluido cero y reenvio igual');
        $latest = $model->registro_recurso(153, 'quiz', 7827);
        punto_check($reply['status'] === 1 && !$reply['created'] && $reply['updated'] && $reply['puntos_registrados'] === $points, 'ultimo puntaje, incluso menor, igual y cero');
        punto_check($model->total_puntos(153) === $points && $latest->id === $original->id && $latest->creado === $original->creado, 'sin duplicar ni sumar; conserva identidad y creacion');
    }
    $model->cambiar_activo($first['saved_id'], 0, 'Revision');
    $notes = $model->registro_recurso(153, 'quiz', 7827)->notas;
    $model->registrar(153, 'quiz', 7827, 3, TRUE);
    $latest = $model->registro_recurso(153, 'quiz', 7827);
    punto_check((int)$latest->intentos === $attempts + 1, 'tambien cuenta intento en registro inactivo');
    punto_check((int)$latest->puntos === 3 && (int)$latest->activo === 0 && $latest->notas === $notes && $model->total_puntos(153) === 0, 'reemplazo no reactiva ni borra notas');
    $result = $model->registrar(155, 'quiz', 7827, 3, TRUE, 5);
    punto_check($result['puntos_posibles'] === 5 && $result['puntos_registrados'] === 3 && $result['intentos'] === 1, 'persistir obtenido y posible del mismo intento');
    $result = $model->registrar(155, 'quiz', 7827, 1, TRUE, 3);
    punto_check($result['puntos_posibles'] === 3 && $result['puntos_registrados'] === 1 && $result['intentos'] === 2, 'reemplazar ambos valores si cambia el recurso');
    foreach (array(-1, '1.5', 4294967296, 0) as $invalid) {
        punto_check($model->registrar(155, 'quiz', 7827, 1, TRUE, $invalid)['status'] === 0, 'rechazar maximo invalido o menor que obtenido');
    }
    punto_check((int)$model->registro_recurso(155, 'quiz', 7827)->intentos === 2, 'rechazo no incrementa intentos');
    punto_check($model->editar($result['saved_id'], 4, 'No debe guardarse')['status'] === 0, 'edicion administrativa respeta el maximo');
    punto_check((int)$model->registro_recurso(155, 'quiz', 7827)->puntos === 1, 'rechazo de edicion no cambia puntos');
    punto_check($model->editar($result['saved_id'], 3)['status'] === 1, 'edicion hasta el maximo permitida');
    $result = $model->registrar(155, 'quiz', 7827, 0, TRUE, 0);
    punto_check($result['puntos_posibles'] === 0 && $result['puntos_registrados'] === 0, 'maximo cero diferente de desconocido');
    echo 'Todas las comprobaciones pasaron.', PHP_EOL;
} finally {
    $model->db->query('DROP TEMPORARY TABLE usuario_punto');
    $model->db->close();
}
