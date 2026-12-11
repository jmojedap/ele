<?php
// Prueba temporal: usa el modelo y el driver reales en una BD local desechable.
define('BASEPATH', dirname(__DIR__) . '/system/');
define('APPPATH', dirname(__DIR__) . '/application/');
define('URL_UPLOADS', 'https://example.invalid/uploads/');
function log_message($level, $message) { }
function show_error($message) { throw new RuntimeException($message); }
class CI_Model { }
require BASEPATH . 'database/DB.php';
require APPPATH . 'models/Db_model.php';
require APPPATH . 'models/File_model.php';
mysqli_report(MYSQLI_REPORT_OFF);
class TestInput {
    public $values = array('table_id' => 2000, 'related_1' => 59133, 'album_id' => 10);
    function post($key) { return isset($this->values[$key]) ? $this->values[$key] : NULL; }
}
class TestPml {
    function if_strlen($value, $fallback) { return strlen((string) $value) ? $value : $fallback; }
}
class TestFileModel extends File_model {
    public $unlinked = FALSE;
    function unlink($folder, $file_name) { $this->unlinked = TRUE; return 1; }
}
function model_for($name) {
    $model = new TestFileModel();
    $model->db = DB(array('dbdriver' => 'mysqli', 'hostname' => '127.0.0.1', 'port' => 3306,
        'username' => 'root', 'password' => '', 'database' => $name, 'db_debug' => FALSE,
        'char_set' => 'utf8', 'dbcollat' => 'utf8_general_ci', 'pconnect' => FALSE));
    $model->Db_model = new Db_model();
    $model->Db_model->db = $model->db;
    $model->input = new TestInput();
    $model->pml = new TestPml();
    return $model;
}
function check($condition, $message) {
    if (!$condition) throw new RuntimeException($message);
}
function upload_fixture() {
    return array('file_name' => 'test.pdf', 'file_ext' => '.pdf', 'client_name' => 'test.pdf',
        'file_type' => 'application/pdf', 'is_image' => 0, 'user_id' => 1);
}
function group_rows($db, $table = 2000, $related = 59133, $album = 10) {
    return $db->query('SELECT id, position FROM files WHERE table_id = ? AND related_1 = ? AND album_id = ? ORDER BY position, id',
        array($table, $related, $album))->result_array();
}
function consecutive($rows) {
    $positions = array_map('intval', array_column($rows, 'position'));
    return $positions === (count($rows) ? range(0, count($rows) - 1) : array());
}
function lock_is_free($other, $lock) {
    $statement = $other->prepare('SELECT IS_FREE_LOCK(?)');
    $statement->bind_param('s', $lock);
    $statement->execute();
    return intval($statement->get_result()->fetch_row()[0]) === 1;
}
if (isset($argv[1]) && $argv[1] === 'worker') {
    $model = model_for($argv[2]);
    for ($i = 0; $i < 12; $i++) {
        $id = $model->insert(upload_fixture());
        check($id > 0, 'concurrent insert failed');
        check($model->update_position($id, 0)['status'] === 1, 'concurrent reorder failed');
        if ($i % 2 === 0) check($model->delete_rows($id) === 1, 'concurrent delete failed');
    }
    echo "worker OK\n";
    exit(0);
}
$name = 'codex_file_position_' . getmypid() . '_' . bin2hex(random_bytes(4));
check(preg_match('/^codex_file_position_[0-9]+_[a-f0-9]{8}$/', $name), 'unsafe temporary DB name');
$admin = new mysqli('127.0.0.1', 'root', '', '', 3306);
check($admin->query('CREATE DATABASE `' . $name . '`'), 'cannot create isolated local DB');
try {
    $model = model_for($name);
    $db = $model->db;
    $other = new mysqli('127.0.0.1', 'root', '', $name, 3306);
    check($db->query('CREATE TABLE files (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        table_id INT UNSIGNED NOT NULL DEFAULT 0, related_1 INT UNSIGNED NOT NULL DEFAULT 0,
        album_id INT UNSIGNED NOT NULL DEFAULT 0, position SMALLINT UNSIGNED NOT NULL DEFAULT 0,
        file_name VARCHAR(255) NOT NULL DEFAULT "", ext VARCHAR(10) NOT NULL DEFAULT "",
        keywords VARCHAR(100) NOT NULL DEFAULT "", title VARCHAR(255) NOT NULL DEFAULT "",
        folder VARCHAR(20) NOT NULL DEFAULT "", url VARCHAR(255) NOT NULL DEFAULT "",
        url_thumbnail VARCHAR(255) NOT NULL DEFAULT "", type VARCHAR(100) NOT NULL DEFAULT "",
        is_image TINYINT NOT NULL DEFAULT 0, meta TEXT,
        integer_1 INT NOT NULL DEFAULT 0, updated_at DATETIME, updater_id INT,
        created_at DATETIME, creator_id INT
    ) ENGINE=MyISAM'), 'cannot create fixture files');
    check($db->query('CREATE TABLE post (id INT PRIMARY KEY, imagen_id INT, url_image VARCHAR(255), url_thumbnail VARCHAR(255)) ENGINE=MyISAM'), 'post fixture');
    $duplicates = array(0,1,2,3,4,4,5,5,6,6,7,8,9,10,11,12,13);
    foreach ($duplicates as $id => $position) $db->insert('files', array('id' => $id + 1, 'table_id' => 2000, 'related_1' => 59133, 'album_id' => 10, 'position' => $position));
    foreach (range(0,4) as $position) $db->insert('files', array('id' => 101 + $position, 'table_id' => 2000, 'related_1' => 59133, 'album_id' => 20, 'position' => $position));
    foreach (range(0,2) as $position) $db->insert('files', array('id' => 201 + $position, 'table_id' => 1000, 'related_1' => 59133, 'album_id' => 10, 'position' => $position));
    $album20 = group_rows($db, 2000, 59133, 20);
    $table1000 = group_rows($db, 1000, 59133, 10);
    check($model->update_position(17, 3)['status'] === 1, 'reorder corrupted album');
    $rows = group_rows($db);
    check(consecutive($rows) && intval($rows[3]['id']) === 17, 'photo pattern not normalized/moved');
    check($album20 === group_rows($db, 2000, 59133, 20), 'reorder changed other album');
    check($table1000 === group_rows($db, 1000, 59133, 10), 'reorder changed other table');
    echo "PASS photo duplicates, requested order, isolation\n";

    $db->insert('post', array('id' => 1, 'imagen_id' => 103, 'url_image' => 'old', 'url_thumbnail' => 'old'));
    check($model->delete_rows(103) === 1, 'delete fixture');
    check(group_rows($db) === $rows, 'deleting other album changed target');
    check(consecutive(group_rows($db, 2000, 59133, 20)), 'delete did not close gaps');
    check(intval($db->query('SELECT imagen_id FROM post WHERE id=1')->row()->imagen_id) === 0, 'related post not cleared');
    $db->query('UPDATE files SET position=8 WHERE id=105');
    check($model->delete_rows(101) === 1 && consecutive(group_rows($db, 2000, 59133, 20)), 'delete with preexisting holes');
    echo "PASS delete isolation, existing holes, related records\n";

    $model->input->values['album_id'] = 30;
    $db->insert('files', array('table_id' => 2000, 'related_1' => 59133, 'album_id' => 30, 'position' => 2));
    check($model->get_position($model->input->values) === 3, 'MAX+1 required');
    $id = $model->insert(upload_fixture());
    check($id > 0 && consecutive(group_rows($db, 2000, 59133, 30)), 'insert did not repair holes');
    check(count(group_rows($db, 2000, 59133, 30)) === 2, 'insert count');
    $model->input->values['album_id'] = 40;
    check($model->get_position($model->input->values) === 0, 'empty album must start at 0');
    check($model->insert(upload_fixture()) > 0 && consecutive(group_rows($db, 2000, 59133, 40)), 'empty album insert');
    echo "PASS insert normalization, MAX+1, empty album\n";

    check($model->update(1, array('position' => 4))['status'] === 1, 'generic position update');
    check(intval(group_rows($db)[4]['id']) === 1 && consecutive(group_rows($db)), 'generic position bypassed reorder');
    check($model->update(1, array('album_id' => 20))['status'] === 1, 'move album');
    $destination = group_rows($db, 2000, 59133, 20);
    check(consecutive(group_rows($db)) && consecutive($destination), 'move album left gaps');
    check(intval(end($destination)['id']) === 1, 'move without position must append');
    check($model->update(1, array('album_id' => 10, 'position' => 2))['status'] === 1, 'move album with position');
    check(consecutive(group_rows($db, 2000, 59133, 20)) && intval(group_rows($db)[2]['id']) === 1, 'move target position');
    echo "PASS generic edits and moving between albums\n";

    $lock = 'files_position_' . sha1($name . ':');
    $before = group_rows($db);
    foreach (array(-1, 9999, '2abc') as $invalid) check($model->update_position(1, $invalid)['status'] === 0, 'invalid position accepted');
    check($model->update_position(99999, 0)['status'] === 0, 'missing file accepted');
    check($before === group_rows($db) && lock_is_free($other, $lock), 'invalid/missing leaked lock or wrote');
    check($model->update(1, array('album_id' => 20, 'position' => 9999))['status'] === 0, 'invalid move accepted');
    check($before === group_rows($db), 'invalid move wrote data');
    check($model->update_position(1, 2)['status'] === 1, 'no-op reorder should succeed');
    echo "PASS input validation, no-op, lock release\n";

    check($db->query("CREATE TRIGGER fail_position BEFORE UPDATE ON files FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='intentional test failure'"), 'failure trigger');
    check($model->update_position(1, 0)['status'] === 0 && lock_is_free($other, $lock), 'SQL failure returned success/leaked lock');
    $db->query('DROP TRIGGER fail_position');
    echo "PASS SQL failure and lock release\n";

    $statement = $other->prepare('SELECT GET_LOCK(?, 0)');
    $statement->bind_param('s', $lock); $statement->execute();
    check(intval($statement->get_result()->fetch_row()[0]) === 1, 'cannot hold lock from other connection');
    check($model->delete(1, array('role' => 1, 'user_id' => 1)) === 0 && !$model->unlinked, 'timeout removed physical file');
    check($before === group_rows($db), 'timeout wrote data');
    $statement = $other->prepare('SELECT RELEASE_LOCK(?)');
    $statement->bind_param('s', $lock); $statement->execute();
    echo "PASS lock contention timeout without filesystem deletion\n";

    $model->input->values['album_id'] = 10;
    $workers = array();
    for ($i = 0; $i < 4; $i++) {
        $pipes = array();
        $process = proc_open(array(PHP_BINARY, __FILE__, 'worker', $name), array(0 => array('pipe','r'), 1 => array('pipe','w'), 2 => array('pipe','w')), $pipes);
        check(is_resource($process), 'cannot start worker'); fclose($pipes[0]);
        $workers[] = array($process, $pipes);
    }
    foreach ($workers as $worker) {
        $stdout = stream_get_contents($worker[1][1]); $stderr = stream_get_contents($worker[1][2]);
        fclose($worker[1][1]); fclose($worker[1][2]);
        check(proc_close($worker[0]) === 0, 'worker failure: ' . $stdout . $stderr);
    }
    check(count(group_rows($db)) === count($before) + 24 && consecutive(group_rows($db)), 'concurrent operations corrupted positions');
    check(lock_is_free($other, $lock), 'concurrency leaked lock');
    check($table1000 === group_rows($db, 1000, 59133, 10), 'concurrency changed unrelated group');
    echo "PASS four concurrent processes: 48 inserts, 48 reorders, 24 deletes on MyISAM\n";
    $other->close(); $db->close();
} finally {
    $admin->query('DROP DATABASE `' . $name . '`');
    $admin->close();
    echo "Temporary database removed\n";
}
