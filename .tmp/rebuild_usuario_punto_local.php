<?php
// Recuperación expresamente limitada a la tabla de puntos de la base local de pruebas.
if (PHP_SAPI !== 'cli' || (!in_array('--rebuild-local-test', $argv, TRUE) && !in_array('--inspect-local-test', $argv, TRUE) && !in_array('--repair-dictionary-local-test', $argv, TRUE))) exit(1);
define('BASEPATH', dirname(__DIR__) . '/system/');
define('APPPATH', dirname(__DIR__) . '/application/');
function log_message($level, $message) {}
function show_error($message) { throw new RuntimeException($message); }
require BASEPATH . 'database/DB.php';
require APPPATH . 'config/database.php';
$config = $db[$active_group];
if (!in_array($config['hostname'], array('localhost', '127.0.0.1'), TRUE) || $config['database'] !== 'platafor_ele4') {
    throw new RuntimeException('Se rechazó una configuración que no es la base local autorizada.');
}
$config['hostname'] = '127.0.0.1';
$config['db_debug'] = FALSE;
mysqli_report(MYSQLI_REPORT_OFF);
$connection = DB($config);
if (!$connection->conn_id) throw new RuntimeException('MySQL no está disponible.');
function executeRestore($connection, $sql) {
    $result = $connection->query($sql);
    if (!$result) {
        $error = $connection->error();
        throw new RuntimeException($error['message']);
    }
    return $result;
}
try {
    $database = executeRestore($connection, 'SELECT DATABASE() AS nombre')->row()->nombre;
    if ($database !== 'platafor_ele4') throw new RuntimeException('Base de datos no autorizada.');
    if (in_array('--inspect-local-test', $argv, TRUE)) {
        $tables = executeRestore($connection, "SHOW TABLES LIKE 'usuario_punto'")->result_array();
        echo 'Tabla presente: ', $tables ? 'sí' : 'no', PHP_EOL;
        if ($tables) {
            foreach (executeRestore($connection, 'CHECK TABLE usuario_punto')->result_array() as $result) {
                echo $result['Msg_type'], ': ', $result['Msg_text'], PHP_EOL;
            }
            echo 'Registros: ', executeRestore($connection, 'SELECT COUNT(*) AS cantidad FROM usuario_punto')->row()->cantidad, PHP_EOL;
        }
        return;
    }
    $base = file_get_contents(dirname(__DIR__) . '/resources/migrations/2026/20261206_usuario_punto.sql');
    // Consolidar las dos migraciones antes de crear: evita una tabla parcialmente actualizada.
    $schema = str_replace('puntos INT UNSIGNED NOT NULL,',
        "puntos INT UNSIGNED NOT NULL,\n    puntos_posibles INT UNSIGNED NULL DEFAULT NULL,\n    intentos INT UNSIGNED NOT NULL DEFAULT 0,", $base, $replacements);
    if ($replacements !== 1) throw new RuntimeException('No se reconoció el esquema original.');
    if (in_array('--repair-dictionary-local-test', $argv, TRUE)) {
        // Procedimiento de MariaDB: reponer la definición .frm ausente para que DROP limpie el diccionario.
        $dataPath = realpath(executeRestore($connection, 'SELECT @@datadir AS ruta')->row()->ruta);
        if (strtolower(str_replace('\\', '/', $dataPath)) !== 'd:/xampp/mysql/data') throw new RuntimeException('Directorio de datos no autorizado.');
        $folder = realpath($dataPath . '/platafor_ele4');
        if (!$folder || dirname($folder) !== $dataPath) throw new RuntimeException('Directorio de base no autorizado.');
        $helper = 'usuario_punto_rebuild_definition';
        $exists = executeRestore($connection, "SELECT TABLE_NAME FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA = 'platafor_ele4' AND TABLE_NAME = 'usuario_punto_rebuild_definition'")->row();
        if ($exists) throw new RuntimeException('La definición auxiliar ya existe; no se sobrescribe.');
        executeRestore($connection, str_replace('CREATE TABLE usuario_punto (', 'CREATE TABLE ' . $helper . ' (', $schema));
        try {
            $source = $folder . DIRECTORY_SEPARATOR . $helper . '.frm';
            $target = $folder . DIRECTORY_SEPARATOR . 'usuario_punto.frm';
            if (!is_file($source) || file_exists($target)) throw new RuntimeException('No se puede reponer la definición ausente de forma segura.');
            $backupDir = dirname(__DIR__) . '/.tmp/usuario_punto_recovery';
            if (!is_dir($backupDir)) mkdir($backupDir, 0777, TRUE);
            $orphan = $folder . DIRECTORY_SEPARATOR . 'usuario_punto.ibd';
            if (is_file($orphan) && !copy($orphan, $backupDir . '/usuario_punto_antes_reparacion_' . time() . '.ibd')) throw new RuntimeException('Falló el respaldo del archivo huérfano.');
            if (!copy($source, $target)) throw new RuntimeException('No se pudo reponer la definición.');
            executeRestore($connection, 'DROP TABLE usuario_punto');
            echo "Referencia huérfana retirada mediante DROP TABLE.\n";
        } finally {
            executeRestore($connection, 'DROP TABLE usuario_punto_rebuild_definition');
        }
        return;
    }
    executeRestore($connection, 'DROP TABLE IF EXISTS usuario_punto');
    echo "Tabla dañada retirada de la base local autorizada.\n";
    executeRestore($connection, $schema);
    $columns = executeRestore($connection, 'SHOW COLUMNS FROM usuario_punto')->result_array();
    foreach (array('puntos_posibles', 'intentos', 'activo') as $name) {
        if (!in_array($name, array_column($columns, 'Field'), TRUE)) throw new RuntimeException('Falta columna ' . $name);
    }
    $count = executeRestore($connection, 'SELECT COUNT(*) AS cantidad FROM usuario_punto')->row()->cantidad;
    if ((int)$count !== 0) throw new RuntimeException('La tabla reconstruida no está vacía.');
    foreach (executeRestore($connection, 'CHECK TABLE usuario_punto')->result_array() as $result) {
        echo $result['Msg_type'], ': ', $result['Msg_text'], PHP_EOL;
        if ($result['Msg_type'] === 'error') throw new RuntimeException('Falló la comprobación de la tabla.');
    }
    echo "usuario_punto reconstruida con el esquema actualizado. Registros: 0.\n";
} finally { $connection->close(); }
