<?php
// Uso CLI exclusivo. No expone credenciales ni admite parámetros desde la web.
if (PHP_SAPI !== 'cli') { http_response_code(403); exit; }
define('BASEPATH', dirname(__DIR__) . '/system/');
require dirname(__DIR__) . '/application/config/database.php';
mysqli_report(MYSQLI_REPORT_OFF);
$config = $db[$active_group];
$connection = mysqli_init();
$connection->options(MYSQLI_OPT_CONNECT_TIMEOUT, 3);
if (!@$connection->real_connect($config['hostname'], $config['username'], $config['password'], $config['database'], $config['port'] ?? 3306)) {
    fwrite(STDERR, 'No fue posible conectar a MySQL. Codigo: ' . mysqli_connect_errno() . PHP_EOL);
    exit(1);
}
$column = $connection->query("SHOW COLUMNS FROM usuario_punto LIKE 'puntos_posibles'");
if (!$column) { fwrite(STDERR, "No fue posible revisar la tabla usuario_punto.\n"); exit(1); }
if ($column->num_rows === 0) {
    $sql = file_get_contents(dirname(__DIR__) . '/resources/migrations/2026/20261208_usuario_punto_posibles.sql');
    if (!$connection->query($sql)) { fwrite(STDERR, 'No fue posible aplicar la migracion. Codigo: ' . $connection->errno . PHP_EOL); exit(1); }
    echo "Migracion aplicada: usuario_punto.puntos_posibles, valor inicial NULL.\n";
} else {
    echo "La columna puntos_posibles ya existe; no se modifican sus valores.\n";
}
$column = $connection->query("SHOW COLUMNS FROM usuario_punto LIKE 'puntos_posibles'")->fetch_assoc();
if (stripos($column['Type'], 'unsigned') === FALSE || $column['Null'] !== 'YES' || $column['Default'] !== NULL) {
    fwrite(STDERR, "La columna existente tiene una definicion diferente; revisar antes de continuar.\n"); exit(1);
}
echo "Verificado: maximo unsigned, nullable, predeterminado NULL.\n";
$connection->close();
