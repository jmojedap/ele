# Módulo de puntos

Implementación inicial: **2026-12-06**. Documentación: **2026-12-08**.

Este documento describe el alcance acordado y la implementación disponible para que otro agente pueda continuar el desarrollo en este proyecto CodeIgniter 3.

## Objetivo y reglas acordadas

Reconocer los aciertos finales del usuario. El tipo 1 calcula `correctas × Quiz_model::puntos_por_respuesta_correcta(1)`, configurado en **1 punto por respuesta correcta**. La validación devuelve `puntos_calculados`; la API registra el monto después del guardado académico. Desde 2026-12-08, cada intento reemplaza el puntaje del mismo quiz, aunque sea menor o cero.

- La identidad del puntaje es la combinación `usuario_id + tipo_recurso + recurso_id`.
- Resolver nuevamente un quiz actualiza el mismo registro con el último puntaje. No suma intentos ni conserva el máximo. Otros recursos mantienen el comportamiento de no reemplazo salvo que soliciten explícitamente actualizar.
- Un registro desactivado sigue ocupando esa combinación y no se reactiva al repetir el recurso.
- Los puntos son enteros no negativos. Para cancelar una recompensa se utiliza `activo = 0`; para restablecerla administrativamente, `activo = 1`.
- El total se calcula sumando `puntos * activo`.
- Las ediciones conservan las notas anteriores y agregan una explicación con fecha y responsable.
- Usuario, tipo de recurso y recurso permanecen fijos después del registro. Para corregir un recurso equivocado se desactiva el registro y se registra el correcto.
- Los puntos de participación se mantienen separados de las calificaciones académicas.

El diseño mantiene una sola fila por usuario y recurso. En quices refleja el intento más reciente: 2 → 3 → 1 → 0 deja 0 puntos, sin acumular los intentos. Conserva el contador de intentos, sin historial de puntajes ni versiones de reglas. Tampoco incluye reinicios por año o temporada: la unicidad actual se mantiene durante toda la existencia del registro.

## Estado de implementación

| Componente | Estado |
| --- | --- |
| Tabla `usuario_punto` | Creada y verificada en la base local `platafor_ele4` durante la implementación inicial. |
| Modelo `Usuario_punto_model` | Implementado con seis funciones públicas y comentarios fechados `2026-12-06`. |
| Variable de sesión `puntos_actuales` | Implementada en `Esp::session_data_app()` el 2026-12-07; carga el total al iniciar sesión. La API lo refresca después de validar un quiz y procesar su recompensa. |
| Pruebas funcionales | Ejecutadas satisfactoriamente con el driver real y una tabla temporal aislada. |
| Integración con resolución de quices | Implementada para el tipo 1 en `api/Quices::validar_resultado()`, después de validar y guardar el resultado en el servidor. |
| Presentación del total y recompensa en pantalla | Recompensa nueva informada en el modal del tipo 1. El header Monster muestra `puntos_actuales` de la sesión junto a una estrella dorada. |
| Pantallas o endpoints administrativos de puntos | Pendientes. |
| Despliegue de la tabla en otros entornos | No verificado; comprobar cada destino antes de aplicar el SQL. |

## Archivos

- [Modelo](../application/models/Usuario_punto_model.php).
- [SQL de creación local](../resources/migrations/2026/20261206_usuario_punto.sql).
- [Comprobaciones locales](../.tmp/usuario_punto_checks.php).
- [Pruebas de integración de la API con dependencias simuladas](../.tmp/quiz-points-integration.php).
- [Pruebas del modal y reintento](../.tmp/quiz-points-view.cjs).

`resources/migrations/` está excluido por el `.gitignore` actual. El SQL se reproduce completo en este documento para que un agente que reciba el repositorio pueda recuperar el esquema. El script de comprobaciones está en `.tmp/` y debe comprobarse su disponibilidad antes de usarlo.

## Base de datos

La tabla es autónoma, utiliza InnoDB y no contiene referencias a `evento`. `usuario_id` y `recurso_id` son referencias lógicas que debe validar la aplicación. No hay claves foráneas hacia las tablas existentes, que en la revisión local utilizaban MyISAM.

```sql
CREATE TABLE usuario_punto (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,

    usuario_id INT UNSIGNED NOT NULL,
    tipo_recurso VARCHAR(30) NOT NULL,
    recurso_id INT UNSIGNED NOT NULL,

    puntos INT UNSIGNED NOT NULL,
    puntos_posibles INT UNSIGNED NULL DEFAULT NULL,
    intentos INT UNSIGNED NOT NULL DEFAULT 0,
    activo TINYINT UNSIGNED NOT NULL DEFAULT 1,
    notas TEXT NULL,

    creado DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    editado DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,
    editado_usuario_id INT UNSIGNED NULL,

    PRIMARY KEY (id),
    UNIQUE KEY uq_usuario_recurso (
        usuario_id,
        tipo_recurso,
        recurso_id
    ),
    CONSTRAINT chk_usuario_punto_activo
        CHECK (activo IN (0, 1))
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci;
```

El esquema se verificó inicialmente en MariaDB 10.4.32. Este SQL crea una tabla nueva; no es una actualización de una tabla existente ni un script que deba ejecutarse repetidamente.

| Campo | Significado |
| --- | --- |
| `id` | Identificador del puntaje registrado. |
| `usuario_id` | Usuario beneficiario. |
| `tipo_recurso` | Código de recurso; inicialmente `quiz`. |
| `recurso_id` | ID del recurso; para `quiz`, corresponde a `quiz.id`, no a una asignación ni a un evento. |
| `intentos` | Validaciones finales registradas. Históricos: 0; primera inserción desde el cambio: 1; cada reemplazo suma 1. |
| `puntos` | Cantidad otorgada. El modelo permite cero y valores positivos; el tipo 1 usa un punto por acierto final. |
| `activo` | 1 para contar los puntos; 0 para excluirlos. |
| `notas` | Texto acumulativo sobre modificaciones y sus motivos. |
| `creado` | Fecha de creación. |
| `editado` | Fecha de última edición. |
| `editado_usuario_id` | Responsable de la última edición administrativa; inicialmente puede ser `NULL`. |

Consulta del total:

```sql
SELECT COALESCE(SUM(puntos * activo), 0) AS total_puntos
FROM usuario_punto
WHERE usuario_id = ?;
```

## Puntos posibles por recurso (2026-12-08)

Se aplicó en la base local `resources/migrations/2026/20261208_usuario_punto_posibles.sql`:

```sql
ALTER TABLE usuario_punto
    ADD COLUMN puntos_posibles INT UNSIGNED NULL DEFAULT NULL AFTER puntos;
```

Los registros previos quedan en `NULL`: máximo desconocido, diferente de cero. La validación del tipo 1 devuelve `puntos_posibles = total × puntos_por_respuesta_correcta(1)` y `puntos_calculados = correctas × puntos_por_respuesta_correcta(1)`. Ambos proceden del servidor. La API pasa el máximo como sexto argumento de `registrar()` y lo devuelve también dentro de `recompensa.puntos_posibles`.

`registrar(..., $actualizar_existente = FALSE, $puntos_posibles = NULL)` conserva compatibilidad con otras llamadas. Valida máximo entero no negativo y obtenido <= posible cuando se proporciona; guarda ambos valores del mismo intento junto al incremento de `intentos`. El reemplazo actualiza también el máximo si cambian las preguntas o la configuración. Los porcentajes no se almacenan. El total de sesión continúa sumando exclusivamente puntos obtenidos activos.

Las ediciones administrativas respetan el máximo mediante una condición en el UPDATE. No modifican intentos ni el máximo. Un recurso sin máximo conocido permite la edición existente. Se verificaron ambos límites y la migración con MySQL real usando una tabla temporal, sin cambiar filas permanentes de usuarios.

Para análisis porcentuales, excluir máximos `NULL` o cero. El registro refleja la evaluación más reciente, incluyendo la segunda oportunidad; el contador de intentos es acumulado y puede contar reenvíos. No permite reconstruir resultados anteriores ni comparar intentos históricos si el recurso cambió.

## Contador de intentos (2026-12-08)

Se aplicó en la base local la migración `resources/migrations/2026/20261208_usuario_punto_intentos.sql`:

```sql
ALTER TABLE usuario_punto
    ADD COLUMN intentos INT UNSIGNED NOT NULL DEFAULT 0 AFTER puntos;
```

Los registros existentes quedan en cero (sin reconstruir su historial). `registrar()` inserta `intentos = 1`; cuando se solicita reemplazar el puntaje, incrementa `intentos = intentos + 1` en la misma instrucción SQL. Incluye resultados con cero puntos, menores, iguales e inactivos; conserva el estado de activación. El modo predeterminado sin reemplazo no incrementa un duplicado. Las ediciones administrativas no incrementan intentos.

La API devuelve el valor en `recompensa.intentos` después de la validación final. Las comprobaciones por pregunta y la segunda oportunidad no cuentan por separado. Un reenvío final, incluido un reintento de puntos, puede contar otra vez; no se incorporó deduplicación de solicitudes.

Se verificó la migración y el modelo con MySQL real y una tabla temporal aislada: histórico en cero, primer registro en uno, incrementos sucesivos con puntaje mayor, menor, igual y cero, conservación de inactivos y compatibilidad con registros sin reemplazo. Las pruebas no modifican las filas permanentes.

## Modelo y contratos

El modelo utiliza la conexión de base de datos y la sesión cargadas por CodeIgniter. Las consultas usan parámetros o el Query Builder.

### `registrar($usuario_id, $tipo_recurso, $recurso_id, $puntos = 1, $actualizar_existente = FALSE)`

Registra una recompensa cuyo resultado ya validó el flujo de la actividad. No determina si las respuestas del quiz son correctas.

- Valida IDs positivos y puntos enteros no negativos, hasta el máximo de `INT UNSIGNED`.
- Normaliza el tipo de recurso a minúsculas y quita espacios en los extremos. Acepta entre 1 y 30 caracteres: una letra inicial, seguida de letras ASCII, números o guion bajo.
- Inserta con `activo = 1`.
- Por defecto usa `ON DUPLICATE KEY UPDATE id = id` y conserva el registro. Con `$actualizar_existente = TRUE`, reemplaza puntos y datos de edición, manteniendo estado, notas y creación.
- El índice único resuelve la competencia entre solicitudes simultáneas. La identificación de creación utiliza `affected_rows()` del driver mysqli actual, sin `CLIENT_FOUND_ROWS`; conservar ese comportamiento si se cambia la conexión.

Respuesta de creación, con valores ilustrativos:

```php
array(
    'status' => 1,
    'created' => TRUE,
    'updated' => FALSE,
    'saved_id' => 123,
    'activo' => 1,
    'puntos_registrados' => 1,
    'puntos_agregados' => 1,
    'message' => 'Puntaje registrado'
);
```

Ante un duplicado, devuelve `status = 1`, `created = FALSE`, el ID existente, su estado actual y `puntos_agregados = 0`. Un error controlado devuelve `array('status' => 0, 'message' => '...')`.

### Funciones de consulta

| Función | Retorno y comportamiento |
| --- | --- |
| `registro_recurso($usuario_id, $tipo_recurso, $recurso_id)` | Objeto del registro, incluyendo inactivos, o `NULL` cuando no se encuentra. Normaliza el tipo de recurso. |
| `total_puntos($usuario_id, $estricto = FALSE)` | Entero con el total activo; 0 si no hay registros. En modo estricto lanza una excepción ante usuario inválido o consulta fallida. |
| `listado($usuario_id, $limit = 20, $offset = 0)` | Array de objetos activos e inactivos, ordenados por `creado DESC, id DESC`. El límite debe ser positivo y el desplazamiento no negativo. |

Ante entradas inválidas, las consultas devuelven respectivamente `NULL`, 0 o un array vacío. También devuelven esos valores cuando el driver devuelve `FALSE`; con `db_debug` habilitado, CodeIgniter puede mostrar/interrumpir ante un error SQL. Esos valores de consulta no constituyen por sí solos un diagnóstico de salud de la base. La llamada `total_puntos($usuario_id, TRUE)` permite distinguir fallos de un total cero mediante excepciones; debe usarse con `db_debug` desactivado para controlar errores del driver. Las llamadas anteriores con un argumento conservan su comportamiento.

### Funciones de edición

| Función | Comportamiento |
| --- | --- |
| `cambiar_activo($id, $activo, $nota = '')` | Acepta 0 o 1, también como cadenas. Activa o desactiva el registro. |
| `editar($id, $puntos, $nota = '')` | Corrige la cantidad con un entero no negativo. Conserva el estado activo/inactivo. |

Ambas funciones:

- Buscan al responsable en la sesión: primero `user_id` y, como alternativa, `usuario_id`. Sin responsable válido rechazan la modificación.
- Actualizan `editado` y `editado_usuario_id`.
- Agregan una línea a `notas`, conservando las anteriores mediante concatenación SQL para evitar perder notas por escrituras concurrentes.
- Sustituyen saltos de línea de la nota recibida por espacios. La nota es opcional; siempre se agrega una descripción automática de la acción.
- Devuelven `array('status' => 1, 'saved_id' => $id, 'message' => 'Puntaje actualizado')` o una respuesta controlada con `status = 0`.

Ejemplo de nota generada:

```text
[2026-12-07 10:30:00 | usuario 1001] Desactivación del puntaje. Revisión administrativa
```

La sesión identifica al responsable, pero el modelo no comprueba roles administrativos. El controlador que permita editar o desactivar debe verificar los permisos. Las notas son texto y deben escaparse al mostrarlas en HTML. Este campo ofrece una explicación acumulativa sencilla, no una bitácora inmutable con todos los valores anteriores.

## Puntos en la sesión

`Esp::session_data_app()` carga `Usuario_punto_model` y asigna a `$data['puntos_actuales']` el resultado de `total_puntos($row_usuario->id)`. `Login_model` incorpora este valor al crear la sesión. Se consulta con `$this->session->userdata('puntos_actuales')`.

`App_model::actualizar_puntos_sesion()` es un método público compartido, sin parámetros. Obtiene `user_id` de la sesión actual, comprueba que esté iniciada, consulta el total activo en modo estricto y ejecuta `set_userdata('puntos_actuales', $total)`. Otros recursos pueden invocarlo después de procesar sus puntos. Implementación: **2026-12-07**.

La API de Quices lo llama después de cada validación académica guardada y de procesar la recompensa, también para duplicados, recompensas deshabilitadas y respuestas incorrectas. La función anterior del controlador fue retirada. Ejemplo desde cualquier controlador:

```php
$data = array_merge($data, $this->App_model->actualizar_puntos_sesion());
```

El JSON devuelve `puntos_actuales` y `puntos_actualizados = TRUE` cuando la consulta y actualización terminan correctamente. Si la consulta falla, conserva el valor anterior de sesión (o `NULL` si no existía) y devuelve `puntos_actualizados = FALSE`. El fallo se registra en el log y no invalida el resultado académico ni la recompensa. La depuración SQL se restaura al terminar. El refresco de otras sesiones después de cambios administrativos sigue pendiente.

## Integración con el quiz tipo 1

`Quiz_model::validar_tipo_1()` calcula los puntos y no los guarda. `puntos_por_respuesta_correcta()` centraliza la cantidad por acierto: tipo 1 = 1, otros tipos = 0. `puntos_por_tipo()` conserva la configuración fija anterior por compatibilidad y ya no interviene en el cálculo del tipo 1.

El flujo vigente es:

1. La API identifica al usuario de sesión y valida las respuestas con las claves del servidor.
2. Guarda el resultado académico y su evento.
3. Llama a `registrar($usuario_id, 'quiz', $quiz_id, $data['puntos_calculados'], TRUE, $data['puntos_posibles'])`.
4. El modelo inserta o reemplaza el monto atómicamente con `ON DUPLICATE KEY UPDATE puntos = VALUES(puntos)`, incluso cero. Conserva ID, fecha de creación, notas y estado activo/inactivo; registra la edición con el usuario y fecha. Dos solicitudes concurrentes dejan el valor de la última escritura aplicada en la base.
5. Consulta el total activo y refresca la sesión, que puede aumentar o disminuir.

El quinto parámetro es opcional y predeterminado `FALSE`: otros recursos conservan el registro original. La función recibe la cantidad explícita, sin calcular puntuaciones. Su cuarto parámetro predeterminado es 1.

La respuesta incluye `created`, `updated`, `puntos_registrados`, `intentos` y `activo`. `updated = TRUE` confirma el modo de reemplazo de un registro existente, incluso si el monto es igual. `puntos_agregados` solo informa una inserción nueva: en reemplazos vale cero y no representa la diferencia de saldos. El modal usa «Puntaje actualizado de este quiz: N puntos» para reemplazos activos, incluyendo cero. Un registro inactivo no se reactiva ni contribuye al total.

Desde **2026-12-08**, la vista `quices/resolver_v1b/resolver_1_v.php` presenta una pregunta por vez. «Comprobar» envía `respuesta` como JSON `{elemento_id, valor}` a `api/quices/comprobar_respuesta/{quiz_id}`. El controlador exige sesión y quiz de tipo 1; `Quiz_model::comprobar_tipo_1()` consulta las claves y devuelve `elemento_id` y `correcta`, sin enviar claves al navegador. Esta consulta no guarda resultados, eventos ni puntos, ni actualiza la sesión.

El mensaje verde o rojo permanece 1,5 segundos antes del avance automático. Los fallos de la primera ronda forman una cola única de segunda oportunidad, en el orden original. Cada pregunta de esa cola exige una nueva selección; sus fallos no generan otra ronda. Al terminar se envía una respuesta final por pregunta a `validar_resultado()`: las respuestas de segunda oportunidad reemplazan a las anteriores. Si no hubo fallos, el cierre ocurre al terminar la primera ronda. Solo esta validación final guarda el resultado, procesa los puntos y refresca la sesión. Un error de conexión conserva las respuestas y permite reintentar sin avanzar; los temporizadores se cancelan al reiniciar o desmontar la vista.

La respuesta académica incorpora `recompensa`, con el contrato de `registrar()`. También registra resultados parcialmente correctos y cero puntos. Solo anuncia «¡Ganaste N puntos!» para inserciones nuevas y positivas; las actualizaciones muestran el puntaje del quiz. Un fallo de puntos permite reintentar tanto con resultado correcto como incorrecto.

El registro de puntos ocurre después de confirmar el guardado académico y su evento. Un error de puntos se informa en `recompensa.status = 0`, con `created = FALSE` y `puntos_agregados = 0`; no convierte el resultado académico en incorrecto ni devuelve un error de guardado académico. La depuración SQL se desactiva temporalmente durante la concesión y se restaura al salir, para que un error controlado del driver permita devolver JSON.

La vista ofrece «Reintentar puntos» en este caso. El reintento vuelve a enviar las respuestas al endpoint de validación y registra una nueva validación antes de intentar conceder puntos. La clave única evita duplicar recompensas. No hay una cola de reintentos en segundo plano.

Las tablas de resultados existentes y `usuario_punto` no forman una transacción conjunta mientras las primeras sigan en MyISAM. Al integrar, contemplar el reintento del registro de puntos después de un resultado guardado: la clave única permite repetir esa llamada sin duplicar la recompensa.

El código `cuestionario` usado en pruebas demuestra la separación por tipo de recurso; no significa que exista una integración de puntos aprobada o implementada para cuestionarios.

## Verificación

La integración del tipo 1 pasó 125 comprobaciones de API con dependencias simuladas, las comprobaciones del total estricto y las pruebas JavaScript del modal y reintento. Cubren configuración, identidad desde sesión, concesión posterior al guardado, respuestas de duplicados activos/inactivos, reemplazo explícito para respuestas parcialmente correctas y monto cero, errores independientes de puntos, actualización de sesión (incluido un total cero) y conservación del valor previo ante errores. También comprueban que la validación intermedia no escribe resultados, eventos, puntos ni sesión, y rechaza respuestas ajenas o inválidas. No sustituyen una prueba SQL del índice único.

Las pruebas JavaScript de las dos rondas cubren avance de 1,5 segundos, cola única, reemplazo de respuestas, ausencia de tercera ronda, finalización sin segunda oportunidad, errores de conexión y cancelación de temporizadores. El recorrido se verificó además en navegador con dos preguntas simuladas, incluyendo la recuperación de un fallo y el modal final; sin modificar registros reales.

El aislamiento inicial impedía conectar con MySQL (error 2002). Para el contador se ejecutó la comprobación fuera de ese aislamiento con el driver real y una tabla temporal; pasó, sin alterar registros permanentes de usuarios.

Pruebas de la integración sin base de datos:

```powershell
php .tmp/quiz-points-integration.php
php .tmp/puntos-total-checks.php
node .tmp/quiz-points-view.cjs
node .tmp/quiz-two-rounds.cjs
```

Comprobación de sintaxis:

```powershell
& 'D:\xampp\php\php.exe' -l application/models/Usuario_punto_model.php
```

Si está disponible el script local de comprobaciones:

```powershell
& 'D:\xampp\php\php.exe' .tmp/usuario_punto_checks.php
```

Ejecutar desde la raíz del proyecto. El script utiliza la configuración local de base de datos, conecta a `127.0.0.1` y crea una tabla temporal `usuario_punto` que oculta la permanente solo en esa conexión. La elimina al terminar y no modifica los registros permanentes. Requiere acceso local y permiso para crear tablas temporales.

Las comprobaciones ejecutadas cubren registro inicial, duplicados sin cambios, conservación de inactivos, edición, reactivación, cálculo de totales, notas con comillas y conservación del texto anterior, responsable de edición, aislamiento por usuario/tipo, paginación, entradas inválidas e IDs inexistentes. No se ejecutó una prueba de solicitudes simultáneas; la protección se apoya en el índice único y la sentencia de inserción.

## Continuación del trabajo

### Miniapp Multiplicar: ciclos acumulables

`api/Miniapps` y `Miniapp_model` incorporan ciclos oficiales en sesión para usuarios autenticados.
Se utiliza exclusivamente la tabla `usuario_punto`, sin migración: tipo `miniapp_multiplicar` y recurso
identificado por una marca Unix de servidor. `reservar_ciclo_multiplicar()` inserta una reserva de 0 puntos,
7 posibles e intentos 0, resolviendo colisiones mediante el índice único y el segundo siguiente disponible.
Cada ciclo tiene una reserva distinta, incluso entre sesiones del mismo usuario.

Después de validar los tres resultados, `completar_ciclo_multiplicar()` cambia una reserva pendiente a
7 puntos e intentos 1 mediante un UPDATE condicional atómico. Los reenvíos conservan monto e intentos;
no reactivan inactivos. La regla de reemplazo de quices permanece independiente. Los listados pueden
contener reservas abandonadas con saldo cero. El servidor conserva las partidas pendientes y las últimas 30 confirmadas en cada sesión;
sin esa sesión no se permite canjear un ID. El total de cuenta se refresca mediante `actualizar_puntos_sesion()`.

La API refresca y devuelve el saldo de cuenta tanto al iniciar/reanudar como al completar un ciclo.
La cabecera distingue «Total» (todos los puntos activos del usuario) y «Ciclo» (0 → 1 → 3 → 7).
Volver a jugar reinicia solo el ciclo; una recarga a medias conserva el avance y consulta el saldo
actual de la cuenta. Una recarga tras guardar inicia otra partida con el saldo acumulado intacto.
Si el guardado sigue pendiente, conserva el ID y reintenta antes de permitir otro ciclo. Una respuesta
perdida después de acreditar los puntos no vuelve a sumarlos. El navegador muestra únicamente saldos
confirmados mediante `puntos_actualizados`, sin sumar puntajes parciales ni confiar en saldos locales.

Pruebas: `tests/miniapps/multiplicar-points.test.php --memory` comprueba contratos API y modelos con
almacenamiento simulado; sin `--memory` prueba SQL real sobre una tabla temporal aislada.

### Pendientes generales

1. Extender la validación en servidor y la configuración de puntos a los siguientes tipos de quiz.
2. Mantener las verificaciones: aciertos finales determinan el monto; repetir reemplaza incluso por cero; no duplica filas ni reactiva inactivos.
3. Incorporar el contador del total acumulado en la interfaz acordada.
4. Crear consultas o herramientas administrativas solo cuando se defina su alcance, con control de permisos.
5. Aplicar y verificar el esquema en el entorno de destino cuando se autorice su despliegue.

Mantener una fila por usuario y recurso al extender el módulo. La actualización al último resultado está activada para quices; otros recursos conservan el comportamiento predeterminado de no reemplazo.


### Infraestructura compartida de miniapps

`Miniapp_model` coordina las partidas de Multiplicar y Tablas de multiplicar mediante un registro
cerrado por actividad. Comparte recuperación por clave, validación de propietario/reserva y
persistencia de sesión; conserva las claves y formatos anteriores sin migración.
`Usuario_punto_model::reservar_partida_miniapp()` y `completar_partida_miniapp()` concentran el SQL.
El cierre es condicional y comprueba también el máximo de la reserva (7 en Multiplicar, NULL en
Tablas); una confirmación perdida se reintenta con el mismo ID sin volver a conceder puntos.
Los métodos anteriores de puntos de Multiplicar conservan compatibilidad; Tablas usa directamente
`Miniapp_model::procesar_tablas()` y no requiere un modelo propio.
Las rutas API no cambian, no se alteran tablas y se preservan las partidas pendientes.

Validación de la refactorización: 37 pruebas Node, 78 comprobaciones API en memoria, suite PHP de
Tablas con fallos simulados antes/después de escribir y conservación de pendientes, y 49
comprobaciones de API/SQL real sobre una tabla temporal local sin modificar puntos permanentes.
